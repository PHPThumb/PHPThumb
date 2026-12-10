<?php

namespace PHPThumb\Plugins;

use InvalidArgumentException;
use PHPThumb\GD;
use PHPThumb\Imagick;
use PHPThumb\PHPThumb;
use PHPThumb\PluginInterface;
use RuntimeException;

/**
 * Vignette Lib Plugin Definition File
 *
 * This file contains the plugin definition for the PHP Thumb Vignette Lib
 *
 * PhpThumb : PHP Thumb Library <https://github.com/PHPThumb/PHPThumb>
 * Copyright (c) 2009, Ian Selby
 *
 * Licensed under the MIT License
 *
 * @author PHPThumb contributors
 * @copyright Copyright (c) 2009 Ian Selby
 * @license http://www.opensource.org/licenses/mit-license.php The MIT License
 * @version 1.0
 * @package PhpThumb
 * @subpackage Plugins
 */
class Vignette implements PluginInterface
{
	/**
	 * The vignette follows the frame of the image (an ellipse).
	 */
	public const SHAPE_ELLIPSE = 'ellipse';

	/**
	 * The vignette is a circle centred on the image.
	 */
	public const SHAPE_CIRCLE = 'circle';

	/**
	 * The distance at which the falloff reaches its full strength.
	 *
	 * The normalised distance is 1 at the middle of an edge and √2 in the
	 * corners, so the corners are always the darkest part of the image.
	 */
	private const OUTER_DISTANCE = M_SQRT2;

	/**
	 * @var int Strength of the effect at the corners (0-100)
	 */
	protected int $amount;

	/**
	 * @var int Radius of the untouched centre, as a percentage of the
	 *           half-width and half-height of the image (0-100)
	 */
	protected int $radius;

	/**
	 * @var array{r: int, g: int, b: int} The colour the periphery fades toward
	 */
	protected array $color;

	/**
	 * @var string The shape of the falloff: 'ellipse' or 'circle'
	 */
	protected string $shape;

	/**
	 * Vignette constructor
	 *
	 * @param int           $amount How strongly the corners are darkened (0-100)
	 * @param int           $radius The radius of the untouched centre, as a
	 *                             percentage of the half-width and half-height
	 *                             of the image (0-100)
	 * @param string|array<int, mixed> $color The colour the periphery fades
	 *                             toward. A hex string ('#000000', '000',
	 *                             '0x000000') or an [r, g, b] / [r, g, b, a]
	 *                             array. Any alpha component is ignored: the
	 *                             vignette only ever changes the colour
	 *                             channels.
	 * @param string        $shape  'ellipse' (default) or 'circle'
	 *
	 * @throws InvalidArgumentException If any argument is out of range
	 */
	public function __construct(
		int $amount = 60,
		int $radius = 50,
		string|array $color = '#000000',
		string $shape = self::SHAPE_ELLIPSE
		)
	{
		if ($amount < 0 || $amount > 100)
		{
			throw new InvalidArgumentException(
				'The Vignette $amount must be between 0 and 100, got: ' . $amount
				);
		}

		if ($radius < 0 || $radius > 100)
		{
			throw new InvalidArgumentException(
				'The Vignette $radius must be between 0 and 100, got: ' . $radius
				);
		}

		$shape = strtolower(trim($shape));

		if ($shape !== self::SHAPE_ELLIPSE && $shape !== self::SHAPE_CIRCLE)
		{
			throw new InvalidArgumentException(
				'The Vignette $shape must be "' . self::SHAPE_ELLIPSE . '" or "'
				. self::SHAPE_CIRCLE . '", got: ' . $shape
				);
		}

		$this->amount = $amount;
		$this->radius = $radius;
		$this->color  = $this->parse_color($color);
		$this->shape  = $shape;
	}

	/**
	 * Executes the vignette effect on the image
	 */
	public function execute(PHPThumb $phpthumb): PHPThumb
	{
		if ($phpthumb instanceof Imagick)
		{
			return $this->execute_imagick($phpthumb);
		}

		if ($phpthumb instanceof GD)
		{
			return $this->execute_gd($phpthumb);
		}

		throw new InvalidArgumentException(
			'The Vignette plugin supports the GD and Imagick backends only.'
			);
	}

	/**
	 * Execute the vignette for a GD-based PHPThumb
	 */
	protected function execute_gd(GD $phpthumb): PHPThumb
	{
		$image = $phpthumb->getOldImage();
		$width = imagesx($image);
		$height = imagesy($image);

		// A palette image cannot be read pixel by pixel as ARGB, so it is
		// promoted to true colour first. imagepalettetotruecolor() mutates the
		// image in place; its boolean return value is not an image.
		if (!imageistruecolor($image))
		{
			if (!imagepalettetotruecolor($image))
			{
				throw new RuntimeException('GD: failed to convert palette image to true colour');
			}
		}

		// Alpha blending has to be switched off while the pixels are written:
		// with blending enabled imagesetpixel() would blend the new colour
		// into what is already there instead of storing the value verbatim.
		imagealphablending($image, false);

		[$horizontal, $scale_y, $scale] = $this->geometry($width, $height);

		$center_y = $height / 2;

		$red   = $this->color['r'];
		$green = $this->color['g'];
		$blue  = $this->color['b'];

		for ($y = 0; $y < $height; $y++)
		{
			$vertical = $scale_y * ($y + 0.5 - $center_y);
			$vertical = $vertical * $vertical;

			for ($x = 0; $x < $width; $x++)
			{
				$distance = sqrt($horizontal[$x] + $vertical) * $scale;
				$strength = $this->strength_at($distance);

				if ($strength <= 0.0)
				{
					continue; // inside the untouched centre
				}

				$argb = imagecolorat($image, $x, $y);

				if ($argb === false)
				{
					throw new RuntimeException(
						'GD: failed to read the pixel at (' . $x . ', ' . $y . ')'
						);
				}

				// GD's alpha runs from 0 (opaque) to 127 (transparent).
				$alpha = ($argb >> 24) & 0x7F;

				if ($alpha === 127)
				{
					continue; // fully transparent: leave the pixel alone
				}

				$source_red   = ($argb >> 16) & 0xFF;
				$source_green = ($argb >> 8) & 0xFF;
				$source_blue  = $argb & 0xFF;

				$inverse = 1.0 - $strength;

				$new_red   = (int) round($source_red   * $inverse + $red   * $strength);
				$new_green = (int) round($source_green * $inverse + $green * $strength);
				$new_blue  = (int) round($source_blue  * $inverse + $blue  * $strength);

				// The alpha channel is written back exactly as it was read: the
				// vignette only ever changes the colour channels.
				imagesetpixel(
					$image,
					$x,
					$y,
					($new_red << 16) | ($new_green << 8) | $new_blue | ($alpha << 24)
					);
			}
		}

		// The blend mode is restored to GD's default. The output path only
		// consults imagesavealpha(), never the blend flag, and every core
		// operation that cares about blending sets it explicitly.
		imagealphablending($image, true);

		return $phpthumb;
	}

	/**
	 * Execute the vignette for an Imagick-based PHPThumb
	 */
	protected function execute_imagick(Imagick $phpthumb): PHPThumb
	{
		$image = $phpthumb->getOldImage();
		$width = $image->getImageWidth();
		$height = $image->getImageHeight();

		if ($width < 1 || $height < 1)
		{
			throw new RuntimeException('The image is too small to apply a vignette to');
		}

		// The alpha channel is only carried through when the image actually
		// has one; a JPEG must not silently gain an alpha channel.
		$has_alpha = $image->getImageAlphaChannel();
		$map = $has_alpha ? 'RGBA' : 'RGB';
		$channels = $has_alpha ? 4 : 3;

		$pixels = $this->export_pixels($image, $width, $height, $map);

		[$horizontal, $scale_y, $scale] = $this->geometry($width, $height);

		$center_y = $height / 2;

		$red   = $this->color['r'];
		$green = $this->color['g'];
		$blue  = $this->color['b'];

		for ($y = 0; $y < $height; $y++)
		{
			$vertical = $scale_y * ($y + 0.5 - $center_y);
			$vertical = $vertical * $vertical;

			for ($x = 0; $x < $width; $x++)
			{
				$distance = sqrt($horizontal[$x] + $vertical) * $scale;
				$strength = $this->strength_at($distance);

				if ($strength <= 0.0)
				{
					continue; // inside the untouched centre
				}

				$offset = ($y * $width + $x) * $channels;

				if ($has_alpha && $pixels[$offset + 3] === 0)
				{
					continue; // fully transparent: leave the pixel alone
				}

				$inverse = 1.0 - $strength;

				$pixels[$offset]     = (int) round($pixels[$offset]     * $inverse + $red   * $strength);
				$pixels[$offset + 1] = (int) round($pixels[$offset + 1] * $inverse + $green * $strength);
				$pixels[$offset + 2] = (int) round($pixels[$offset + 2] * $inverse + $blue  * $strength);
			}
		}

		$this->import_pixels($image, $width, $height, $map, $pixels);

		return $phpthumb;
	}

	/**
	 * Builds the horizontal term of the distance formula.
	 *
	 * The normalised distance is 0 in the centre of the image, 1 at the middle
	 * of an edge and √2 in the corners. For the elliptical shape the axes are
	 * scaled to the frame, so the falloff follows the image; for the circular
	 * shape both axes share the shorter side of the image.
	 *
	 * @return array{0: array<int, float>, 1: float, 2: float}
	 */
	protected function geometry(int $width, int $height): array
	{
		$center_x = $width / 2;
		$center_y = $height / 2;

		if ($this->shape === self::SHAPE_CIRCLE)
		{
			$scale_x = 1.0;
			$scale_y = 1.0;
			$scale = 2.0 / min($width, $height);
		}
		else
		{
			$scale_x = 2.0 / $width;
			$scale_y = 2.0 / $height;
			$scale = 1.0;
		}

		$horizontal = [];

		for ($x = 0; $x < $width; $x++)
		{
			$offset = $scale_x * ($x + 0.5 - $center_x);
			$horizontal[$x] = $offset * $offset;
		}

		return [$horizontal, $scale_y, $scale];
	}

	/**
	 * Returns the strength of the effect at a given normalised distance.
	 *
	 * The falloff starts at the configured radius and reaches its full
	 * strength in the corners. A smoothstep curve is used so that the
	 * transition has no visible edge where it starts or where it saturates.
	 */
	protected function strength_at(float $distance): float
	{
		$inner = $this->radius / 100;

		if ($distance <= $inner)
		{
			return 0.0;
		}

		$position = ($distance - $inner) / (self::OUTER_DISTANCE - $inner);

		if ($position > 1.0)
		{
			$position = 1.0;
		}

		$smooth = $position * $position * (3.0 - 2.0 * $position);

		return $smooth * ($this->amount / 100);
	}

	/**
	 * Exports the pixels of an image as a flat list of 8-bit values.
	 *
	 * The pixel data is always exchanged as 8-bit values. Imagick's 16-bit
	 * pixel type cannot be imported reliably (ext-imagick writes zeroes
	 * instead of the supplied values), while the 8-bit type round-trips
	 * without altering the visible result, even for images that are stored
	 * with a higher bit depth internally.
	 *
	 * @param string $map The channel map ('RGB', 'RGBA', ...)
	 * @return array<int, int>
	 */
	protected function export_pixels(
		\Imagick $image,
		int $width,
		int $height,
		string $map
		): array
	{
		return $image->exportImagePixels(
			0,
			0,
			$width,
			$height,
			$map,
			\Imagick::PIXEL_CHAR
		);
	}

	/**
	 * Imports a flat list of 8-bit pixel values.
	 *
	 * @param string       $map    The channel map ('RGB', 'RGBA', ...)
	 * @param array<int, int> $pixels The flat list of channel values
	 *
	 * @throws RuntimeException If the pixels cannot be imported
	 */
	protected function import_pixels(
		\Imagick $image,
		int $width,
		int $height,
		string $map,
		array $pixels
		): void
	{
		if (!$image->importImagePixels(
			0,
			0,
			$width,
			$height,
			$map,
			\Imagick::PIXEL_CHAR,
			$pixels
		))
		{
			throw new RuntimeException(
				'Imagick: failed to import the ' . $map . ' pixels'
				);
		}
	}

	/**
	 * Parses a colour argument into an [r, g, b] array.
	 *
	 * Accepts the same formats as the core colour parser: a hex string with
	 * 3, 6 or 8 digits (with an optional leading '#' or '0x') or an array of
	 * three or four channel values. A fourth (alpha) component is accepted
	 * for convenience but ignored, because the vignette never changes the
	 * alpha channel.
	 *
	 * @param string|array<int, mixed> $color A hex string, or an [r, g, b[, a]] array
	 * @return array{r: int, g: int, b: int}
	 *
	 * @throws InvalidArgumentException For an unusable colour value
	 */
	protected function parse_color(string|array $color): array
	{
		if (is_array($color))
		{
			$components = array_values($color);
			$count = count($components);

			if ($count !== 3 && $count !== 4)
			{
				throw new InvalidArgumentException(
					'The Vignette color array must have 3 (RGB) or 4 (RGBA) elements, got: ' . $count
					);
			}

			return [
				'r' => $this->clamp_channel($components[0]),
				'g' => $this->clamp_channel($components[1]),
				'b' => $this->clamp_channel($components[2]),
			];
		}

		$hex = ltrim(trim($color), '#');

		if (str_starts_with($hex, '0x') || str_starts_with($hex, '0X'))
		{
			$hex = substr($hex, 2);
		}

		// Expand shorthand #abc → #aabbcc
		if (strlen($hex) === 3)
		{
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		if (strlen($hex) !== 6 && strlen($hex) !== 8)
		{
			throw new InvalidArgumentException(
				'The Vignette hex color must be 3, 6, or 8 hex digits (with optional #), got: ' . $color
				);
		}

		if (!ctype_xdigit($hex))
		{
			throw new InvalidArgumentException(
				'The Vignette hex color contains non-hex characters: ' . $color
				);
		}

		return [
			'r' => $this->clamp_channel((int) hexdec(substr($hex, 0, 2))),
			'g' => $this->clamp_channel((int) hexdec(substr($hex, 2, 2))),
			'b' => $this->clamp_channel((int) hexdec(substr($hex, 4, 2))),
		];
	}

	/**
	 * Clamps an arbitrary value to a valid 0-255 colour channel.
	 *
	 * @return int<0, 255>
	 */
	protected function clamp_channel(mixed $value): int
	{
		if (is_int($value))
		{
			return max(0, min(255, $value));
		}

		if (is_float($value))
		{
			return max(0, min(255, (int) $value));
		}

		if (is_string($value))
		{
			return max(0, min(255, (int) $value));
		}

		if (is_bool($value))
		{
			return $value ? 255 : 0;
		}

		return 0;
	}
}

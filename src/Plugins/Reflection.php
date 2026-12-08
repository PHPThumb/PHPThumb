<?php

namespace PHPThumb\Plugins;

use InvalidArgumentException;
use PHPThumb\GD;
use PHPThumb\Imagick;
use PHPThumb\PHPThumb;
use PHPThumb\PluginInterface;
use RuntimeException;

/**
 * GD Reflection Lib Plugin Definition File
 *
 * This file contains the plugin definition for the GD Reflection Lib for PHP Thumb
 *
 * PhpThumb : PHP Thumb Library <https://github.com/PHPThumb/PHPThumb>
 * Copyright (c) 2009, Ian Selby
 *
 * Licensed under the MIT License
 *
 * @author Ian Selby <ianrselby@gmail.com>
 * @copyright Copyright (c) 2009 Ian Selby
 * @license http://www.opensource.org/licenses/mit-license.php The MIT License
 * @version 3.0
 * @package PhpThumb
 * @subpackage Plugins
 */
class Reflection implements PluginInterface
{
	/**
	 * @var int Reflection percentage (0-100)
	 */
	protected int $percent;

	/**
	 * @var int Reflection height percentage (0-100)
	 */
	protected int $reflection;

	/**
	 * @var int White transparency for reflection gradient (0-100)
	 */
	protected int $white;

	/**
	 * @var bool Whether to add a border
	 */
	protected bool $border;

	/**
	 * @var string Border color in hex format
	 */
	protected string $border_color;

	/**
	 * @param int $percent How much of the original image to include in reflection (0-100)
	 * @param int $reflection Height of the reflection as a percentage of the original (0-100)
	 * @param int $white White transparency for the gradient (0-100)
	 * @param bool $border Whether to add a border
	 * @param string $border_color Hex color for the border (e.g., '#FFFFFF')
	 */
	public function __construct(
		int $percent = 50,
		int $reflection = 50,
		int $white = 80,
		bool $border = false,
		string $border_color = '#FFFFFF'
		)
		{
			$this->percent      = $percent;
			$this->reflection   = $reflection;
			$this->white        = $white;
			$this->border       = $border;
			$this->border_color = $border_color;
	}

	/**
	 * Executes the reflection effect on the image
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
			'The Reflection plugin supports the GD and Imagick backends only.'
			);
	}

	/**
	 * Execute reflection for GD-based PHPThumb
	 */
	protected function execute_gd(GD $phpthumb): PHPThumb
	{
		$current_dimensions = $phpthumb->getCurrentDimensions();

		$width              = $current_dimensions['width'];
		$height             = $current_dimensions['height'];
		$reflection_height  = intval($height * ($this->reflection / 100));
		$new_height         = $height + $reflection_height;
		$reflected_part     = $height * ($this->percent / 100);

		if ($width < 1 || $new_height < 1)
		{
			throw new RuntimeException('The image is too small to reflect');
		}

		// Create the reflection image
		$working_image = imagecreatetruecolor($width, $new_height);

		if ($working_image === false)
		{
			throw new RuntimeException('Failed to create reflection image');
		}

		imagealphablending($working_image, true);

		$color_to_paint = imagecolorallocatealpha(
			$working_image,
			255,
			255,
			255,
			0
			);

		if ($color_to_paint === false)
		{
			throw new RuntimeException('Failed to allocate color for reflection');
		}

		imagefilledrectangle(
			$working_image,
			0,
			0,
			$width,
			$new_height,
			$color_to_paint
			);

		// Get the current image
		$current_image = $phpthumb->getOldImage();

		// Copy the portion to be reflected
		imagecopyresampled(
			$working_image,
			$current_image,
			0,
			0,
			0,
			intval($reflected_part),
			$width,
			$reflection_height,
			$width,
			intval($height - $reflected_part)
			);

		// Flip the reflection vertically
		$this->image_flip_vertical($working_image);

		// Copy the original image on top
		imagecopy(
			$working_image,
			$current_image,
			0,
			0,
			0,
			0,
			$width,
			$height
			);

		imagealphablending($working_image, true);

		// Apply gradient fade to reflection
		for ($i = 0; $i < $reflection_height; $i++)
		{
			$alpha = ($i / $reflection_height) * $this->white;
			$alpha = max(0, min(127, intval($alpha)));

			$color_to_paint = imagecolorallocatealpha(
				$working_image,
				255,
				255,
				255,
				$alpha
				);

			if ($color_to_paint === false)
			{
				throw new RuntimeException('Failed to allocate color for reflection');
			}

			imagefilledrectangle(
				$working_image,
				0,
				$height + $i,
				$width,
				$height + $i,
				$color_to_paint
				);
		}

		// Add border if requested
		if ($this->border)
		{
			$rgb = $this->hex2rgb($this->border_color, false);

			if (!is_array($rgb))
			{
				throw new InvalidArgumentException(
					'Could not convert the border color: ' . $this->border_color
					);
			}

			$border_color = imagecolorallocate(
				$working_image,
				$rgb[0],
				$rgb[1],
				$rgb[2]
				);

			if ($border_color === false)
			{
				throw new RuntimeException('Failed to allocate color for the border');
			}

			// Top border
			imageline($working_image, 0, 0, $width, 0, $border_color);
			// Bottom border
			imageline($working_image, 0, $height, $width, $height, $border_color);
			// Left border
			imageline($working_image, 0, 0, 0, $height, $border_color);
			// Right border
			imageline($working_image, $width - 1, 0, $width - 1, $height, $border_color);
		}

		// Preserve alpha for PNG images
		if ($phpthumb->getFormat() === 'PNG')
		{
			$mask = $phpthumb->option_rgb('alphaMaskColor', [255, 255, 255]);
			$color_transparent = imagecolorallocatealpha(
				$working_image,
				$mask[0],
				$mask[1],
				$mask[2],
				0
				);

			if ($color_transparent === false)
			{
				throw new RuntimeException('Failed to allocate color for the alpha mask');
			}

			imagefill($working_image, 0, 0, $color_transparent);
			imagesavealpha($working_image, true);
		}

		// Update the PHPThumb instance
		$phpthumb->setOldImage($working_image);
		$phpthumb->setCurrentDimensions([
			'width'  => $width,
			'height' => $new_height,
		]);

		return $phpthumb;
	}

	/**
	 * Execute reflection for Imagick-based PHPThumb
	 *
	 * Imagick equivalent of execute_gd(). Matches the GD visual: opaque white
	 * canvas, mirrored slice composited underneath the original, then a
	 * solid-white gradient with rising alpha painted over the reflection area
	 * (so the bottom of the reflection fades to pure white).
	 */
	protected function execute_imagick(Imagick $phpthumb): PHPThumb
	{
		$current_dimensions = $phpthumb->getCurrentDimensions();

		$width              = $current_dimensions['width'];
		$height             = $current_dimensions['height'];
		$reflection_height  = max(1, intval($height * ($this->reflection / 100)));
		$new_height         = $height + $reflection_height;

		// Where in the source image the reflected portion starts (top of slice).
		$reflected_part     = intval($height * ($this->percent / 100));
		$slice_height       = max(1, $height - $reflected_part);

		$base_image = $phpthumb->getOldImage();

		// ----- Build the reflection slice -----

		$slice = clone $base_image;
		$slice->cropImage(
			$width,
			$slice_height,
			0,
			$reflected_part
			);

		// Resize the slice to match the requested reflection height.
		if ($reflection_height !== $slice_height)
		{
			$slice->thumbnailImage($width, $reflection_height, false);
		}

		// Flip the slice vertically. rotate 180 + flop is the canonical
		// Imagick equivalent of imageflip(IMG_FLIP_VERTICAL).
		$slice->rotateImage(new \ImagickPixel('rgba(0,0,0,0)'), 180);
		$slice->flopImage();

		// ----- Build the combined canvas -----
		//
		// Opaque white with alpha channel enabled — so the gradient fade reveals
		// white, matching the GD branch which uses
		// imagecolorallocatealpha(255, 255, 255, 0).

		$canvas = new \Imagick();
		$canvas->newImage(
			$width,
			$new_height,
			new \ImagickPixel('white')
			);
		$this->activate_alpha_channel($canvas);
		$canvas->setImageFormat($base_image->getImageFormat());

		// Original on top.
		$canvas->compositeImage(
			$base_image,
			\Imagick::COMPOSITE_DEFAULT,
			0,
			0
			);

		// Mirrored slice under the original.
		$canvas->compositeImage(
			$slice,
			\Imagick::COMPOSITE_DEFAULT,
			0,
			$height
			);

		// ----- White-fade gradient on top of the reflection area -----
		//
		// Single solid-white image the height of the reflection, with its
		// alpha channel scaled by ($white / 100). When composited over the
		// slice it produces the same effect as GD's per-row
		// imagefilledrectangle() loop.

		if ($this->white > 0)
		{
			$gradient = new \Imagick();
			$gradient->newImage(
				$width,
				$reflection_height,
				new \ImagickPixel('white')
				);
			$this->activate_alpha_channel($gradient);
			$gradient->evaluateImage(
				\Imagick::EVALUATE_MULTIPLY,
				$this->white / 100,
				\Imagick::CHANNEL_ALPHA
				);

			$canvas->compositeImage(
				$gradient,
				\Imagick::COMPOSITE_DEFAULT,
				0,
				$height
				);

			$gradient->clear();
			$gradient->destroy();
		}

		// Clean up the slice
		$slice->clear();
		$slice->destroy();

		// ----- Optional separator border -----
		if ($this->border)
		{
			$draw = new \ImagickDraw();
			$draw->setStrokeColor(new \ImagickPixel($this->border_color));
			$draw->setStrokeWidth(1);
			$draw->setStrokeAntialias(false);

			$draw->line(0, 0, $width - 1, 0);
			$draw->line(0, $height, $width - 1, $height);
			$draw->line(0, $new_height - 1, $width - 1, $new_height - 1);
			$draw->line(0, 0, 0, $new_height - 1);
			$draw->line($width - 1, 0, $width - 1, $new_height - 1);

			$canvas->drawImage($draw);
			$draw->clear();
			$draw->destroy();
		}

		// Update the PHPThumb instance
		$phpthumb->setOldImage($canvas);
		$phpthumb->setCurrentDimensions([
			'width'  => $width,
			'height' => $new_height,
		]);

		return $phpthumb;
	}

	/**
	 * Flips the image vertically using imageflip (efficient GD function)
	 */
	protected function image_flip_vertical(\GdImage $image): void
	{
		if (function_exists('imageflip'))
		{
			imageflip($image, IMG_FLIP_VERTICAL);
		}
		else
		{
			// Fallback for older GD versions using efficient row copying
			$x_i = imagesx($image);
			$y_i = imagesy($image);

			// Create temp image for flipping
			$tmp = imagecreatetruecolor($x_i, $y_i);

			if ($tmp !== false)
			{
				for ($y = 0; $y < $y_i; $y++)
				{
					imagecopy($tmp, $image, 0, $y, 0, $y_i - $y - 1, $x_i, 1);
				}

				// Copy back
				for ($y = 0; $y < $y_i; $y++)
				{
					imagecopy($image, $tmp, 0, $y_i - $y - 1, 0, $y, $x_i, 1);
				}
			}
		}
	}

	/**
	 * Converts a hex color to RGB array or string
	 *
	 * @param string $hex Color in hex format (#FFFFFF or FFFFFF)
	 * @param bool $as_string Return as "R G B" string instead of array
	 * @return array{0: int<0, 255>, 1: int<0, 255>, 2: int<0, 255>}|string RGB values
	 */
	protected function hex2rgb(string $hex, bool $as_string = false): array|string
	{
		// Strip leading #
		$hex = ltrim($hex, '#');

		// Handle &H prefix (VB-style)
		if (str_starts_with($hex, '&H'))
		{
			$hex = substr($hex, 2);
		}

		// Ensure we have 6 characters
		if (strlen($hex) === 3)
		{
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		$rgb = [
			max(0, min(255, (int) hexdec(substr($hex, 0, 2)))),
			max(0, min(255, (int) hexdec(substr($hex, 2, 2)))),
			max(0, min(255, (int) hexdec(substr($hex, 4, 2)))),
		];

		return $as_string ? implode(' ', $rgb) : $rgb;
	}

	/**
	 * Activates the alpha channel on an Imagick image in a version-safe way.
	 *
	 * Imagick::setImageMatte() is deprecated in ext-imagick 3.7+ and was
	 * removed from some builds; Imagick::setImageAlphaChannel() does not
	 * exist in ext-imagick 3.4.x. The modern API is preferred, with the
	 * legacy one as a fallback.
	 */
	protected function activate_alpha_channel(\Imagick $image): void
	{
		if (defined('Imagick::ALPHACHANNEL_ACTIVATE'))
		{
			$image->setImageAlphaChannel(\Imagick::ALPHACHANNEL_ACTIVATE);

			return;
		}

		$image->setImageMatte(true);
	}

}

<?php
namespace PHPThumb\Tests;

use InvalidArgumentException;
use PHPThumb\GD;
use PHPUnit\Framework\TestCase;

class GDRoundedCornersTest extends TestCase
{
	protected GD $thumb;

	protected function setUp(): void
	{
		$this->thumb = new GD(__DIR__ . '/../../resources/test.png');
	}

	/**
	 * Reads a pixel from a GD image.
	 *
	 * GD's alpha channel runs from 0 (opaque) to 127 (transparent).
	 *
	 * @return array{r: int, g: int, b: int, a: int}
	 */
	private function pixel(\GdImage $image, int $x, int $y): array
	{
		$argb = imagecolorat($image, $x, $y);

		if ($argb === false)
		{
			self::fail('imagecolorat() failed at (' . $x . ', ' . $y . ')');
		}

		return [
			'r' => ($argb >> 16) & 0xFF,
			'g' => ($argb >> 8) & 0xFF,
			'b' => $argb & 0xFF,
			'a' => ($argb >> 24) & 0x7F,
		];
	}

	public function test_rounded_corners_returns_self(): void
	{
		self::assertInstanceOf(GD::class, $this->thumb->roundedCorners(20));
	}

	public function test_rounded_corners_does_not_change_dimensions(): void
	{
		$w = $this->thumb->getCurrentDimensions()['width'];
		$h = $this->thumb->getCurrentDimensions()['height'];

		$this->thumb->roundedCorners(20);

		self::assertSame($w, $this->thumb->getCurrentDimensions()['width']);
		self::assertSame($h, $this->thumb->getCurrentDimensions()['height']);
	}

	public function test_rounded_corners_makes_all_four_corners_transparent(): void
	{
		$this->thumb->roundedCorners(24);

		$image = $this->thumb->getOldImage();
		$w = imagesx($image);
		$h = imagesy($image);

		foreach ([
			[0,		0],
			[$w - 1, 0],
			[0,		$h - 1],
			[$w - 1, $h - 1],
		] as [$x, $y])
		{
			$pixel = $this->pixel($image, $x, $y);

			self::assertSame(127, $pixel['a'], 'corner (' . $x . ',' . $y . ') must be transparent');
		}
	}

	public function test_rounded_corners_leaves_the_centre_untouched(): void
	{
		$before = $this->pixel($this->thumb->getOldImage(), 250, 187);

		$this->thumb->roundedCorners(24);

		$after = $this->pixel($this->thumb->getOldImage(), 250, 187);

		self::assertSame($before, $after);
	}

	public function test_rounded_corners_anti_aliases_the_arc(): void
	{
		$this->thumb->roundedCorners(20);

		$image = $this->thumb->getOldImage();

		// The expected values come from the analytic coverage of the arc:
		// the closer a pixel is to the edge, the more transparent it gets.
		self::assertSame(97, $this->pixel($image, 14, 0)['a']);
		self::assertSame(65, $this->pixel($image, 15, 0)['a']);
		self::assertSame(7,  $this->pixel($image, 18, 0)['a']);

		// A pixel well inside the arc keeps the full opacity.
		self::assertSame(0, $this->pixel($image, 19, 19)['a']);
	}

	public function test_rounded_corners_with_fill_paints_the_corners(): void
	{
		$this->thumb->roundedCorners(24, '#FF0000');

		$image = $this->thumb->getOldImage();
		$w = imagesx($image);
		$h = imagesy($image);

		foreach ([
			[0,		0],
			[$w - 1, 0],
			[0,		$h - 1],
			[$w - 1, $h - 1],
		] as [$x, $y])
		{
			$pixel = $this->pixel($image, $x, $y);

			self::assertSame(255, $pixel['r'], 'R at (' . $x . ',' . $y . ')');
			self::assertSame(0,   $pixel['g'], 'G at (' . $x . ',' . $y . ')');
			self::assertSame(0,   $pixel['b'], 'B at (' . $x . ',' . $y . ')');
		}
	}

	public function test_rounded_corners_with_fill_keeps_the_corners_opaque(): void
	{
		$this->thumb->roundedCorners(24, [255, 255, 255]);

		$image = $this->thumb->getOldImage();

		// GD's alpha runs from 0 (opaque) to 127 (transparent).
		self::assertSame(0, $this->pixel($image, 0, 0)['a']);
		self::assertSame(255, $this->pixel($image, 0, 0)['r']);
		self::assertSame(255, $this->pixel($image, 0, 0)['g']);
		self::assertSame(255, $this->pixel($image, 0, 0)['b']);
	}

	public function test_rounded_corners_with_fill_keeps_the_source_inside_the_arc(): void
	{
		$before = $this->pixel($this->thumb->getOldImage(), 20, 5);

		$this->thumb->roundedCorners(24, '#FFFFFF');

		$after = $this->pixel($this->thumb->getOldImage(), 20, 5);

		self::assertSame($before['r'], $after['r']);
		self::assertSame($before['g'], $after['g']);
		self::assertSame($before['b'], $after['b']);
	}

	public function test_rounded_corners_accepts_hex_short(): void
	{
		$this->thumb->roundedCorners(20, '#fff');

		$pixel = $this->pixel($this->thumb->getOldImage(), 0, 0);

		self::assertSame(255, $pixel['r']);
		self::assertSame(255, $pixel['g']);
		self::assertSame(255, $pixel['b']);
	}

	public function test_rounded_corners_accepts_hex_without_hash(): void
	{
		$this->thumb->roundedCorners(20, 'ff8800');

		$pixel = $this->pixel($this->thumb->getOldImage(), 0, 0);

		self::assertSame(0xFF, $pixel['r']);
		self::assertSame(0x88, $pixel['g']);
		self::assertSame(0x00, $pixel['b']);
	}

	public function test_rounded_corners_radius_zero_is_a_no_op(): void
	{
		$before = $this->pixel($this->thumb->getOldImage(), 0, 0);

		$this->thumb->roundedCorners(0);

		self::assertSame($before, $this->pixel($this->thumb->getOldImage(), 0, 0));
	}

	public function test_rounded_corners_clamps_an_oversized_radius(): void
	{
		// A radius larger than half of the smaller image dimension is
		// clamped rather than rejected.
		$this->thumb->roundedCorners(1000);

		$image = $this->thumb->getOldImage();

		self::assertSame(127, $this->pixel($image, 0, 0)['a']);
	}

	public function test_rounded_corners_negative_radius_throws(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->thumb->roundedCorners(-5);
	}

	public function test_rounded_corners_invalid_color_throws(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->thumb->roundedCorners(20, [255, 0]);
	}

	public function test_rounded_corners_invalid_hex_throws(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->thumb->roundedCorners(20, '#zzzzzz');
	}

	public function test_rounded_corners_is_chainable(): void
	{
		$result = $this->thumb
			->resize(200, 0)
			->roundedCorners(10)
			->sharpen(50);

		self::assertInstanceOf(GD::class, $result);
		self::assertSame(200, $this->thumb->getCurrentDimensions()['width']);
	}

	public function test_rounded_corners_saves_a_transparent_png(): void
	{
		// The alpha channel only reaches the output file when
		// imagesavealpha() is enabled, so this guards against the corners
		// silently turning opaque again on the way out.
		$path = sys_get_temp_dir() . '/phpthumb_gd_rounded_corners_' . getmypid() . '.png';

		$this->thumb->roundedCorners(24);
		$this->thumb->save($path);

		$reloaded = imagecreatefrompng($path);

		self::assertNotFalse($reloaded);

		$argb = imagecolorat($reloaded, 0, 0);

		self::assertNotFalse($argb);
		self::assertSame(127, ($argb >> 24) & 0x7F, 'the saved corner must still be transparent');

		unlink($path);
	}

	public function test_rounded_corners_promotes_palette_images_to_true_color(): void
	{
		$thumb = new GD(__DIR__ . '/../../resources/test.gif');

		$thumb->roundedCorners(20);

		$image = $thumb->getOldImage();

		self::assertTrue(imageistruecolor($image));
		self::assertSame(127, $this->pixel($image, 0, 0)['a']);
	}
}

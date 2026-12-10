<?php
namespace PHPThumb\Tests;

use InvalidArgumentException;
use PHPThumb\Imagick;
use PHPUnit\Framework\TestCase;

class ImagickRoundedCornersTest extends TestCase
{
	protected Imagick $thumb;

	protected function setUp(): void
	{
		if (!extension_loaded('imagick'))
		{
			$this->markTestSkipped('ext-imagick is not available');
		}

		$this->thumb = new Imagick(__DIR__ . '/../../resources/test.png');
	}

	/**
	 * Reads a pixel from an Imagick image.
	 *
	 * The pixels are read through exportImagePixels() rather than
	 * getImagePixelColor(), because the latter reports the alpha of a
	 * fully transparent pixel as 0.0 on some builds.
	 *
	 * @return array{r: int, g: int, b: int, a: int}
	 */
	private function pixel(\Imagick $image, int $x, int $y): array
	{
		$pixels = $image->exportImagePixels($x, $y, 1, 1, 'RGBA', \Imagick::PIXEL_CHAR);

		return [
			'r' => $pixels[0],
			'g' => $pixels[1],
			'b' => $pixels[2],
			'a' => $pixels[3],
		];
	}

	public function test_rounded_corners_returns_self(): void
	{
		self::assertInstanceOf(Imagick::class, $this->thumb->roundedCorners(20));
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
		$w = $image->getImageWidth();
		$h = $image->getImageHeight();

		foreach ([
			[0,		0],
			[$w - 1, 0],
			[0,		$h - 1],
			[$w - 1, $h - 1],
		] as [$x, $y])
		{
			$pixel = $this->pixel($image, $x, $y);

			self::assertSame(0, $pixel['a'], 'corner (' . $x . ',' . $y . ') must be transparent');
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
		self::assertSame(61,  $this->pixel($image, 14, 0)['a']);
		self::assertSame(124, $this->pixel($image, 15, 0)['a']);
		self::assertSame(240, $this->pixel($image, 18, 0)['a']);

		// A pixel well inside the arc keeps the full opacity.
		self::assertSame(255, $this->pixel($image, 19, 19)['a']);
	}

	public function test_rounded_corners_with_fill_paints_the_corners(): void
	{
		$this->thumb->roundedCorners(24, '#FF0000');

		$image = $this->thumb->getOldImage();
		$w = $image->getImageWidth();
		$h = $image->getImageHeight();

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

		self::assertSame(255, $this->pixel($image, 0, 0)['a']);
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

		self::assertSame(0, $this->pixel($image, 0, 0)['a']);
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

		self::assertInstanceOf(Imagick::class, $result);
		self::assertSame(200, $this->thumb->getCurrentDimensions()['width']);
	}

	public function test_rounded_corners_saves_a_transparent_png(): void
	{
		$path = sys_get_temp_dir() . '/phpthumb_imagick_rounded_corners_' . getmypid() . '.png';

		$this->thumb->roundedCorners(24);
		$this->thumb->save($path);

		$reloaded = new \Imagick($path);

		self::assertSame(0, $this->pixel($reloaded, 0, 0)['a'], 'the saved corner must still be transparent');

		$reloaded->clear();
		$reloaded->destroy();

		unlink($path);
	}

	public function test_rounded_corners_adds_an_alpha_channel_when_needed(): void
	{
		$thumb = new Imagick(__DIR__ . '/../../resources/test.jpg');

		self::assertFalse($thumb->getOldImage()->getImageAlphaChannel());

		$thumb->roundedCorners(20);

		self::assertTrue($thumb->getOldImage()->getImageAlphaChannel());
		self::assertSame(0, $this->pixel($thumb->getOldImage(), 0, 0)['a']);
	}
}

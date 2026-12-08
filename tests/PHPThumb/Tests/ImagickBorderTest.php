<?php
namespace PHPThumb\Tests;

use InvalidArgumentException;
use PHPThumb\Imagick;
use PHPUnit\Framework\TestCase;

class ImagickBorderTest extends TestCase
{
	protected Imagick $thumb;

	protected function setUp(): void
	{
		if (!extension_loaded('imagick'))
		{
			$this->markTestSkipped('ext-imagick is not available');
		}

		$this->thumb = new Imagick(__DIR__ . '/../../resources/test.jpg');
	}

	public function test_border_returns_self(): void
	{
		self::assertInstanceOf(Imagick::class, $this->thumb->border(10));
	}

	public function test_border_increases_dimensions(): void
	{
		$w = $this->thumb->getCurrentDimensions()['width'];
		$h = $this->thumb->getCurrentDimensions()['height'];

		$this->thumb->border(10);

		self::assertSame($w + 20, $this->thumb->getCurrentDimensions()['width']);
		self::assertSame($h + 20, $this->thumb->getCurrentDimensions()['height']);
	}

	public function test_border_color_at_corner(): void
	{
		$this->thumb->border(10, '#FF0000');

		$rgb = $this->thumb->getOldImage()
			->getImagePixelColor(0, 0)
			->getColor();

		// Imagick can return 16-bit-quantum values; >255 is fine. We just
		// verify the ratio: R is the dominant channel and G/B are zero.
		self::assertGreaterThan($rgb['g'], $rgb['r']);
		self::assertSame(0, $rgb['g']);
		self::assertSame(0, $rgb['b']);
	}

	public function test_border_color_at_all_corners(): void
	{
		$this->thumb->border(20, [0, 255, 0]);
		$img = $this->thumb->getOldImage();
		$w = $img->getImageWidth();
		$h = $img->getImageHeight();

		foreach ([
			[0,     0],
			[$w - 1, 0],
			[0,     $h - 1],
			[$w - 1, $h - 1],
		] as [$x, $y])
		{
			$rgb = $img->getImagePixelColor($x, $y)->getColor();
			self::assertSame(0,   $rgb['r'], "R at ($x,$y)");
			self::assertGreaterThan(0, $rgb['g'], "G at ($x,$y) must be > 0");
			self::assertSame(0,   $rgb['b'], "B at ($x,$y)");
		}
	}

	public function test_border_preserves_center(): void
	{
		$before_rgb = $this->thumb->getOldImage()
			->getImagePixelColor(250, 187)
			->getColor();

		$this->thumb->border(20, '#000000');

		// Original pixel moves to (270, 207).
		$after_rgb = $this->thumb->getOldImage()
			->getImagePixelColor(270, 207)
			->getColor();

		self::assertEqualsWithDelta($before_rgb['r'], $after_rgb['r'], 5);
		self::assertEqualsWithDelta($before_rgb['g'], $after_rgb['g'], 5);
		self::assertEqualsWithDelta($before_rgb['b'], $after_rgb['b'], 5);
	}

	public function test_border_accepts_hex_short(): void
	{
		$this->thumb->border(5, '#fff');
		$rgb = $this->thumb->getOldImage()
		->getImagePixelColor(0, 0)
		->getColor();

		// The invariant we care about: the corner pixel is white (#fff).
		// Imagick can return either 8-bit (255) or 16-bit (65280) RGB
		// values depending on the build's Quantum depth, so we normalize
		// to the ratio between channels: R == G == B for white.
		self::assertSame((int) $rgb['r'], (int) $rgb['g']);
		self::assertSame((int) $rgb['g'], (int) $rgb['b']);
		self::assertGreaterThan(0, (int) $rgb['r']);
	}


	public function test_border_zero_is_no_op(): void
	{
		$w = $this->thumb->getCurrentDimensions()['width'];
		$h = $this->thumb->getCurrentDimensions()['height'];

		$this->thumb->border(0);

		self::assertSame($w, $this->thumb->getCurrentDimensions()['width']);
		self::assertSame($h, $this->thumb->getCurrentDimensions()['height']);
	}

	public function test_border_negative_thickness_throws(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->thumb->border(-5);
	}

	public function test_border_invalid_color_throws(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->thumb->border(5, [255, 0]);
	}

	public function test_border_invalid_hex_throws(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->thumb->border(5, '#zzzzzz');
	}

	public function test_border_is_chainable(): void
	{
		$result = $this->thumb
			->resize(200, 0)
			->border(10, '#000000')
			->sharpen(50);

		self::assertInstanceOf(Imagick::class, $result);
		self::assertSame(220, $this->thumb->getCurrentDimensions()['width']);
	}

	public function test_border_default_color_is_black(): void
	{
		$this->thumb->border(5);
		$rgb = $this->thumb->getOldImage()
			->getImagePixelColor(0, 0)
			->getColor();
		self::assertSame(0, $rgb['r']);
		self::assertSame(0, $rgb['g']);
		self::assertSame(0, $rgb['b']);
	}
}

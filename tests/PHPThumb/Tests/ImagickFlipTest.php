<?php
namespace PHPThumb\Tests;

use InvalidArgumentException;
use PHPThumb\Imagick;
use PHPUnit\Framework\TestCase;

class ImagickFlipTest extends TestCase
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

	public function test_flip_horizontal_returns_self(): void
	{
		self::assertInstanceOf(Imagick::class, $this->thumb->flip('horizontal'));
	}

	public function test_flip_horizontal_changes_pixels(): void
	{
		$h = $this->thumb->getCurrentDimensions()['height'];
		$mid_y = (int) ($h / 2);

		$before = $this->thumb->getOldImage()
		->getImagePixelColor(5, $mid_y)
		->getColor();

		$this->thumb->flip('horizontal');

		$w = $this->thumb->getCurrentDimensions()['width'];
		$after = $this->thumb->getOldImage()
		->getImagePixelColor($w - 6, $mid_y)
		->getColor();


		self::assertEqualsWithDelta((int) $before['r'], (int) $after['r'], 5);
		self::assertEqualsWithDelta((int) $before['g'], (int) $after['g'], 5);
		self::assertEqualsWithDelta((int) $before['b'], (int) $after['b'], 5);
	}

	public function test_flip_vertical_swaps_rows(): void
	{
		$before = $this->thumb->getOldImage()
			->getImagePixelColor(50, 5)
			->getColor();

		$this->thumb->flip('vertical');

		$h = $this->thumb->getCurrentDimensions()['height'];
		$after = $this->thumb->getOldImage()
			->getImagePixelColor(50, $h - 5)
			->getColor();

		self::assertEqualsWithDelta((int) $before['r'], (int) $after['r'], 5);
		self::assertEqualsWithDelta((int) $before['g'], (int) $after['g'], 5);
		self::assertEqualsWithDelta((int) $before['b'], (int) $after['b'], 5);
	}

	public function test_flip_both_equivalent_to_rotate180(): void
	{
		$a = new Imagick(__DIR__ . '/../../resources/test.jpg');
		$b = new Imagick(__DIR__ . '/../../resources/test.jpg');

		$a->flip('both');
		$b->rotateImageNDegrees(180);

		self::assertSame($a->getCurrentDimensions()['width'],  $b->getCurrentDimensions()['width']);
		self::assertSame($a->getCurrentDimensions()['height'], $b->getCurrentDimensions()['height']);

		$a_img = $a->getOldImage();
		$b_img = $b->getOldImage();
		$a_px = $a_img->getImagePixelColor(100, 100)->getColor();
		$b_px = $b_img->getImagePixelColor(100, 100)->getColor();

		self::assertEqualsWithDelta((int) $a_px['r'], (int) $b_px['r'], 5);
		self::assertEqualsWithDelta((int) $a_px['g'], (int) $b_px['g'], 5);
		self::assertEqualsWithDelta((int) $a_px['b'], (int) $b_px['b'], 5);
	}

	public function test_flip_preserves_dimensions(): void
	{
		$w = $this->thumb->getCurrentDimensions()['width'];
		$h = $this->thumb->getCurrentDimensions()['height'];

		$this->thumb->flip('horizontal');

		self::assertSame($w, $this->thumb->getCurrentDimensions()['width']);
		self::assertSame($h, $this->thumb->getCurrentDimensions()['height']);
	}

	public function test_flip_accepts_aliases(): void
	{
		self::assertInstanceOf(Imagick::class, $this->thumb->flip('h'));
		self::assertInstanceOf(Imagick::class, $this->thumb->flip('v'));
		self::assertInstanceOf(Imagick::class, $this->thumb->flip('hv'));
		self::assertInstanceOf(Imagick::class, $this->thumb->flip('lr'));
		self::assertInstanceOf(Imagick::class, $this->thumb->flip('tb'));
	}

	public function test_flip_invalid_direction_throws(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->thumb->flip('diagonal');
	}

	public function test_flip_default_is_horizontal(): void
	{
		$a = new Imagick(__DIR__ . '/../../resources/test.jpg');
		$b = new Imagick(__DIR__ . '/../../resources/test.jpg');

		$a->flip();
		$b->flip('horizontal');

		$a_px = $a->getOldImage()->getImagePixelColor(10, 10)->getColor();
		$b_px = $b->getOldImage()->getImagePixelColor(10, 10)->getColor();

		self::assertEqualsWithDelta((int) $a_px['r'], (int) $b_px['r'], 5);
		self::assertEqualsWithDelta((int) $a_px['g'], (int) $b_px['g'], 5);
		self::assertEqualsWithDelta((int) $a_px['b'], (int) $b_px['b'], 5);
	}
}

<?php
namespace PHPThumb\Tests;

use InvalidArgumentException;
use PHPThumb\GD;
use PHPUnit\Framework\TestCase;

class GDFlipTest extends TestCase
{
	protected GD $thumb;

	protected function setUp(): void
	{
		$this->thumb = new GD(__DIR__ . '/../../resources/test.jpg');
	}

	public function test_flip_horizontal_returns_self(): void
	{
		$result = $this->thumb->flip('horizontal');
		self::assertInstanceOf(GD::class, $result);
	}

	public function test_flip_horizontal_changes_pixels(): void
	{
		$before = $this->thumb->getOldImage();
		$w = imagesx($before);

		$mid_y = (int) (imagesy($before) / 2);

		$rgb_left  = imagecolorat($before, 5, $mid_y);
		$rgb_right = imagecolorat($before, $w - 6, $mid_y);

		$this->thumb->flip('horizontal');

		$after = $this->thumb->getOldImage();
		$rgb_left_after  = imagecolorat($after, 5, $mid_y);
		$rgb_right_after = imagecolorat($after, $w - 6, $mid_y);

		self::assertSame($rgb_left,  $rgb_right_after);
		self::assertSame($rgb_right, $rgb_left_after);
	}

	public function test_flip_vertical_swaps_rows(): void
	{
		$before = $this->thumb->getOldImage();
		$h = imagesy($before);
		$mid_x = (int) (imagesx($before) / 2);

		// Sample symmetric pairs around the horizontal centerline: row 5 vs row (h-6).
		$rgb_top    = imagecolorat($before, $mid_x, 5);
		$rgb_bottom = imagecolorat($before, $mid_x, $h - 6);

		$this->thumb->flip('vertical');

		$after = $this->thumb->getOldImage();
		$rgb_top_after    = imagecolorat($after, $mid_x, 5);
		$rgb_bottom_after = imagecolorat($after, $mid_x, $h - 6);

		// After a vertical flip, the rows should have swapped.
		self::assertSame($rgb_top,    $rgb_bottom_after);
		self::assertSame($rgb_bottom, $rgb_top_after);
	}

	public function test_flip_both_equivalent_to_rotate180(): void
	{
		$a = new GD(__DIR__ . '/../../resources/test.jpg');
		$b = new GD(__DIR__ . '/../../resources/test.jpg');

		$a->flip('both');
		$b->rotateImageNDegrees(180);

		self::assertSame($a->getCurrentDimensions()['width'],  $b->getCurrentDimensions()['width']);
		self::assertSame($a->getCurrentDimensions()['height'], $b->getCurrentDimensions()['height']);

		$a_img = $a->getOldImage();
		$b_img = $b->getOldImage();
		self::assertSame(
			imagecolorat($a_img, 100, 100),
			imagecolorat($b_img, 100, 100)
			);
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
		self::assertInstanceOf(GD::class, $this->thumb->flip('h'));
		self::assertInstanceOf(GD::class, $this->thumb->flip('v'));
		self::assertInstanceOf(GD::class, $this->thumb->flip('hv'));
		self::assertInstanceOf(GD::class, $this->thumb->flip('lr'));
		self::assertInstanceOf(GD::class, $this->thumb->flip('tb'));
	}

	public function test_flip_invalid_direction_throws(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->thumb->flip('diagonal');
	}

	public function test_flip_default_is_horizontal(): void
	{
		$a = new GD(__DIR__ . '/../../resources/test.jpg');
		$b = new GD(__DIR__ . '/../../resources/test.jpg');

		$a->flip();
		$b->flip('horizontal');

		self::assertSame(
			imagecolorat($a->getOldImage(), 10, 10),
			imagecolorat($b->getOldImage(), 10, 10)
			);
	}
}

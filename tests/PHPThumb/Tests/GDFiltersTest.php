<?php
namespace PHPThumb\Tests;

use InvalidArgumentException;
use PHPThumb\GD;
use PHPUnit\Framework\TestCase;

class GDFiltersTest extends TestCase
{
	protected GD $thumb;

	protected function setUp(): void
	{
		$this->thumb = new GD(__DIR__ . '/../../resources/test.jpg');
	}

	// ---------------- grayscale() ----------------

	public function test_grayscale_returns_self(): void
	{
		self::assertInstanceOf(GD::class, $this->thumb->grayscale());
	}

	public function test_grayscale_changes_pixels(): void
	{
		$before = imagecolorat($this->thumb->getOldImage(), 250, 187);
		$before_r = ($before >> 16) & 0xFF;
		$before_g = ($before >> 8)  & 0xFF;
		$before_b = $before & 0xFF;
		self::assertNotSame($before_r, $before_g, 'fixture should have unequal channels for this test');

		$this->thumb->grayscale();

		$after = imagecolorat($this->thumb->getOldImage(), 250, 187);
		$after_r = ($after >> 16) & 0xFF;
		$after_g = ($after >> 8)  & 0xFF;
		$after_b = $after & 0xFF;

		self::assertEqualsWithDelta($after_r, $after_g, 2);
		self::assertEqualsWithDelta($after_g, $after_b, 2);
	}

	public function test_grayscale_preserves_dimensions(): void
	{
		$w = $this->thumb->getCurrentDimensions()['width'];
		$h = $this->thumb->getCurrentDimensions()['height'];

		$this->thumb->grayscale();

		self::assertSame($w, $this->thumb->getCurrentDimensions()['width']);
		self::assertSame($h, $this->thumb->getCurrentDimensions()['height']);
	}

	// ---------------- brightness() ----------------

	public function test_brightness_positive_brightens(): void
	{
		$before = imagecolorat($this->thumb->getOldImage(), 100, 100);
		$before_sum = ($before >> 16 & 0xFF) + ($before >> 8 & 0xFF) + ($before & 0xFF);

		$this->thumb->brightness(50);

		$after = imagecolorat($this->thumb->getOldImage(), 100, 100);
		$after_sum = ($after >> 16 & 0xFF) + ($after >> 8 & 0xFF) + ($after & 0xFF);

		self::assertGreaterThan($before_sum, $after_sum);
	}

	public function test_brightness_negative_darkens(): void
	{
		$before = imagecolorat($this->thumb->getOldImage(), 100, 100);
		$before_sum = ($before >> 16 & 0xFF) + ($before >> 8 & 0xFF) + ($before & 0xFF);

		$this->thumb->brightness(-50);

		$after = imagecolorat($this->thumb->getOldImage(), 100, 100);
		$after_sum = ($after >> 16 & 0xFF) + ($after >> 8 & 0xFF) + ($after & 0xFF);

		self::assertLessThan($before_sum, $after_sum);
	}

	public function test_brightness_preserves_dimensions(): void
	{
		$w = $this->thumb->getCurrentDimensions()['width'];
		$h = $this->thumb->getCurrentDimensions()['height'];

		$this->thumb->brightness(50);

		self::assertSame($w, $this->thumb->getCurrentDimensions()['width']);
		self::assertSame($h, $this->thumb->getCurrentDimensions()['height']);
	}

	// ---------------- contrast() ----------------

	public function test_contrast_changes_pixels(): void
	{
		// IMG_FILTER_CONTRAST's exact formula varies between GD versions
		// (it can pull pixels toward or away from mid-gray depending on
		// libgd internals), so we don't pin the direction of change.
		// What we *can* guarantee portably:
		//   1. contrast(N != 0) modifies some pixels.
		//   2. contrast(0) is a no-op.
		//   3. dimensions are preserved.

		$w = 100;
		$h = 100;
		$im = imagecreatetruecolor($w, $h);
		$mid   = imagecolorallocate($im, 128, 128, 128);
		$dark  = imagecolorallocate($im, 80,  80,  80);
		$light = imagecolorallocate($im, 180, 180, 180);

		if ($mid === false || $dark === false || $light === false)
		{
			self::fail('imagecolorallocate() failed');
		}

		imagefilledrectangle($im, 0, 0, $w - 1, $h - 1, $mid);
		imagefilledrectangle($im, 10, 10, 40, 40, $dark);
		imagefilledrectangle($im, 60, 60, 90, 90, $light);

		$thumb = new GD(__DIR__ . '/../../resources/test.jpg');
		$thumb->setOldImage($im);
		$thumb->setCurrentDimensions(['width' => $w, 'height' => $h]);

		// Sample well inside each patch so the kernel has room to operate.
		$dark_before  = imagecolorat($thumb->getOldImage(), 25, 25);
		$light_before = imagecolorat($thumb->getOldImage(), 75, 75);

		$thumb->contrast(30);

		$dark_after  = imagecolorat($thumb->getOldImage(), 25, 25);
		$light_after = imagecolorat($thumb->getOldImage(), 75, 75);

		self::assertNotSame(
			$dark_before, $dark_after,
			'contrast(30) must modify pixels in the dark patch'
			);
		self::assertNotSame(
			$light_before, $light_after,
			'contrast(30) must modify pixels in the light patch'
			);
	}

	public function test_contrast_zero_is_no_op(): void
	{
		// contrast(0) is documented as a no-op. Pin this so a future
		// "optimization" can't accidentally make it produce a different image.
		$thumb = new GD(__DIR__ . '/../../resources/test.jpg');
		$before = imagecolorat($thumb->getOldImage(), 100, 100);

		$thumb->contrast(0);

		$after = imagecolorat($thumb->getOldImage(), 100, 100);
		self::assertSame($before, $after);
	}



	public function test_contrast_preserves_dimensions(): void
	{
		$w = $this->thumb->getCurrentDimensions()['width'];
		$h = $this->thumb->getCurrentDimensions()['height'];

		$this->thumb->contrast(20);

		self::assertSame($w, $this->thumb->getCurrentDimensions()['width']);
		self::assertSame($h, $this->thumb->getCurrentDimensions()['height']);
	}

	// ---------------- blur() ----------------

	public function test_blur_changes_pixels(): void
	{
		$before = imagecolorat($this->thumb->getOldImage(), 250, 187);
		$this->thumb->blur(5);
		$after = imagecolorat($this->thumb->getOldImage(), 250, 187);
		self::assertNotSame($before, $after);
	}

	public function test_blur_preserves_dimensions(): void
	{
		$w = $this->thumb->getCurrentDimensions()['width'];
		$h = $this->thumb->getCurrentDimensions()['height'];

		$this->thumb->blur(5);

		self::assertSame($w, $this->thumb->getCurrentDimensions()['width']);
		self::assertSame($h, $this->thumb->getCurrentDimensions()['height']);
	}

	// ---------------- pixelate() ----------------

	public function test_pixelate_changes_pixels(): void
	{
		$before = imagecolorat($this->thumb->getOldImage(), 250, 187);
		$this->thumb->pixelate(20);
		$after = imagecolorat($this->thumb->getOldImage(), 250, 187);
		self::assertNotSame($before, $after);
	}

	public function test_pixelate_one_is_no_op(): void
	{
		$before = imagecolorat($this->thumb->getOldImage(), 250, 187);
		$this->thumb->pixelate(1);
		$after = imagecolorat($this->thumb->getOldImage(), 250, 187);
		self::assertSame($before, $after);
	}

	public function test_pixelate_zero_throws(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->thumb->pixelate(0);
	}

	public function test_pixelate_negative_throws(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->thumb->pixelate(-5);
	}

	public function test_pixelate_preserves_dimensions(): void
	{
		$w = $this->thumb->getCurrentDimensions()['width'];
		$h = $this->thumb->getCurrentDimensions()['height'];

		$this->thumb->pixelate(20);

		self::assertSame($w, $this->thumb->getCurrentDimensions()['width']);
		self::assertSame($h, $this->thumb->getCurrentDimensions()['height']);
	}

	// ---------------- edgeDetect() ----------------

	public function test_edge_detect_returns_self(): void
	{
		self::assertInstanceOf(GD::class, $this->thumb->edgeDetect());
	}

	public function test_edge_detect_changes_pixels(): void
	{
		$before = imagecolorat($this->thumb->getOldImage(), 250, 187);
		$this->thumb->edgeDetect();
		$after = imagecolorat($this->thumb->getOldImage(), 250, 187);
		self::assertNotSame($before, $after);
	}

	public function test_edge_detect_preserves_dimensions(): void
	{
		$w = $this->thumb->getCurrentDimensions()['width'];
		$h = $this->thumb->getCurrentDimensions()['height'];

		$this->thumb->edgeDetect();

		self::assertSame($w, $this->thumb->getCurrentDimensions()['width']);
		self::assertSame($h, $this->thumb->getCurrentDimensions()['height']);
	}

	// ---------------- emboss() ----------------

	public function test_emboss_returns_self(): void
	{
		self::assertInstanceOf(GD::class, $this->thumb->emboss());
	}

	public function test_emboss_changes_pixels(): void
	{
		$before = imagecolorat($this->thumb->getOldImage(), 250, 187);
		$this->thumb->emboss();
		$after = imagecolorat($this->thumb->getOldImage(), 250, 187);
		self::assertNotSame($before, $after);
	}

	public function test_emboss_preserves_dimensions(): void
	{
		$w = $this->thumb->getCurrentDimensions()['width'];
		$h = $this->thumb->getCurrentDimensions()['height'];

		$this->thumb->emboss();

		self::assertSame($w, $this->thumb->getCurrentDimensions()['width']);
		self::assertSame($h, $this->thumb->getCurrentDimensions()['height']);
	}

	// ---------------- smooth() ----------------

	public function test_smooth_changes_pixels(): void
	{
		$before = imagecolorat($this->thumb->getOldImage(), 250, 187);
		$this->thumb->smooth(5);
		$after = imagecolorat($this->thumb->getOldImage(), 250, 187);
		self::assertNotSame($before, $after);
	}

	public function test_smooth_preserves_dimensions(): void
	{
		$w = $this->thumb->getCurrentDimensions()['width'];
		$h = $this->thumb->getCurrentDimensions()['height'];

		$this->thumb->smooth(3);

		self::assertSame($w, $this->thumb->getCurrentDimensions()['width']);
		self::assertSame($h, $this->thumb->getCurrentDimensions()['height']);
	}

	// ---------------- imageFilter() ----------------

	public function test_image_filter_negate_inverts_every_channel(): void
	{
		$before = imagecolorat($this->thumb->getOldImage(), 250, 187);

		$this->thumb->imageFilter(IMG_FILTER_NEGATE);

		$after = imagecolorat($this->thumb->getOldImage(), 250, 187);

		self::assertSame(255 - (($before >> 16) & 0xFF), ($after >> 16) & 0xFF);
		self::assertSame(255 - (($before >> 8) & 0xFF),  ($after >> 8) & 0xFF);
		self::assertSame(255 - ($before & 0xFF),        $after & 0xFF);
	}

	// ---------------- chaining ----------------

	public function test_filters_chainable(): void
	{
		$result = $this->thumb
		->resize(200, 0)
		->grayscale()
		->blur(2)
		->sharpen(40)
		->pixelate(15);

		self::assertInstanceOf(GD::class, $result);
		self::assertSame(200, $this->thumb->getCurrentDimensions()['width']);
	}

}

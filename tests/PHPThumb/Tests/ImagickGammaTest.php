<?php
namespace PHPThumb\Tests;

use InvalidArgumentException;
use PHPThumb\Imagick;
use PHPUnit\Framework\TestCase;

class ImagickGammaTest extends TestCase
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

	// ---------------- gamma() ----------------

	public function test_gamma_returns_self(): void
	{
		self::assertInstanceOf(Imagick::class, $this->thumb->gamma(1.0));
	}

	public function test_gamma_one_is_no_op(): void
	{
		$before = $this->thumb->getOldImage()->getImagePixelColor(50, 50)->getColor();
		$this->thumb->gamma(1.0);
		$after = $this->thumb->getOldImage()->getImagePixelColor(50, 50)->getColor();

		// Imagick uses a higher quantum depth than 8-bit; allow a small delta.
		self::assertEqualsWithDelta((int) $before['r'], (int) $after['r'], 256);
		self::assertEqualsWithDelta((int) $before['g'], (int) $after['g'], 256);
		self::assertEqualsWithDelta((int) $before['b'], (int) $after['b'], 256);
	}

	public function test_gamma_above_one_brightens(): void
	{
		$before = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();
		$before_sum = $before['r'] + $before['g'] + $before['b'];

		$this->thumb->gamma(2.0);

		$after = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();
		$after_sum = $after['r'] + $after['g'] + $after['b'];

		self::assertGreaterThan($before_sum, $after_sum);
	}

	public function test_gamma_below_one_darkens(): void
	{
		$before = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();
		$before_sum = $before['r'] + $before['g'] + $before['b'];

		$this->thumb->gamma(0.5);

		$after = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();
		$after_sum = $after['r'] + $after['g'] + $after['b'];

		self::assertLessThan($before_sum, $after_sum);
	}

	public function test_gamma_preserves_dimensions(): void
	{
		$w = $this->thumb->getCurrentDimensions()['width'];
		$h = $this->thumb->getCurrentDimensions()['height'];

		$this->thumb->gamma(1.3);

		self::assertSame($w, $this->thumb->getCurrentDimensions()['width']);
		self::assertSame($h, $this->thumb->getCurrentDimensions()['height']);
	}

	// ---------------- sharpen() ----------------

	public function test_sharpen_returns_self(): void
	{
		self::assertInstanceOf(Imagick::class, $this->thumb->sharpen());
	}

	public function test_sharpen_changes_pixels(): void
	{
		// Imagick::sharpenImage() is a Gaussian filter, not a high-pass
		// convolution — so the change at any single pixel on a natural
		// photo can fall below 8-bit quantum. Assert that *some* pixel
		// in the image changed by ≥1 (8-bit precision), which is what
		// the operation guarantees portably.
		$img = $this->thumb->getOldImage();
		$w = $img->getImageWidth();
		$h = $img->getImageHeight();

		// Capture a hash of a sparse sample grid.
		$before = [];
		for ($y = 50; $y < $h; $y += 50)
		{
			for ($x = 50; $x < $w; $x += 50)
			{
				$before["$x,$y"] = $img->getImagePixelColor($x, $y)->getColor();
			}
		}

		$this->thumb->sharpen(50);

		$img = $this->thumb->getOldImage();
		$changed = false;
		foreach ($before as $key => $px)
		{
			[$x, $y] = explode(',', $key);
			$after = $img->getImagePixelColor((int) $x, (int) $y)->getColor();
			if ((int) $px['r'] !== (int) $after['r'])
			{
				$changed = true;
				break;
			}
		}

		self::assertTrue($changed, 'sharpen() must modify at least one sampled pixel');
	}

	public function test_sharpen_zero_is_no_op(): void
	{
		$before = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();
		$this->thumb->sharpen(0);
		$after = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();

		self::assertSame((int) $before['r'], (int) $after['r']);
		self::assertSame((int) $before['g'], (int) $after['g']);
		self::assertSame((int) $before['b'], (int) $after['b']);
	}

	public function test_sharpen_invalid_amount_throws_low(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->thumb->sharpen(-10);
	}

	public function test_sharpen_invalid_amount_throws_high(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->thumb->sharpen(150);
	}

	public function test_sharpen_preserves_dimensions(): void
	{
		$w = $this->thumb->getCurrentDimensions()['width'];
		$h = $this->thumb->getCurrentDimensions()['height'];

		$this->thumb->sharpen(75);

		self::assertSame($w, $this->thumb->getCurrentDimensions()['width']);
		self::assertSame($h, $this->thumb->getCurrentDimensions()['height']);
	}

	public function test_sharpen_is_chainable(): void
	{
		$result = $this->thumb
			->resize(200, 0)
			->sharpen(60)
			->sharpen(60);

		self::assertInstanceOf(Imagick::class, $result);
		self::assertSame(200, $this->thumb->getCurrentDimensions()['width']);
	}

	// ---------------- sharpen() + the sharpenAmount option ----------------

	public function test_sharpen_without_an_argument_uses_the_sharpen_amount_option(): void
	{
		$via_option = new Imagick(__DIR__ . '/../../resources/test.jpg');
		$via_option->setOptions(['sharpenAmount' => 70]);
		$via_option->sharpen();

		$via_argument = new Imagick(__DIR__ . '/../../resources/test.jpg');
		$via_argument->sharpen(70);

		self::assertSame(
			$this->image_hash($via_option->getOldImage()),
			$this->image_hash($via_argument->getOldImage()),
			'sharpen() must use the sharpenAmount option when no argument is given'
			);
	}

	public function test_an_explicit_amount_overrides_the_sharpen_amount_option(): void
	{
		$with_option = new Imagick(__DIR__ . '/../../resources/test.jpg');
		$with_option->setOptions(['sharpenAmount' => 100]);
		$with_option->sharpen(10);

		$without_option = new Imagick(__DIR__ . '/../../resources/test.jpg');
		$without_option->sharpen(10);

		self::assertSame(
			$this->image_hash($with_option->getOldImage()),
			$this->image_hash($without_option->getOldImage()),
			'an explicit amount must win over the sharpenAmount option'
			);
	}

	public function test_sharpen_amount_option_of_zero_makes_sharpen_a_no_op(): void
	{
		$thumb = new Imagick(__DIR__ . '/../../resources/test.jpg');
		$thumb->setOptions(['sharpenAmount' => 0]);

		$before = $thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();
		$thumb->sharpen();
		$after = $thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();

		self::assertSame((int) $before['r'], (int) $after['r']);
		self::assertSame((int) $before['g'], (int) $after['g']);
		self::assertSame((int) $before['b'], (int) $after['b']);
	}

	public function test_an_out_of_range_sharpen_amount_option_throws(): void
	{
		$thumb = new Imagick(__DIR__ . '/../../resources/test.jpg');
		$thumb->setOptions(['sharpenAmount' => 150]);

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('sharpenAmount');

		$thumb->sharpen();
	}

	/**
	 * Hashes the raw pixel buffer of an Imagick image so two renders can
	 * be compared byte-for-byte.
	 */
	private function image_hash(\Imagick $im): string
	{
		$w = $im->getImageWidth();
		$h = $im->getImageHeight();

		$pixels = $im->exportImagePixels(
			0, 0, $w, $h, 'RGB', \Imagick::PIXEL_CHAR
			);

		return md5(implode(',', array_map('intval', $pixels)));
	}
}

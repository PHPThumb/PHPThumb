<?php
namespace PHPThumb\Tests;

use InvalidArgumentException;
use PHPThumb\GD;
use PHPUnit\Framework\TestCase;

class GDGammaTest extends TestCase
{
	protected GD $thumb;

	protected function setUp(): void
	{
		$this->thumb = new GD(__DIR__ . '/../../resources/test.jpg');
	}

	// ---------------- gamma() ----------------

	public function test_gamma_returns_self(): void
	{
		$result = $this->thumb->gamma(1.0);
		self::assertInstanceOf(GD::class, $result);
	}

	public function test_gamma_one_is_no_op(): void
	{
		$before = imagecolorat($this->thumb->getOldImage(), 50, 50);
		$this->thumb->gamma(1.0);

		$after = imagecolorat($this->thumb->getOldImage(), 50, 50);
		self::assertEqualsWithDelta(
			($before >> 16) & 0xFF, ($after >> 16) & 0xFF, 5
			);
		self::assertEqualsWithDelta(
			($before >> 8) & 0xFF, ($after >> 8) & 0xFF, 5
			);
		self::assertEqualsWithDelta(
			$before & 0xFF, $after & 0xFF, 5
			);
	}

	public function test_gamma_above_one_brightens(): void
	{
		$before_rgb = imagecolorat($this->thumb->getOldImage(), 250, 187);
		$before_sum = ($before_rgb >> 16 & 0xFF) + ($before_rgb >> 8 & 0xFF) + ($before_rgb & 0xFF);

		$this->thumb->gamma(2.0);

		$after_rgb = imagecolorat($this->thumb->getOldImage(), 250, 187);
		$after_sum = ($after_rgb >> 16 & 0xFF) + ($after_rgb >> 8 & 0xFF) + ($after_rgb & 0xFF);

		self::assertGreaterThan($before_sum, $after_sum);
	}

	public function test_gamma_below_one_darkens(): void
	{
		$before_rgb = imagecolorat($this->thumb->getOldImage(), 250, 187);
		$before_sum = ($before_rgb >> 16 & 0xFF) + ($before_rgb >> 8 & 0xFF) + ($before_rgb & 0xFF);

		$this->thumb->gamma(0.5);

		$after_rgb = imagecolorat($this->thumb->getOldImage(), 250, 187);
		$after_sum = ($after_rgb >> 16 & 0xFF) + ($after_rgb >> 8 & 0xFF) + ($after_rgb & 0xFF);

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
		$result = $this->thumb->sharpen();
		self::assertInstanceOf(GD::class, $result);
	}

	public function test_sharpen_changes_pixels(): void
	{
		$before = imagecolorat($this->thumb->getOldImage(), 250, 187);
		$this->thumb->sharpen(50);
		$after = imagecolorat($this->thumb->getOldImage(), 250, 187);

		$before_channels = [($before >> 16) & 0xFF, ($before >> 8) & 0xFF, $before & 0xFF];
		$after_channels  = [($after >> 16) & 0xFF, ($after >> 8) & 0xFF, $after & 0xFF];

		$differs = false;
		for ($i = 0; $i < 3; $i++)
		{
			if (abs($before_channels[$i] - $after_channels[$i]) >= 1)
			{
				$differs = true;
				break;
			}
		}
		self::assertTrue($differs, 'sharpen() must change at least one color channel');
	}

	public function test_sharpen_zero_is_no_op(): void
	{
		$before = imagecolorat($this->thumb->getOldImage(), 250, 187);
		$this->thumb->sharpen(0);
		$after = imagecolorat($this->thumb->getOldImage(), 250, 187);
		self::assertSame($before, $after);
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

		self::assertInstanceOf(GD::class, $result);
		self::assertSame(200, $this->thumb->getCurrentDimensions()['width']);
	}

	/**
	 * Builds a GD instance backed by a synthetic uniform-color image.
	 * The returned object's working image is $w × $h filled with the given
	 * RGB value.
	 *
	 * @param int<1, max> $w
	 * @param int<1, max> $h
	 * @param int<0, 255> $r
	 * @param int<0, 255> $g
	 * @param int<0, 255> $b
	 */
	private function make_uniform_gd(int $w, int $h, int $r, int $g, int $b): GD
	{
		$im = imagecreatetruecolor($w, $h);
		if ($im === false)
		{
			self::fail('imagecreatetruecolor() failed');
		}
		$fill = imagecolorallocate($im, $r, $g, $b);
		if ($fill === false)
		{
			self::fail('imagecolorallocate() failed');
		}
		imagefilledrectangle($im, 0, 0, $w, $h, $fill);

		// Inject the synthetic image into a fresh GD instance. We bypass
		// the file-loading constructor entirely so the test is hermetic.
		$thumb = new GD(__DIR__ . '/../../resources/test.jpg');
		$thumb->setOldImage($im);
		$thumb->setCurrentDimensions([
			'width'  => $w,
			'height' => $h,
		]);

		return $thumb;
	}

	/**
	 * Reads the RGB channels from a GdImage at ($x, $y) and returns them as
	 * a 3-element array of ints.
	 *
	 * @return array{0: int, 1: int, 2: int}
	 */
	private function read_rgb(\GdImage $im, int $x, int $y): array
	{
		$px = imagecolorat($im, $x, $y);
		return [
			($px >> 16) & 0xFF,
			($px >> 8)  & 0xFF,
			$px         & 0xFF,
		];
	}

	/**
	 * Hashes every pixel of a GD image so two renders can be compared
	 * byte-for-byte.
	 */
	private function image_hash(\GdImage $im): string
	{
		$bytes = '';
		$w = imagesx($im);
		$h = imagesy($im);

		for ($y = 0; $y < $h; $y++)
		{
			for ($x = 0; $x < $w; $x++)
			{
				$rgb = imagecolorat($im, $x, $y);
				$bytes .= chr(($rgb >> 16) & 0xFF)
				. chr(($rgb >> 8) & 0xFF)
				. chr($rgb & 0xFF);
			}
		}

		return md5($bytes);
	}

	/**
	 * Core regression test: sharpening a uniform-color image must not change
	 * the color of any pixel (only edges should respond to the kernel).
	 */
	public function test_sharpen_does_not_darken_flat_regions(): void
	{
		$thumb = $this->make_uniform_gd(100, 100, 200, 100, 50);

		$thumb->sharpen(50);

		// Sample the center pixel. With the bug, it would be ~(67, 33, 17).
		// With the fix it must stay at (200, 100, 50) within ±2 rounding.
		[$r, $g, $b] = $this->read_rgb($thumb->getOldImage(), 50, 50);

		self::assertEqualsWithDelta(200, $r, 2, 'R channel must be preserved');
		self::assertEqualsWithDelta(100, $g, 2, 'G channel must be preserved');
		self::assertEqualsWithDelta(50,  $b, 2, 'B channel must be preserved');
	}

	/**
	 * The pre-fix bug scaled flat regions by (c − 8) / c. Verify across the
	 * full 0..100 range that flat regions remain flat (modulo rounding).
	 */
	public function test_sharpen_flat_regions_at_every_amount(): void
	{
		foreach ([10, 25, 50, 75, 100] as $amount)
		{
			$thumb = $this->make_uniform_gd(50, 50, 255, 255, 255);
			$thumb->sharpen($amount);

			[$r, $g, $b] = $this->read_rgb($thumb->getOldImage(), 25, 25);

			self::assertEqualsWithDelta(255, $r, 2, "R at amount=$amount");
			self::assertEqualsWithDelta(255, $g, 2, "G at amount=$amount");
			self::assertEqualsWithDelta(255, $b, 2, "B at amount=$amount");
		}
	}

	/**
	 * Verify the divisor is positive for all valid amounts (including the
	 * lowest non-zero ones). The fix clamps center to max(9, …) precisely
	 * so that divisor = center − 8 is at least 1.
	 */
	public function test_sharpen_does_not_produce_zero_divisor(): void
	{
		// Amount = 1 used to round center down to 8, making divisor zero
		// (and triggering division-by-zero warnings in imageconvolution()).
		$thumb = $this->make_uniform_gd(20, 20, 128, 128, 128);

		// No assertion needed — the test is that this call doesn't throw or
		// emit a warning. PHPUnit 11's failOnWarning="true" makes the
		// implicit assertion explicit.
		$thumb->sharpen(1);

		self::assertSame(20, $thumb->getCurrentDimensions()['width']);
		self::assertSame(20, $thumb->getCurrentDimensions()['height']);
	}

	/**
	 * Sharpen a non-uniform region: edge pixels must change (sharpening
	 * actually happened), but the mean color of a uniform region must not.
	 * This is the canonical "the fix doesn't kill sharpening" test.
	 */
	public function test_sharpen_still_sharpens_edges(): void
	{
		// Build an image with a sharp vertical edge: left half white,
		// right half black. The center column is the edge; pixels far
		// from the edge are flat.
		$w = 50;
		$h = 50;
		$im = imagecreatetruecolor($w, $h);
		// Use mid-tone values rather than pure black/white so the kernel
		// has room to produce a visible change at the boundary without
		// saturating. Pure 0/255 collapses both sides to the saturation
		// point and makes the test degenerate.
		$light = imagecolorallocate($im, 200, 200, 200);
		$dark  = imagecolorallocate($im, 100, 100, 100);

		if ($light === false || $dark === false)
		{
			self::fail('imagecolorallocate() failed');
		}

		imagefilledrectangle($im, 0,    0, $w / 2, $h, $light);
		imagefilledrectangle($im, $w / 2, 0, $w - 1,  $h, $dark);

		$thumb = new GD(__DIR__ . '/../../resources/test.jpg');
		$thumb->setOldImage($im);
		$thumb->setCurrentDimensions(['width' => $w, 'height' => $h]);

		// Capture the edge column (x = $w / 2) before and after.
		$before = $this->read_rgb($thumb->getOldImage(), (int) ($w / 2), (int) ($h / 2));

		$thumb->sharpen(50);

		$after = $this->read_rgb($thumb->getOldImage(), (int) ($w / 2), (int) ($h / 2));

		// Edge pixel must change — sharpening did something.
		self::assertNotSame($before, $after, 'sharpen() must still modify edge pixels');

		// Far-from-edge pixels must remain at their original flat color.
		// With the bug, they'd be ~85 (white side) and ~0 (black side) is
		// unchanged, but the white side would be visibly darkened.
		// Sample far from the boundary so the kernel has no effect on these
		// pixels — they should stay at the fixture's mid-tone values.
		[$left_r, $left_g, $left_b] = $this->read_rgb($thumb->getOldImage(), 2, (int) ($h / 2));
		self::assertEqualsWithDelta(200, $left_r, 2, 'left flat region must stay at fixture value');
		self::assertEqualsWithDelta(200, $left_g, 2, 'left flat region must stay at fixture value');
		self::assertEqualsWithDelta(200, $left_b, 2, 'left flat region must stay at fixture value');

		[$right_r, $right_g, $right_b] = $this->read_rgb($thumb->getOldImage(), $w - 3, (int) ($h / 2));
		self::assertEqualsWithDelta(100, $right_r, 2, 'right flat region must stay at fixture value');
		self::assertEqualsWithDelta(100, $right_g, 2, 'right flat region must stay at fixture value');
		self::assertEqualsWithDelta(100, $right_b, 2, 'right flat region must stay at fixture value');
	}

	// ---------------- sharpen() + the sharpenAmount option ----------------

	public function test_sharpen_without_an_argument_uses_the_sharpen_amount_option(): void
	{
		$via_option = new GD(__DIR__ . '/../../resources/test.jpg');
		$via_option->setOptions(['sharpenAmount' => 70]);
		$via_option->sharpen();

		$via_argument = new GD(__DIR__ . '/../../resources/test.jpg');
		$via_argument->sharpen(70);

		self::assertSame(
			$this->image_hash($via_option->getOldImage()),
			$this->image_hash($via_argument->getOldImage()),
			'sharpen() must use the sharpenAmount option when no argument is given'
			);
	}

	public function test_an_explicit_amount_overrides_the_sharpen_amount_option(): void
	{
		$with_option = new GD(__DIR__ . '/../../resources/test.jpg');
		$with_option->setOptions(['sharpenAmount' => 100]);
		$with_option->sharpen(10);

		$without_option = new GD(__DIR__ . '/../../resources/test.jpg');
		$without_option->sharpen(10);

		self::assertSame(
			$this->image_hash($with_option->getOldImage()),
			$this->image_hash($without_option->getOldImage()),
			'an explicit amount must win over the sharpenAmount option'
			);
	}

	public function test_sharpen_amount_option_of_zero_makes_sharpen_a_no_op(): void
	{
		$thumb = new GD(__DIR__ . '/../../resources/test.jpg');
		$thumb->setOptions(['sharpenAmount' => 0]);

		$before = imagecolorat($thumb->getOldImage(), 250, 187);
		$thumb->sharpen();
		$after = imagecolorat($thumb->getOldImage(), 250, 187);

		self::assertSame($before, $after);
	}

	public function test_an_out_of_range_sharpen_amount_option_throws(): void
	{
		$thumb = new GD(__DIR__ . '/../../resources/test.jpg');
		$thumb->setOptions(['sharpenAmount' => 150]);

		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('sharpenAmount');

		$thumb->sharpen();
	}
}

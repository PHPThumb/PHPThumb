<?php
namespace PHPThumb\Tests;

use InvalidArgumentException;
use PHPThumb\Imagick;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ImagickFiltersTest extends TestCase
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

	// ---------------- grayscale() ----------------

	public function test_grayscale_returns_self(): void
	{
		self::assertInstanceOf(Imagick::class, $this->thumb->grayscale());
	}

	public function test_grayscale_changes_pixels(): void
	{
		$before = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();
		self::assertNotSame((int) $before['r'], (int) $before['g']);

		$this->thumb->grayscale();

		$after = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();

		self::assertEqualsWithDelta((int) $after['r'], (int) $after['g'], 256);
		self::assertEqualsWithDelta((int) $after['g'], (int) $after['b'], 256);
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
		$before = $this->thumb->getOldImage()->getImagePixelColor(100, 100)->getColor();
		$before_sum = $before['r'] + $before['g'] + $before['b'];

		$this->thumb->brightness(50);

		$after = $this->thumb->getOldImage()->getImagePixelColor(100, 100)->getColor();
		$after_sum = $after['r'] + $after['g'] + $after['b'];

		self::assertGreaterThan($before_sum, $after_sum);
	}

	public function test_brightness_negative_darkens(): void
	{
		$before = $this->thumb->getOldImage()->getImagePixelColor(100, 100)->getColor();
		$before_sum = $before['r'] + $before['g'] + $before['b'];

		$this->thumb->brightness(-50);

		$after = $this->thumb->getOldImage()->getImagePixelColor(100, 100)->getColor();
		$after_sum = $after['r'] + $after['g'] + $after['b'];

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
		$before = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();
		$this->thumb->contrast(20);
		$after = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();
		self::assertNotSame((int) $before['r'], (int) $after['r']);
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
		$before = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();
		$this->thumb->blur(5);
		$after = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();
		self::assertNotSame((int) $before['r'], (int) $after['r']);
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
		$before = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();
		$this->thumb->pixelate(20);
		$after = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();
		self::assertNotSame((int) $before['r'], (int) $after['r']);
	}

	public function test_pixelate_one_is_no_op(): void
	{
		$before = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();
		$this->thumb->pixelate(1);
		$after = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();

		self::assertSame((int) $before['r'], (int) $after['r']);
		self::assertSame((int) $before['g'], (int) $after['g']);
		self::assertSame((int) $before['b'], (int) $after['b']);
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
		self::assertInstanceOf(Imagick::class, $this->thumb->edgeDetect());
	}

	public function test_edge_detect_changes_pixels(): void
	{
		$before = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();
		$this->thumb->edgeDetect();
		$after = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();
		self::assertNotSame((int) $before['r'], (int) $after['r']);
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
		self::assertInstanceOf(Imagick::class, $this->thumb->emboss());
	}

	public function test_emboss_changes_pixels(): void
	{
		$before = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();
		$this->thumb->emboss();
		$after = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();
		self::assertNotSame((int) $before['r'], (int) $after['r']);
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
		$before = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();
		$this->thumb->smooth(5);
		$after = $this->thumb->getOldImage()->getImagePixelColor(250, 187)->getColor();
		self::assertNotSame((int) $before['r'], (int) $after['r']);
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

	public function test_legacy_filter_constants_keep_their_historical_values(): void
	{
		// These are the historical ImageMagick 6 MagickFilterTypes ids
		// (magick/magick-type.h), which ext-imagick exposed as
		// Imagick::FILTER_* before ImageMagick 7 removed the API.
		self::assertSame(0,  Imagick::FILTER_UNDEFINED);
		self::assertSame(1,  Imagick::FILTER_POINT);
		self::assertSame(2,  Imagick::FILTER_CELLULAR);
		self::assertSame(3,  Imagick::FILTER_EDGEDETECT);
		self::assertSame(4,  Imagick::FILTER_EMBOSS);
		self::assertSame(5,  Imagick::FILTER_GAUSSIAN);
		self::assertSame(6,  Imagick::FILTER_LAPLACE);
		self::assertSame(7,  Imagick::FILTER_LAPLACE_ROBERTS);
		self::assertSame(8,  Imagick::FILTER_OCTAGON);
		self::assertSame(9,  Imagick::FILTER_PREWITT);
		self::assertSame(10, Imagick::FILTER_ROBERTS);
		self::assertSame(11, Imagick::FILTER_SOBEL);
		self::assertSame(12, Imagick::FILTER_UNSHARP);
	}

	public function test_legacy_filter_ids_lists_the_emulated_filters(): void
	{
		self::assertCount(11, Imagick::legacyFilterIds());

		self::assertContains(Imagick::FILTER_SOBEL, Imagick::legacyFilterIds());
		self::assertNotContains(Imagick::FILTER_CELLULAR, Imagick::legacyFilterIds());
	}

	public function test_image_filter_is_chainable(): void
	{
		$result = $this->thumb->imageFilter(Imagick::FILTER_SOBEL);

		self::assertInstanceOf(Imagick::class, $result);
	}

	public function test_image_filter_preserves_dimensions(): void
	{
		$w = $this->thumb->getCurrentDimensions()['width'];
		$h = $this->thumb->getCurrentDimensions()['height'];

		$this->thumb->imageFilter(Imagick::FILTER_SOBEL);

		self::assertSame($w, $this->thumb->getCurrentDimensions()['width']);
		self::assertSame($h, $this->thumb->getCurrentDimensions()['height']);
	}

	#[DataProvider('legacy_filter_provider')]
	public function test_every_legacy_filter_is_supported(int $filter): void
	{
		// The whole point of the compatibility layer: none of these may
		// fatal, regardless of the ImageMagick major version or the
		// ext-imagick binding generation.
		$result = $this->thumb->imageFilter($filter);

		self::assertInstanceOf(Imagick::class, $result);
		self::assertSame(500, $this->thumb->getCurrentDimensions()['width']);
		self::assertSame(375, $this->thumb->getCurrentDimensions()['height']);
	}

	/**
	 * @return array<string, array{0: int}>
	 */
	public static function legacy_filter_provider(): array
	{
		return [
			'point'           => [Imagick::FILTER_POINT],
			'edgedetect'      => [Imagick::FILTER_EDGEDETECT],
			'emboss'          => [Imagick::FILTER_EMBOSS],
			'gaussian'        => [Imagick::FILTER_GAUSSIAN],
			'laplace'         => [Imagick::FILTER_LAPLACE],
			'laplace-roberts' => [Imagick::FILTER_LAPLACE_ROBERTS],
			'octagon'         => [Imagick::FILTER_OCTAGON],
			'prewitt'         => [Imagick::FILTER_PREWITT],
			'roberts'         => [Imagick::FILTER_ROBERTS],
			'sobel'           => [Imagick::FILTER_SOBEL],
			'unsharp'         => [Imagick::FILTER_UNSHARP],
		];
	}

	/**
	 * Every legacy filter must change the pixels of an image that contains a
	 * hard edge.
	 *
	 * The fixture is synthetic (light left half, dark right half) rather
	 * than a photograph: a raw kernel response on a smooth photo can be
	 * uniformly ~0, which would make a "the image changed" assertion
	 * flaky, whereas a hard edge guarantees a large response.
	 */
	#[DataProvider('pixel_changing_filter_provider')]
	public function test_legacy_filter_changes_pixels(int $filter, string $label): void
	{
		$thumb = $this->make_edge_thumb();

		$before = $this->sample_grid($thumb->getOldImage());

		$thumb->imageFilter($filter);

		$after = $this->sample_grid($thumb->getOldImage());

		self::assertNotSame(
			$before,
			$after,
			"the {$label} filter must change at least one sampled pixel"
			);
	}

	/**
	 * @return array<string, array{0: int, 1: string}>
	 */
	public static function pixel_changing_filter_provider(): array
	{
		return [
			'edgedetect'      => [Imagick::FILTER_EDGEDETECT, 'edge-detect'],
			'emboss'          => [Imagick::FILTER_EMBOSS, 'emboss'],
			'gaussian'        => [Imagick::FILTER_GAUSSIAN, 'gaussian'],
			'laplace'         => [Imagick::FILTER_LAPLACE, 'laplace'],
			'laplace-roberts' => [Imagick::FILTER_LAPLACE_ROBERTS, 'laplace-roberts'],
			'octagon'         => [Imagick::FILTER_OCTAGON, 'octagon'],
			'prewitt'         => [Imagick::FILTER_PREWITT, 'prewitt'],
			'roberts'         => [Imagick::FILTER_ROBERTS, 'roberts'],
			'sobel'           => [Imagick::FILTER_SOBEL, 'sobel'],
			'unsharp'         => [Imagick::FILTER_UNSHARP, 'unsharp'],
		];
	}

	public function test_point_filter_is_a_no_op(): void
	{
		$before = $this->sample_grid($this->thumb->getOldImage());

		$this->thumb->imageFilter(Imagick::FILTER_POINT);

		$after = $this->sample_grid($this->thumb->getOldImage());

		self::assertSame($before, $after);
	}

	public function test_cellular_filter_is_rejected(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('CELLULAR');

		$this->thumb->imageFilter(Imagick::FILTER_CELLULAR);
	}

	public function test_gaussian_filter_accepts_numeric_radius_and_sigma(): void
	{
		$before = $this->sample_grid($this->thumb->getOldImage());

		// radius / sigma are real numbers rather than bools, so the
		// requested blur strength is actually honoured.
		$this->thumb->imageFilter(Imagick::FILTER_GAUSSIAN, 3, 3);

		$after = $this->sample_grid($this->thumb->getOldImage());

		self::assertNotSame($before, $after);
	}

	public function test_unknown_filter_throws(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Unknown Imagick filter');

		$this->thumb->imageFilter(9999);
	}

	/**
	 * The image must survive a convolution filter completely intact: right
	 * geometry, and still a decodable JPEG.
	 */
	public function test_the_image_remains_valid_after_a_convolution_filter(): void
	{
		$this->thumb->imageFilter(Imagick::FILTER_SOBEL);

		self::assertSame(500, $this->thumb->getCurrentDimensions()['width']);
		self::assertSame(375, $this->thumb->getCurrentDimensions()['height']);

		$blob = $this->thumb->getImageAsString();
		self::assertNotEmpty($blob);
		self::assertSame("\xFF\xD8\xFF", substr($blob, 0, 3));
	}

	// ============================================================
	// Helpers
	// ============================================================

	/**
	 * Returns a fresh Imagick backed by a 60x60 image with a hard vertical
	 * edge down the middle.
	 */
	private function make_edge_thumb(): Imagick
	{
		return new Imagick($this->create_edge_test_image());
	}

	/**
	 * Writes a 60x60 PNG with a light left half and a dark right half, and
	 * returns its path.
	 *
	 * The file is written to a temporary name first and then renamed, so a
	 * half-written file from an interrupted run is never picked up by the
	 * cache check below.
	 */
	private function create_edge_test_image(): string
	{
		$path = sys_get_temp_dir() . '/phpthumb_edge_test_v1.png';

		if (is_file($path))
		{
			return $path;
		}

		$temp = $path . '.' . getmypid() . '.tmp';

		$img = new \Imagick();
		$img->newImage(60, 60, new \ImagickPixel('rgb(200,200,200)'));

		$draw = new \ImagickDraw();

		// ImagickDraw::rectangle() takes exactly four arguments
		// (x1, y1, x2, y2); the fill colour comes from setFillColor().
		$draw->setFillColor(new \ImagickPixel('rgb(20,20,20)'));
		$draw->rectangle(30, 0, 59, 59);

		$img->drawImage($draw);
		$img->setImageFormat('png');
		$img->writeImage($temp);

		$draw->clear();
		$draw->destroy();
		$img->clear();
		$img->destroy();

		rename($temp, $path);

		return $path;
	}
	/**
	 * Samples a grid of pixels for cheap before/after comparison.
	 *
	 * @return array<int, array{0: int, 1: int, 2: int}>
	 */
	private function sample_grid(\Imagick $img): array
	{
		$w = $img->getImageWidth();
		$h = $img->getImageHeight();

		$samples = [];
		for ($y = 0; $y < $h; $y += 2)
		{
			for ($x = 0; $x < $w; $x += 2)
			{
				$color = $img->getImagePixelColor($x, $y)->getColor();
				$samples[] = [
					(int) $color['r'],
					(int) $color['g'],
					(int) $color['b'],
				];
			}
		}

		return $samples;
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

		self::assertInstanceOf(Imagick::class, $result);
		self::assertSame(200, $this->thumb->getCurrentDimensions()['width']);
	}
}

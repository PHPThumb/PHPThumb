<?php
namespace PHPThumb\Tests;

use InvalidArgumentException;
use PHPThumb\GD;
use PHPThumb\Imagick;
use PHPThumb\PHPThumb;
use PHPThumb\Plugins\Vignette;
use PHPUnit\Framework\TestCase;

class ImagickVignetteTest extends TestCase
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

	/**
	 * Runs the plugin stack.
	 *
	 * The plugins are executed by getImageAsString(), so the image has to be
	 * rendered before the result can be inspected.
	 */
	private function render(Imagick $thumb): void
	{
		$thumb->getImageAsString();
	}

	/**
	 * Builds a PNG with a transparent, a semi-transparent and an opaque area.
	 */
	private function transparent_png(): string
	{
		$canvas = new \Imagick();
		$canvas->newImage(100, 100, new \ImagickPixel('rgb(200,100,50)'));
		$canvas->setImageAlphaChannel(\Imagick::ALPHACHANNEL_OPAQUE);
		$canvas->setImageFormat('png32');

		$transparent = new \Imagick();
		$transparent->newImage(50, 50, new \ImagickPixel('rgba(10,20,30,0)'));
		$canvas->compositeImage($transparent, \Imagick::COMPOSITE_COPY, 0, 0);

		$semi = new \Imagick();
		$semi->newImage(50, 50, new \ImagickPixel('rgba(90,180,240,0.5)'));
		$canvas->compositeImage($semi, \Imagick::COMPOSITE_COPY, 50, 0);

		return $canvas->getImagesBlob();
	}

	/**
	 * Returns the sum of the colour channels of a pixel.
	 *
	 * Comparing the sums rather than the individual channels keeps the
	 * assertions independent of which channels happen to be zero in the
	 * source image.
	 *
	 * @param array{r: int, g: int, b: int, a: int} $pixel
	 */
	private function brightness(array $pixel): int
	{
		return $pixel['r'] + $pixel['g'] + $pixel['b'];
	}

	public function test_execute_returns_the_thumb(): void
	{
		$plugin = new Vignette();

		self::assertSame($this->thumb, $plugin->execute($this->thumb));
	}

	public function test_execute_rejects_an_unsupported_backend(): void
	{
		$stub = new class(__DIR__ . '/../../resources/test.png') extends PHPThumb
		{
			public function setOptions(array $options = []): static
			{
				return $this;
			}
		};

		$this->expectException(InvalidArgumentException::class);

		(new Vignette())->execute($stub);
	}

	public function test_vignette_does_not_change_dimensions(): void
	{
		$thumb = new Imagick(__DIR__ . '/../../resources/test.png', [], [new Vignette()]);

		$w = $thumb->getCurrentDimensions()['width'];
		$h = $thumb->getCurrentDimensions()['height'];

		$this->render($thumb);

		self::assertSame($w, $thumb->getCurrentDimensions()['width']);
		self::assertSame($h, $thumb->getCurrentDimensions()['height']);
	}

	public function test_vignette_leaves_the_centre_untouched(): void
	{
		$thumb = new Imagick(__DIR__ . '/../../resources/test.png', [], [new Vignette()]);

		$before = $this->pixel($thumb->getOldImage(), 250, 187);

		$this->render($thumb);

		$after = $this->pixel($thumb->getOldImage(), 250, 187);

		self::assertSame($before, $after);
	}

	public function test_vignette_darkens_all_four_corners(): void
	{
		$thumb = new Imagick(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 60, radius: 50),
		]);

		$before = $thumb->getOldImage();
		$w = $before->getImageWidth();
		$h = $before->getImageHeight();

		$this->render($thumb);

		$after = $thumb->getOldImage();

		// The expected values are the analytic falloff applied to the source
		// pixels: the corners are darkened by the full amount, the edge
		// midpoints by a little less.
		$expected = [
			[0,		0,		0x161b06],
			[$w - 1, 0,		0x141607],
			[0,		$h - 1,	0x151908],
			[$w - 1, $h - 1,	0x22220a],
		];

		foreach ($expected as [$x, $y, $colour])
		{
			$pixel = $this->pixel($after, $x, $y);

			self::assertSame(
				($colour >> 16) & 0xFF, $pixel['r'], 'R at (' . $x . ',' . $y . ')'
			);
			self::assertSame(
				($colour >> 8) & 0xFF, $pixel['g'], 'G at (' . $x . ',' . $y . ')'
			);
			self::assertSame(
				$colour & 0xFF, $pixel['b'], 'B at (' . $x . ',' . $y . ')'
			);
		}
	}

	public function test_vignette_darkens_the_edge_midpoints_less_than_the_corners(): void
	{
		$thumb = new Imagick(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 60, radius: 50),
		]);

		$before = $thumb->getOldImage();
		$w = $before->getImageWidth();

		$corner_before = $this->pixel($before, 0, 0);
		$edge_before = $this->pixel($before, intdiv($w, 2), 0);

		$this->render($thumb);

		$after = $thumb->getOldImage();

		$corner_after = $this->pixel($after, 0, 0);
		$edge_after = $this->pixel($after, intdiv($w, 2), 0);

		// The falloff reaches its full strength in the corners, so the corner
		// keeps a smaller share of its original brightness than the edge
		// midpoint does.
		self::assertLessThan(
			$this->brightness($edge_after) / $this->brightness($edge_before),
			$this->brightness($corner_after) / $this->brightness($corner_before)
		);
	}

	public function test_vignette_amount_controls_the_strength(): void
	{
		$weak = new Imagick(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 20, radius: 50),
		]);
		$strong = new Imagick(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 80, radius: 50),
		]);

		$weak_before = $this->brightness($this->pixel($weak->getOldImage(), 0, 0));
		$strong_before = $this->brightness($this->pixel($strong->getOldImage(), 0, 0));

		$this->render($weak);
		$this->render($strong);

		$weak_after = $this->brightness($this->pixel($weak->getOldImage(), 0, 0));
		$strong_after = $this->brightness($this->pixel($strong->getOldImage(), 0, 0));

		// A stronger amount keeps less of the original brightness.
		self::assertLessThan(
			$weak_after / $weak_before,
			$strong_after / $strong_before
		);
	}

	public function test_vignette_amount_of_zero_is_a_no_op(): void
	{
		$thumb = new Imagick(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 0, radius: 50),
		]);

		$before = $this->pixel($thumb->getOldImage(), 0, 0);

		$this->render($thumb);

		$after = $this->pixel($thumb->getOldImage(), 0, 0);

		self::assertSame($before, $after);
	}

	public function test_vignette_amount_of_one_hundred_reaches_the_target_colour(): void
	{
		$thumb = new Imagick(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 100, radius: 50),
		]);

		$this->render($thumb);

		$pixel = $this->pixel($thumb->getOldImage(), 0, 0);

		self::assertSame(0, $pixel['r']);
		self::assertSame(0, $pixel['g']);
		self::assertSame(0, $pixel['b']);
	}

	public function test_vignette_radius_controls_where_the_falloff_starts(): void
	{
		$narrow = new Imagick(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 60, radius: 20),
		]);
		$wide = new Imagick(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 60, radius: 80),
		]);

		$this->render($narrow);
		$this->render($wide);

		$w = $narrow->getOldImage()->getImageWidth();

		$narrow_pixel = $this->pixel($narrow->getOldImage(), intdiv($w, 2), 0);
		$wide_pixel = $this->pixel($wide->getOldImage(), intdiv($w, 2), 0);

		// A smaller radius starts the falloff earlier, so the edge midpoint
		// ends up darker.
		self::assertLessThan($wide_pixel['r'], $narrow_pixel['r']);
		self::assertLessThan($wide_pixel['g'], $narrow_pixel['g']);
		self::assertLessThan($wide_pixel['b'], $narrow_pixel['b']);
	}

	public function test_vignette_radius_of_one_hundred_leaves_the_edge_midpoints_alone(): void
	{
		$thumb = new Imagick(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 60, radius: 100),
		]);

		$before = $this->pixel($thumb->getOldImage(), 250, 0);

		$this->render($thumb);

		$after = $this->pixel($thumb->getOldImage(), 250, 0);

		self::assertSame($before, $after);
	}

	public function test_vignette_uses_a_custom_colour(): void
	{
		$thumb = new Imagick(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 100, radius: 50, color: '#FF0000'),
		]);

		$this->render($thumb);

		$pixel = $this->pixel($thumb->getOldImage(), 0, 0);

		self::assertSame(255, $pixel['r']);
		self::assertSame(0, $pixel['g']);
		self::assertSame(0, $pixel['b']);
	}

	public function test_vignette_accepts_a_colour_array(): void
	{
		$thumb = new Imagick(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 100, radius: 50, color: [0, 255, 0]),
		]);

		$this->render($thumb);

		$pixel = $this->pixel($thumb->getOldImage(), 0, 0);

		self::assertSame(0, $pixel['r']);
		self::assertSame(255, $pixel['g']);
		self::assertSame(0, $pixel['b']);
	}

	public function test_vignette_preserves_the_alpha_channel(): void
	{
		$thumb = new Imagick($this->transparent_png(), [], [
			new Vignette(amount: 100, radius: 0),
		]);

		$before = $thumb->getOldImage();

		$transparent_before = $this->pixel($before, 10, 10);
		$semi_before = $this->pixel($before, 75, 10);
		$opaque_before = $this->pixel($before, 50, 75);

		$this->render($thumb);

		$after = $thumb->getOldImage();

		// The alpha channel is never touched: the vignette only changes the
		// colour channels.
		self::assertSame($transparent_before['a'], $this->pixel($after, 10, 10)['a']);
		self::assertSame($semi_before['a'], $this->pixel($after, 75, 10)['a']);
		self::assertSame($opaque_before['a'], $this->pixel($after, 50, 75)['a']);
	}

	public function test_vignette_leaves_fully_transparent_pixels_alone(): void
	{
		$thumb = new Imagick($this->transparent_png(), [], [
			new Vignette(amount: 100, radius: 0),
		]);

		$before = $this->pixel($thumb->getOldImage(), 10, 10);

		self::assertSame(0, $before['a'], 'the fixture must have a transparent area');

		$this->render($thumb);

		$after = $this->pixel($thumb->getOldImage(), 10, 10);

		self::assertSame($before, $after);
	}

	public function test_vignette_darkens_semi_transparent_pixels(): void
	{
		$thumb = new Imagick($this->transparent_png(), [], [
			new Vignette(amount: 100, radius: 0),
		]);

		$before = $this->pixel($thumb->getOldImage(), 75, 10);

		$this->render($thumb);

		$after = $this->pixel($thumb->getOldImage(), 75, 10);

		self::assertLessThan($before['r'], $after['r']);
		self::assertLessThan($before['g'], $after['g']);
		self::assertLessThan($before['b'], $after['b']);
	}

	public function test_vignette_supports_a_circle_shape(): void
	{
		$ellipse = new Imagick(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 60, radius: 50, shape: Vignette::SHAPE_ELLIPSE),
		]);
		$circle = new Imagick(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 60, radius: 50, shape: Vignette::SHAPE_CIRCLE),
		]);

		$this->render($ellipse);
		$this->render($circle);

		$h = $ellipse->getOldImage()->getImageHeight();

		// The image is wider than it is tall, so a circle reaches further
		// towards the left and right edges than an ellipse does.
		$ellipse_pixel = $this->pixel($ellipse->getOldImage(), 0, intdiv($h, 2));
		$circle_pixel = $this->pixel($circle->getOldImage(), 0, intdiv($h, 2));

		self::assertLessThan(
			$this->brightness($ellipse_pixel),
			$this->brightness($circle_pixel)
		);
	}

	public function test_vignette_is_applied_to_the_resized_image(): void
	{
		$thumb = new Imagick(__DIR__ . '/../../resources/test.png', [], [new Vignette()]);

		$thumb->resize(200, 150);

		$this->render($thumb);

		$image = $thumb->getOldImage();

		self::assertSame(200, $image->getImageWidth());
		self::assertSame(150, $image->getImageHeight());

		// The corner of the resized image is darkened, so the falloff was
		// calculated from the output dimensions and not from the source.
		$pixel = $this->pixel($image, 0, 0);

		self::assertLessThan(255, $pixel['r'] + $pixel['g'] + $pixel['b']);
	}

	/**
	 * The two backends run the same analytic falloff, so they have to produce
	 * exactly the same pixels.
	 */
	public function test_vignette_produces_identical_pixels_on_both_backends(): void
	{
		if (!extension_loaded('gd'))
		{
			$this->markTestSkipped('ext-gd is not available');
		}

		$fixture = __DIR__ . '/../../resources/test.png';

		foreach ([[60, 50], [20, 80], [100, 0]] as [$amount, $radius]) {
			$gd = new GD($fixture, [], [
				new Vignette(amount: $amount, radius: $radius),
			]);
			$imagick = new Imagick($fixture, [], [
				new Vignette(amount: $amount, radius: $radius),
			]);

			ob_start();
			$gd->show(true);
			ob_end_clean();

			$imagick->getImageAsString();

			$gd_image = $gd->getOldImage();
			$imagick_image = $imagick->getOldImage();

			$width = imagesx($gd_image);
			$height = imagesy($gd_image);

			$gd_pixels = [];
			for ($y = 0; $y < $height; $y++) {
				for ($x = 0; $x < $width; $x++) {
					$gd_pixels[] = imagecolorat($gd_image, $x, $y) & 0xFFFFFF;
				}
			}

			$imagick_pixels = $imagick_image->exportImagePixels(
				0, 0, $width, $height, 'RGB', \Imagick::PIXEL_CHAR
			);

			$differences = 0;

			for ($i = 0; $i < $width * $height; $i++) {
				$gd_pixel = $gd_pixels[$i];
				$imagick_pixel = ($imagick_pixels[$i * 3] << 16)
					| ($imagick_pixels[$i * 3 + 1] << 8)
					| $imagick_pixels[$i * 3 + 2];

				if ($gd_pixel !== $imagick_pixel) {
					$differences++;
				}
			}

			self::assertSame(
				0,
				$differences,
				'the backends must agree on every pixel (amount: ' . $amount
				. ', radius: ' . $radius . ')'
			);
		}
	}

	public function test_vignette_rejects_an_invalid_amount(): void
	{
		$this->expectException(InvalidArgumentException::class);

		new Vignette(amount: -1);
	}

	public function test_vignette_rejects_an_amount_above_one_hundred(): void
	{
		$this->expectException(InvalidArgumentException::class);

		new Vignette(amount: 101);
	}

	public function test_vignette_rejects_an_invalid_radius(): void
	{
		$this->expectException(InvalidArgumentException::class);

		new Vignette(radius: -1);
	}

	public function test_vignette_rejects_a_radius_above_one_hundred(): void
	{
		$this->expectException(InvalidArgumentException::class);

		new Vignette(radius: 101);
	}

	public function test_vignette_rejects_an_unknown_shape(): void
	{
		$this->expectException(InvalidArgumentException::class);

		new Vignette(shape: 'square');
	}

	public function test_vignette_rejects_an_invalid_colour(): void
	{
		$this->expectException(InvalidArgumentException::class);

		new Vignette(color: 'not-a-colour');
	}

	public function test_vignette_rejects_a_colour_array_of_the_wrong_size(): void
	{
		$this->expectException(InvalidArgumentException::class);

		new Vignette(color: [255, 255]);
	}
}

<?php
namespace PHPThumb\Tests;

use InvalidArgumentException;
use PHPThumb\GD;
use PHPThumb\PHPThumb;
use PHPThumb\Plugins\Vignette;
use PHPUnit\Framework\TestCase;

class GDVignetteTest extends TestCase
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

	/**
	 * Runs the plugin stack.
	 *
	 * The plugins are executed by show(), so the image has to be rendered
	 * before the result can be inspected.
	 */
	private function render(GD $thumb): void
	{
		ob_start();
		$thumb->show(true);
		ob_end_clean();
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

	/**
	 * Allocates a colour with an alpha channel on a GD image.
	 *
	 * @param int<0, 255> $r
	 * @param int<0, 255> $g
	 * @param int<0, 255> $b
	 * @param int<0, 127> $a
	 */
	private function allocate(\GdImage $canvas, int $r, int $g, int $b, int $a): int
	{
		$colour = imagecolorallocatealpha($canvas, $r, $g, $b, $a);

		if ($colour === false)
		{
			self::fail('imagecolorallocatealpha() failed');
		}

		return $colour;
	}

	/**
	 * Builds a PNG with a transparent, a semi-transparent and an opaque area.
	 */
	private function transparent_png(): string
	{
		$canvas = imagecreatetruecolor(100, 100);

		if ($canvas === false)
		{
			self::fail('imagecreatetruecolor() failed');
		}

		imagealphablending($canvas, false);
		imagesavealpha($canvas, true);

		imagefilledrectangle(
			$canvas, 0, 0, 99, 99,
			$this->allocate($canvas, 200, 100, 50, 0)
		);

		// Fully transparent.
		imagefilledrectangle(
			$canvas, 0, 0, 49, 49,
			$this->allocate($canvas, 10, 20, 30, 127)
		);

		// Semi-transparent.
		imagefilledrectangle(
			$canvas, 50, 0, 99, 49,
			$this->allocate($canvas, 90, 180, 240, 64)
		);

		ob_start();
		imagepng($canvas);
		$bytes = ob_get_clean();

		if ($bytes === false)
		{
			self::fail('imagepng() failed');
		}

		return $bytes;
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
		$thumb = new GD(__DIR__ . '/../../resources/test.png', [], [new Vignette()]);

		$w = $thumb->getCurrentDimensions()['width'];
		$h = $thumb->getCurrentDimensions()['height'];

		$this->render($thumb);

		self::assertSame($w, $thumb->getCurrentDimensions()['width']);
		self::assertSame($h, $thumb->getCurrentDimensions()['height']);
	}

	public function test_vignette_leaves_the_centre_untouched(): void
	{
		$thumb = new GD(__DIR__ . '/../../resources/test.png', [], [new Vignette()]);

		$before = $this->pixel($thumb->getOldImage(), 250, 187);

		$this->render($thumb);

		$after = $this->pixel($thumb->getOldImage(), 250, 187);

		self::assertSame($before, $after);
	}

	public function test_vignette_darkens_all_four_corners(): void
	{
		$thumb = new GD(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 60, radius: 50),
		]);

		$before = $thumb->getOldImage();
		$w = imagesx($before);
		$h = imagesy($before);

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
		$thumb = new GD(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 60, radius: 50),
		]);

		$before = $thumb->getOldImage();
		$w = imagesx($before);
		$h = imagesy($before);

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
		$weak = new GD(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 20, radius: 50),
		]);
		$strong = new GD(__DIR__ . '/../../resources/test.png', [], [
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
		$thumb = new GD(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 0, radius: 50),
		]);

		$before = $this->pixel($thumb->getOldImage(), 0, 0);

		$this->render($thumb);

		$after = $this->pixel($thumb->getOldImage(), 0, 0);

		self::assertSame($before, $after);
	}

	public function test_vignette_amount_of_one_hundred_reaches_the_target_colour(): void
	{
		$thumb = new GD(__DIR__ . '/../../resources/test.png', [], [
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
		$narrow = new GD(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 60, radius: 20),
		]);
		$wide = new GD(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 60, radius: 80),
		]);

		$this->render($narrow);
		$this->render($wide);

		$w = imagesx($narrow->getOldImage());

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
		$thumb = new GD(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 60, radius: 100),
		]);

		$before = $this->pixel($thumb->getOldImage(), 250, 0);

		$this->render($thumb);

		$after = $this->pixel($thumb->getOldImage(), 250, 0);

		self::assertSame($before, $after);
	}

	public function test_vignette_uses_a_custom_colour(): void
	{
		$thumb = new GD(__DIR__ . '/../../resources/test.png', [], [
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
		$thumb = new GD(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 100, radius: 50, color: [0, 255, 0]),
		]);

		$this->render($thumb);

		$pixel = $this->pixel($thumb->getOldImage(), 0, 0);

		self::assertSame(0, $pixel['r']);
		self::assertSame(255, $pixel['g']);
		self::assertSame(0, $pixel['b']);
	}

	public function test_vignette_accepts_shorthand_hex(): void
	{
		$thumb = new GD(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 100, radius: 50, color: '#0f0'),
		]);

		$this->render($thumb);

		$pixel = $this->pixel($thumb->getOldImage(), 0, 0);

		self::assertSame(0, $pixel['r']);
		self::assertSame(255, $pixel['g']);
		self::assertSame(0, $pixel['b']);
	}

	public function test_vignette_preserves_the_alpha_channel(): void
	{
		$thumb = new GD($this->transparent_png(), [], [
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
		$thumb = new GD($this->transparent_png(), [], [
			new Vignette(amount: 100, radius: 0),
		]);

		$before = $this->pixel($thumb->getOldImage(), 10, 10);

		$this->render($thumb);

		$after = $this->pixel($thumb->getOldImage(), 10, 10);

		self::assertSame($before, $after);
	}

	public function test_vignette_darkens_semi_transparent_pixels(): void
	{
		$thumb = new GD($this->transparent_png(), [], [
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
		$ellipse = new GD(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 60, radius: 50, shape: Vignette::SHAPE_ELLIPSE),
		]);
		$circle = new GD(__DIR__ . '/../../resources/test.png', [], [
			new Vignette(amount: 60, radius: 50, shape: Vignette::SHAPE_CIRCLE),
		]);

		$this->render($ellipse);
		$this->render($circle);

		$w = imagesx($ellipse->getOldImage());
		$h = imagesy($ellipse->getOldImage());

		// The image is wider than it is tall, so a circle reaches further
		// towards the left and right edges than an ellipse does.
		$ellipse_pixel = $this->pixel($ellipse->getOldImage(), 0, intdiv($h, 2));
		$circle_pixel = $this->pixel($circle->getOldImage(), 0, intdiv($h, 2));

		self::assertLessThan(
			$this->brightness($ellipse_pixel),
			$this->brightness($circle_pixel)
		);
	}

	public function test_vignette_promotes_a_palette_image(): void
	{
		$thumb = new GD(__DIR__ . '/../../resources/test.gif', [], [new Vignette()]);

		self::assertFalse(imageistruecolor($thumb->getOldImage()));

		$this->render($thumb);

		self::assertTrue(imageistruecolor($thumb->getOldImage()));
	}

	public function test_vignette_is_applied_to_the_resized_image(): void
	{
		$thumb = new GD(__DIR__ . '/../../resources/test.png', [], [new Vignette()]);

		$thumb->resize(200, 150);

		$this->render($thumb);

		$image = $thumb->getOldImage();

		self::assertSame(200, imagesx($image));
		self::assertSame(150, imagesy($image));

		// The corner of the resized image is darkened, so the falloff was
		// calculated from the output dimensions and not from the source.
		$pixel = $this->pixel($image, 0, 0);

		self::assertLessThan(255, $pixel['r'] + $pixel['g'] + $pixel['b']);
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

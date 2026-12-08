<?php
namespace PHPThumb\Tests;

use InvalidArgumentException;
use PHPThumb\Imagick;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ImagickTextTest extends TestCase
{
	/**
	 * The cached path of the blank canvas built by create_blank_test_image().
	 */
	private ?string $blank_test_image_path = null;

	protected Imagick $thumb;

	protected function setUp(): void
	{
		if (!extension_loaded('imagick'))
		{
			$this->markTestSkipped('ext-imagick is not available');
		}

		$this->thumb = new Imagick(__DIR__ . '/../../resources/test.jpg');
	}

	public function test_text_returns_self(): void
	{
		self::assertInstanceOf(Imagick::class, $this->thumb->text('Hello'));
	}

	public function test_text_empty_is_no_op(): void
	{
		$before = $this->thumb->getOldImage()->getImagePixelColor(100, 100)->getColor();
		$this->thumb->text('');
		$after = $this->thumb->getOldImage()->getImagePixelColor(100, 100)->getColor();
		self::assertSame((int) $before['r'], (int) $after['r']);
	}

	public function test_text_built_in_font_renders(): void
	{
		$this->thumb->text('Hello', 'center', [
			'size'  => 24,
			'color' => '#FFFFFF',
			'font'  => 'Helvetica',  // Imagick built-in
		]);
		self::assertSame(500, $this->thumb->getCurrentDimensions()['width']);
	}

	public function test_text_with_ttf_renders(): void
	{
		$ttf = $this->resolve_font_for_test();
		if ($ttf === null)
		{
			$this->markTestSkipped('No system TTF available');
		}

		$this->thumb->text('Hello', 'center', [
			'font'  => $ttf,
			'size'  => 24,
			'color' => '#FFFFFF',
		]);
		self::assertSame(500, $this->thumb->getCurrentDimensions()['width']);
	}

	#[DataProvider('position_provider')]
	public function test_text_accepts_positions(string $position): void
	{
		$this->thumb->text('X', $position, ['color' => '#FFFFFF']);
		self::assertSame(500, $this->thumb->getCurrentDimensions()['width']);
	}

	/**
	 * @return array<string, array{0: string}>
	 */
	/**
	 * @return array<string, array{0: string}>
	 */
	public static function position_provider(): array
	{
		return [
			'top-left'      => ['top-left'],
			'top-right'     => ['top-right'],
			'top'           => ['top'],
			'top-center'    => ['top-center'],
			'bottom-left'   => ['bottom-left'],
			'bottom-right'  => ['bottom-right'],
			'bottom'        => ['bottom'],
			'bottom-center' => ['bottom-center'],
			'left'          => ['left'],
			'right'         => ['right'],
			'center-left'   => ['center-left'],
			'center-right'  => ['center-right'],
			'center'        => ['center'],
			'northwest'     => ['northwest'],
			'northeast'     => ['northeast'],
			'southwest'     => ['southwest'],
			'southeast'     => ['southeast'],
			'north'         => ['north'],
			'south'         => ['south'],
			'west'          => ['west'],
			'east'          => ['east'],
		];
	}

	public function test_text_unknown_position_throws(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->thumb->text('X', 'diagonal-corner');
	}

	public function test_text_accepts_color_array(): void
	{
		$this->thumb->text('X', 'center', ['color' => [255, 0, 0]]);
		self::assertSame(500, $this->thumb->getCurrentDimensions()['width']);
	}

	public function test_text_shadow(): void
	{
		$this->thumb->text('Hello', 'center', [
			'size'   => 24,
			'color'  => '#FFFFFF',
			'shadow' => ['enabled' => true, 'color' => '#000000', 'offsetX' => 2, 'offsetY' => 2],
		]);
		self::assertSame(500, $this->thumb->getCurrentDimensions()['width']);
	}

	public function test_text_stroke(): void
	{
		$ttf = $this->resolve_font_for_test();
		if ($ttf === null)
		{
			$this->markTestSkipped('No system TTF available');
		}

		$this->thumb->text('Hello', 'center', [
			'font'   => $ttf,
			'size'   => 24,
			'color'  => '#FFFFFF',
			'stroke' => ['enabled' => true, 'color' => '#000000', 'width' => 2],
		]);
		self::assertSame(500, $this->thumb->getCurrentDimensions()['width']);
	}

	public function test_text_background(): void
	{
		$this->thumb->text('Hello', 'center', [
			'size'       => 24,
			'color'      => '#FFFFFF',
			'background' => ['enabled' => true, 'color' => '#000000', 'padding' => 4, 'alpha' => 75],
		]);
		self::assertSame(500, $this->thumb->getCurrentDimensions()['width']);
	}

	public function test_text_preserves_dimensions(): void
	{
		$w = $this->thumb->getCurrentDimensions()['width'];
		$h = $this->thumb->getCurrentDimensions()['height'];

		$this->thumb->text('Caption', 'bottom-right', [
			'color'  => '#FFFFFF',
			'shadow' => ['enabled' => true],
		]);

		self::assertSame($w, $this->thumb->getCurrentDimensions()['width']);
		self::assertSame($h, $this->thumb->getCurrentDimensions()['height']);
	}

	public function test_text_multiline(): void
	{
		$w = $this->thumb->getCurrentDimensions()['width'];
		$h = $this->thumb->getCurrentDimensions()['height'];

		$this->thumb->text("Line 1\nLine 2", 'center', [
			'size'  => 24,
			'font'  => $this->resolve_font_for_test(),
		]);

		self::assertSame($w, $this->thumb->getCurrentDimensions()['width']);
		self::assertSame($h, $this->thumb->getCurrentDimensions()['height']);
	}

	public function test_text_is_chainable(): void
	{
		$result = $this->thumb
		->resize(400, 0)
		->border(10, '#000000')
		->text('Caption', 'bottom-right', ['color' => '#FFFFFF']);

		self::assertInstanceOf(Imagick::class, $result);
	}

	// ============================================================
	// NEW TESTS — feature parity and behavioral coverage
	//
	// Pixel-level tests use a synthetic white-background image so we
	// have a known, flat background to compare against. Photo-based
	// tests are unreliable because natural pixel variation interferes
	// with threshold-based assertions.
	// ============================================================

	public function test_text_renders_pixels_at_expected_location(): void
	{
		$thumb = $this->make_blank_thumb();
		$thumb->text('HELLO', 'center', [
			'size'  => 48,
			'color' => '#FF0000',
			'font'  => $this->resolve_font_for_test(),
		]);

		$img = $thumb->getOldImage();
		$found_red = false;

		for ($y = 200; $y <= 300 && !$found_red; $y++)
		{
			for ($x = 150; $x <= 350 && !$found_red; $x++)
			{
				$rgba = $this->sample_pixel_rgba($img, $x, $y);
				if ($rgba['r'] > 200 && $rgba['g'] < 60 && $rgba['b'] < 60)
				{
					$found_red = true;
				}
			}
		}

		self::assertTrue($found_red,
			'Expected to find at least one red pixel in the central text region');
	}

	public function test_text_multiline_has_no_overlap(): void
	{
		$thumb = $this->make_blank_thumb();
		$thumb->text("Line 1\nLine 2\nLine 3", 'center', [
			'size'       => 32,
			'color'      => '#000000',
			'lineHeight' => 1.3,
			'font'       => $this->resolve_font_for_test(),
		]);

		$img = $thumb->getOldImage();
		$bg  = ['r' => 255, 'g' => 255, 'b' => 255, 'a' => 0];

		$max_runs = 0;
		for ($x = 235; $x <= 265; $x++)
		{
			$runs = 0;
			$in_run = false;
			for ($y = 100; $y < 400; $y++)
			{
				$pixel = $this->sample_pixel_rgba($img, $x, $y);
				$is_text = !$this->pixels_close($pixel, $bg, 30);

				if ($is_text && !$in_run)
				{
					$runs++;
					$in_run = true;
				}
				elseif (!$is_text && $in_run)
				{
					$in_run = false;
				}
			}
			if ($runs > $max_runs)
			{
				$max_runs = $runs;
			}
		}

		self::assertGreaterThanOrEqual(3, $max_runs,
			"Expected at least 3 text runs across columns, got {$max_runs} — lines may be overlapping");
	}

	public function test_text_multiline_align_right(): void
	{
		$thumb = $this->make_blank_thumb();
		$thumb->text("Long line one\nShort", 'center', [
			'size'  => 32,
			'color' => '#000000',
			'align' => 'right',
			'font'  => $this->resolve_font_for_test(),
		]);

		$img = $thumb->getOldImage();
		$bg  = ['r' => 255, 'g' => 255, 'b' => 255, 'a' => 0];

		$line1_left = $this->find_leftmost_text_x($img, 200, 250, $bg);
		$line2_left = $this->find_leftmost_text_x($img, 270, 320, $bg);

		self::assertGreaterThan($line1_left, $line2_left,
			"Line 2 (shorter) should start further right than line 1 when align=right. " .
			"Got line1_left={$line1_left}, line2_left={$line2_left}");
	}

	public function test_text_multiline_align_left(): void
	{
		$thumb = $this->make_blank_thumb();
		$thumb->text("Long line one\nShort", 'center', [
			'size'  => 32,
			'color' => '#000000',
			'align' => 'left',
			'font'  => $this->resolve_font_for_test(),
		]);

		$img = $thumb->getOldImage();
		$bg  = ['r' => 255, 'g' => 255, 'b' => 255, 'a' => 0];

		$line1_left = $this->find_leftmost_text_x($img, 200, 250, $bg);
		$line2_left = $this->find_leftmost_text_x($img, 270, 320, $bg);

		self::assertEqualsWithDelta($line1_left, $line2_left, 2,
			"Line 1 and line 2 should start at the same X (within 2px) when align=left. " .
			"Got line1_left={$line1_left}, line2_left={$line2_left}");
	}

	public function test_text_multiline_align_center(): void
	{
		$thumb = $this->make_blank_thumb();
		$thumb->text("Long line one\nShort", 'center', [
			'size'  => 32,
			'color' => '#000000',
			'align' => 'center',
			'font'  => $this->resolve_font_for_test(),
		]);

		$img = $thumb->getOldImage();
		$bg  = ['r' => 255, 'g' => 255, 'b' => 255, 'a' => 0];

		$line1_left  = $this->find_leftmost_text_x($img, 200, 250, $bg);
		$line2_left  = $this->find_leftmost_text_x($img, 270, 320, $bg);
		$line1_right = $this->find_rightmost_text_x($img, 200, 250, $bg);
		$line2_right = $this->find_rightmost_text_x($img, 270, 320, $bg);

		$line1_center = ($line1_left + $line1_right) / 2;
		$line2_center = ($line2_left + $line2_right) / 2;

		self::assertEqualsWithDelta($line1_center, $line2_center, 2.0,
			"Lines should have the same horizontal center (within 2px) when align=center");
	}

	public function test_text_rotation_produces_different_output(): void
	{
		$thumb_a = $this->make_blank_thumb();
		$thumb_a->text('HELLO', 'center', [
			'size'  => 48,
			'color' => '#000000',
			'angle' => 15,
			'font'  => $this->resolve_font_for_test(),
		]);

		$thumb_b = $this->make_blank_thumb();
		$thumb_b->text('HELLO', 'center', [
			'size'  => 48,
			'color' => '#000000',
			'angle' => -15,
			'font'  => $this->resolve_font_for_test(),
		]);

		$hash_a = $this->hash_pixels($thumb_a->getOldImage(), 100, 400, 100, 400);
		$hash_b = $this->hash_pixels($thumb_b->getOldImage(), 100, 400, 100, 400);

		self::assertNotSame($hash_a, $hash_b,
			'+15° and -15° rotations should produce different pixel patterns');
	}

	public function test_stroke_adds_pixels_outside_glyph_bbox(): void
	{
		$thumb_a = $this->make_blank_thumb();
		$thumb_a->text('HELLO', 'center', [
			'size'  => 48,
			'color' => '#000000',
			'font'  => $this->resolve_font_for_test(),
		]);

		$thumb_b = $this->make_blank_thumb();
		$thumb_b->text('HELLO', 'center', [
			'size'   => 48,
			'color'  => '#000000',
			'stroke' => ['enabled' => true, 'color' => '#000000', 'width' => 3],
			'font'   => $this->resolve_font_for_test(),
		]);

		$bg = ['r' => 255, 'g' => 255, 'b' => 255, 'a' => 0];

		$count_a = $this->count_non_background_pixels(
			$thumb_a->getOldImage(), 150, 350, 200, 300, $bg
			);
		$count_b = $this->count_non_background_pixels(
			$thumb_b->getOldImage(), 150, 350, 200, 300, $bg
			);

		self::assertGreaterThan((int) ($count_a * 1.3), $count_b,
			"Stroked image should have at least 1.3× more inked pixels than un-stroked. " .
			"Got stroked={$count_b}, unstroked={$count_a}");
	}

	public function test_shadow_appears_at_offset_position(): void
	{
		$thumb = $this->make_blank_thumb();
		$thumb->text('HELLO', 'center', [
			'size'   => 48,
			'color'  => '#FFFFFF',
			'shadow' => ['enabled' => true, 'color' => '#000000', 'offsetX' => 10, 'offsetY' => 10],
			'font'   => $this->resolve_font_for_test(),
		]);

		$img = $thumb->getOldImage();

		$found_dark = false;
		for ($dy = 5; $dy <= 30 && !$found_dark; $dy++)
		{
			for ($dx = 5; $dx <= 30 && !$found_dark; $dx++)
			{
				$rgba = $this->sample_pixel_rgba($img, 250 + $dx, 250 + $dy);
				if ($rgba['r'] < 50 && $rgba['g'] < 50 && $rgba['b'] < 50)
				{
					$found_dark = true;
				}
			}
		}

		self::assertTrue($found_dark,
			'Expected to find a dark shadow pixel offset from main text center');
	}

	public function test_background_pill_fills_region(): void
	{
		$thumb = $this->make_blank_thumb();
		$thumb->text('HELLO', 'center', [
			'size'       => 48,
			'color'      => '#000000',
			'background' => ['enabled' => true, 'color' => '#808080', 'padding' => 15, 'alpha' => 75],
			'font'       => $this->resolve_font_for_test(),
		]);

		$img = $thumb->getOldImage();

		$samples = [
			[175, 215],
			[325, 215],
			[175, 285],
			[325, 285],
		];

		$found_pill_pixel = false;
		foreach ($samples as [$x, $y])
		{
			$rgba = $this->sample_pixel_rgba($img, $x, $y);
			if ($rgba['r'] > 100 && $rgba['r'] < 220)
			{
				$found_pill_pixel = true;
				break;
			}
		}

		self::assertTrue($found_pill_pixel,
			'Expected to find a mid-gray pill pixel in one of the four pill corners');
	}

	public function test_line_height_changes_spacing(): void
	{
		$thumb_tight = $this->make_blank_thumb();
		$thumb_tight->text("AB\nCD", 'center', [
			'size'       => 48,
			'color'      => '#000000',
			'lineHeight' => 0.5,    // below the buffered floor — gives minimum spacing
			'font'       => $this->resolve_font_for_test(),
		]);

		$thumb_loose = $this->make_blank_thumb();
		$thumb_loose->text("AB\nCD", 'center', [
			'size'       => 48,
			'color'      => '#000000',
			'lineHeight' => 3.0,    // well above the floor — gives maximum spacing
			'font'       => $this->resolve_font_for_test(),
		]);

		$bg = ['r' => 255, 'g' => 255, 'b' => 255, 'a' => 0];

		$extent_tight = $this->find_text_vertical_extent($thumb_tight->getOldImage(), $bg);
		$extent_loose = $this->find_text_vertical_extent($thumb_loose->getOldImage(), $bg);

		self::assertGreaterThan($extent_tight, $extent_loose,
			"larger lineHeight should produce a taller text block. " .
			"Got tight={$extent_tight}px, loose={$extent_loose}px");
	}

	public function test_alpha_changes_opacity(): void
	{
		$thumb_solid = $this->make_blank_thumb();
		$thumb_solid->text('X', 'center', [
			'size'  => 96,
			'color' => '#000000',
			'alpha' => 100,
			'font'  => $this->resolve_font_for_test(),
		]);

		$thumb_trans = $this->make_blank_thumb();
		$thumb_trans->text('X', 'center', [
			'size'  => 96,
			'color' => '#000000',
			'alpha' => 20,
			'font'  => $this->resolve_font_for_test(),
		]);

		$solid_darkest = 255;
		$trans_darkest = 255;
		for ($dy = -40; $dy <= 40; $dy += 2)
		{
			for ($dx = -40; $dx <= 40; $dx += 2)
			{
				$rgba = $this->sample_pixel_rgba(
					$thumb_solid->getOldImage(), 250 + $dx, 250 + $dy
					);
				if ($rgba['r'] < $solid_darkest) $solid_darkest = $rgba['r'];
				$rgba = $this->sample_pixel_rgba(
					$thumb_trans->getOldImage(), 250 + $dx, 250 + $dy
					);
				if ($rgba['r'] < $trans_darkest) $trans_darkest = $rgba['r'];
			}
		}

		self::assertLessThan(30, $solid_darkest,
			"alpha=100 should produce near-pure black pixels. Got darkest R={$solid_darkest}");
		self::assertGreaterThan(150, $trans_darkest,
			"alpha=20 should produce light gray pixels (around R=200). Got darkest R={$trans_darkest}");
		self::assertLessThan($trans_darkest, $solid_darkest,
			"alpha=100 darkest should be less than alpha=20 darkest");
	}

	public function test_offset_shifts_text_position(): void
	{
		$thumb = $this->make_blank_thumb();
		$thumb->text('X', 'top-left', [
			'size'    => 48,
			'color'   => '#000000',
			'offsetX' => 50,
			'offsetY' => 50,
			'font'    => $this->resolve_font_for_test(),
		]);

		$img = $thumb->getOldImage();

		$topmost_y = null;
		for ($y = 45; $y < 150; $y++)
		{
			for ($x = 50; $x < 200; $x++)
			{
				$rgba = $this->sample_pixel_rgba($img, $x, $y);
				if ($rgba['r'] < 50 && $rgba['g'] < 50 && $rgba['b'] < 50)
				{
					$topmost_y = $y;
					break 2;
				}
			}
		}

		self::assertNotNull($topmost_y, 'Expected to find a text pixel in the offset region');
		self::assertGreaterThan(45, $topmost_y,
			"Text with offsetY=50 should have its topmost pixel below y=45. Got y={$topmost_y}");
	}

	public function test_bad_font_path_does_not_crash(): void
	{
		$thumb = $this->make_blank_thumb();
		$thumb->text('X', 'center', [
			'font'  => '/nonexistent/path/to/font.ttf',
			'size'  => 24,
			'color' => '#000000',
		]);
		self::assertSame(500, $thumb->getCurrentDimensions()['width']);
	}

	public function test_font_family_name_resolution(): void
	{
		$fc = trim((string) @shell_exec('command -v fc-match 2>/dev/null'));
		if ($fc === '')
		{
			$this->markTestSkipped('fontconfig (fc-match) not available');
		}

		$thumb = $this->make_blank_thumb();
		$thumb->text('X', 'center', [
			'font'  => 'sans-serif',
			'size'  => 24,
			'color' => '#000000',
		]);
		self::assertSame(500, $thumb->getCurrentDimensions()['width']);
	}

	public function test_null_font_does_not_throw(): void
	{
		$thumb = $this->make_blank_thumb();
		$thumb->text('X', 'center', [
			'font'  => null,
			'size'  => 24,
			'color' => '#000000',
		]);
		self::assertSame(500, $thumb->getCurrentDimensions()['width']);
	}

	// ============================================================
	// Helpers
	// ============================================================

	private function make_blank_thumb(): Imagick
	{
		$path = $this->create_blank_test_image();
		return new Imagick($path);
	}

	private function create_blank_test_image(): string
	{
		if ($this->blank_test_image_path !== null && is_file($this->blank_test_image_path))
		{
			return $this->blank_test_image_path;
		}

		$path = sys_get_temp_dir() . '/phpthumb_blank_test.png';

		$img = new \Imagick();
		$img->newImage(500, 500, new \ImagickPixel('white'));
		$img->setImageFormat('png');
		$img->writeImage($path);
		$img->clear();
		$img->destroy();

		$this->blank_test_image_path = $path;

		return $path;
	}

	/**
	 * @return array{r: int, g: int, b: int, a: int}
	 */
	private function sample_pixel_rgba(\Imagick $img, int $x, int $y): array
	{
		$pixel = $img->getImagePixelColor($x, $y);
		$color = $pixel->getColor();
		return [
			'r' => (int) $color['r'],
			'g' => (int) $color['g'],
			'b' => (int) $color['b'],
			'a' => (int) $color['a'],
		];
	}

	/**
	 * @param array{r: int, g: int, b: int, a: int} $a
	 * @param array{r: int, g: int, b: int, a: int} $b
	 */
	/**
	 * @param array{r: int, g: int, b: int, a: int} $a
	 * @param array{r: int, g: int, b: int, a: int} $b
	 */
	private function pixels_close(array $a, array $b, int $tolerance = 30): bool
	{
		return abs($a['r'] - $b['r']) <= $tolerance
		&& abs($a['g'] - $b['g']) <= $tolerance
		&& abs($a['b'] - $b['b']) <= $tolerance;
	}

	/**
	 * @param array{r: int, g: int, b: int, a: int} $bg
	 */
	/**
	 * @param array{r: int, g: int, b: int, a: int} $bg
	 */
	private function find_leftmost_text_x(\Imagick $img, int $y_min, int $y_max, array $bg): int
	{
		for ($x = 0; $x < 500; $x++)
		{
			for ($y = $y_min; $y <= $y_max; $y++)
			{
				$pixel = $this->sample_pixel_rgba($img, $x, $y);
				if (!$this->pixels_close($pixel, $bg, 30))
				{
					return $x;
				}
			}
		}
		self::fail("No text pixels found in y range {$y_min}-{$y_max}");
	}

	/**
	 * @param array{r: int, g: int, b: int, a: int} $bg
	 */
	/**
	 * @param array{r: int, g: int, b: int, a: int} $bg
	 */
	private function find_rightmost_text_x(\Imagick $img, int $y_min, int $y_max, array $bg): int
	{
		for ($x = 499; $x >= 0; $x--)
		{
			for ($y = $y_min; $y <= $y_max; $y++)
			{
				$pixel = $this->sample_pixel_rgba($img, $x, $y);
				if (!$this->pixels_close($pixel, $bg, 30))
				{
					return $x;
				}
			}
		}
		self::fail("No text pixels found in y range {$y_min}-{$y_max}");
	}

	/**
	 * @param array{r: int, g: int, b: int, a: int} $bg
	 */
	private function count_non_background_pixels(
		\Imagick $img, int $x_min, int $x_max, int $y_min, int $y_max, array $bg
		): int
		{
			$count = 0;
			for ($y = $y_min; $y <= $y_max; $y++)
			{
				for ($x = $x_min; $x <= $x_max; $x++)
				{
					$pixel = $this->sample_pixel_rgba($img, $x, $y);
					if (!$this->pixels_close($pixel, $bg, 30))
					{
						$count++;
					}
				}
			}
			return $count;
	}

	/**
	 * @param array{r: int, g: int, b: int, a: int} $bg
	 */
	private function find_text_vertical_extent(\Imagick $img, array $bg): int
	{
		$top = null;
		$bot = null;

		for ($y = 0; $y < 500; $y++)
		{
			for ($x = 0; $x < 500; $x++)
			{
				$pixel = $this->sample_pixel_rgba($img, $x, $y);
				if (!$this->pixels_close($pixel, $bg, 30))
				{
					if ($top === null) $top = $y;
					$bot = $y;
					break;
				}
			}
		}

		if ($top === null || $bot === null)
		{
			self::fail("No text pixels found in image");
		}

		return $bot - $top;
	}

	private function hash_pixels(\Imagick $img, int $x_min, int $x_max, int $y_min, int $y_max): string
	{
		$bytes = '';
		for ($y = $y_min; $y <= $y_max; $y++)
		{
			for ($x = $x_min; $x <= $x_max; $x++)
			{
				$pixel = $this->sample_pixel_rgba($img, $x, $y);
				$bytes .= chr($pixel['r']) . chr($pixel['g']) . chr($pixel['b']);
			}
		}
		return md5($bytes);
	}

	private function resolve_font_for_test(): ?string
	{
		$ttf = $this->find_system_ttf();
		if ($ttf !== null)
		{
			return $ttf;
		}

		$fc = trim((string) @shell_exec('command -v fc-match 2>/dev/null'));
		if ($fc !== '')
		{
			$path = trim((string) @shell_exec('fc-match -f "%{file}" 2>/dev/null'));
			if ($path !== '' && is_file($path))
			{
				return $path;
			}
		}

		return null;
	}

	private function find_system_ttf(): ?string
	{
		$candidates = [
			'/usr/share/fonts/dejavu/DejaVuSans.ttf',
			'/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf',
			'/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
			'/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
			'/usr/share/fonts/TTF/DejaVuSans.ttf',
			'/usr/share/fonts/TTF/DejaVuSans-Bold.ttf',
			'/Library/Fonts/Arial.ttf',
			'/System/Library/Fonts/Helvetica.ttc',
			'C:\\Windows\\Fonts\\arial.ttf',
		];

		foreach ($candidates as $path)
		{
			if (is_file($path))
			{
				return $path;
			}
		}

		return null;
	}
}

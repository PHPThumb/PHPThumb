<?php
namespace PHPThumb\Tests;

use InvalidArgumentException;
use PHPThumb\GD;
use PHPUnit\Framework\TestCase;

class GDBorderTest extends TestCase
{
	protected GD $thumb;

	protected function setUp(): void
	{
		$this->thumb = new GD(__DIR__ . '/../../resources/test.jpg');
	}

	public function test_border_returns_self(): void
	{
		$result = $this->thumb->border(10);
		self::assertInstanceOf(GD::class, $result);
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

		$rgb = imagecolorat($this->thumb->getOldImage(), 0, 0);
		$r = ($rgb >> 16) & 0xFF;
		$g = ($rgb >> 8)  & 0xFF;
		$b = $rgb & 0xFF;

		self::assertSame(255, $r);
		self::assertSame(0,   $g);
		self::assertSame(0,   $b);
	}

	public function test_border_color_at_all_corners(): void
	{
		$this->thumb->border(20, [0, 255, 0]);
		$img = $this->thumb->getOldImage();
		$w = imagesx($img);
		$h = imagesy($img);

		foreach ([
			[0,	 0],
			[$w - 1, 0],
			[0,	 $h - 1],
			[$w - 1, $h - 1],
		] as [$x, $y])
		{
			$rgb = imagecolorat($img, $x, $y);
			$r = ($rgb >> 16) & 0xFF;
			$g = ($rgb >> 8)  & 0xFF;
			$b = $rgb & 0xFF;

			self::assertSame(0,   $r, "R at ($x,$y)");
			self::assertSame(255, $g, "G at ($x,$y)");
			self::assertSame(0,   $b, "B at ($x,$y)");
		}
	}

	public function test_border_preserves_center(): void
	{
		$before_rgb = imagecolorat($this->thumb->getOldImage(), 250, 187);

		$this->thumb->border(20, '#000000');

		$after_rgb = imagecolorat($this->thumb->getOldImage(), 270, 207);

		self::assertSame($before_rgb, $after_rgb);
	}

	public function test_border_preserves_transparency_for_png(): void
	{
		$path = $this->create_transparent_png();
		$thumb = new GD($path);

		$before_color = imagecolorat($thumb->getOldImage(), 25, 25);

		self::assertNotFalse($before_color);

		$before = imagecolorsforindex($thumb->getOldImage(), $before_color);
		self::assertGreaterThan(100, (int) $before['alpha'], 'fixture must contain a transparent pixel');

		$thumb->border(10, '#FF0000');

		$img = $thumb->getOldImage();

		// The original pixel moves to (35, 35) after a 10px border.
		$after_color = imagecolorat($img, 35, 35);

		self::assertNotFalse($after_color);

		$after = imagecolorsforindex($img, $after_color);
		self::assertEqualsWithDelta(
			(int) $before['alpha'],
			(int) $after['alpha'],
			2,
			'the transparent centre must stay transparent'
			);

		$corner_color = imagecolorat($img, 0, 0);

		self::assertNotFalse($corner_color);

		$corner = imagecolorsforindex($img, $corner_color);
		self::assertSame(0, (int) $corner['alpha'], 'the border frame must be opaque');
	}

	/**
	 * Builds a 50x50 fully-transparent PNG in the temp directory.
	 */
	private function create_transparent_png(): string
	{
		$path = sys_get_temp_dir() . '/phpthumb_gd_border_alpha_' . getmypid() . '.png';

		$im = imagecreatetruecolor(50, 50);
		imagealphablending($im, false);
		imagesavealpha($im, true);
		$transparent = imagecolorallocatealpha($im, 0, 0, 0, 127);

		self::assertNotFalse($transparent);

		imagefilledrectangle($im, 0, 0, 49, 49, $transparent);
		imagepng($im, $path);

		return $path;
	}

	public function test_border_accepts_hex_short(): void
	{
		$this->thumb->border(5, '#fff');
		$rgb = imagecolorat($this->thumb->getOldImage(), 0, 0);
		self::assertSame(255, ($rgb >> 16) & 0xFF);
		self::assertSame(255, ($rgb >> 8)  & 0xFF);
		self::assertSame(255, $rgb & 0xFF);
	}

	public function test_border_accepts_hex_without_hash(): void
	{
		$this->thumb->border(5, 'ff8800');
		$rgb = imagecolorat($this->thumb->getOldImage(), 0, 0);
		self::assertSame(0xFF, ($rgb >> 16) & 0xFF);
		self::assertSame(0x88, ($rgb >> 8)  & 0xFF);
		self::assertSame(0x00, $rgb & 0xFF);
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

		self::assertInstanceOf(GD::class, $result);
		self::assertSame(220, $this->thumb->getCurrentDimensions()['width']);
	}

	public function test_border_default_color_is_black(): void
	{
		$this->thumb->border(5);
		$rgb = imagecolorat($this->thumb->getOldImage(), 0, 0);
		self::assertSame(0, ($rgb >> 16) & 0xFF);
		self::assertSame(0, ($rgb >> 8)  & 0xFF);
		self::assertSame(0, $rgb & 0xFF);
	}
}

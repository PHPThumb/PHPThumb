<?php
namespace PHPThumb\Tests;

use InvalidArgumentException;
use PHPThumb\GD;
use RuntimeException;
use PHPUnit\Framework\TestCase;

class GDOutputTest extends TestCase
{
	protected GD $thumb;

	protected function setUp(): void
	{
		$this->thumb = new GD(__DIR__ . '/../../resources/test.jpg');
	}

	public function test_save_jpeg(): void
	{
		$temp_file = __DIR__ . '/../../resources/gd_output.jpg';

		try
		{
			$this->thumb->save($temp_file);

			self::assertFileExists($temp_file);

			$info = getimagesize($temp_file);

			self::assertNotFalse($info);
			self::assertSame(IMAGETYPE_JPEG, $info[2]);
			self::assertSame(500, $info[0]);
			self::assertSame(375, $info[1]);
		}
		finally
		{
			if (is_file($temp_file))
			{
				unlink($temp_file);
			}
		}
	}

	public function test_save_png(): void
	{
		$temp_file = __DIR__ . '/../../resources/gd_output.png';

		try
		{
			$this->thumb->save($temp_file, 'PNG');

			self::assertFileExists($temp_file);

			$info = getimagesize($temp_file);

			self::assertNotFalse($info);
			self::assertSame(IMAGETYPE_PNG, $info[2]);
		}
		finally
		{
			if (is_file($temp_file))
			{
				unlink($temp_file);
			}
		}
	}

	public function test_save_webp(): void
	{
		if (!function_exists('imagewebp'))
		{
			$this->markTestSkipped('ext-gd was built without WebP support');
		}

		$temp_file = __DIR__ . '/../../resources/gd_output.webp';

		try
		{
			$this->thumb->save($temp_file, 'WEBP');

			self::assertFileExists($temp_file);

			$info = getimagesize($temp_file);

			self::assertNotFalse($info);
			self::assertSame(IMAGETYPE_WEBP, $info[2]);
		}
		finally
		{
			if (is_file($temp_file))
			{
				unlink($temp_file);
			}
		}
	}

	public function test_save_gif(): void
	{
		$temp_file = __DIR__ . '/../../resources/gd_output.gif';

		try
		{
			$this->thumb->save($temp_file, 'GIF');

			self::assertFileExists($temp_file);

			$info = getimagesize($temp_file);

			self::assertNotFalse($info);
			self::assertSame(IMAGETYPE_GIF, $info[2]);
		}
		finally
		{
			if (is_file($temp_file))
			{
				unlink($temp_file);
			}
		}
	}

	public function test_save_rejects_an_unknown_format(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->thumb->save(__DIR__ . '/../../resources/gd_output.tga', 'TGA');
	}

	public function test_save_unwritable_directory(): void
	{
		$this->expectException(RuntimeException::class);
		$this->thumb->save('/this/path/does/not/exist/output.jpg');
	}

	public function test_save_preserves_the_source_format_by_default(): void
	{
		$temp_file = __DIR__ . '/../../resources/gd_preserve.jpg';

		try
		{
			$this->thumb->save($temp_file);

			$reloaded = new GD($temp_file);
			self::assertSame('JPEG', $reloaded->getFormat());
			self::assertSame(500, $reloaded->getCurrentDimensions()['width']);
		}
		finally
		{
			if (is_file($temp_file))
			{
				unlink($temp_file);
			}
		}
	}

	public function test_get_image_as_string_returns_jpeg_bytes(): void
	{
		$data = $this->thumb->getImageAsString();

		self::assertNotEmpty($data);
		// JPEG starts with the magic bytes FF D8 FF
		self::assertSame("\xFF\xD8\xFF", substr($data, 0, 3));
	}

	public function test_show_writes_the_image_to_the_output_buffer(): void
	{
		ob_start();
		$this->thumb->show(true);
		$output = ob_get_clean();

		self::assertNotEmpty($output);
		self::assertNotFalse($output);
		self::assertSame("\xFF\xD8\xFF", substr($output, 0, 3));
	}

	public function test_lower_quality_produces_a_smaller_jpeg(): void
	{
		$low  = __DIR__ . '/../../resources/gd_quality_low.jpg';
		$high = __DIR__ . '/../../resources/gd_quality_high.jpg';

		try
		{
			$thumb_low = new GD(__DIR__ . '/../../resources/test.jpg');
			$thumb_low->setOptions(['jpegQuality' => 10]);
			$thumb_low->save($low, 'JPEG');

			$thumb_high = new GD(__DIR__ . '/../../resources/test.jpg');
			$thumb_high->setOptions(['jpegQuality' => 95]);
			$thumb_high->save($high, 'JPEG');

			self::assertLessThan(
				filesize($high),
				filesize($low),
				'jpegQuality=10 must produce a smaller file than jpegQuality=95'
				);
		}
		finally
		{
			foreach ([$low, $high] as $file)
			{
				if (is_file($file))
				{
					unlink($file);
				}
			}
		}
	}

	public function test_quality_preset_off_falls_back_to_the_codec_default(): void
	{
		// 'off' maps to a null quality, which GD signals as -1 ("use the
		// codec default"). The file must still be a valid JPEG.
		$temp_file = __DIR__ . '/../../resources/gd_quality_off.jpg';

		try
		{
			$this->thumb->setQualityPreset('off');
			$this->thumb->save($temp_file, 'JPEG');

			self::assertFileExists($temp_file);

			$info = getimagesize($temp_file);

			self::assertNotFalse($info);
			self::assertSame(IMAGETYPE_JPEG, $info[2]);
		}
		finally
		{
			if (is_file($temp_file))
			{
				unlink($temp_file);
			}
		}
	}
}
<?php
namespace PHPThumb\Tests;

use Imagick as ImagickExt;
use InvalidArgumentException;
use PHPThumb\Imagick;
use RuntimeException;
use PHPUnit\Framework\TestCase;

class ImagickOutputTest extends TestCase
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

	public function test_save_jpeg(): void
	{
		$temp_file = __DIR__ . '/../../resources/imagick_output.jpg';
		$this->thumb->save($temp_file);

		self::assertFileExists($temp_file);

		$info = getimagesize($temp_file);

		self::assertNotFalse($info);
		self::assertSame(IMAGETYPE_JPEG, $info[2]);

		unlink($temp_file);
	}

	public function test_save_png(): void
	{
		$temp_file = __DIR__ . '/../../resources/imagick_output.png';
		$this->thumb->save($temp_file, 'PNG');

		self::assertFileExists($temp_file);

		$info = getimagesize($temp_file);

		self::assertNotFalse($info);
		self::assertSame(IMAGETYPE_PNG, $info[2]);

		unlink($temp_file);
	}

	public function test_save_webp(): void
	{
		$temp_file = __DIR__ . '/../../resources/imagick_output.webp';
		$this->thumb->save($temp_file, 'WEBP');

		self::assertFileExists($temp_file);

		$info = getimagesize($temp_file);

		self::assertNotFalse($info);
		self::assertSame(IMAGETYPE_WEBP, $info[2]);

		unlink($temp_file);
	}

	public function test_save_gif(): void
	{
		$temp_file = __DIR__ . '/../../resources/imagick_output.gif';
		$this->thumb->save($temp_file, 'GIF');

		self::assertFileExists($temp_file);

		$info = getimagesize($temp_file);

		self::assertNotFalse($info);
		self::assertSame(IMAGETYPE_GIF, $info[2]);

		unlink($temp_file);
	}

	public function test_save_unwritable_directory(): void
	{
		$this->expectException(RuntimeException::class);
		$this->thumb->save('/this/path/does/not/exist/output.jpg');
	}

	public function test_get_image_as_string(): void
	{
		$this->thumb->resize(100, 100);

		$image_data = $this->thumb->getImageAsString();

		self::assertNotEmpty($image_data);
		// JPEG starts with the magic bytes FF D8 FF
		self::assertSame("\xFF\xD8\xFF", substr($image_data, 0, 3));
	}

	public function test_save_with_quality(): void
	{
		$temp_file = __DIR__ . '/../../resources/imagick_output_quality.jpg';

		$this->thumb->setOptions(['jpegQuality' => 50]);
		$this->thumb->resize(100, 100);
		$this->thumb->save($temp_file, 'JPEG');

		self::assertFileExists($temp_file);

		// Verify the saved file is a valid JPEG of expected dimensions
		$reloaded = new ImagickExt($temp_file);
		self::assertEquals(100, $reloaded->getImageWidth());
		self::assertEqualsWithDelta(75, $reloaded->getImageHeight(), 1);

		unlink($temp_file);
	}

	public function test_save_preserves_format(): void
	{
		$temp_file = __DIR__ . '/../../resources/imagick_preserve.jpg';

		$this->thumb->resize(100, 100);
		$this->thumb->save($temp_file);

		$reloaded = new Imagick($temp_file);
		self::assertSame('JPEG', $reloaded->getFormat());

		unlink($temp_file);
	}

	public function test_save_creates_valid_image(): void
	{
		$temp_file = __DIR__ . '/../../resources/imagick_roundtrip.png';

		$this->thumb->save($temp_file, 'PNG');

		$reloaded = new Imagick($temp_file);
		self::assertSame(500, $reloaded->getCurrentDimensions()['width']);
		self::assertSame(375, $reloaded->getCurrentDimensions()['height']);

		unlink($temp_file);
	}
}
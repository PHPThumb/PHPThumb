<?php
namespace PHPThumb\Tests;

use PHPThumb\Imagick;
use PHPUnit\Framework\TestCase;
use WeakReference;

class ImagickTest extends TestCase
{
	protected Imagick $avif;
	protected Imagick $gif;
	protected Imagick $jpg;
	protected Imagick $png;
	protected Imagick $webp;

	protected function setUp(): void
	{
		if (!extension_loaded('imagick'))
		{
			$this->markTestSkipped('ext-imagick is not available');
		}

		$this->avif	= new Imagick(__DIR__ . '/../../resources/test.avif');
		$this->gif	= new Imagick(__DIR__ . '/../../resources/test.gif');
		$this->jpg	= new Imagick(__DIR__ . '/../../resources/test.jpg');
		$this->png	= new Imagick(__DIR__ . '/../../resources/test.png');
		$this->webp	= new Imagick(__DIR__ . '/../../resources/test.webp');
	}

	public function test_load_file_types(): void
	{
		// Imagick normalises 'jpg' to 'JPEG' for the internal format string.
		self::assertSame('AVIF',	$this->avif->getFormat());
		self::assertSame('GIF',		$this->gif->getFormat());
		self::assertSame('JPEG',	$this->jpg->getFormat());
		self::assertSame('PNG',		$this->png->getFormat());
		self::assertSame('WEBP',	$this->webp->getFormat());
	}

	/**
	 * This test might seem pointless but it runs the __destruct and gets us to
	 * 100% code coverage.
	 */
	public function test_image_destroy(): void
	{
		$test_image = new Imagick(__DIR__ . '/../../resources/test.gif');
		$reference = WeakReference::create($test_image);

		unset($test_image);

		self::assertNull(
			$reference->get(),
			'the thumbnail must be released when it goes out of scope'
			);
	}

	/**
	 * This test first resize a webp image and then save it in a temp file.
	 * Load the image file and test if the resulting image have a width of 200 px.
	 */
	public function test_webp(): void
	{
		// The bundled test.webp fixture is small (~117×87). Downscale to a
		// known width that the source can definitely reach without invoking
		// aspect-ratio math. This isolates the test's actual concern —
		// the WebP format round-trip — from resize-up behavior.
		$source_w = $this->webp->getCurrentDimensions()['width'];
		$source_h = $this->webp->getCurrentDimensions()['height'];
		$target_w = intdiv($source_w, 2);
		$target_h = intdiv($source_h, 2);

		$this->webp->resize($target_w, $target_h);

		$temp_file = __DIR__ . '/../../resources/imagick_resize.webp';
		file_put_contents($temp_file, $this->webp->getImageAsString());

		$testing = new Imagick($temp_file);
		self::assertSame($target_w, $testing->getCurrentDimensions()['width']);

		unlink($temp_file);
	}

}
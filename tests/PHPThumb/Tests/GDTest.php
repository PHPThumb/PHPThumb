<?php
namespace PHPThumb\Tests;

use PHPThumb\GD;
use PHPUnit\Framework\TestCase;
use WeakReference;

class GDTest extends TestCase
{
	protected GD $avif;
	protected GD $gif;
	protected GD $jpg;
	protected GD $png;
	protected GD $webp;

	protected function setUp(): void
	{
		$this->avif	= new GD(__DIR__ . '/../../resources/test.avif');
		$this->gif	= new GD(__DIR__ . '/../../resources/test.gif');
		$this->jpg	= new GD(__DIR__ . '/../../resources/test.jpg');
		$this->png	= new GD(__DIR__ . '/../../resources/test.png');
		$this->webp	= new GD(__DIR__ . '/../../resources/test.webp');
	}

	public function test_load_file_types(): void
	{
		self::assertSame('AVIF',	$this->avif->getFormat());
		self::assertSame('GIF',		$this->gif->getFormat());
		self::assertSame('JPEG',		$this->jpg->getFormat());
		self::assertSame('PNG',		$this->png->getFormat());
		self::assertSame('WEBP',	$this->webp->getFormat());
	}

	/**
	 * This test might seem pointless but it runs the __destruct and gets us to
	 * 100% code coverage.
	 */
	public function test_image_destroy(): void
	{
		$test_image = new GD(__DIR__ . '/../../resources/test.gif');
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
		$this->webp->adaptiveResize(200, 200);
		$temp_file = __DIR__. '/../../resources/resize.webp';
		$handle   = fopen($temp_file, 'w');

		self::assertNotFalse($handle);

		fwrite($handle, $this->webp->getImageAsString());
		fclose($handle);
		$testing = new GD($temp_file);
		self::assertSame(200, $testing->getCurrentDimensions()['width']);
		unlink($temp_file);
	}
}

<?php

namespace PHPThumb\Tests;

use InvalidArgumentException;
use PHPThumb\GD;
use PHPUnit\Framework\TestCase;

class GDLoadTest extends TestCase
{
	protected GD $thumb;

	protected function setUp():void
	{
		$this->thumb = new GD(__DIR__ . '/../../resources/test.jpg');
	}

	public function test_load_file(): void
	{
		self::assertSame(['width' => 500, 'height' => 375], $this->thumb->getCurrentDimensions());
		self::assertSame([
			'resizeUp'              => false,
			'avifQuality'           => 100,
			'jpegQuality'           => 100,
			'webpQuality'           => 100,
			'correctPermissions'    => false,
			'preserveAlpha'         => true,
			'alphaMaskColor'        => [255, 255, 255],
			'preserveTransparency'  => true,
			'transparencyMaskColor' => [0, 0, 0],
			'interlace'             => null,
			'sharpenAmount'         => 50,
			'textFont'              => null,
			'textDefaultSize'       => 12,
		], $this->thumb->getOptions());

		self::assertSame('JPEG', $this->thumb->getFormat());
		self::assertSame(__DIR__ . '/../../resources/test.jpg', $this->thumb->getFileName());
	}

	public function test_set_format(): void
	{
		$this->thumb->setFormat('PNG');
		self::assertSame('PNG', $this->thumb->getFormat());
	}

	public function test_set_file_name(): void
	{
		$this->thumb->setFilename('mytest.jpg');
		self::assertSame('mytest.jpg', $this->thumb->getFilename());
	}

	public function test_load_external_image(): void
	{
		if (!getenv('RUN_NETWORK_TESTS'))
		{
			$this->markTestSkipped(
				'Network tests are disabled (set RUN_NETWORK_TESTS=1 to enable). ' .
				'Note: the previous Gravatar fixture URL has been retired upstream.'
				);
		}

		$remote_thumb = new GD('https://raw.githubusercontent.com/PHPThumb/PHPThumb/master/tests/resources/test.jpg');
		self::assertTrue($remote_thumb->getIsRemoteImage());
	}

	public function test_nonexistent_file(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$madeup_thumb = new GD('nosuchimage.jpg');
	}
}

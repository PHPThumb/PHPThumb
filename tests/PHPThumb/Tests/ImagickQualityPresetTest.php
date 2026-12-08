<?php
namespace PHPThumb\Tests;

use InvalidArgumentException;
use PHPThumb\Imagick;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The Imagick backend can encode JPEG XL, so a quality preset must expand
 * to all four per-format quality options.
 */
class ImagickQualityPresetTest extends TestCase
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

	public function test_set_quality_preset_returns_self(): void
	{
		self::assertInstanceOf(Imagick::class, $this->thumb->setQualityPreset('medium'));
	}

	/**
	 * @param array{jpegQuality: int|null, webpQuality: int|null, avifQuality: int|null, jxlQuality: int|null} $expected
	 */
	#[DataProvider('preset_option_provider')]
	public function test_set_quality_preset_applies_the_backend_options(string $preset, array $expected): void
	{
		$this->thumb->setQualityPreset($preset);

		$options = $this->thumb->getOptions();

		foreach ($expected as $key => $value)
		{
			self::assertArrayHasKey($key, $options);
			self::assertSame($value, $options[$key], "option '{$key}' for preset '{$preset}'");
		}
	}

	/**
	 * @return array<string, array{0: string, 1: array{jpegQuality: int|null, webpQuality: int|null, avifQuality: int|null, jxlQuality: int|null}}>
	 */
	public static function preset_option_provider(): array
	{
		return [
			'max' => [
				'max',
				[
					'jpegQuality' => 100,
					'webpQuality' => 100,
					'avifQuality' => 100,
					'jxlQuality'  => 100,
				],
			],
			'high' => [
				'high',
				[
					'jpegQuality' => 90,
					'webpQuality' => 88,
					'avifQuality' => 65,
					'jxlQuality'  => 90,
				],
			],
			'medium' => [
				'medium',
				[
					'jpegQuality' => 80,
					'webpQuality' => 78,
					'avifQuality' => 50,
					'jxlQuality'  => 78,
				],
			],
			'low' => [
				'low',
				[
					'jpegQuality' => 65,
					'webpQuality' => 62,
					'avifQuality' => 35,
					'jxlQuality'  => 62,
				],
			],
			'off' => [
				'off',
				[
					'jpegQuality' => null,
					'webpQuality' => null,
					'avifQuality' => null,
					'jxlQuality'  => null,
				],
			],
		];
	}

	public function test_imagick_backend_receives_a_jxl_quality_option(): void
	{
		$this->thumb->setQualityPreset('max');

		self::assertArrayHasKey('jxlQuality', $this->thumb->getOptions());
		self::assertSame(100, $this->thumb->getOptions()['jxlQuality']);
	}

	public function test_quality_preset_can_be_passed_to_the_constructor(): void
	{
		$thumb = new Imagick(
			__DIR__ . '/../../resources/test.jpg',
			['qualityPreset' => 'high']
			);

		$options = $thumb->getOptions();

		self::assertSame(90, $options['jpegQuality']);
		self::assertSame(88, $options['webpQuality']);
		self::assertSame(65, $options['avifQuality']);
		self::assertSame(90, $options['jxlQuality']);
	}

	public function test_quality_preset_can_be_passed_to_set_options(): void
	{
		$this->thumb->setOptions(['qualityPreset' => 'low']);

		$options = $this->thumb->getOptions();

		self::assertSame(65, $options['jpegQuality']);
		self::assertSame(62, $options['webpQuality']);
		self::assertSame(35, $options['avifQuality']);
		self::assertSame(62, $options['jxlQuality']);
	}

	public function test_an_explicit_quality_option_wins_over_the_preset(): void
	{
		$this->thumb->setOptions([
			'qualityPreset' => 'low',
			'jpegQuality'   => 42,
		]);

		self::assertSame(42, $this->thumb->getOptions()['jpegQuality']);
	}

	public function test_quality_preset_does_not_clobber_unrelated_options(): void
	{
		$this->thumb->setOptions(['resizeUp' => true]);
		$this->thumb->setQualityPreset('medium');

		$options = $this->thumb->getOptions();

		self::assertTrue($options['resizeUp']);
		self::assertSame(80, $options['jpegQuality']);
	}

	public function test_quality_preset_is_not_left_behind_as_an_option(): void
	{
		$this->thumb->setOptions(['qualityPreset' => 'medium']);

		self::assertArrayNotHasKey('qualityPreset', $this->thumb->getOptions());
	}

	public function test_set_quality_preset_rejects_unknown_preset(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->thumb->setQualityPreset('ultra');
	}

	public function test_quality_preset_option_rejects_unknown_preset(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->thumb->setOptions(['qualityPreset' => 'ultra']);
	}

	public function test_lower_quality_produces_a_smaller_jpeg(): void
	{
		$low  = __DIR__ . '/../../resources/imagick_quality_low.jpg';
		$high = __DIR__ . '/../../resources/imagick_quality_high.jpg';

		try
		{
			$thumb_low = new Imagick(__DIR__ . '/../../resources/test.jpg');
			$thumb_low->setOptions(['jpegQuality' => 10]);
			$thumb_low->save($low, 'JPEG');

			$thumb_high = new Imagick(__DIR__ . '/../../resources/test.jpg');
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
}
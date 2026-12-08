<?php
namespace PHPThumb\Tests;

use InvalidArgumentException;
use PHPThumb\GD;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The GD backend has no JPEG XL codec, so it must never receive a
 * 'jxlQuality' option — not even from a preset that defines one.
 */
class GDQualityPresetTest extends TestCase
{
	protected GD $thumb;

	protected function setUp(): void
	{
		$this->thumb = new GD(__DIR__ . '/../../resources/test.jpg');
	}

	public function test_set_quality_preset_returns_self(): void
	{
		self::assertInstanceOf(GD::class, $this->thumb->setQualityPreset('medium'));
	}

	/**
	 * @param array{jpegQuality: int|null, webpQuality: int|null, avifQuality: int|null} $expected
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
	 * @return array<string, array{0: string, 1: array{jpegQuality: int|null, webpQuality: int|null, avifQuality: int|null}}>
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
				],
			],
			'high' => [
				'high',
				[
					'jpegQuality' => 90,
					'webpQuality' => 88,
					'avifQuality' => 65,
				],
			],
			'medium' => [
				'medium',
				[
					'jpegQuality' => 80,
					'webpQuality' => 78,
					'avifQuality' => 50,
				],
			],
			'low' => [
				'low',
				[
					'jpegQuality' => 65,
					'webpQuality' => 62,
					'avifQuality' => 35,
				],
			],
			'off' => [
				'off',
				[
					'jpegQuality' => null,
					'webpQuality' => null,
					'avifQuality' => null,
				],
			],
		];
	}

	public function test_gd_backend_never_receives_a_jxl_quality_option(): void
	{
		$this->thumb->setQualityPreset('max');

		self::assertArrayNotHasKey('jxlQuality', $this->thumb->getOptions());
	}

	public function test_quality_preset_can_be_passed_to_the_constructor(): void
	{
		$thumb = new GD(
			__DIR__ . '/../../resources/test.jpg',
			['qualityPreset' => 'high']
			);

		$options = $thumb->getOptions();

		self::assertSame(90, $options['jpegQuality']);
		self::assertSame(88, $options['webpQuality']);
		self::assertSame(65, $options['avifQuality']);
	}

	public function test_quality_preset_can_be_passed_to_set_options(): void
	{
		$this->thumb->setOptions(['qualityPreset' => 'low']);

		$options = $this->thumb->getOptions();

		self::assertSame(65, $options['jpegQuality']);
		self::assertSame(62, $options['webpQuality']);
		self::assertSame(35, $options['avifQuality']);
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
}
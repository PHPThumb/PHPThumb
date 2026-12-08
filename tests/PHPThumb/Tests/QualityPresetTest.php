<?php
namespace PHPThumb\Tests;

use InvalidArgumentException;
use PHPThumb\PHPThumb;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Covers the shared, backend-agnostic quality-preset API that lives on
 * the abstract PHPThumb base class.
 */
class QualityPresetTest extends TestCase
{
	public function test_quality_presets_constant_lists_every_preset(): void
	{
		self::assertSame(
			['off', 'max', 'high', 'medium', 'low'],
			array_keys(PHPThumb::QUALITY_PRESETS)
			);
	}

	public function test_get_quality_presets_returns_the_preset_names(): void
	{
		self::assertSame(
			['off', 'max', 'high', 'medium', 'low'],
			PHPThumb::getQualityPresets()
			);
		self::assertSame(array_keys(PHPThumb::QUALITY_PRESETS), PHPThumb::getQualityPresets());
	}

	/**
	 * @param array{jpeg: int|null, webp: int|null, avif: int|null, jxl: int|null} $expected
	 */
	#[DataProvider('preset_provider')]
	public function test_get_quality_preset_returns_the_per_format_matrix(string $preset, array $expected): void
	{
		self::assertSame($expected, PHPThumb::getQualityPreset($preset));
	}

	/**
	 * @return array<string, array{0: string, 1: array{jpeg: int|null, webp: int|null, avif: int|null, jxl: int|null}}>
	 */
	public static function preset_provider(): array
	{
		return [
			'off' => [
				'off',
				[
					'jpeg' => null,
					'webp' => null,
					'avif' => null,
					'jxl'  => null,
				],
			],
			'max' => [
				'max',
				[
					'jpeg' => 100,
					'webp' => 100,
					'avif' => 100,
					'jxl'  => 100,
				],
			],
			'high' => [
				'high',
				[
					'jpeg' => 90,
					'webp' => 88,
					'avif' => 65,
					'jxl'  => 90,
				],
			],
			'medium' => [
				'medium',
				[
					'jpeg' => 80,
					'webp' => 78,
					'avif' => 50,
					'jxl'  => 78,
				],
			],
			'low' => [
				'low',
				[
					'jpeg' => 65,
					'webp' => 62,
					'avif' => 35,
					'jxl'  => 62,
				],
			],
		];
	}

	public function test_get_quality_preset_is_case_and_whitespace_insensitive(): void
	{
		$expected = PHPThumb::getQualityPreset('medium');

		self::assertSame($expected, PHPThumb::getQualityPreset('MEDIUM'));
		self::assertSame($expected, PHPThumb::getQualityPreset('Medium'));
		self::assertSame($expected, PHPThumb::getQualityPreset('  medium  '));
	}

	public function test_get_quality_preset_rejects_unknown_preset(): void
	{
		$this->expectException(InvalidArgumentException::class);
		PHPThumb::getQualityPreset('ultra');
	}

	public function test_unknown_preset_message_lists_the_known_presets(): void
	{
		$this->expectExceptionMessage('Unknown quality preset');
		PHPThumb::getQualityPreset('ultra');
	}
}
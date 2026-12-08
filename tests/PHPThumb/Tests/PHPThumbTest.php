<?php
namespace PHPThumb\Tests;

use InvalidArgumentException;
use PHPThumb\PHPThumb;
use PHPUnit\Framework\TestCase;

/**
 * A minimal concrete PHPThumb so the abstract base class can be exercised
 * without loading an image (and without any network access).
 */
final class PHPThumbTestDouble extends PHPThumb
{
	/** @var list<array<string, mixed>> every payload handed to setOptions() */
	public array $set_options_calls = [];

	public function __construct(string $file_name, array $options = [], array $plugins = [])
	{
		parent::__construct($file_name, $options, $plugins);

		$this->format = 'JPEG';
	}

	public function setOptions(array $options = []): static
	{
		$this->set_options_calls[] = $options;
		$this->options = array_merge($this->options, $options);

		return $this;
	}
}

/**
 * A double whose quality_option_map() uses the canonical upper-case format
 * names ('JPEG', …) — exactly like the real GD/Imagick backends. It exists
 * to pin the case-normalisation performed by quality_preset_options().
 */
final class PHPThumbQualityTestDouble extends PHPThumb
{
	public function __construct(string $file_name, array $options = [], array $plugins = [])
	{
		parent::__construct($file_name, $options, $plugins);
	}

	public function setOptions(array $options = []): static
	{
		$this->options = array_merge($this->options, $options);

		return $this;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function getOptions(): array
	{
		return $this->options;
	}

	protected function quality_option_map(): array
	{
		return [
			'JPEG' => 'jpegQuality',
			'WEBP' => 'webpQuality',
			'AVIF' => 'avifQuality',
			'JXL'  => 'jxlQuality',
		];
	}
}

/**
 * A double whose option map contains a format that no preset defines.
 */
final class PHPThumbPartialMapTestDouble extends PHPThumb
{
	public function __construct(string $file_name, array $options = [], array $plugins = [])
	{
		parent::__construct($file_name, $options, $plugins);
	}

	public function setOptions(array $options = []): static
	{
		$this->options = array_merge($this->options, $options);

		return $this;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function getOptions(): array
	{
		return $this->options;
	}

	protected function quality_option_map(): array
	{
		return [
			'JPEG' => 'jpegQuality',
			'TGA'  => 'tgaQuality',
		];
	}
}

class PHPThumbTest extends TestCase
{
	protected function fixture_path(): string
	{
		return __DIR__ . '/../../resources/test.jpg';
	}

	// ---------------- construction / validation ----------------

	public function test_constructor_rejects_a_missing_file(): void
	{
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Image file not found');
		new PHPThumbTestDouble('nosuchimage.jpg');
	}

	public function test_constructor_accepts_an_existing_file(): void
	{
		$thumb = new PHPThumbTestDouble($this->fixture_path());

		self::assertSame($this->fixture_path(), $thumb->getFileName());
	}

	public function test_a_local_file_is_not_flagged_as_remote(): void
	{
		$thumb = new PHPThumbTestDouble($this->fixture_path());

		self::assertFalse($thumb->getIsRemoteImage());
	}

	public function test_a_url_is_flagged_as_remote_without_being_fetched(): void
	{
		// The double performs no I/O, so this exercises only the URL
		// detection path — no network access is required.
		$thumb = new PHPThumbTestDouble('https://example.com/photo.jpg');

		self::assertTrue($thumb->getIsRemoteImage());
	}

	public function test_constructor_passes_the_options_to_set_options(): void
	{
		$thumb = new PHPThumbTestDouble($this->fixture_path(), ['foo' => 'bar']);

		self::assertContains(['foo' => 'bar'], $thumb->set_options_calls);
	}

	// ---------------- accessors ----------------

	public function test_set_file_name(): void
	{
		$thumb = new PHPThumbTestDouble($this->fixture_path());

		$result = $thumb->setFileName('mytest.jpg');

		self::assertSame('mytest.jpg', $thumb->getFileName());
		self::assertInstanceOf(PHPThumb::class, $result);
	}

	public function test_set_format(): void
	{
		$thumb = new PHPThumbTestDouble($this->fixture_path());

		$result = $thumb->setFormat('PNG');

		self::assertSame('PNG', $thumb->getFormat());
		self::assertInstanceOf(PHPThumb::class, $result);
	}

	// ---------------- quality presets ----------------

	public function test_get_quality_presets(): void
	{
		self::assertSame(
			['off', 'max', 'high', 'medium', 'low'],
			PHPThumb::getQualityPresets()
			);
	}

	public function test_get_quality_preset_returns_the_matrix(): void
	{
		self::assertSame(
			[
				'jpeg' => 80,
				'webp' => 78,
				'avif' => 50,
				'jxl'  => 78,
			],
			PHPThumb::getQualityPreset('medium')
			);
	}

	public function test_get_quality_preset_rejects_an_unknown_name(): void
	{
		$this->expectException(InvalidArgumentException::class);
		PHPThumb::getQualityPreset('ultra');
	}

	public function test_set_quality_preset_on_the_base_class_applies_nothing(): void
	{
		// The base class declares no quality_option_map(), so a preset
		// expands to an empty option set.
		$thumb = new PHPThumbTestDouble($this->fixture_path());
		$thumb->set_options_calls = [];

		$result = $thumb->setQualityPreset('medium');

		self::assertInstanceOf(PHPThumb::class, $result);
		self::assertSame([[]], $thumb->set_options_calls);
	}

	public function test_set_quality_preset_rejects_an_unknown_name(): void
	{
		$thumb = new PHPThumbTestDouble($this->fixture_path());

		$this->expectException(InvalidArgumentException::class);
		$thumb->setQualityPreset('ultra');
	}

	/**
	 * Regression test: the preset matrix is keyed by lowercase format names
	 * ('jpeg', 'webp', …) while quality_option_map() is keyed by the canonical
	 * upper-case names ('JPEG', 'WEBP', …). The lookup must normalise the
	 * case, otherwise every preset expands to an empty option set and the
	 * encoder silently keeps its default quality.
	 */
	public function test_quality_preset_is_expanded_through_the_backend_option_map(): void
	{
		$thumb = new PHPThumbQualityTestDouble($this->fixture_path());

		$result = $thumb->setQualityPreset('medium');

		$options = $thumb->getOptions();

		self::assertInstanceOf(PHPThumb::class, $result);
		self::assertSame(80, $options['jpegQuality']);
		self::assertSame(78, $options['webpQuality']);
		self::assertSame(50, $options['avifQuality']);
		self::assertSame(78, $options['jxlQuality']);
	}

	/**
	 * A format that the backend can encode but that no preset defines must
	 * be left untouched — the preset must not invent an option.
	 */
	public function test_quality_preset_skips_formats_the_preset_does_not_define(): void
	{
		$thumb = new PHPThumbPartialMapTestDouble($this->fixture_path());

		$thumb->setQualityPreset('medium');

		$options = $thumb->getOptions();

		self::assertSame(80, $options['jpegQuality']);
		self::assertArrayNotHasKey('tgaQuality', $options);
	}
}
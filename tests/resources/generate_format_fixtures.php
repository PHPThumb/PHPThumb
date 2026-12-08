<?php

/**
 * Generates the BMP, HEIC and TIFF fixtures used by the Imagick format
 * coverage tests.
 *
 * The three files carry the same 500x375 source picture as the other
 * fixtures in this directory, written out in a format the GD backend
 * cannot read. They exist so that Imagick's format detection has a real
 * file to work with instead of skipping the test.
 *
 * The fixtures are checked in; this script only has to be run when they
 * are missing or need to be rebuilt.
 *
 * Usage:
 *   php tests/resources/generate_format_fixtures.php
 *
 * The ImageMagick command line tool is preferred when it is installed:
 * it encodes every one of these formats (several ext-imagick builds ship
 * without the HEIC encoder) and it can compress the TIFF, which keeps the
 * checked-in file a fraction of the size of an uncompressed one. When no
 * CLI is available the script falls back to ext-imagick, which covers BMP
 * and TIFF.
 */

declare(strict_types=1);

$source = __DIR__ . '/test.jpg';

/**
 * The fixtures to build: file extension => ImageMagick format and the
 * command line options used for it.
 *
 * @var array<string, array{format: string, options: list<string>}> $targets
 */
$targets = [
	'bmp'  => ['format' => 'BMP',  'options' => []],
	'heic' => ['format' => 'HEIC', 'options' => ['-quality', '85']],
	'tiff' => ['format' => 'TIFF', 'options' => ['-compress', 'zip']],
];

/**
 * Returns the geometry of the source image, so every fixture can be
 * checked against it.
 *
 * @return array{width: int, height: int}
 */
function source_geometry(string $source): array
{
	if (!extension_loaded('imagick'))
	{
		throw new RuntimeException('ext-imagick is required to build the format fixtures.');
	}

	$image = new Imagick($source);
	$width = $image->getImageWidth();
	$height = $image->getImageHeight();
	$image->clear();
	$image->destroy();

	return ['width' => $width, 'height' => $height];
}

/**
 * Locates the ImageMagick command line tool.
 *
 * @return string|null The path to the binary, or null when none is installed.
 */
function find_imagemagick_cli(): ?string
{
	foreach (['magick', 'convert'] as $binary)
	{
		$output = [];
		$status = 1;

		@exec('command -v ' . escapeshellarg($binary) . ' 2>/dev/null', $output, $status);

		$path = $output[0] ?? null;

		if ($status === 0 && is_string($path) && trim($path) !== '')
		{
			return trim($path);
		}
	}

	return null;
}

/**
 * Encodes the source image with ext-imagick.
 *
 * @return bool True when a non-empty file was written.
 */
function encode_with_imagick(string $source, string $target, string $format): bool
{
	if (!extension_loaded('imagick'))
	{
		return false;
	}

	try
	{
		$image = new Imagick($source);
		$image->setImageFormat($format);
		$image->writeImage($target);
		$image->clear();
		$image->destroy();
	}
	catch (Throwable $e)
	{
		return false;
	}

	$size = filesize($target);

	return is_file($target) && $size !== false && $size > 0;
}

/**
 * Encodes the source image with the ImageMagick command line tool.
 *
 * @param list<string> $options Options passed between the source and the target.
 */
function encode_with_cli(
	string $binary,
	string $source,
	string $target,
	string $format,
	array $options
): bool {
	$command = escapeshellarg($binary);

	foreach (array_merge([$source], $options) as $argument)
	{
		$command .= ' ' . escapeshellarg($argument);
	}

	// The explicit "FORMAT:" prefix keeps ImageMagick from guessing the
	// codec from the file extension alone.
	$command .= ' ' . escapeshellarg($format . ':' . $target);

	$output = [];
	$status = 1;

	@exec($command . ' 2>&1', $output, $status);

	if ($status !== 0)
	{
		return false;
	}

	$size = filesize($target);

	return is_file($target) && $size !== false && $size > 0;
}

/**
 * Checks that a fixture really is in the expected format and has the
 * expected geometry.
 *
 * @return string|null An error message, or null when the fixture is good.
 */
function verify_fixture(string $path, string $format, int $width, int $height): ?string
{
	if (!is_file($path))
	{
		return 'the file was not created';
	}

	$size = filesize($path);

	if ($size === false || $size === 0)
	{
		return 'the file is empty';
	}

	if (!extension_loaded('imagick'))
	{
		return null;
	}

	try
	{
		$image = new Imagick($path);
		$detected = strtoupper((string) $image->getImageFormat());
		$detected_width = $image->getImageWidth();
		$detected_height = $image->getImageHeight();
		$image->clear();
		$image->destroy();
	}
	catch (Throwable $e)
	{
		return 'ext-imagick cannot read it: ' . $e->getMessage();
	}

	if ($detected !== strtoupper($format))
	{
		return 'ext-imagick reports the format as ' . $detected;
	}

	if ($detected_width !== $width || $detected_height !== $height)
	{
		return sprintf(
			'the geometry is %dx%d instead of %dx%d',
			$detected_width,
			$detected_height,
			$width,
			$height
		);
	}

	return null;
}

/**
 * Builds the fixture at $path, trying every encoder this machine offers.
 *
 * @param list<string> $options Command line options for the CLI encoder.
 *
 * @return string|null An error message, or null when the fixture is good.
 */
function build_fixture(
	string $source,
	string $path,
	string $format,
	int $width,
	int $height,
	array $options
): ?string {
	$cli = find_imagemagick_cli();

	if ($cli !== null)
	{
		@unlink($path);

		if (encode_with_cli($cli, $source, $path, $format, $options))
		{
			$error = verify_fixture($path, $format, $width, $height);

			if ($error === null)
			{
				return null;
			}
		}
	}

	@unlink($path);

	if (encode_with_imagick($source, $path, $format))
	{
		$error = verify_fixture($path, $format, $width, $height);

		if ($error === null)
		{
			return null;
		}
	}

	return 'no encoder on this machine produced a usable ' . $format . ' file';
}

if (!is_file($source))
{
	fwrite(STDERR, 'The source fixture is missing: ' . $source . "\n");
	exit(1);
}

$geometry = source_geometry($source);
$failed = false;

foreach ($targets as $extension => $target)
{
	$path = __DIR__ . '/test.' . $extension;

	$error = verify_fixture($path, $target['format'], $geometry['width'], $geometry['height']);

	if ($error === null)
	{
		$size = filesize($path);

		echo sprintf("Kept   %s (%d bytes)\n", basename($path), $size === false ? 0 : $size);
		continue;
	}

	echo sprintf("Rebuilding %s: %s\n", basename($path), $error);

	$error = build_fixture(
		$source,
		$path,
		$target['format'],
		$geometry['width'],
		$geometry['height'],
		$target['options']
	);

	if ($error !== null)
	{
		fwrite(STDERR, sprintf("Could not build %s: %s\n", basename($path), $error));
		$failed = true;
		continue;
	}

	$size = filesize($path);

	echo sprintf("Wrote  %s (%d bytes)\n", basename($path), $size === false ? 0 : $size);
}

exit($failed ? 1 : 0);

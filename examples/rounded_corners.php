<?php
/**
 * Round the four corners of an image.
 *
 * The corners are cut with an anti-aliased quarter-circle arc. By default the
 * cut-out area becomes transparent, which is what you want for PNG, WebP and
 * AVIF output.
 *
 * Pass a fill colour to paint the corners instead. The fill is composited
 * underneath the image, so the result stays fully opaque — which is what you
 * need for JPEG output, because JPEG has no alpha channel.
 */

require_once '../vendor/autoload.php';

// Pick your backend: PHPThumb\GD (default) or PHPThumb\Imagick.
$backend = PHPThumb\GD::class;
// $backend = PHPThumb\Imagick::class;

// A PNG source, so the transparent corners have somewhere to go.
$thumb = new $backend(__DIR__ . '/../tests/resources/test.png');
$thumb->resize(400, 0)
      ->sharpen(40)
      ->roundedCorners(40)                // 40px transparent corners
      ->show();

// Try these variations:
// $thumb->roundedCorners(20);            // smaller radius
// $thumb->roundedCorners(40, '#FFFFFF'); // opaque white corners
// $thumb->roundedCorners(40, '#FF8800'); // opaque orange corners
// $thumb->roundedCorners(40, [200, 200, 200]); // opaque light-grey corners

// The radius is clamped to half of the smaller image dimension, so the four
// corner blocks can never overlap:
//
// $thumb->roundedCorners(9999);

// JPEG has no alpha channel, so a JPEG thumbnail needs a fill colour —
// otherwise the cut-out area shows the raw pixels (GD) or black (Imagick):
//
// $thumb->save('rounded.jpg', 'JPEG');

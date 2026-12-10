<?php
/**
 * Darken the edges of an image with a soft vignette.
 *
 * The Vignette plugin blends the periphery of the image toward a colour. The
 * falloff is analytic, so it is smooth rather than stepped, and it is computed
 * from the dimensions of the image that is actually output — which means the
 * vignette always fits the frame, whatever the source was scaled to.
 *
 * The plugin is executed by show()/save(), so it is applied to the final
 * image, after any resize or crop.
 */

require_once '../vendor/autoload.php';

// Pick your backend: PHPThumb\GD (default) or PHPThumb\Imagick.
// The Vignette plugin auto-dispatches to the right backend internally and
// produces exactly the same pixels on both.
$backend = PHPThumb\GD::class;
// $backend = PHPThumb\Imagick::class;

$thumb = new $backend(__DIR__ . '/../tests/resources/test.jpg', [], [
	new PHPThumb\Plugins\Vignette(
		amount: 60,            // 0-100: how dark the corners get
		radius: 50,            // 0-100: the size of the untouched centre
		color:  '#000000',     // the colour the edges fade toward
		shape:  'ellipse'      // 'ellipse' follows the frame, 'circle' does not
	)
]);

$thumb->resize(400, 0)->show();

// Try these variations:
//
// new PHPThumb\Plugins\Vignette(amount: 30);                 // a subtle hint
// new PHPThumb\Plugins\Vignette(amount: 90, radius: 30);      // a heavy frame
// new PHPThumb\Plugins\Vignette(amount: 60, color: '#FFFFFF'); // fade to white
// new PHPThumb\Plugins\Vignette(amount: 60, shape: 'circle');  // a round pool
//
// The radius is a percentage of the half-width and half-height of the image,
// not a number of pixels:
//
// radius: 0    -> the falloff starts at the centre
// radius: 50   -> the middle half of the frame stays untouched
// radius: 100  -> only the four corners are darkened
//
// The vignette never touches the alpha channel, so a transparent PNG keeps its
// transparency:
//
// $thumb->save('vignetted.png', 'PNG');

<?php

namespace Daun;

use ProcessWire\Pageimage;
use ProcessWire\Wire;

abstract class Placeholder extends Wire {
	public static string $name = '';
	protected static string $fallback = "data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==";

	/**
	 * Generate a placeholder string from a Pageimage object
	 *
	 * @param Pageimage $image The image to generate a placeholder for
	 * @return string The generated placeholder string
	 */
	abstract public static function generatePlaceholder(Pageimage $image): string;

	/**
	 * Generate a data URI from the placeholder string
	 *
	 * @param string $placeholder The placeholder string to generate a data URI for
	 * @param int $width Width of the rendered placeholder
	 * @param int $height Height of the rendered placeholder
	 * @param string $format Output image format: webp or png
	 * @return string The generated data URI
	 */
	abstract public static function generateDataURI(string $placeholder, int $width = 0, int $height = 0, string $format = 'webp'): string;
}

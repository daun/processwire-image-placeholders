<?php

namespace Daun;

class Image {
	protected static int $webpQuality = 60;
	protected static array $imagickFormatSupport = [];

	static $imageTypes = [
		'gif' => \IMAGETYPE_GIF,
		'jpg' => \IMAGETYPE_JPEG,
		'jpeg' => \IMAGETYPE_JPEG,
		'png' => \IMAGETYPE_PNG
	];

	public static function getImageType(string $path) {
		if (!file_exists($path) || !is_readable($path) || is_dir($path) || !exif_imagetype($path)) {
			return null;
		}

		if (function_exists('exif_imagetype')) {
			return exif_imagetype($path);
		}

		$info = @getimagesize($path);
		if (isset($info[2])) {
			return $info[2];
		}

		$extension = strtolower(pathinfo($path, \PATHINFO_EXTENSION));
		if (static::$imageTypes[$extension]) {
			return static::$imageTypes[$extension];
		}

		return null;
	}

	public static function readImageContents(string $path) {
		if (!file_exists($path) || !is_readable($path) || is_dir($path) || !exif_imagetype($path)) {
			// $this->errors("Image file does not exist", Notice::log);
			return null;
		}

		$contents = file_get_contents($path);
		if (!$contents || empty($contents)) {
			// $this->errors("Image file is empty", Notice::log);
			return null;
		}

		return $contents;
	}

	public static function contain(int $width, int $height, int $max): array {
		$ratio = $width / $height;
		if ($width >= $height) {
			$width = $max;
			$height = max(1, (int) floor($max / $ratio));
		} else {
			$width = max(1, (int) floor($max * $ratio));
			$height = $max;
		}
		return [$width, $height];
	}

	public static function generateDataURIFromRGBA(int $r, int $g, int $b, int $a, string $format = 'webp'): string {
		return static::encodeDataURI([$r, $g, $b, $a], 1, 1, $format);
	}

	/**
	 * Encode raw pixels as a data URI, falling back to PNG if the format is unsupported
	 *
	 * @param array<int|float> $rgba Flat list of 8-bit channel values: r, g, b, a, r, g, b, a, ...
	 */
	public static function encodeDataURI(
		array $rgba,
		int $width,
		int $height,
		string $format = 'webp',
		?int $outputWidth = null,
		?int $outputHeight = null
	): string {
		if ($width <= 0 || $height <= 0) {
			throw new \InvalidArgumentException("Invalid image dimensions: {$width}x{$height}");
		}

		$expectedLength = $width * $height * 4;
		if (count($rgba) < $expectedLength) {
			throw new \InvalidArgumentException("Expected at least {$expectedLength} RGBA values, got " . count($rgba));
		}

		$format = static::resolveOutputFormat($format);
		$rgba = array_map(
			fn ($v) => (int) max(0, min(255, round($v))),
			array_slice(array_values($rgba), 0, $expectedLength)
		);

		$outputWidth = ($outputWidth && $outputWidth > 0) ? $outputWidth : $width;
		$outputHeight = ($outputHeight && $outputHeight > 0) ? $outputHeight : $height;

		$contents = static::supportsImagickFormat($format)
			? static::encodeUsingImagick($rgba, $width, $height, $format, $outputWidth, $outputHeight)
			: static::encodeUsingGD($rgba, $width, $height, $format, $outputWidth, $outputHeight);

		$data = base64_encode($contents);
		return "data:image/{$format};base64,{$data}";
	}

	public static function resolveOutputFormat(string $format): string {
		$format = strtolower($format);
		if ($format === 'webp' && (static::supportsImagickFormat('webp') || static::supportsGDFormat('webp'))) {
			return 'webp';
		}
		return 'png';
	}

	protected static function encodeUsingImagick(
		array $rgba,
		int $width,
		int $height,
		string $format,
		int $outputWidth,
		int $outputHeight
	): string {
		$image = new \Imagick();
		try {
			$image->newImage($width, $height, new \ImagickPixel('transparent'));
			$image->importImagePixels(0, 0, $width, $height, 'RGBA', \Imagick::PIXEL_CHAR, $rgba);
			if ($outputWidth !== $width || $outputHeight !== $height) {
				$image->resizeImage($outputWidth, $outputHeight, \Imagick::FILTER_TRIANGLE, 1);
			}
			$image->stripImage();
			$image->setImageFormat($format);
			if ($format === 'webp') {
				$image->setImageCompressionQuality(static::$webpQuality);
			} else {
				$image->setOption('png:compression-level', '9');
				$image->setOption('png:exclude-chunks', 'date,time');
			}
			$contents = $image->getImageBlob();
		} finally {
			$image->clear();
			$image->destroy();
		}

		if ($contents === '') {
			throw new \RuntimeException("Failed to encode {$format} image with Imagick");
		}

		return $contents;
	}

	protected static function encodeUsingGD(
		array $rgba,
		int $width,
		int $height,
		string $format,
		int $outputWidth,
		int $outputHeight
	): string {
		$image = imagecreatetruecolor($width, $height);
		imagealphablending($image, false);
		imagesavealpha($image, true);
		for ($y = 0, $i = 0; $y < $height; $y++) {
			for ($x = 0; $x < $width; $x++, $i += 4) {
				// GD alpha is 7-bit and inverted: 0 = opaque, 127 = transparent
				$alpha = 127 - ($rgba[$i + 3] >> 1);
				$color = imagecolorallocatealpha($image, $rgba[$i], $rgba[$i + 1], $rgba[$i + 2], $alpha);
				imagesetpixel($image, $x, $y, $color);
			}
		}

		if ($outputWidth !== $width || $outputHeight !== $height) {
			$scaled = imagescale($image, $outputWidth, $outputHeight);
			if ($scaled === false) {
				throw new \RuntimeException("Failed to scale GD image to {$outputWidth}x{$outputHeight}");
			}
			$image = $scaled;
			imagealphablending($image, false);
			imagesavealpha($image, true);
		}

		ob_start();
		try {
			$ok = $format === 'webp'
				? imagewebp($image, null, static::$webpQuality)
				: imagepng($image, null, 9);
			$contents = ob_get_clean();
		} catch (\Throwable $e) {
			ob_end_clean();
			throw $e;
		}

		if (!$ok || $contents === false || $contents === '') {
			throw new \RuntimeException("Failed to encode {$format} image with GD");
		}

		return $contents;
	}

	public static function supportsImagick(): bool {
		return class_exists('\\Imagick');
	}

	protected static function supportsImagickFormat(string $format): bool {
		$key = strtoupper($format);
		if (!array_key_exists($key, static::$imagickFormatSupport)) {
			static::$imagickFormatSupport[$key] = static::supportsImagick()
				&& in_array($key, \Imagick::queryFormats($key), true);
		}
		return static::$imagickFormatSupport[$key];
	}

	protected static function supportsGDFormat(string $format): bool {
		return match ($format) {
			'webp' => function_exists('imagewebp') && (imagetypes() & \IMG_WEBP) !== 0,
			'png' => function_exists('imagepng') && (imagetypes() & \IMG_PNG) !== 0,
			default => false,
		};
	}
}

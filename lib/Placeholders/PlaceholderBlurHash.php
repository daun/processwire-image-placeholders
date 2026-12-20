<?php

namespace Daun\Placeholders;

use Daun\Image;
use Daun\Placeholder;
use kornrunner\Blurhash\Blurhash;
use ProcessWire\Notice;
use ProcessWire\Pageimage;

class PlaceholderBlurHash extends Placeholder {
	public static string $name = 'blurhash';
	protected static int $compX = 4;
	protected static int $compY = 3;
	protected static int $maxInputSize = 200;
	protected static int $maxDecodeSize = 64;

	public static function generatePlaceholder(Pageimage $image): string {
		$contents = Image::readImageContents($image->filename);
		if (!$contents) return '';
		$pixels = static::generatePixelMatrixFromImage($contents);
		if (!count($pixels)) return '';

		try {
			return Blurhash::encode($pixels, static::$compX, static::$compY);
		} catch (\Exception $e) {
			throw new \Exception("Error encoding blurhash: {$e->getMessage()}");
		}
	}

	public static function generateDataURI(string $hash, int $width = 0, int $height = 0, string $format = 'webp'): string {
		if (!$hash || $width <= 0 || $height <= 0) {
			return static::$fallback;
		}

		[$decodeWidth, $decodeHeight] = ($width > static::$maxDecodeSize || $height > static::$maxDecodeSize)
			? Image::contain($width, $height, static::$maxDecodeSize)
			: [$width, $height];

		try {
			$pixels = Blurhash::decode($hash, $decodeWidth, $decodeHeight);
		} catch (\Throwable $e) {
			throw new \Exception("Error decoding blurhash: {$e->getMessage()}", 0, $e);
		}

		return static::generateImageFromPixelMatrix($pixels, $decodeWidth, $decodeHeight, $format, $width, $height);
	}

	protected static function generatePixelMatrixFromImage(?string $contents): array {
		if (!$contents) {
			return [];
		}

		$image = imagecreatefromstring($contents);
		[$width, $height] = Image::contain(imagesx($image), imagesy($image), static::$maxInputSize);
		$image = imagescale($image, $width, $height);

		$pixels = [];
		for ($y = 0; $y < $height; $y++) {
			$row = [];
			for ($x = 0; $x < $width; $x++) {
				$index = imagecolorat($image, $x, $y);
				$colors = imagecolorsforindex($image, $index);
				$r = max(0, min(255, $colors['red']));
				$g = max(0, min(255, $colors['green']));
				$b = max(0, min(255, $colors['blue']));
				$row[] = [$r, $g, $b];
			}
			$pixels[] = $row;
		}

		return $pixels;
	}

	protected static function generateImageFromPixelMatrix(
		array $pixels,
		int $width,
		int $height,
		string $format,
		?int $outputWidth = null,
		?int $outputHeight = null
	): string {
		if (!$pixels || !count($pixels)) {
			return static::$fallback;
		}

		$rgba = [];
		for ($y = 0; $y < $height; $y++) {
			for ($x = 0; $x < $width; $x++) {
				[$r, $g, $b] = $pixels[$y][$x];
				array_push($rgba, $r, $g, $b, 255);
			}
		}

		return Image::encodeDataURI($rgba, $width, $height, $format, $outputWidth, $outputHeight);
	}
}

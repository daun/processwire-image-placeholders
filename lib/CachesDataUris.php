<?php

namespace Daun;

use ProcessWire\WireCache;

/**
 * Caches placeholder data URIs in WireCache and preloads them on pages with many images.
 */
trait CachesDataUris
{
	protected const CACHE_NAMESPACE = 'image-placeholders';

	/** Preload all cached placeholders when this many different ones are requested */
	protected const PRELOAD_THRESHOLD = 3;

	/** Don't preload automatically if there are more cached placeholders than this */
	protected const PRELOAD_LIMIT = 5000;

	/** @var array<string, string> Data URIs known in this request, by full cache name */
	protected array $dataUris = [];
	protected bool $preloaded = false;
	protected bool $autoPreloadChecked = false;

	/**
	 * Load all cached placeholders with a single query. Useful before rendering many images.
	 */
	public function preload(): void
	{
		if ($this->preloaded) return;

		$this->preloaded = true;
		$this->dataUris += $this->wire()->cache->getFor(self::CACHE_NAMESPACE, '*');
	}

	protected function getCachedDataUri(string $key, \Closure $generate): string
	{
		$name = self::CACHE_NAMESPACE . "__{$key}";

		if (!isset($this->dataUris[$name])) {
			$this->autoPreload();
		}

		return $this->dataUris[$name] ??= $this->wire()->cache->getFor(self::CACHE_NAMESPACE, $key, WireCache::expireMonthly, $generate);
	}

	protected function deleteCachedDataUris(string $pattern): void
	{
		$this->wire()->cache->deleteFor(self::CACHE_NAMESPACE, $pattern);
		$this->dataUris = [];
		$this->preloaded = false;
	}

	protected function autoPreload(): void
	{
		if ($this->preloaded || $this->autoPreloadChecked || !$this->placeholder_preload) return;
		if (count($this->dataUris) < self::PRELOAD_THRESHOLD - 1) return;

		$this->autoPreloadChecked = true;

		$count = (int) $this->wire()->database
			->query("SELECT COUNT(*) FROM caches WHERE name LIKE 'image-placeholders\\_\\_%'")
			->fetchColumn();

		if ($count > 0 && $count <= self::PRELOAD_LIMIT) {
			$this->preload();
		}
	}
}

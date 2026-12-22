<?php namespace ProcessWire;

class ImagePlaceholdersConfig extends ModuleConfig
{
	/**
	 * {@inheritdoc}
	 */
	public function getDefaults(): array
	{
		return [
			'placeholder_generation_disabled' => 0,
			'placeholder_format' => 'webp',
			'placeholder_preload' => 1,
		];
	}

	/**
	 * {@inheritdoc}
	 */
	public function getInputfields(): InputfieldWrapper
	{
		$inputfields = parent::getInputfields();

		$inputfields->add([
		  'type' => 'InputfieldCheckbox',
		  'name' => 'placeholder_generation_disabled',
		  'label' => __('Disable Placeholder Generation'),
		  'columnWidth' => 100,
		  'defaultValue' => $this->getDefaults()['placeholder_generation_disabled'],
		  'description' => __('Globally disable placeholder image generation for all fields. Existing placeholder images will not be affected.'),
		  'checkedValue' => 1,
		  'uncheckedValue' => 0
		]);

		$inputfields->add([
		  'type' => 'InputfieldRadios',
		  'name' => 'placeholder_format',
		  'label' => __('Placeholder Image Format'),
		  'columnWidth' => 100,
		  'defaultValue' => $this->getDefaults()['placeholder_format'],
		  'description' => __('Image format of the placeholder data URIs. WebP is much smaller. If the server cannot encode WebP, PNG is used instead.'),
		  'options' => [
		    'webp' => __('WebP'),
		    'png' => __('PNG'),
		  ],
		  'optionColumns' => 1,
		]);

		$inputfields->add([
		  'type' => 'InputfieldCheckbox',
		  'name' => 'placeholder_preload',
		  'label' => __('Preload cached placeholders'),
		  'columnWidth' => 100,
		  'defaultValue' => $this->getDefaults()['placeholder_preload'],
		  'description' => __('On pages with three or more different placeholders, load all cached placeholders with a single query instead of one query per image. Skipped on sites with more than 5,000 cached placeholders.'),
		  'checkedValue' => 1,
		  'uncheckedValue' => 0
		]);

		return $inputfields;
	}
}

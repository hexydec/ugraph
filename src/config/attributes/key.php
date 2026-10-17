<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * Maps an option to a key in an array configuration that is not a valid PHP name, e.g. font-width
 */
#[\Attribute(\Attribute::TARGET_PARAMETER | \Attribute::TARGET_PROPERTY)]
final readonly class key {

	/**
	 * @param string $name The key of the option in an array configuration
	 */
	public function __construct(
		public string $name
	) {}
}

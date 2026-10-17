<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * The base class of every configuration object, which can be built with named arguments or from an array
 */
abstract readonly class options {

	/**
	 * Builds the options from an array configuration, such as decoded JSON
	 *
	 * @param array<mixed> $data The array configuration, keyed by option name
	 * @return static The options object
	 * @throws exception When an option is unknown or has an invalid value
	 */
	public static function fromArray(array $data) : static {
		return hydrator::hydrate(static::class, $data);
	}
}

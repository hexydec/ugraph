<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * A validation rule for an option, applied when an options object is constructed
 */
interface constraint {

	/**
	 * Checks a value against the rule
	 *
	 * @param mixed $value The value of the option, which is never null
	 * @return ?string A description of why the value is invalid, or null if it is valid
	 */
	public function check(mixed $value) : ?string;

	/**
	 * Describes the rule for documentation
	 *
	 * @return string The description of the rule
	 */
	public function describe() : string;
}

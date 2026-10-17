<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * Validates that a string or array option is not empty
 */
#[\Attribute(\Attribute::TARGET_PARAMETER | \Attribute::TARGET_PROPERTY)]
final readonly class notempty implements constraint {

	public function check(mixed $value) : ?string {
		return $value === '' || $value === [] ? 'must not be empty' : null;
	}

	public function describe() : string {
		return 'not empty';
	}
}

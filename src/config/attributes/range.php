<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * Validates that a numeric option, or every number in an array option, is within a range
 */
#[\Attribute(\Attribute::TARGET_PARAMETER | \Attribute::TARGET_PROPERTY)]
final readonly class range implements constraint {

	/**
	 * @param int|float|null $min The minimum allowed value, or null for no minimum
	 * @param int|float|null $max The maximum allowed value, or null for no maximum
	 * @param bool $exclusive Whether the value must not equal the minimum, e.g. a step size that must be greater than zero
	 */
	public function __construct(
		public int|float|null $min = null,
		public int|float|null $max = null,
		public bool $exclusive = false
	) {}

	public function check(mixed $value) : ?string {
		$error = null;
		foreach (\is_array($value) ? $value : [$value] AS $item) {
			if ($error === null && (\is_int($item) || \is_float($item))) {
				$low = $this->min !== null && ($this->exclusive ? $item <= $this->min : $item < $this->min);
				$high = $this->max !== null && $item > $this->max;
				if ($low || $high) {
					$error = 'must be '.$this->describe().', got '.$item;
				}
			}
		}
		return $error;
	}

	public function describe() : string {
		$rules = [];
		if ($this->min !== null) {
			$rules[] = ($this->exclusive ? 'greater than ' : 'at least ').$this->min;
		}
		if ($this->max !== null) {
			$rules[] = 'at most '.$this->max;
		}
		return \implode(' and ', $rules);
	}
}

<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * Thrown when an option has an invalid value, the message is prefixed with the name of the option
 */
final class exception extends \InvalidArgumentException {

	/**
	 * @param string $option The name of the invalid option
	 * @param string $reason Why the option is invalid
	 */
	public function __construct(
		public readonly string $option,
		public readonly string $reason
	) {
		parent::__construct($option.': '.$reason);
	}

	/**
	 * Converts the value of an enum to its case
	 *
	 * @template T of \BackedEnum
	 * @param string $option The name of the option, used in the message
	 * @param T|string $value The case, or its value
	 * @param class-string<T> $enum The enum the value is from
	 * @return T The case
	 * @throws exception When the value is not a case of the enum
	 */
	public static function enum(string $option, \BackedEnum|string $value, string $enum) : \BackedEnum {
		if (\is_string($value)) {
			$case = $enum::tryFrom($value);

			// list the allowed values when the value is not one of them
			if ($case === null) {
				$values = \array_map(fn (\BackedEnum $item) : string => \strval($item->value), $enum::cases());
				throw new exception($option, 'must be one of '.\implode(', ', $values).', got '.$value);
			}
		} else {
			$case = $value;
		}
		return $case;
	}

	/**
	 * Checks that a number, or each number in a list, is within a range
	 *
	 * @template T of int|float|array<int|float>
	 * @param string $option The name of the option, used in the message
	 * @param T $value The number or list of numbers to check
	 * @param int|float|null $min The lowest allowed value, or null for no minimum
	 * @param int|float|null $max The highest allowed value, or null for no maximum
	 * @param bool $exclusive Whether the value must be greater than the minimum, rather than at least it
	 * @return T The value, when it is within the range
	 * @throws exception When the value is outside of the range
	 */
	public static function range(string $option, int|float|array $value, int|float|null $min = null, int|float|null $max = null, bool $exclusive = false) : int|float|array {
		foreach (\is_array($value) ? $value : [$value] AS $item) {
			$low = $min !== null && ($exclusive ? $item <= $min : $item < $min);
			$high = $max !== null && $item > $max;
			if ($low || $high) {
				$rules = \array_filter([
					$min !== null ? ($exclusive ? 'greater than ' : 'at least ').$min : null,
					$max !== null ? 'at most '.$max : null
				]);
				throw new exception($option, 'must be '.\implode(' and ', $rules).', got '.$item);
			}
		}
		return $value;
	}
}

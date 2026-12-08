<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\exception;

/**
 * The records a chart is drawn from, which cannot be changed once loaded
 */
class data {

	/** @var list<mixed> The data records, each is an array of fields or a single value */
	protected array $data;

	/** @var int The number of data records */
	public readonly int $length;

	/**
	 * Initialises the data object with the given array of records.
	 *
	 * @param array<mixed> $data The data records, each is an array of fields or a single value, the keys are discarded
	 */
	public function __construct(array $data) {
		$this->data = \array_values($data);
		$this->length = \count($data);
	}

	/**
	 * Retrieves data values by field name, optional range field, and optional index.
	 *
	 * @param string|int|null $field The field name to retrieve, or null for all data
	 * @param string|int|null $range Optional range field
	 * @param ?int $i Optional index to retrieve a single record
	 * @param bool $numeric Whether the values are numbers, converting numeric strings and rejecting anything else
	 * @return mixed The requested data value, array of values, or false if not found
	 * @throws exception When the values are numeric and one is not a number
	 */
	public function get(string|int|null $field, string|int|null $range = null, ?int $i = null, bool $numeric = false) : mixed {
		// single item
		if ($i !== null) {
			if (!isset($this->data[$i])) {
				return false;
			} elseif ($field === null) {
				$value = $this->data[$i];
				return $numeric ? $this->toNumber($value, null, $i) : $value;
			} elseif ($range === null) {
				$value = $this->data[$i][$field] ?? null;
				return $numeric ? $this->toNumber($value, $field, $i) : $value;
			} else {
				$value = $this->data[$i][$field] ?? null;
				$high = $this->data[$i][$range] ?? null;
				return $numeric ? [$this->toNumber($value, $field, $i), $this->toNumber($high, $range, $i)] : [$value, $high];
			}

		// single field, read row by row as array_column skips rows without it
		} elseif ($field !== null) {
			$data = [];
			foreach ($this->data AS $n => $item) {
				$value = $item[$field] ?? null;
				$data[] = $numeric ? $this->toNumber($value, $field, $n) : $value;
			}

			// add range data
			if ($range !== null) {
				foreach ($this->data AS $n => $item) {
					$value = $item[$range] ?? null;
					$data[] = $numeric ? $this->toNumber($value, $range, $n) : $value;
				}
			}
			return $data;

		// return all data
		} elseif ($numeric) {
			return \array_map(fn (mixed $item, int $n) : int|float|null => $this->toNumber($item, null, $n), $this->data, \array_keys($this->data));
		} else {
			return $this->data;
		}
	}

	/**
	 * Converts a value read as a number to a native number, where numeric strings are converted and empty values stay empty
	 *
	 * @param mixed $value The value to convert
	 * @param string|int|null $field The field the value was read from, used in the message
	 * @param int $i The index of the row the value was read from, used in the message
	 * @return int|float|null The number, or null when there is no value
	 * @throws exception When the value is not a number
	 */
	protected function toNumber(mixed $value, string|int|null $field, int $i) : int|float|null {
		if (\is_string($value) && \is_numeric($value)) {
			$value += 0;
		} elseif ($value !== null && !\is_int($value) && !\is_float($value)) {
			throw new exception('data', ($field !== null ? 'field "'.$field.'" ' : '').'row '.$i.' must be a number, got '.(\is_string($value) ? '"'.$value.'"' : \get_debug_type($value)));
		}
		return $value;
	}

	/**
	 * Returns the minimum value for the given field.
	 *
	 * @param string|int|null $field The field name to find the minimum of
	 * @param string|int|null $range Optional range field to include
	 * @return int|float|null The minimum value or null if no data
	 * @throws exception When a value is not a number
	 */
	public function min(string|int|null $field = null, string|int|null $range = null) : int|float|null {
		$values = \array_filter($this->get($field, $range, null, true), fn (int|float|null $value) : bool => $value !== null);
		return $values ? \min($values) : null;
	}

	/**
	 * Returns the maximum value for the given field.
	 *
	 * @param string|int|null $field The field name to find the maximum of
	 * @param string|int|null $range Optional range field to include
	 * @return int|float|null The maximum value or null if no data
	 * @throws exception When a value is not a number
	 */
	public function max(string|int|null $field = null, string|int|null $range = null) : int|float|null {
		$values = \array_filter($this->get($field, $range, null, true), fn (int|float|null $value) : bool => $value !== null);
		return $values ? \max($values) : null;
	}
}

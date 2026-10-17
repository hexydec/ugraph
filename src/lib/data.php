<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class data implements \ArrayAccess {

	/** @var array<int, array<string|int, mixed>> The data records */
	protected array $data;

	/** @var int The number of data records */
	public readonly int $length;

	/**
	 * Initialises the data object with the given array of records.
	 *
	 * @param array $data Array of data records
	 */
	public function __construct(array $data) {
		$this->data = $data;
		$this->length = \count($data);
	}

	public function offsetExists(mixed $i): bool {
		return isset($this->data[$i]);
	}

	public function offsetGet(mixed $i): mixed {
		return $this->data[$i];
	}

	public function offsetSet(mixed $i, mixed $value): void {
		$this->data[$i] = $value;
	}

	public function offsetUnset(mixed $i): void {
		unset($this->data[$i]);
	}

	/**
	 * Retrieves data values by field name, optional range field, and optional index.
	 *
	 * @param string|int|null $field The field name to retrieve, or null for all data
	 * @param string|int|null $range Optional range field or index shorthand
	 * @param ?int $i Optional index to retrieve a single record
	 * @return mixed The requested data value, array of values, or false if not found
	 */
	public function get(string|int|null $field, string|int|null $range = null, ?int $i = null) : mixed {

		// sort out arguments
		if (\is_int($range)) {
			$i = $range;
			$range = null;
		}

		// single item
		if ($i !== null) {
			if (!isset($this->data[$i])) {
				return false;
			} elseif ($field === null) {
				return $this->data[$i];
			} elseif ($range === null) {
				return $this->data[$i][$field] ?? null;
			} else {
				return [$this->data[$i][$field] ?? null, $this->data[$i][$range] ?? null];
			}

		// single field
		} elseif ($field !== null) {
			$data = [];
			foreach ($this->data AS $item) {
				$data[] = $item[$field] ?? null; // cannot be done with array_column, as the key order can get lost if values do not exist
			}

			// add range data
			if ($range !== null) {
				foreach ($this->data AS $item) {
					$data[] = $item[$range] ?? null;
				}
			}
			return $data;

		// return all data
		} else {
			return $this->data;
		}
	}

	/**
	 * Returns the minimum value for the given field.
	 *
	 * @param string|int|null $field The field name to find the minimum of
	 * @param ?string $range Optional range field to include
	 * @return int|float|null The minimum value or null if no data
	 */
	public function min(string|int|null $field = null, ?string $range = null) : int|float|null {
		$values = $this->getValues($field, $range);
		return $values ? \min($values) : null;
	}

	/**
	 * Returns the maximum value for the given field.
	 *
	 * @param string|int|null $field The field name to find the maximum of
	 * @param ?string $range Optional range field to include
	 * @return int|float|null The maximum value or null if no data
	 */
	public function max(string|int|null $field = null, ?string $range = null) : int|float|null {
		$values = $this->getValues($field, $range);
		return $values ? \max($values) : null;
	}

	/**
	 * Retrieves the values of a field to find the extent of, numeric strings are converted to numbers and labels are represented by their index.
	 *
	 * @param string|int|null $field The field name to retrieve
	 * @param ?string $range Optional range field to include
	 * @return array<int|float> The numeric values
	 */
	protected function getValues(string|int|null $field, ?string $range) : array {
		$data = \array_filter($this->get($field, $range), fn (mixed $value) : bool => $value !== null);
		if (\is_numeric(\reset($data))) {
			return \array_map(fn (int|float|string $value) : int|float => $value + 0, \array_filter($data, \is_numeric(...)));
		}
		return \array_keys($data);
	}
}
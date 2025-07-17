<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class data implements \ArrayAccess {

	protected array $data;
	public readonly int $length;

	public function __construct(array $data) {
		$this->data = $data;
		$this->length = \Count($data);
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

	public function min(string|int|null $field = null, ?string $range = null) : int|float|null {
		$data = \array_filter($this->get($field, $range), fn (int|string|float|null $value) : bool => $value !== null);
		$values = \in_array(\gettype(\reset($data)), ['double', 'integer']) ? $data : \array_keys($data);
		return $values ? \min($values) : null;
	}

	public function max(string|int|null $field = null, ?string $range = null) : int|float|null {
		$data = \array_filter($this->get($field, $range), fn (int|string|float|null $value) : bool => $value !== null);
		$values = \in_array(\gettype(\reset($data)), ['double', 'integer']) ? $data : \array_keys($data);
		return $values ? \max($values) : null;
	}
}
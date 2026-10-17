<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\{position, valuetype, labelposition};

class axis {

	/** @var valuetype The type of value the axis represents */
	public private(set) valuetype $type;

	/** @var float The value at the start of the axis, which is larger than the max when the axis is reversed */
	public private(set) float $min;

	/** @var float The value at the end of the axis */
	public private(set) float $max;

	/** @var float The interval between each value on the axis */
	public private(set) float $steps;

	/** @var float The interval between each label */
	public private(set) float $labelsteps;

	/** @var float The interval between each tick */
	public private(set) float $ticksteps;

	/** @var float The interval between each grid line */
	public private(set) float $gridsteps;

	/** @var float The space at each end of the axis as a percentage, so items drawn either side of the first and last values fit within the chart */
	public private(set) float $padding = 0;

	/** @var data The data the axis labels are read from */
	public private(set) data $data;

	/**
	 * Constructs an axis object
	 *
	 * @param config\axis $config The axis configuration
	 * @param non-empty-array<dataset> $sets The dataset objects plotted against the axis
	 * @param bool $space Whether to leave space at each end of the axis for items drawn either side of each value, such as bars
	 */
	public function __construct(
		public readonly config\axis $config,
		public readonly array $sets,
		bool $space = false
	) {
		$first = \reset($sets);
		$this->data = $first->data;
		$this->type = $config->type ?? $first->type;

		// work out min and max and steps
		$nice = $this->type === valuetype::number;
		$reverse = $config->reverse;
		$min = $config->min ?? ($reverse ? $this->getMax($sets, $nice) : $this->getMin($sets, $nice));
		$max = $config->max ?? ($reverse ? $this->getMin($sets) : $this->getMax($sets));

		// a reversed axis runs from its largest to smallest value, which a configured min and max must also do
		if ($reverse && $min < $max) {
			[$min, $max] = [$max, $min];
		}
		if (\floatval($min) === \floatval($max)) {
			if ($config->min === null) {
				${$reverse ? 'max' : 'min'}--;
			}
			if ($config->max === null) {
				${$reverse ? 'min' : 'max'}++;
			}
		}

		// calculate lines and steps, an axis of labels cannot have more lines than there are labels
		$lines = $nice ? $config->lines : \min($config->lines, $this->data->length);
		$steps = $config->steps ?? $this->getSteps($min, $max, $lines, !$nice, $nice);

		// add up to next step to top
		if ($config->max === null && $nice && ($remain = \fmod($max - $min, $steps)) > 0) {
			$max += $steps - $remain;
		}

		// set the values
		$this->min = \floatval($min);
		$this->max = \floatval($max);
		$this->steps = $steps;
		$this->labelsteps = $config->labels->steps ?? $steps;
		$this->ticksteps = $config->ticks->steps ?? $steps;
		$this->gridsteps = $config->grid->steps ?? $steps;

		// leave half a band at each end when spaced, and bind the datasets
		$this->padding = $space && $this->data->length ? 50 / $this->data->length : 0;
		foreach ($sets AS $item) {
			$item->bind($this);
		}
	}

	/**
	 * Retrieves the edge of the chart the axis is drawn on
	 *
	 * @return position The position
	 */
	public function getPosition() : position {
		return $this->config->position;
	}

	/**
	 * Determine the minimum axis value
	 *
	 * @param array<dataset> $sets An array of dataset objects
	 * @param bool $nice Whether to round the number down to the nearst good multiple
	 * @return float|int The minimum value of the axis
	 */
	protected function getMin(array $sets, bool $nice = false) : float|int {
		$min = null;
		foreach ($sets AS $item) {
			$setmin = $this->type === valuetype::labels ? 0 : $item->min;
			if ($setmin !== null && ($min === null || $min > $setmin)) {
				$min = $setmin;
			}
		}
		return $nice && $min !== null ? $this->getNiceNumber($min, false) : ($min ?? 0);
	}

	/**
	 * Determine the maximum axis value
	 *
	 * @param array<dataset> $sets An array of dataset objects
	 * @param bool $nice Whether to round the number up to the nearst good multiple
	 * @return float|int The maximum value of the axis
	 */
	protected function getMax(array $sets, bool $nice = false) : float|int {
		$max = null;
		foreach ($sets AS $item) {
			$setmax = $this->type === valuetype::labels ? $item->data->length - 1 : $item->max;
			if ($setmax !== null && ($max === null || $max < $setmax)) {
				$max = $setmax;
			}
		}
		return $nice && $max !== null ? $this->getNiceNumber($max, true) : ($max ?? 0);
	}

	/**
	 * Calculates the step size between axis ticks.
	 *
	 * @param float $min The minimum axis value
	 * @param float $max The maximum axis value
	 * @param int $lines The number of grid lines to target
	 * @param bool $round Whether to round steps to whole numbers
	 * @param bool $nice Whether to use nice number rounding
	 * @return float The calculated step size, which is always positive, even when the axis is reversed
	 */
	protected function getSteps(float $min, float $max, int $lines = 10, bool $round = false, bool $nice = false) : float {
		$range = \abs($max - $min);
		$steps = $range / \max($lines - 1, 1); // where there is only one row of data, $lines may be 1

		// where the labels are fixed, steps cannot be fractional, or less than one as the axis would never be stepped through
		if ($round) {
			return \max(\floor($steps), 1);

		// find a good number to step up with
		} else {
			return $nice ? $this->getNiceNumber($steps, true) : $steps;
		}
	}

	/**
	 * Rounds a value to a human-friendly number.
	 *
	 * @param float $value The value to round
	 * @param bool $up Whether to round up or down
	 * @return float The rounded nice number
	 */
	protected function getNiceNumber(float $value, bool $up = false) : float {

		// negative numbers are rounded as positive numbers in the opposite direction
		if ($value < 0) {
			return $this->getNiceNumber($value * -1, !$up) * -1;
		} else {
			$prec = (int) \strpos(\strrev(\strval($value)), ".") * -1;
			$max = $up ? $value * 1.1 : $value / 1.1; // allowed to be up to 10% bigger or smaller
			$test = $value;
			do {
				$value = $test;
				$multiplier = \pow(10, ++$prec);
				$test = $up ? \ceil($value / $multiplier) * $multiplier : \floor($value / $multiplier) * $multiplier;
			} while ($up ? $test < $max : $test > $max);
			return $value;
		}
	}

	/**
	 * Calculates the values at each step of the axis, from min to max.
	 *
	 * @param float $steps The step size between each value
	 * @return array<int, float> The value at each step, keyed by the step number
	 */
	public function getStepValues(float $steps) : array {
		$values = [];
		$range = \abs($this->max - $this->min);
		$count = (int) \floor(\round($range / $steps, 6));
		$direction = $this->max < $this->min ? -1 : 1;
		for ($n = 0; $n <= $count; $n++) {
			$values[] = \round($this->min + $n * $steps * $direction, 10); // removes floating point noise from the accumulated value
		}
		return $values;
	}

	/**
	 * Converts an axis value to its percentage position along the axis, measured from the min value and inset by the padding at each end.
	 *
	 * @param float $value The axis value
	 * @return float The percentage position
	 */
	public function getOffset(float $value) : float {
		return $this->padding + (100 - $this->padding * 2) / ($this->max - $this->min) * ($value - $this->min);
	}

	/**
	 * Retrieves the width of the band each value occupies on a spaced axis.
	 *
	 * @return float The band width as a percentage, or 0 when the axis is not spaced
	 */
	public function getBand() : float {
		return $this->padding * 2;
	}

	/**
	 * Converts the index of a data row to its percentage position along the axis, using the value of the row on a number axis.
	 *
	 * @param int $i The index of the data row
	 * @return ?float The percentage position, or null when the row has no value
	 */
	public function getIndexOffset(int $i) : ?float {
		$value = $this->type === valuetype::number ? $this->sets[0]->get($i) : $i;
		return $value !== null && $value !== false ? $this->getOffset($value) : null;
	}

	/**
	 * Retrieves the corresponding label for the requested data point
	 *
	 * @param int|float $i The index of the data item to select the label for, or the value for a numeric axis
	 * @param ?\Closure $decorator An optional callback to decorate the label
	 * @param labelposition $position Where the label is drawn, which is passed to the decorator
	 * @return ?string The decorated label, or null if there is no label
	 */
	public function getLabel(int|float $i, ?\Closure $decorator = null, labelposition $position = labelposition::axis) : ?string {
		$label = $this->type === valuetype::labels ? $this->sets[0]->get((int) $i) : $i;
		if ($label !== false) {
			return graph::decorate($label ?? $i, $decorator, graph::context($this->data, (int) $i, $position));
		}
		return null;
	}

	/**
	 * Retrieves a data value for a given index and field.
	 *
	 * @param int|float $i The data index
	 * @param string|int $field The data field key to retrieve
	 * @return ?string The value, or null if not found
	 */
	public function getValue(int|float $i, string|int $field) : ?string {
		$value = $this->data->get($field, null, (int) $i);
		return $value === false || $value === null ? null : \strval($value);
	}
}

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
		$low = $config->min ?? $this->getMin($sets);
		$high = $config->max ?? $this->getMax($sets);

		// a configured min and max may be given either way round
		if ($low > $high) {
			[$low, $high] = [$high, $low];
		}
		if (\floatval($low) === \floatval($high)) {
			if ($config->min === null) {
				$low--;
			}
			if ($config->max === null) {
				$high++;
			}
		}

		// calculate lines and steps, an axis of labels cannot have more lines than there are labels
		$lines = $nice ? $config->lines : \min($config->lines, $this->data->length);
		$steps = $config->steps ?? $this->getSteps($low, $high, $lines, $nice);

		// extend a calculated min and max out to the nearest step, rounding to remove floating point noise
		if ($nice) {
			if ($config->min === null) {
				$low = \round(\floor(\round($low / $steps, 6)) * $steps, 10);
			}
			if ($config->max === null) {
				$high = \round(\ceil(\round($high / $steps, 6)) * $steps, 10);
			}
		}

		// set the values, a reversed axis runs from its largest to smallest value
		$this->min = \floatval($config->reverse ? $high : $low);
		$this->max = \floatval($config->reverse ? $low : $high);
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
	 * @return float|int The minimum value of the axis
	 */
	protected function getMin(array $sets) : float|int {
		$min = null;
		foreach ($sets AS $item) {
			$setmin = $this->type === valuetype::labels ? 0 : $item->min;
			if ($setmin !== null && ($min === null || $min > $setmin)) {
				$min = $setmin;
			}
		}
		return $min ?? 0;
	}

	/**
	 * Determine the maximum axis value
	 *
	 * @param array<dataset> $sets An array of dataset objects
	 * @return float|int The maximum value of the axis
	 */
	protected function getMax(array $sets) : float|int {
		$max = null;
		foreach ($sets AS $item) {
			$setmax = $this->type === valuetype::labels ? $item->data->length - 1 : $item->max;
			if ($setmax !== null && ($max === null || $max < $setmax)) {
				$max = $setmax;
			}
		}
		return $max ?? 0;
	}

	/**
	 * Calculates the step size between axis ticks.
	 *
	 * @param float $min The minimum axis value
	 * @param float $max The maximum axis value
	 * @param int $lines The number of grid lines to target
	 * @param bool $nice Whether to round to a human-friendly step, otherwise the step is a whole number as each row is a label
	 * @return float The calculated step size, which is always positive
	 */
	protected function getSteps(float $min, float $max, int $lines = 10, bool $nice = false) : float {
		$steps = \abs($max - $min) / \max($lines - 1, 1); // where there is only one row of data, $lines may be 1
		return $nice ? self::getNiceStep($steps) : \max(\floor($steps), 1);
	}

	/**
	 * Rounds a step up to a human-friendly number, which is 1, 2, 2.5 or 5 multiplied by a power of 10
	 *
	 * @param float $steps The step to round
	 * @return float The rounded step
	 */
	public static function getNiceStep(float $steps) : float {
		$magnitude = \pow(10, \floor(\log10($steps)));
		$normalised = \round($steps / $magnitude, 6);
		$nice = 10;
		foreach ([5, 2.5, 2, 1] AS $item) {
			if ($normalised <= $item) {
				$nice = $item;
			}
		}
		return \round($nice * $magnitude, 10);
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

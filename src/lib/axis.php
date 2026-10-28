<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\{axislabels, exception, grid, labelposition, position, ticks, title, valuetype};

/**
 * A value axis, which datasets are plotted against
 */
class axis {

	/** @var position The edge of the chart the axis is drawn on */
	public protected(set) position $position = position::left;

	/** @var valuetype The type of value the axis represents, detected from the data when not set */
	public protected(set) valuetype $type;

	/** @var bool Whether to draw the axis */
	public protected(set) bool $display = true;

	/** @var float The value at the start of the axis, calculated from the data when not set, larger than the max when the axis is reversed */
	public protected(set) float $min;

	/** @var float The value at the end of the axis, calculated from the data when not set */
	public protected(set) float $max;

	/** @var float The interval between each value on the axis, calculated when not set */
	public protected(set) float $steps;

	/** @var int The number of lines to aim for when calculating the steps */
	public protected(set) int $lines = 11;

	/** @var bool Whether the axis runs from its maximum to its minimum */
	public protected(set) bool $reverse = false;

	/** @var ?string The font family, the chart font when not set, passed to each part of the axis that does not set its own */
	public protected(set) ?string $font = null;

	/** @var int|float The font size in pixels, the chart font size when not set, passed to each part of the axis that does not set its own */
	public protected(set) int|float $size;

	/** @var float The average width of a character as a proportion of the font size, the chart setting when not set, passed to the labels when they do not set their own */
	public protected(set) float $fontwidth;

	/** @var title The title of the axis */
	public protected(set) title $title;

	/** @var axislabels The labels drawn along the axis */
	public protected(set) axislabels $labels;

	/** @var ticks The tick marks drawn along the axis */
	public protected(set) ticks $ticks;

	/** @var grid The grid lines drawn from the axis */
	public protected(set) grid $grid;

	/** @var float The interval between each label */
	public protected(set) float $labelsteps;

	/** @var float The interval between each tick */
	public protected(set) float $ticksteps;

	/** @var float The interval between each grid line */
	public protected(set) float $gridsteps;

	/** @var float The space at each end of the axis as a percentage, so items drawn either side of the first and last values fit within the chart */
	public protected(set) float $padding = 0;

	/** @var data The data the axis labels are read from */
	public protected(set) data $data;

	/**
	 * Parses the options of the axis, and calculates its scale from the datasets plotted against it
	 *
	 * @param non-empty-array<dataset> $sets The dataset objects plotted against the axis
	 * @param bool $space Whether to leave space at each end of the axis for items drawn either side of each value, such as bars
	 * @param position|string|null $position The edge of the chart the axis is drawn on
	 * @param valuetype|string|null $type The type of value the axis represents
	 * @param ?bool $display Whether to draw the axis
	 * @param int|float|null $min The minimum value of the axis
	 * @param int|float|null $max The maximum value of the axis
	 * @param ?float $steps The interval between each value on the axis
	 * @param ?int $lines The number of lines to aim for when calculating the steps
	 * @param ?bool $reverse Whether the axis runs from its maximum to its minimum
	 * @param ?string $font The font family
	 * @param int|float|null $size The font size in pixels
	 * @param ?float $fontwidth The average width of a character as a proportion of the font size
	 * @param array<string, mixed>|string|null $title The title of the axis, or its text
	 * @param ?array<string, mixed> $labels The labels drawn along the axis
	 * @param ?array<string, mixed> $ticks The tick marks drawn along the axis
	 * @param ?array<string, mixed> $grid The grid lines drawn from the axis
	 * @throws exception When an option has an invalid value
	 */
	public function __construct(
		public readonly array $sets,
		bool $space = false,
		position|string|null $position = null,
		valuetype|string|null $type = null,
		?bool $display = null,
		int|float|null $min = null,
		int|float|null $max = null,
		?float $steps = null,
		?int $lines = null,
		?bool $reverse = null,
		?string $font = null,
		int|float|null $size = null,
		?float $fontwidth = null,
		array|string|null $title = null,
		?array $labels = null,
		?array $ticks = null,
		?array $grid = null
	) {
		$first = \reset($sets);
		$graph = $first->graph;
		$this->data = $first->data;

		// parse the options
		if ($position !== null) {
			$this->position = exception::enum('position', $position, position::class);
		}
		if ($type !== null) {
			$this->type = exception::enum('type', $type, valuetype::class);
		} elseif (!isset($this->type)) {
			$this->type = $first->type;
		}
		if ($display !== null) {
			$this->display = $display;
		}
		if ($lines !== null) {
			$this->lines = exception::range('lines', $lines, 2);
		}
		if ($reverse !== null) {
			$this->reverse = $reverse;
		}
		$this->font = $font ?? $graph->font;
		$this->size = $size !== null ? exception::range('size', $size, 0, exclusive: true) : $graph->size;
		$this->fontwidth = $fontwidth !== null ? exception::range('fontwidth', $fontwidth, 0, exclusive: true) : $graph->fontwidth;

		// create each part of the axis with the text settings of the axis when it sets none
		$font = ['font' => $this->font, 'size' => $this->size];
		$this->title = new title(...[...$font, 'size' => $this->size * 1.25, ...\is_string($title) ? ['text' => $title] : $title ?? []]);
		$this->labels = new axislabels(...[...$font, 'fontwidth' => $this->fontwidth, ...$labels ?? []]);
		$this->ticks = new ticks(...$ticks ?? []);
		$this->grid = new grid(...$grid ?? []);

		// work out min and max and steps
		$nice = $this->type === valuetype::number;
		$low = $min ?? $this->getMin($sets);
		$high = $max ?? $this->getMax($sets);

		// a set min and max may be given either way round
		if ($low > $high) {
			[$low, $high] = [$high, $low];
		}
		if (\floatval($low) === \floatval($high)) {
			if ($min === null) {
				$low--;
			}
			if ($max === null) {
				$high++;
			}
		}

		// calculate lines and steps, an axis of labels cannot have more lines than there are labels
		$count = $nice ? $this->lines : \min($this->lines, $this->data->length);
		$steps = $steps !== null ? exception::range('steps', $steps, 0, exclusive: true) : $this->getSteps($low, $high, $count, $nice);

		// extend a calculated min and max out to the nearest step, rounding to remove floating point noise
		if ($nice) {
			if ($min === null) {
				$low = \round(\floor(\round($low / $steps, 6)) * $steps, 10);
			}
			if ($max === null) {
				$high = \round(\ceil(\round($high / $steps, 6)) * $steps, 10);
			}
		}

		// set the values, a reversed axis runs from its largest to smallest value
		$this->min = \floatval($this->reverse ? $high : $low);
		$this->max = \floatval($this->reverse ? $low : $high);
		$this->steps = $steps;
		$this->labelsteps = $this->labels->steps ?? $steps;
		$this->ticksteps = $this->ticks->steps ?? $steps;
		$this->gridsteps = $this->grid->steps ?? $steps;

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
		return $this->position;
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

		// divide the range between the lines, of which a single row of data has one
		$steps = \abs($max - $min) / \max($lines - 1, 1);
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

		// list each step from the minimum, rounding off floating point noise
		$values = [];
		$range = \abs($this->max - $this->min);
		$count = \intval(\floor(\round($range / $steps, 6)));
		$direction = $this->max < $this->min ? -1 : 1;
		for ($n = 0; $n <= $count; $n++) {
			$values[] = \round($this->min + $n * $steps * $direction, 10);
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
	 * @param \Closure $decorator Formats the label
	 * @param labelposition $position Where the label is drawn, which is passed to the decorator
	 * @param ?float $share The share of the total the value labelled makes up, which is passed to the decorator
	 * @return ?string The decorated label, or null if there is no label
	 */
	public function getLabel(int|float $i, \Closure $decorator, labelposition $position = labelposition::axis, ?float $share = null) : ?string {
		$label = $this->type === valuetype::labels ? $this->sets[0]->get(\intval($i)) : $i;
		if ($label !== false) {
			return graph::decorate($label ?? $i, $decorator, graph::context($this->data, \intval($i), $position, $share));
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
		$value = $this->data->get($field, null, \intval($i));
		return $value === false || $value === null ? null : \strval($value);
	}
}

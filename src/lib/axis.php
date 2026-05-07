<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

/**
 * @property-read string $position
 * @property-read ?string $type
 * @property-read bool $display
 * @property-read ?float $min
 * @property-read ?float $max
 * @property-read bool $reverse
 * @property-read data $data
 * @property-read array|string|null $title
 * @property-read array $labels
 * @property-read array $tooltip
 * @property-read array $ticks
 * @property-read array $grid
 * @property-read array $sets
 */
class axis {

	/** @var string Axis position: left, right, top, or bottom */
	protected string $position = 'left';

	/** @var ?string Axis type: labels, date, time, number, or null to autodetect */
	protected ?string $type = null;

	/** @var bool Whether to display the axis */
	protected bool $display = true;

	/** @var ?float Minimum axis value, null for auto-calculated */
	protected ?float $min = null;

	/** @var ?float Maximum axis value, null for auto-calculated */
	protected ?float $max = null;

	/** @var ?float Step size between axis ticks, null for auto-calculated */
	protected ?float $steps = null;

	/** @var int Target number of grid lines */
	protected int $lines = 11;

	/** @var int Width of available space for rendering bars */
	protected int $width = 80;

	/** @var bool Whether to flip the axis direction */
	protected bool $reverse = false;

	/** @var bool Whether to add spacing for bar-type datasets */
	protected bool $space = false;

	/** @var data The data object for this axis */
	protected data $data;

	/** @var array<string, mixed>|string|null Title configuration or text string */
	protected array|string|null $title = [
		'text' => null,
		'font' => null,
		'size' => null,
		'weight' => null,
		'style' => null,
		'color' => null,
		'decorator' => null, // callable
		'padding' => 10,
		'display' => true
	];
	/** @var array<string, mixed> Label display configuration */
	protected array $labels = [
		'font' => null,
		'size' => null,
		'weight' => null,
		'style' => null,
		'color' => null,
		'decorator' => null, // callable
		'steps' => null,
		'display' => true,
		'angle' => null, // what angle the labels display at
		'hreffield' => null // The key in the data that contains the href
	];
	/** @var array<string, mixed> Tooltip label configuration */
	protected array $tooltip = [
		'font' => null,
		'size' => null,
		'weight' => 'bold',
		'style' => null,
		'color' => null,
		'decorator' => null, // callable
		'display' => true,
	];
	/** @var array<string, mixed> Tick mark configuration */
	protected array $ticks = [
		'width' => 5,
		'stroke' => 1,
		'padding' => 5,
		'steps' => null,
		'color' => '#999',
		'display' => true
	];
	/** @var array<string, mixed> Grid line configuration */
	protected array $grid = [
		'stroke' => 1,
		'steps' => null,
		'color' => '#DDD',
		'display' => true
	];

	/** @var array<dataset> The dataset objects bound to this axis */
	protected array $sets;

	/**
	 * Initialises the axis with configuration and associated datasets.
	 *
	 * @param array $config Configuration options for the axis
	 * @param array $sets Array of dataset objects bound to this axis
	 */
	public function __construct(array $config, array $sets) {
		$this->data = $sets[0]->data;

		// copy config to properties
		$colours = ['color', 'background'];
		foreach (\array_keys(\get_object_vars($this)) AS $key) {
			if (\array_key_exists($key, $config)) {
				if (\in_array($key, $colours)) {
					$config[$key] = new colour($config[$key]['color'] ?? $config[$key], $config[$key]['opacity'] ?? null);
				}
				$this->{$key} = \is_array($this->{$key}) && \is_array($config[$key]) ? \array_merge($this->{$key}, $config[$key]) : $config[$key];
			}
		}

		// work out type
		if (empty($this->type)) {
			$this->type = $this->getType($sets[0]);
		}

		// work out min and max and steps
		$nice = $this->type === 'number';
		$reverse = $this->reverse;

		// set the axis min and max
		$min = $this->min ?? $this->{$reverse ? 'getMax' : 'getMin'}($sets, $this->type, $nice);
		$max = $this->max ?? $this->{$reverse ? 'getMin' : 'getMax'}($sets, $this->type);
		if ($min === $max) {
			if ($this->min === null) {
				${$reverse ? 'max' : 'min'}--;
			}
			if ($this->max === null) {
				${$reverse ? 'min' : 'max'}++;
			}
		}

		// calculate lines and steps
		$lines = \min($this->lines, $sets[0]->data->length);
		$steps = $this->steps ?? $this->getSteps($min, $max, $lines, !$nice, $nice);

		// add up to next step to top
		if ($this->max === null && $nice && ($remain = \fmod($max - $min, $steps)) > 0) {
			$max += $steps - $remain;
		}

		// set the values
		$this->min = $min;
		$this->max = $max;
		$this->steps = $steps;

		// sort out steps
		foreach (['grid', 'ticks', 'labels'] AS $item) {
			if ($this->{$item}['steps'] === null) {
				$this->{$item}['steps'] = $steps;
			}
		}

		// set the axis to the dataset
		foreach ($sets AS $item) {

			// does the dataset take up space left and right of the centrepoint
			if ($item::SPACE) {
				$this->space = true;
			}
			$item->axisobj = $this;
		}
		$this->sets = $sets;
	}

	/**
	 * Determines the axis type from the first value in the dataset.
	 *
	 * @param dataset $set The dataset to inspect
	 * @return string The detected axis type: 'labels', 'date', or 'number'
	 */
	protected function getType(dataset $set) : string {
		if (($value = $set->get(0)) !== false) {
			if (\is_string($value)) {
				return 'labels';
			} elseif ($value instanceof \DateTime) {
				return 'date';
			}
		}
		return 'number';
	}

	/**
	 * Calculates the minimum value across all datasets for the axis.
	 *
	 * @param ?array $sets Array of dataset objects to evaluate
	 * @param string $type The axis type
	 * @param bool $nice Whether to round to a nice number
	 * @return float|int The calculated minimum value
	 */
	protected function getMin(?array $sets, string $type, bool $nice = false) : float|int {
		$min = null;
		foreach ($sets AS $item) {
			$setmin = $type === 'labels' ? 0 : $item->min;
			if ($min === null || $min > $setmin) {
				$min = $setmin;
			}
		}
		return $nice && $min !== null ? $this->getNiceNumber($min, false) : ($min ?? 0);
	}

	/**
	 * Calculates the maximum value across all datasets for the axis.
	 *
	 * @param ?array $sets Array of dataset objects to evaluate
	 * @param string $type The axis type
	 * @param bool $nice Whether to round to a nice number
	 * @return float|int The calculated maximum value
	 */
	protected function getMax(?array $sets, string $type, bool $nice = false) : float|int {
		$max = null;
		foreach ($sets AS $item) {
			$setmax = $type === 'labels' ? $item->data->length-1 : $item->max;
			if ($max === null || $max < $setmax) {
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
	 * @return float The calculated step size
	 */
	protected function getSteps(float $min, float $max, int $lines = 10, bool $round = false, bool $nice = false) : float {
		$reverse = $min > $max;
		$range = $max - $min;
		$steps = $range / \max($lines - 1, 1); // where there is only one row of data, $lines may be 1

		// where the labels are fixed, steps canot be fractional
		if ($round) {
			return \floor($steps);

		// find a good number to step up with
		} else {
			return $nice ? $this->getNiceNumber($steps, !$reverse) : $steps;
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

	/**
	 * Retrieves and decorates the label for a given axis index.
	 *
	 * @param int $i The axis index
	 * @param string|\Closure|null $decorator An optional decorator for formatting the label
	 * @param array $options Additional options passed to the decorator
	 * @return ?string The formatted label string, or null
	 */
	public function getLabel(int $i, string|\Closure|null $decorator = null, array $options = []) : ?string {
		if ($this->type !== 'labels' || ($label = $this->sets[0]->get($i)) !== false) {
			return graph::decorate($label ?? $i, $decorator, \array_merge(['data' => $this->sets[0]->data, 'index' => $i], $options));
		}
		return null;
	}

	/**
	 * Retrieves a data value for a given index and field.
	 *
	 * @param int $i The data index
	 * @param string $field The data field key to retrieve
	 * @return ?string The value, or null if not found
	 */
	public function getValue(int $i, string $field) : ?string {
		if (($href = $this->sets[0]->data->get($field, null, $i)) !== false) {
			return $href;
		}
		return null;
	}

	/**
	 * Retrieves a protected property value by name.
	 *
	 * @param string $var The property name to retrieve
	 * @return mixed The value of the requested property
	 */
	public function __get(string $var) : mixed {
		return $this->{$var};
	}
}

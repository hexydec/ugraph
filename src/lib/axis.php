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
	 * Constructs an axis object
	 * 
	 * @param array $config A configuration array
	 * @param array<dataset> $sets An array of dataset objects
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
			$this->type = $sets[0]->type;
		}

		// work out min and max and steps
		$nice = $this->type === 'number';
		$reverse = $this->reverse;

		// set the axis min and max
		$min = $this->min ?? $this->{$reverse ? 'getMax' : 'getMin'}($sets, $this->type, $nice);
		$max = $this->max ?? $this->{$reverse ? 'getMin' : 'getMax'}($sets, $this->type);

		// a reversed axis runs from its largest to smallest value, which a configured min and max must also do
		if ($reverse && $min < $max) {
			[$min, $max] = [$max, $min];
		}
		if (\floatval($min) === \floatval($max)) {
			if ($this->min === null) {
				${$reverse ? 'max' : 'min'}--;
			}
			if ($this->max === null) {
				${$reverse ? 'min' : 'max'}++;
			}
		}

		// calculate lines and steps, an axis of labels cannot have more lines than there are labels
		if ($this->steps !== null && $this->steps <= 0) {
			throw new \InvalidArgumentException('Axis steps must be greater than zero');
		}
		$lines = $nice ? $this->lines : \min($this->lines, $sets[0]->data->length);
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
	 * Determine the minimum axis value
	 * 
	 * @param array<dataset> $sets An array of dataset objects
	 * @param string $type The type of value
	 * @param bool $nice Whether to round the number down to the nearst good multiple
	 * @return float|int The minimum value of the axis
	 */
	protected function getMin(array $sets, string $type, bool $nice = false) : float|int {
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
	 * Determine the maximum axis value
	 * 
	 * @param array<dataset> $sets An array of dataset objects
	 * @param string $type The type of value
	 * @param bool $nice Whether to round the number down to the nearst good multiple
	 * @return float|int The maximum value of the axis
	 */
	protected function getMax(array $sets, string $type, bool $nice = false) : float|int {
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
	 * Converts an axis value to its percentage position along the axis, measured from the min value.
	 *
	 * @param float $value The axis value
	 * @return float The percentage position
	 */
	public function getPosition(float $value) : float {
		return 100 / ($this->max - $this->min) * ($value - $this->min);
	}

	/**
	 * Retrieves the corresponding label for the requested data point
	 *
	 * @param int|float $i The index of the data item to select the label for, or the value for a numeric axis
	 * @param ?\Closure $decorator An optional callback to decorate the label
	 * @param array $config A configration array to pass to the callback
	 * @return ?string The decorated label, or null if there is no label
	 */
	public function getLabel(int|float $i, ?\Closure $decorator = null, array $config = []) : ?string {
		$label = $this->type === 'labels' ? $this->sets[0]->get((int) $i) : $i;
		if ($label !== false) {
			return graph::decorate($label ?? $i, $decorator, \array_merge(['data' => $this->sets[0]->data, 'index' => (int) $i], $config));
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
		$value = $this->sets[0]->data->get($field, null, (int) $i);
		return $value === false || $value === null ? null : \strval($value);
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

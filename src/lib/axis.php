<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class axis {

	/**
	 * @var string $position Axis position (cartesian), "left" or "right"
	 */
	protected string $position = 'left';

	/**
	 * @var ?string $type Type of axis - "labels", "date", "number", null to autodetect
	 */
	protected ?string $type = null;

	/**
	 * @var bool $display Whether to display the axis
	 */
	protected bool $display = true; // whether to display the axis
	protected ?float $min = null; // minimum value, null for auto
	protected ?float $max = null; // maximum value, null for auto
	protected ?float $steps = null; // map over the lower values if not set
	protected int $lines = 11; // calculate the number of lines from this value
	protected int $width = 80; // width of available space to use when rendering for example bars
	protected bool $reverse = false; // flip the axis
	protected bool $space = false;  // specifies whether to give space on either site of the chart to allow for data points that fill the availble space
	protected data $data;
	protected array|string $title = [
		'font' => null,
		'size' => null,
		'weight' => null,
		'style' => null,
		'color' => null,
		'decorator' => null, // callable
		'padding' => 10,
		'display' => true
	];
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
	protected array $tooltip = [
		'font' => null,
		'size' => null,
		'weight' => 'bold',
		'style' => null,
		'color' => null,
		'decorator' => null, // callable
		'display' => true,
	];
	protected array $ticks = [
		'width' => 5,
		'stroke' => 1,
		'padding' => 5,
		'steps' => null,
		'color' => '#999',
		'display' => true
	];
	protected array $grid = [
		'stroke' => 1,
		'steps' => null,
		'color' => '#DDD',
		'display' => true
	];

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
		$min = $this->min ?? $this->{$reverse ? 'getMax' : 'getMin'}($sets, $this->type, $nice);
		$max = $this->max ?? $this->{$reverse ? 'getMin' : 'getMax'}($sets, $this->type);
		$lines = \min($this->lines ?? 5, $sets[0]->data->length);
		$steps = $this->steps ?? $this->getSteps($min, $max, $lines, !$nice, $nice);

		// add up to next step to top
		if ($this->max === null && $nice && ($remain = \fmod($max - $min, $steps)) > 0) {
			$max += $steps - $remain;
		}

		// set the axis min and max
		if ($min === $max) {
			if ($this->min === null) {
				${$reverse ? 'max' : 'min'}--;
			}
			if ($this->max === null) {
				${$reverse ? 'min' : 'max'}++;
			}
		}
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
	 * Determine the number of unit steps between each axis tick
	 * 
	 * @param float $min The minimum axis value
	 * @param float Max The maximum axis value
	 * @param int $lines The number of lines across the axis to split the range into
	 * @param bool $round Whether to round the output value down to the nearest integer
	 * @param bool $nice Whether to determine a nice multiple as a step number
	 * @return float The number of steps per tick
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
	 * Generate a nicer more rounded number from the input value
	 * 
	 * @param float $value The input value
	 * @param bool $up Whether to round up or down
	 * @return float The nice number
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
	 * Retrieves the corresponding label for the requested data point
	 * 
	 * @param int $i The index of the data item to select the label for
	 * @param ?\Closure $decorator An optional callback to decorate the label
	 * @param array $config A configration array to pass to the callback
	 * @return ?string The decorated label, or null if there is no label
	 */
	public function getLabel(int $i, ?\Closure $decorator = null, array $config = []) : ?string {
		if ($this->type !== 'labels' || ($label = $this->sets[0]->get($i)) !== false) {
			return graph::decorate($label ?? $i, $decorator, \array_merge(['data' => $this->sets[0]->data, 'index' => $i], $config));
		}
		return null;
	}

	/**
	 * Retrieve a specific data value
	 * 
	 * @param int $i The index of the data item to retrieve
	 * @param string $field The key of the value in the data array to select
	 * @return ?string The requested value
	 */
	public function getValue(int $i, string $field) : ?string {
		if (($href = $this->sets[0]->data->get($field, null, $i)) !== false) {
			return $href;
		}
		return null;
	}

	/**
	 * Read class properties
	 * 
	 * @param string $var The amr of the property to retrieve
	 * @return mixed The property value
	 */
	public function __get(string $var) {
		return $this->{$var};
	}
}

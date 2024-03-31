<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class axis {

	protected array $config = [
		'position' => 'left',
		'type' => null, // type of axis - labels|date|time|number, null to autodetect
		'data' => null, // for labels, stores the values
		'display' => true, // whether to display the axis
		'min' => null, // minimum value, null for auto
		'max' => null, // maximum value, null for auto
		'steps' => null, // map over the lower values if not set
		'lines' => 11, // calculate the number of lines from this value
		'width' => 80, // width of available space to use when rendering for example bars
		'reverse' => false, // flip the axis
		'space' => false, // specifies whether to give space on either site of the chart to allow for data points that fill the availble space
		'title' => [
			'font' => null,
			'size' => null,
			'text' => null,
			'padding' => 10,
			'display' => true
		],
		'labels' => [
			'font' => null,
			'size' => null,
			'decorator' => null, // callable
			'color' => null,
			'steps' => null,
			'display' => true,
			'angle' => null // what angle the labels display at
		],
		'ticks' => [
			'width' => 5,
			'stroke' => 1,
			'padding' => 5,
			'steps' => null,
			'color' => '#999',
			'display' => true
		],
		'grid' => [
			'stroke' => 1,
			'steps' => null,
			'color' => '#DDD',
			'display' => true
		]
	];

	public array $sets;

	public function __construct(array $config, array $sets = []) {
		$config = \array_replace_recursive($this->config, $config);

		// work out type
		if ($config['type'] === null) {
			$config['type'] = $this->getType($config['data']);
		}

		// work out min and max and steps
		$nice = $config['type'] === 'number';
		$min = $config['min'] ?? $this->{$config['reverse'] ? 'getMax' : 'getMin'}($sets, $config['type'], $nice);
		$max = $config['max'] ?? $this->{$config['reverse'] ? 'getMin' : 'getMax'}($sets, $config['type']);
		$lines = \min($config['lines'] ?? 5, \count($sets[0]->data));
		$steps = $config['steps'] ?? $this->getSteps($min, $max, $lines, $config['type'] !== 'number', $nice);

		// add up to next step to top
		if ($config['max'] === null && $nice && ($remain = \fmod($max - $min, $steps)) > 0) {
			$max += $steps - $remain;
		}

		// set the axis min and max
		if ($min === $max) {
			if ($config['min'] === null) {
				${$config['reverse'] ? 'max' : 'min'}--;
			}
			if ($config['max'] === null) {
				${$config['reverse'] ? 'min' : 'max'}++;
			}
		}
		$config['min'] = $min;
		$config['max'] = $max;
		$config['steps'] = $steps;

		// sort out steps
		foreach (['grid', 'ticks', 'labels'] AS $item) {
			if ($config[$item]['steps'] === null) {
				$config[$item]['steps'] = $steps;
			}
		}

		// set the axis to the dataset
		foreach ($sets AS $item) {

			// does the dataset take up space left and right of the centrepoint
			if ($item->space) {
				$this->config['space'] = true;
			}
			$item->axisobj = $this;
		}
		$this->config = $config;
		$this->sets = $sets;
	}

	protected function getType(?array $data) {
		if (isset($data[0])) {
			if (\is_string($data[0])) {
				return 'labels';
			} elseif ($data[0] instanceof \DateTime) {
				return 'date';
			}
		}
		return 'number';
	}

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

	protected function getMax(?array $sets, string $type, bool $nice = false) : float|int {
		$max = null;
		foreach ($sets AS $item) {
			$setmax = $type === 'labels' ? \count($item->data)-1 : $item->max;
			if ($max === null || $max < $setmax) {
				$max = $setmax;
			}
		}
		return $nice && $max !== null ? $this->getNiceNumber($max, true) : ($max ?? 0);
	}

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

	public function __get(string $var) {
		return $this->config[$var] ?? null;
	}
}

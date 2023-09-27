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
		'lines' => 10, // calculate the number of lines from this value
		'reverse' => false, // flip the axis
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

	public function __construct(array $config, array $sets = []) {
		$config = \array_replace_recursive($this->config, $config);

		// work out type
		if ($config['type'] === null) {
			$config['type'] = $this->getType($config['data']);
		}

		// work out min and max
		$min = $config['min'] ?? ($config['reverse'] ? $this->getMax($sets, $config['type']) : $this->getMin($sets, $config['type']));
		$max = $config['max'] ?? ($config['reverse'] ? $this->getMin($sets, $config['type']) : $this->getMax($sets, $config['type']));

		// get steps
		$steps = $config['steps'] ?? $this->getSteps($min, $max, $config['lines'] ?? 5);

		// reset min and max to nearest step
		if (\in_array($config['position'], ['left', 'right'])) {

			// move min to nearest nice number
			if ($config[$config['reverse'] ? 'max' : 'min'] === null) {
				$gap = \fmod($config['reverse'] ? $max : $min, $steps);
				if ($config['reverse']) {
					$max += $gap;
				} else {
					$min -= $gap;
				}
			}

			// move max to top step
			if ($config[$config['reverse'] ? 'min' : 'max'] === null) {
				$value = $steps * $config['lines'];
				if ($config['reverse']) {
					$min = $max + $value;
				} else {
					$max = $value - $min;
				}
			}
			// $config['min'] = $config['min'] - \fmod($config['min'], $config['grid']['steps']);
			// $mod = \fmod($config['max'], $config['grid']['steps']);
			// $config['max'] = $config['max'] + ($mod ? $config['grid']['steps'] - $mod : 0);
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

		// sort out steps
		foreach (['grid', 'ticks', 'labels'] AS $item) {
			if ($config[$item]['steps'] === null) {
				$config[$item]['steps'] = $steps;
			}
		}

		// set the axis to the dataset
		foreach ($sets AS $item) {
			$item->axisobj = $this;
		}

		$this->config = $config;
	}

	protected function getMin(?array $sets, string $type) : float|int|null {
		$min = null;
		foreach ($sets AS $item) {
			$setmin = $type === 'labels' ? 0 : $item->min;
			if ($min === null || $min > $setmin) {
				$min = $setmin;
			}
		}
		return $min;
	}

	protected function getMax(?array $sets, string $type) : float|int|null {
		$max = null;
		foreach ($sets AS $item) {
			$setmax = $type === 'labels' ? \count($item->data)-1 : $item->max;
			if ($max === null || $max < $setmax) {
				$max = $setmax;
			}
		}
		return $max;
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

	protected function getSteps(float $min, float $max, int $divide = 10) : float {
		$range = $max > $min ? $max - $min : $min - $max;
		$steps = $range / $divide;
		$test = $steps;
		$prec = (int) \strpos(\strrev(\strval($steps)), ".") * -1;
		$max = $test * 1.1; // allowed to be up to 10% bigger
		do {
			$steps = $test;
			$test = $this->ceil($test, ++$prec);
		} while ($test < $max);
		return $steps;
	}

	protected function ceil(float $value, int $precision = 0) : float {
		$multiplier = \pow(10, $precision);
		if ($precision === 0) {
			return \ceil($value);
		} elseif ($precision > 0) {
			return \ceil($value / $multiplier) * $multiplier;
		} else {
			return \ceil($value / $multiplier) * $multiplier;
		}
	}

	public function __get(string $var) {
		return $this->config[$var] ?? null;
	}
}

<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class line extends dataset {

	protected graph $graph;
	public ?axis $axisobj = null;

	/**
	 * @var bool Whether the chart needs spacing left and right of the tick
	 */
	const SPACE = false;

	/**
	 * @var bool Whether the chart representation is filled by default
	 */
	const FILL = false;

	public function __construct(graph $graph, array $config, data $data) {

		// set background to a default fade
		if (!\array_key_exists('background', $config)) {
			$config['background'] = [
				[
					'color' => $config['color'],
					'opacity' => 0.3,
					'offset' => '0%'
				],
				[
					'color' => $config['color'],
					'opacity' => 0,
					'offset' => '100%'
				]
			];
		}
		
		// set default point color
		if (empty($config['points']['background'])) {
			$config['points']['background'] = $config['color'];
		}

		// set comparison display
		if (!\array_key_exists('comparecolor', $config)) {
			$config['comparecolor'] = [
				'color' => $config['color'],
				'opacity' => 0.5
			];
		}

		// construct parent
		parent::__construct($graph, $config, $data);
	}

	public function __get(string $var) {
		return $this->{$var};
	}

	public function drawGraph(axis $labels, array &$defs = [], bool $compare = false) : ?string {
		if (($points = $this->getPoints($labels, $compare)) !== false) {
			$prec = $this->precision;
			$low = [];
			$high = [];
			$start = [];

			// render first part of onpage box
			if (!\is_array($points[0]) && $this->background !== null) {
				$low[] = 'M-10,'.\round($points[0]->y, $prec);
				$cmd = 'L';
				$start[] = 'M-10,100';
			} else {
				$cmd = 'M';
			}

			// render data points
			foreach ($points AS $item) {
				if (\is_array($item)) {
					$low[] = $cmd.\round($item[0]->x, $prec).','.\round($item[0]->y, $prec);
					$cmd = 'L';
					$high[] = $cmd.\round($item[1]->x, $prec).','.\round($item[1]->y, $prec);
				} else {
					$low[] = $cmd.\round($item->x, $prec).','.\round($item->y, $prec);
					$cmd = 'L';
					$start[] = $cmd.\round($item->x, $prec).',100';
				}
			}

			// render rest of the box
			if ($high) {
				$low = \array_merge($low, \array_reverse($high));
			} elseif ($this->background !== null) {
				$low[] = 'h10V110H0';
				$start[] = 'h10V110H0';
			}

			// animate
			if ($this->animation !== null) {
				$animation = graph::tag('animate', [
					'attributeName' => 'd',
					'dur' => $this->animation.'s',
					'values' => \implode('', $start).';'.\implode('', $low),
					'fill' => 'freeze',
					'calcMode' => 'spline',
					'keySplines' => '0 0.25 0.25 1',
					'begin' => $this->index ? ($this->index * $this->animation).'s' : null
				]);
			}
			
			// get render line and fill settings
			$colour = $compare ? $this->comparecolor : $this->color;
			$background = $compare ? $this->comparebackground : $this->background;
			$width = $compare ? $this->comparewidth : $this->width;
			$dash = $compare ? $this->comparedash : $this->dash;

			// render path
			$attr = [
				'class' => 'l',
				'd' => $this->animation ? null : \implode('', $low),
				'stroke' => $colour !== null ? $colour->getFill($defs) : null,
				'stroke-width' => $colour !== null ? $width : null,
				'stroke-dasharray' => $colour !== null ? $dash : null,
				'fill' => $background !== null ? $background->getFill($defs) : 'none',
				'vector-effect' => $this->responsive ? 'non-scaling-stroke' : null
			];
			return graph::tag('path', $attr, $animation ?? null);
		}
		return null;
	}

	public function getPoints(axis $labels, bool $compare = false) : array|false {
		$key = $compare ? 'comparepoints' : 'points';
		if (empty($this->{$key})) {
			$config = $this->config['points'];

			// make point objects
			$i = 0;
			while (($item = $this->get($i, $compare)) !== false) {
				if ($labels->type !== 'number') {
					$value = $i;
				} elseif (($value = $labels->sets[0]->get($i)) !== null) {
					$value -= $labels->min;
				}
				if ($value !== null) {
					if (\is_array($item)) {
						$points = [];
						foreach ($item AS $val) {
							$pos = $this->getPosition($labels, $value, \floatval($val));
							$points[] = new point($config, $pos['x'], $pos['y']);
						}
						$this->{$key}[] = $points;
					} else {
						$pos = $this->getPosition($labels, $value, \floatval($item));
						$this->{$key}[] = new point($config, $pos['x'], $pos['y']);
					}
				}
				$i++;
			}
		}
		return $this->{$key} ?: false;
	}

	protected function getPosition(axis $labels, float $x, float $y) : array {
		$xdiv = $labels->max - $labels->min === 0.0 ? 0 : (1 / ($labels->max - $labels->min)) * 100;
		$min = $this->axisobj->min;
		$max = $this->axisobj->max;
		$ydiv = $max - $min === 0.0 ? 0 : (1 / ($max - $min)) * 100;
		return [
			'x' => $xdiv * $x,
			'y' => ($this->axisobj->max - $y) * $ydiv
		];
	}
}

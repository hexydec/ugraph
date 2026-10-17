<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

/**
 * @property-read array $config
 * @property-read int $index
 * @property-read ?array $responsive
 * @property-read ?int $width
 */
class line extends dataset {

	/** @var graph The parent graph object */
	protected graph $graph;

	/** @var ?axis The resolved axis object for this dataset */
	public ?axis $axisobj = null;

	/**
	 * @var bool Whether the chart needs spacing left and right of the tick
	 */
	const SPACE = false;

	/**
	 * @var bool Whether the chart representation is filled by default
	 */
	const FILL = false;

	/**
	 * Initialises the line chart dataset with default colours and settings.
	 *
	 * @param graph $graph The parent graph object
	 * @param array $config Configuration options for the line chart
	 * @param data $data The data object containing the dataset values
	 */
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

	/**
	 * Retrieves a protected property value by name.
	 *
	 * @param string $var The property name to retrieve
	 * @return mixed The value of the requested property
	 */
	public function __get(string $var) : mixed {
		return $this->{$var};
	}

	/**
	 * Renders the line chart as an SVG path element.
	 *
	 * @param axis $labels The label axis used for positioning
	 * @param array $defs SVG defs array, passed by reference for gradient definitions
	 * @param bool $compare Whether to render the comparison dataset
	 * @return ?string The SVG path markup, or null if no points exist
	 */
	public function drawGraph(axis $labels, array &$defs = [], bool $compare = false) : ?string {
		if (($points = $this->getPoints($labels, $compare)) !== false) {

			// split the points into runs, each gap in the data ends a run
			$runs = [];
			$run = [];
			foreach ($points AS $item) {
				if (\is_array($item) || ($item->x !== null && $item->y !== null)) {
					$run[] = $item;
				} elseif ($run) {
					$runs[] = $run;
					$run = [];
				}
			}
			if ($run) {
				$runs[] = $run;
			}

			if ($runs) {

				// get render line and fill settings
				$colour = $compare ? $this->comparecolor : $this->color;
				$background = $compare ? $this->comparebackground : $this->background;
				$width = $compare ? $this->comparewidth : $this->width;
				$dash = $compare ? $this->comparedash : $this->dash;
				$stroke = [
					'stroke' => $colour?->getFill($defs),
					'stroke-opacity' => $colour?->getOpacity(),
					'stroke-width' => $colour !== null ? $width : null,
					'stroke-dasharray' => $colour !== null ? (\is_array($dash) ? \implode(' ', $dash) : $dash) : null
				];
				$fill = [
					'fill' => $background?->getFill($defs) ?? 'none',
					'fill-opacity' => $background?->getOpacity()
				];

				// an area with gaps is filled and stroked separately, so the stroke does not run down the edges of each gap
				$range = \is_array($runs[0][0]);
				$area = !$range && $background !== null;
				$gaps = \count($runs) > 1 || $runs[0][0] !== $points[0] || \end($runs[0]) !== \end($points);
				if ($area && $gaps) {
					return $this->drawPath($this->getRunPaths($runs, $points, true), ['fill' => $fill['fill'], 'fill-opacity' => $fill['fill-opacity']])
						.$this->drawPath($this->getRunPaths($runs, $points, false), \array_merge($stroke, ['fill' => 'none']));
				}
				return $this->drawPath($this->getRunPaths($runs, $points, $area), \array_merge($stroke, $fill));
			}
		}
		return null;
	}

	/**
	 * Builds the path data for each run of points, along with the matching path to animate from.
	 *
	 * @param array<array<point|array<point>>> $runs The runs of consecutive points
	 * @param array<point|array<point>> $points All of the points, used to determine whether a run reaches the edge of the chart
	 * @param bool $close Whether to close each run into a filled area below the line
	 * @return array{0: string, 1: string} The path data and the path data to animate from
	 */
	protected function getRunPaths(array $runs, array $points, bool $close) : array {
		$prec = $this->precision;
		$low = [];
		$start = [];
		foreach ($runs AS $run) {
			$first = $run[0] === $points[0];
			$last = \end($run) === \end($points);
			$high = [];
			$base = [];
			$cmd = 'M';

			// extend the first area off the left of the chart
			if ($close && $first) {
				$low[] = 'M-10,'.\round($run[0]->y, $prec);
				$start[] = 'M-10,100';
				$cmd = 'L';
			}

			// render data points
			foreach ($run AS $item) {
				if (\is_array($item)) {
					$low[] = $cmd.\round($item[0]->x, $prec).','.\round($item[0]->y, $prec);
					$start[] = $cmd.\round($item[0]->x, $prec).',100';
					$high[] = 'L'.\round($item[1]->x, $prec).','.\round($item[1]->y, $prec);
					$base[] = 'L'.\round($item[1]->x, $prec).',100';
				} else {
					$low[] = $cmd.\round($item->x, $prec).','.\round($item->y, $prec);
					$start[] = $cmd.\round($item->x, $prec).',100';
				}
				$cmd = 'L';
			}

			// close the range or the area below the line, extending the last area off the right of the chart
			if ($high) {
				\array_push($low, ...\array_reverse($high));
				\array_push($start, ...\array_reverse($base));
			} elseif ($close) {
				$end = ($last ? 'h10' : '').'V110H'.($first ? '-10' : \round($run[0]->x, $prec)).'Z';
				$low[] = $end;
				$start[] = $end;
			}
		}
		return [\implode('', $low), \implode('', $start)];
	}

	/**
	 * Renders a path for the line chart, animating it from the bottom of the chart when animation is on.
	 *
	 * @param array{0: string, 1: string} $paths The path data and the path data to animate from
	 * @param array<string, mixed> $attr The stroke and fill attributes
	 * @return string The SVG path markup
	 */
	protected function drawPath(array $paths, array $attr) : string {
		[$d, $start] = $paths;
		$animation = null;
		if ($this->animation !== null) {
			$animation = graph::tag('animate', [
				'attributeName' => 'd',
				'dur' => $this->animation.'s',
				'values' => $start.';'.$d,
				'fill' => 'freeze',
				'calcMode' => 'spline',
				'keySplines' => '0 0.25 0.25 1',
				'begin' => $this->index ? ($this->index * $this->animation).'s' : null
			]);
		}
		return graph::tag('path', \array_merge([
			'class' => 'l',
			'd' => $this->animation ? null : $d,
		], $attr, [
			'vector-effect' => $this->responsive ? 'non-scaling-stroke' : null
		]), $animation, false);
	}

	/**
	 * Generates point objects for the line chart from the dataset.
	 *
	 * @param axis $labels The label axis used for calculating positions
	 * @param bool $compare Whether to generate comparison points
	 * @return array|false Array of point objects, or false if no data exists
	 */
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
				// points with a missing value have no position, which leaves a gap in the line
				$values = \is_array($item) ? $item : [$item];
				if ($value === null || \in_array(null, $values, true)) {
					$this->{$key}[] = new point($config);
				} elseif (\is_array($item)) {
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
				$i++;
			}
		}
		return $this->{$key} ?: false;
	}

	/**
	 * Calculates the x and y position for a data point within the chart area.
	 *
	 * @param axis $labels The label axis used for x-coordinate scaling
	 * @param float $x The x data value
	 * @param float $y The y data value
	 * @return array Associative array with 'x' and 'y' percentage positions
	 */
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

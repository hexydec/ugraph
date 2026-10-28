<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\{charttype, labelposition};

class radar extends circular {

	/** @var charttype The type of chart */
	public protected(set) charttype $type = charttype::radar;

	/**
	 * Draws a spoke for each of up to 30 labels, when it is not set
	 *
	 * @param mixed ...$options The options of the chart
	 */
	public function __construct(mixed ...$options) {
		$options['labels'] = [...['lines' => 30], ...$options['labels'] ?? []];
		parent::__construct(...$options);
	}

	/**
	 * Draws concentric circles for the radar axis grid
	 *
	 * @param axis $axis The axis object containing grid configuration
	 * @return string The rendered SVG circles string
	 */
	protected function drawAxisCircles(axis $axis) : string {
		$circles = [];
		$rad = 50;
		$prec = $this->precision;

		// draw a circle at each step, except the centre
		foreach ($axis->getStepValues($axis->gridsteps) AS $value) {
			$r = \round($rad / 100 * $axis->getOffset($value), $prec);
			if ($r > 0) {
				$circles[] = $this->tag('circle', [
					'cx' => $rad,
					'cy' => $rad,
					'r' => $r,
					'vector-effect' => $this->responsive ? 'non-scaling-stroke' : null
				]);
			}
		}

		// render grid
		return $this->tag('g', [
			'class' => 'gx',
			'stroke' => $axis->grid->color,
			'stroke-width' => $axis->grid->stroke,
			'fill' => 'none'
		], \implode('', $circles), false);
	}

	/**
	 * Draws radial grid lines from the centre to the outer edge
	 *
	 * @param axis $axis The axis object containing grid configuration
	 * @param int $count The number of data points
	 * @return string The rendered SVG grid lines string
	 */
	protected function drawGrid(axis $axis, int $count) : string {
		$prec = $this->precision;
		$grid = [];
		$rad = 50;
		foreach ($this->getAngles((360 / $count) * $axis->gridsteps) AS $i) {
			$grid[] = $this->tag('line', [
				'x1' => $rad,
				'x2' => \round($rad + $rad * \cos($i * self::RADIANS), $prec),
				'y1' => $rad,
				'y2' => \round($rad + $rad * \sin($i * self::RADIANS), $prec),
				'vector-effect' => $this->responsive ? 'non-scaling-stroke' : null
			]);
		}

		// render grid
		return $this->tag('g', [
			'stroke' => $axis->grid->color,
			'stroke-width' => $axis->grid->stroke
		], \implode('', $grid), false);
	}

	/**
	 * Calculates the angles around the chart at each step, starting from the top
	 *
	 * @param float $step The number of degrees between each angle
	 * @return array<int, float> The angles in degrees, excluding the end so the top is not repeated
	 */
	protected function getAngles(float $step) : array {
		$angles = [];
		$count = \intval(\ceil(\round(360 / $step, 6)));
		for ($n = 0; $n < $count; $n++) {
			$angles[] = -90 + $n * $step;
		}
		return $angles;
	}

	/**
	 * Draws tick marks around the radar chart perimeter
	 *
	 * @param axis $axis The axis object containing tick configuration
	 * @param int $count The number of data points
	 * @param array<string, int|float> $padding The padding array, updated by reference
	 * @return string The rendered SVG ticks string
	 */
	protected function drawTicks(axis $axis, int $count, array &$padding) : string {
		$prec = $this->precision;
		$config = $axis->ticks;
		$ticks = [];
		$rad = 50;
		foreach ($this->getAngles((360 / $count) * $axis->ticksteps) AS $i) {
			$cos = \cos($i * self::RADIANS);
			$sin = \sin($i * self::RADIANS);

			// draw line
			$line = $this->tag('line', [
				'x1' => \round($cos, $prec),
				'x2' => \round($config->width * $cos, $prec),
				'y1' => \round($sin, $prec),
				'y2' => \round($config->width * $sin, $prec),
				'vector-effect' => $this->responsive ? 'non-scaling-stroke' : null
			]);

			// place line inside SVG so it can be positioned with percentages
			$ticks[] = $this->tag('svg', [
				'x' => \round($rad + $rad * $cos, $prec).'%',
				'y' => \round($rad + $rad * $sin, $prec).'%',
				'overflow' => 'visible',
				'class' => \trim('tx '.$this->getHiddenClass())
			], $line, false);
		}

		// add padding on
		foreach ($padding AS &$item) {
			$item += $config->padding + $config->width;
		}
		unset($item);

		// render grid
		return $this->tag('g', [
			'stroke' => $config->color,
			'stroke-width' => $config->stroke
		], \implode('', $ticks), false);
	}

	/**
	 * Draws the value axis labels along a radial line
	 *
	 * @param axis $axis The axis object containing label configuration
	 * @return string The rendered SVG axis labels string
	 */
	public function drawAxisLabels(axis $axis) : string {
		$config = $axis->labels;
		$rad = 50;
		$text = [];
		$angle = (($config->angle ?? 0) - 90) * self::RADIANS;
		$prec = $this->precision;

		// generate labels
		foreach ($axis->getStepValues($axis->labelsteps) AS $i) {
			$radius = $rad / 100 * $axis->getOffset($i);
			$attr = [
				'x' => \round($rad + $radius * \cos($angle), $prec).'%',
				'y' => \round($rad + $radius * \sin($angle), $prec).'%',
				'class' => 'ly'
			];
			$text[] = $this->tag('text', $attr, $axis->getLabel($i, $config->decorator, labelposition::axis));
		}

		// render text
		return $this->tag('g', [
			'text-anchor' => 'middle',
			'dominant-baseline' => 'middle',
			'font-family' => $config->font,
			'font-weight' => $config->weight,
			'font-style' => $config->style,
			'font-size' => $config->size,
			'color' => $config->color,
			'style' => [
				'text-shadow' => '2px 2px 2px #FFF, -2px 2px 2px #FFF, 2px -2px 2px #FFF, -2px -2px 2px #FFF'
			]
		], \implode('', $text), false);
	}

	/**
	 * Draws the spokes, ticks and circles of the axes, and the values along the first spoke
	 *
	 * @param array<int|string, axis> $axes The value axes
	 * @param axis $labels The labels axis, which positions each spoke
	 * @param array<string, int|float> $padding The padding array, updated by reference
	 * @return array{string, string} The parts drawn in the viewbox, and the parts positioned in percentages
	 */
	protected function drawAxes(array $axes, axis $labels, array &$padding) : array {
		$graphs = '';
		$svg = '';
		$rows = $labels->data->length;

		// render the spokes and ticks
		if ($labels->display) {
			if ($labels->grid->display) {
				$graphs .= $this->drawGrid($labels, $rows);
			}
			if ($labels->ticks->display) {
				$svg .= $this->drawTicks($labels, $rows, $padding);
			}
		}

		// render the circles and values of each value axis
		foreach ($axes AS $item) {
			if ($item->display && $item->min !== $item->max) {
				if ($item->grid->display) {
					$graphs .= $this->drawAxisCircles($item);
				}
				if ($item->labels->display) {
					$svg .= $this->drawAxisLabels($item);
				}
			}
		}
		return [$graphs, $svg];
	}
}

<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\labelposition;

class radar extends circular {

	/**
	 * Draws concentric circles for the radar axis grid
	 *
	 * @param axis $axis The axis object containing grid configuration
	 * @return string The rendered SVG circles string
	 */
	protected function drawAxisCircles(axis $axis) : string {
		$circles = [];
		$rad = 50;
		$prec = $this->config->precision;

		// draw a circle at each step, except the centre
		foreach ($axis->getStepValues($axis->gridsteps) AS $value) {
			$r = \round($rad / 100 * $axis->getOffset($value), $prec);
			if ($r > 0) {
				$circles[] = $this->tag('circle', [
					'cx' => $rad,
					'cy' => $rad,
					'r' => $r,
					'vector-effect' => $this->config->responsive ? 'non-scaling-stroke' : null
				]);
			}
		}

		// render grid
		return $this->tag('g', [
			'class' => 'gx',
			'stroke' => $axis->config->grid->color,
			'stroke-width' => $axis->config->grid->stroke,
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
		$prec = $this->config->precision;
		$grid = [];
		$rad = 50;
		foreach ($this->getAngles((360 / $count) * $axis->gridsteps) AS $i) {
			$grid[] = $this->tag('line', [
				'x1' => $rad,
				'x2' => \round($rad + $rad * \cos($i * self::RADIANS), $prec),
				'y1' => $rad,
				'y2' => \round($rad + $rad * \sin($i * self::RADIANS), $prec),
				'vector-effect' => $this->config->responsive ? 'non-scaling-stroke' : null
			]);
		}

		// render grid
		return $this->tag('g', [
			'stroke' => $axis->config->grid->color,
			'stroke-width' => $axis->config->grid->stroke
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
		$count = (int) \ceil(\round(360 / $step, 6));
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
		$prec = $this->config->precision;
		$config = $axis->config->ticks;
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
				'vector-effect' => $this->config->responsive ? 'non-scaling-stroke' : null
			]);

			// place line inside SVG so it can be positioned with percentages
			$ticks[] = $this->tag('svg', [
				'x' => \round($rad + $rad * $cos, $prec).'%',
				'y' => \round($rad + $rad * $sin, $prec).'%',
				'overflow' => 'visible',
				'class' => 'tx'
			], $line, false);
		}

		// add padding on
		foreach ($padding AS &$item) {
			$item += $config->padding + $config->width;
		}
		unset($item);
		$this->hideResponsive('.tx');

		// render grid
		return $this->tag('g', [
			'stroke' => $config->color,
			'stroke-width' => $config->stroke
		], \implode('', $ticks), false);
	}

	/**
	 * Draws the category labels around the radar chart, skipping items without a label
	 *
	 * @param axis $axis The axis object containing label configuration
	 * @param array<string, int|float> $padding The padding array, updated by reference
	 * @return string The rendered SVG labels string
	 */
	protected function drawLabels(axis $axis, array &$padding) : string {
		$config = $axis->config;
		$size = $config->labels->size ?? $this->config->font->size;
		$pad = $config->ticks->padding + ($config->ticks->display ? $config->ticks->width : 0);
		$deg = 360 / $axis->data->length; // how many degrees per data item

		// loop through each step
		$text = [];
		$padding['top'] += $size * 1.5; // top item is raised
		$padding['bottom'] += $size * 1.5; // bottom item is lowered
		$max = 0;
		for ($i = 0; $i < $axis->data->length; $i++) {
			if (($content = $axis->getLabel($i, $config->labels->decorator, labelposition::axis)) !== null) {
				$text[] = $this->drawEdgeLabel($axis, $i, $content, $i * $deg - 90, $pad, $max);
			}
		}

		// add padding
		$padding['left'] += $max + $pad;
		$padding['right'] += $max + $pad;
		$this->hideResponsive('.lx');
		return \implode('', $text);
	}

	/**
	 * Draws the value axis labels along a radial line
	 *
	 * @param axis $axis The axis object containing label configuration
	 * @return string The rendered SVG axis labels string
	 */
	public function drawAxisLabels(axis $axis) : string {
		$config = $axis->config->labels;
		$rad = 50;
		$text = [];
		$angle = (($config->angle ?? 0) - 90) * self::RADIANS; // work out the angle, rotate backwards 90deg
		$prec = $this->config->precision; // rounding precision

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
	 * Draws the complete radar chart with axes, grid, and datasets
	 *
	 * @param array<int|string, axis> $axes The axis objects for the value axes
	 * @param array<int|string, dataset> $sets The radial dataset objects
	 * @param axis $labels The labels axis object
	 * @param array<string, int|float> $padding The padding array, updated by reference
	 * @return ?string The rendered chart HTML/SVG string or null
	 */
	protected function drawChart(array $axes, array $sets, axis $labels, array &$padding) : ?string {
		$svg = '';
		$graphs = [];
		$legend = $padding['top'];
		$rows = $labels->data->length;

		// render x-axis
		$config = $labels->config;
		if ($config->display) {

			// render gridlines
			if ($config->grid->display) {
				$graphs[] = $this->drawGrid($labels, $rows);
			}

			// render ticks
			if ($config->ticks->display) {
				$svg .= $this->drawTicks($labels, $rows, $padding);
			}

			// render labels
			if ($config->labels->display) {
				$svg .= $this->drawLabels($labels, $padding);
			}
		}

		// render y axis
		foreach ($axes AS $item) {
			if ($item->config->display && $item->min !== $item->max) {

				// render gridlines
				if ($item->config->grid->display) {
					$graphs[] = $this->drawAxisCircles($item);
				}

				// render labels
				if ($item->config->labels->display) {
					$svg .= $this->drawAxisLabels($item);
				}
			}
		}

		// render graph, bottom up
		foreach (\array_reverse($sets) AS $item) {

			// draw main
			$graphs[] = $item->drawGraph($labels, $this->defs);

			// draw comparison graph
			if ($item->config->comparefield !== null) {
				$graphs[] = $item->drawGraph($labels, $this->defs, true);
			}
		}

		// render points
		$svg .= $this->drawPoints($labels, $sets, $padding);
		return $this->drawSquare(\implode('', $graphs), '0 0 100 100', $svg, $padding, $legend);
	}
}

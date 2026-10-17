<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\{context, labelposition};

class pie extends circular {

	/**
	 * Every dataset of a pie chart is drawn as a ring of slices
	 *
	 * @param config\dataset $config The dataset configuration
	 * @return class-string<piedata> The dataset class
	 */
	protected function getDatasetClass(config\dataset $config) : string {
		return piedata::class;
	}

	/**
	 * Pie charts are centred within the space available
	 *
	 * @return void
	 */
	protected function reset() : void {
		parent::reset();
		$style = \is_array($this->attr['style']) ? $this->attr['style'] : [];
		$this->attr['style'] = $style + [
			'margin-left' => 'auto',
			'margin-right' => 'auto'
		];
	}

	/**
	 * Pie charts label their slices instead of drawing a legend
	 *
	 * @param array<int|string, dataset> $sets The dataset objects
	 * @param array<string, int|float> $padding Padding values
	 * @return null
	 */
	protected function drawLegend(array $sets, array &$padding) : null {
		return null;
	}

	/**
	 * Creates the default label decorator, which adds the percentage of the total to each label, hiding the labels of slices under 2% around the chart
	 *
	 * @return \Closure The decorator
	 */
	protected function getPercentageDecorator() : \Closure {
		$field = $this->config->datasets[\array_key_first($this->config->datasets)]->field;
		return function (mixed $value, ?context $context) use ($field) : ?string {
			$result = null;
			if ($context !== null && $context->index !== null) {
				$column = \array_map(fn (mixed $item) : float => \is_numeric($item) ? \floatval($item) : 0, $context->data->get($field));
				$total = \array_sum($column);
				if ($total > 0) {
					$percent = 100 / $total * $column[$context->index];
					$result = $percent >= 2 || $context->position !== labelposition::axis ? $value.' ('.\round($percent).'%)' : null;
				}
			}
			return $result;
		};
	}

	/**
	 * Draws the pie chart labels as SVG text elements
	 *
	 * @param axis $axis The axis object containing label configuration
	 * @param piedata $set The pie data set to generate labels for
	 * @param array<string, int|float> $padding The padding array, updated by reference
	 * @return string The rendered SVG labels string
	 */
	protected function drawLabels(axis $axis, piedata $set, array &$padding) : string {
		$config = $axis->config;
		$size = $config->labels->size ?? $this->config->font->size;
		$decorator = $config->labels->decorator ?? $this->getPercentageDecorator();

		// setup variables
		$pad = $config->ticks->padding + ($config->ticks->display ? $config->ticks->width : 0);
		$values = \array_map(fn (mixed $item) : float => \is_numeric($item) ? \floatval($item) : 0, $set->get());
		$sum = \array_sum($values);
		$deg = $sum > 0 ? 360 / $sum : 0; // how many degrees per data item

		// draw each label in the middle of its slice, counting slices whose label is hidden so the following labels are positioned correctly
		$text = [];
		$padding['top'] += $size;
		$padding['bottom'] += $size;
		$max = 0;
		$cumulative = 0;
		foreach ($values AS $i => $item) {
			$cumulative += $item;
			if (($content = $axis->getLabel($i, $decorator, labelposition::axis)) !== null) {
				$angle = ($cumulative - $item / 2) * $deg - 90; // work out the angle, rotate backwards 90deg
				$text[] = $this->drawEdgeLabel($axis, $i, $content, $angle, $pad, $max);
			}
		}

		// add padding
		$padding['left'] += $max + $pad;
		$padding['right'] += $max + $pad;
		$this->hideResponsive('.lx');
		return \implode('', $text);
	}

	/**
	 * Draws the complete pie chart with labels, slices, and layout
	 *
	 * @param array<int|string, axis> $axes The axis objects, which are not used by pie charts
	 * @param array<int|string, dataset> $sets The piedata dataset objects
	 * @param axis $labels The labels axis object
	 * @param array<string, int|float> $padding The padding array, updated by reference
	 * @return ?string The rendered chart HTML/SVG string or null
	 */
	protected function drawChart(array $axes, array $sets, axis $labels, array &$padding) : ?string {
		$first = $sets ? $sets[\array_key_first($sets)] : null;
		$values = $first instanceof piedata ? \array_map(fn (mixed $item) : float => \is_numeric($item) ? \floatval($item) : 0, $first->get()) : [];
		if ($first instanceof piedata && \array_sum($values) > 0) {
			$svg = '';
			$graphs = [];
			$legend = $padding['top'];

			// render labels
			if ($labels->config->display && $labels->config->labels->display) {
				$svg .= $this->drawLabels($labels, $first, $padding);
			}

			// render graph, bottom up
			foreach ($sets AS $item) {
				$graphs[] = $item->drawGraph($labels, $this->defs);
			}

			// render points
			$svg .= $this->drawPoints($labels, $sets, $padding);
			return $this->drawSquare(\implode('', $graphs), '-100 -100 200 200', $svg, $padding, $legend);
		}
		return null;
	}
}

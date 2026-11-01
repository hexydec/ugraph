<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\{charttype, exception, labelposition};

class sankey extends graph {

	/** @var charttype The type of chart */
	public protected(set) charttype $type = charttype::sankey;

	/**
	 * Labels the nodes instead of drawing a legend, and draws the nodes 14 pixels wide, when they are not set
	 *
	 * @param mixed ...$options The options of the chart
	 * @throws exception When there are fewer than two labels axes
	 */
	public function __construct(mixed ...$options) {
		$options['legend'] = [...['display' => false], ...$options['legend'] ?? []];

		// each column is a labels axis, a sankey chart needs at least two
		$labels = $options['labels'] ?? [];
		if (!\array_is_list($labels) || \count($labels) < 2) {
			throw new exception('labels', 'must be a list of at least two labels axes, one for each column');
		}

		// draw the nodes as wide as the ticks of their column
		foreach ($labels AS $key => $item) {
			$labels[$key]['ticks']['width'] ??= 14;
		}
		$options['labels'] = $labels;
		parent::__construct(...$options);
	}

	/**
	 * Draws the title above each column, aligned to the edge of the first and last columns
	 *
	 * @param list<axis> $columns The labels axis of each column
	 * @param array<string, int|float> $padding The padding array, the top is increased by the height of the titles
	 * @return string The rendered titles
	 */
	protected function drawTitles(array $columns, array &$padding) : string {
		$svg = '';
		$last = \count($columns) - 1;
		$titled = \array_filter($columns, fn (axis $column) : bool => $column->title->text !== null && $column->title->display);
		if ($titled) {
			$padding['top'] += \max(\array_map(fn (axis $column) : int|float => $column->title->size + $column->title->padding, $titled));
			foreach ($titled AS $c => $column) {
				$title = $column->title;
				$svg .= $this->tag('svg', [
					'class' => 'st',
					'x' => \round(100 / $last * $c, $this->precision).'%',
					'overflow' => 'visible'
				], $this->tag('text', [
					'x' => $c === 0 ? $column->ticks->width / -2 : ($c === $last ? $column->ticks->width / 2 : 0),
					'y' => $title->padding * -1,
					'text-anchor' => $c === 0 ? 'start' : ($c === $last ? 'end' : 'middle'),
					'font-family' => $title->font,
					'font-weight' => $title->weight,
					'font-style' => $title->style,
					'font-size' => $title->size,
					'color' => $title->color
				], $title->text), false);
			}
		}
		return $svg;
	}

	/**
	 * Draws the flows as ribbons, which fade from the colour of the node they leave to the colour of the node they join, animating each in turn
	 *
	 * @param list<flow> $flows The flows
	 * @return string The rendered flows
	 */
	protected function drawFlows(array $flows) : string {
		$svg = '';
		$count = \count($flows);
		foreach ($flows AS $i => $flow) {
			$svg .= $flow->drawShape($this->defs, $i, $count);
		}

		// dim the other flows when one is hovered, in browsers that support it
		$this->css('.k', ['transition' => 'fill-opacity '.$this->tooltip->duration]);
		$this->css('svg:has(>.p g:hover) .k', ['fill-opacity' => 0.4]);
		return $this->tag('svg', [
			'width' => '100%',
			'height' => '100%',
			'viewBox' => '0 0 100 100',
			'preserveAspectRatio' => 'none'
		], $svg, false);
	}

	/**
	 * Draws the nodes at the width set in pixels, with their names beside them, on the right except for the last column
	 *
	 * @param list<axis> $columns The labels axis of each column
	 * @param list<node> $nodes The nodes
	 * @param data $data The chart data
	 * @return string The rendered nodes
	 */
	protected function drawNodes(array $columns, array $nodes, data $data) : string {
		$last = \count($columns) - 1;
		$prec = $this->precision;
		$svg = '';
		foreach ($nodes AS $node) {
			$svg .= $node->drawShape($this->defs);

			// hide the names when the chart is narrow
			$end = $node->column === $last;
			$svg .= $this->tag('svg', [
				'class' => \trim('sl '.$this->getHiddenClass()),
				'x' => \round($node->left, $prec).'%',
				'y' => \round($node->top + $node->height / 2, $prec).'%',
				'overflow' => 'visible'
			], $this->tag('text', [
				'x' => ($node->width / 2 + 5) * ($end ? -1 : 1),
				'dominant-baseline' => 'middle',
				'text-anchor' => $end ? 'end' : 'start'
			], graph::decorate($node->name, $columns[$node->column]->labels->decorator, graph::context($data, null, labelposition::axis)) ?? ''), false);
		}
		$this->css('.sl', ['pointer-events' => 'none']);
		return $svg;
	}

	/**
	 * Draws the sankey chart, with its flows drawn in percentages so they fill the chart at any width
	 *
	 * @param array<int|string, axis> $axes The axis objects, which are not used by sankey charts
	 * @param array<int|string, dataset> $sets The sankeydata dataset objects, the first supplies the values
	 * @param non-empty-list<axis> $labels The labels axis of each column, from left to right
	 * @param array<string, int|float> $padding The padding array
	 * @return ?string The rendered chart or null when there are no values to draw
	 */
	protected function drawChart(array $axes, array $sets, array $labels, array &$padding) : ?string {
		$columns = $labels;
		$set = $sets ? $sets[\array_key_first($sets)] : null;
		$svg = null;
		if ($set instanceof sankeydata) {

			// space the nodes by the spacing in pixels, converted to a percentage of the height
			$titles = $this->drawTitles($columns, $padding);
			$height = \max(1, \floatval($this->svgattr['height']) - $padding['top'] - $padding['bottom']);
			$set->layout($columns, $set->spacing / $height * 100);
			if ($set->flows) {

				// leave room for the nodes either side of the first and last columns
				$padding['left'] += $columns[0]->ticks->width / 2;
				$padding['right'] += $columns[\count($columns) - 1]->ticks->width / 2;

				// leave room below for the names of small nodes at the bottom, which hang below the chart
				$extra = 0;
				foreach ($set->nodes AS $node) {
					$centre = ($node->top + $node->height / 2) / 100 * $height;
					$overhang = $centre + $columns[$node->column]->labels->size * 0.6 - $height;
					if ($overhang > 0) {
						$extra = \max($extra, $overhang * $height / $centre);
					}
				}
				$padding['bottom'] += $extra;
				$svg = $this->drawFlows($set->flows).$this->drawNodes($columns, $set->nodes, $set->data).$titles.$this->drawPoints($columns[0], [$set], $padding);

			}
		}
		return $svg;
	}
}

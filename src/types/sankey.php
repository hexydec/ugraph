<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\{exception, labelposition};

class sankey extends graph {

	/** @var float The gap between the nodes of a column as a percentage of the height, calculated on each render */
	protected float $spacing = 0;

	/**
	 * Every dataset of a sankey chart supplies the values flowing between the columns
	 *
	 * @param config\dataset $config The dataset configuration
	 * @return class-string<sankeydata> The dataset class
	 */
	protected function getDatasetClass(config\dataset $config) : string {
		return sankeydata::class;
	}

	/**
	 * Sankey charts label their nodes instead of drawing a legend
	 *
	 * @param array<int|string, dataset> $sets The dataset objects
	 * @param array<string, int|float> $padding Padding values
	 * @return null
	 */
	protected function drawLegend(array $sets, array &$padding) : null {
		return null;
	}

	/**
	 * Retrieves the colour of each node, by its name so a name in more than one column keeps its colour
	 *
	 * @param list<array{column: int, name: string|int, value: int|float, x: float, y: float, h: float}> $nodes The nodes
	 * @return array<int, string> The colour of each node, keyed by its index
	 */
	protected function getColours(array $nodes) : array {
		$colours = $this->config->colors;
		$names = [];
		$result = [];
		foreach ($nodes AS $i => $node) {
			$names[$node['name']] ??= \count($names);
			$result[$i] = $colours[$names[$node['name']] % \count($colours)];
		}
		return $result;
	}

	/**
	 * Formats the name of a node with the decorator of its column
	 *
	 * @param config\column $column The column the node is in
	 * @param string|int $name The name of the node
	 * @param data $data The chart data
	 * @param labelposition $position Where the name is drawn
	 * @return string The formatted name
	 */
	protected function getName(config\column $column, string|int $name, data $data, labelposition $position) : string {
		return graph::decorate($name, $column->decorator, graph::context($data, null, $position)) ?? '';
	}

	/**
	 * Draws the caption above each column, aligned to the edge of the first and last columns
	 *
	 * @param array<config\column> $columns The columns
	 * @param array<string, int|float> $padding The padding array, the top is increased by the height of the captions
	 * @return string The rendered captions
	 */
	protected function drawTitles(array $columns, array &$padding) : string {
		$svg = '';
		$columns = \array_values($columns);
		$last = \count($columns) - 1;
		if (\array_filter($columns, fn (config\column $column) : bool => $column->title !== null)) {
			$size = $this->config->font->size;
			$padding['top'] += $size * 2;
			foreach ($columns AS $c => $column) {
				if ($column->title !== null) {
					$svg .= $this->tag('svg', [
						'class' => 'st',
						'x' => \round(100 / $last * $c, $this->config->precision).'%',
						'overflow' => 'visible'
					], $this->tag('text', [
						'x' => $c === 0 ? $this->config->sankey->width / -2 : ($c === $last ? $this->config->sankey->width / 2 : 0),
						'y' => $size * -1,
						'text-anchor' => $c === 0 ? 'start' : ($c === $last ? 'end' : 'middle'),
						'font-weight' => 'bold'
					], $column->title), false);
				}
			}
		}
		return $svg;
	}

	/**
	 * Draws the flows as ribbons, which fade from the colour of the node they leave to the colour of the node they join
	 *
	 * @param array{nodes: list<array<string, mixed>>, flows: list<array{from: int, to: int, value: int|float, path: string, x: float, y: float}>, total: int|float} $layout The layout
	 * @param array<int, string> $colours The colour of each node
	 * @return string The rendered flows
	 */
	protected function drawFlows(array $layout, array $colours) : string {
		$svg = '';
		foreach ($layout['flows'] AS $flow) {
			$fill = new colour([$colours[$flow['from']], $colours[$flow['to']]], 0.5, null, true);
			$svg .= $this->tag('path', [
				'class' => 'k',
				'd' => $flow['path'],
				'fill' => $fill->getFill($this->defs)
			]);
		}

		// dim the other flows when one is hovered, in browsers that support it
		$this->css('.k', ['transition' => 'fill-opacity '.$this->config->tooltip->duration]);
		$this->css('.sk:has(.p g:hover) .k', ['fill-opacity' => 0.4]);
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
	 * @param array<config\column> $columns The columns
	 * @param array{nodes: list<array{column: int, name: string|int, value: int|float, x: float, y: float, h: float}>, flows: list<array<string, mixed>>, total: int|float} $layout The layout
	 * @param array<int, string> $colours The colour of each node
	 * @param data $data The chart data
	 * @return string The rendered nodes
	 */
	protected function drawNodes(array $columns, array $layout, array $colours, data $data) : string {
		$columns = \array_values($columns);
		$last = \count($columns) - 1;
		$width = $this->config->sankey->width;
		$prec = $this->config->precision;
		$svg = '';
		foreach ($layout['nodes'] AS $i => $node) {
			$svg .= $this->drawNode($node, $colours[$i], null);
			$end = $node['column'] === $last;
			$svg .= $this->tag('svg', [
				'class' => 'sl',
				'x' => \round($node['x'], $prec).'%',
				'y' => \round($node['y'] + $node['h'] / 2, $prec).'%',
				'overflow' => 'visible'
			], $this->tag('text', [
				'x' => ($width / 2 + 5) * ($end ? -1 : 1),
				'dominant-baseline' => 'middle',
				'text-anchor' => $end ? 'end' : 'start'
			], $this->getName($columns[$node['column']], $node['name'], $data, labelposition::axis)), false);
		}
		$this->css('.sl', ['pointer-events' => 'none']);
		return $svg;
	}

	/**
	 * Draws a node centred on its column, its width in pixels and its position and height in percentages
	 *
	 * @param array{column: int, name: string|int, value: int|float, x: float, y: float, h: float} $node The node
	 * @param string $fill The fill colour
	 * @param ?string $class The class of the node
	 * @return string The rendered node
	 */
	protected function drawNode(array $node, string $fill, ?string $class) : string {
		$prec = $this->config->precision;
		$width = $this->config->sankey->width;
		return $this->tag('rect', [
			'class' => $class,
			'x' => \round($node['x'], $prec).'%',
			'y' => \round($node['y'], $prec).'%',
			'width' => $width,
			'height' => \round($node['h'], $prec).'%',
			'transform' => 'translate('.($width / -2).',0)',
			'fill' => $fill
		]);
	}

	/**
	 * Draws a highlight and a tooltip for each flow and each node, as flows and nodes total several rows
	 *
	 * @param axis $labels The labels axis object, which is not used
	 * @param array<int|string, dataset> $sets The dataset objects, the first supplies the values
	 * @param array<string, int|float> $padding The padding array, which is not changed
	 * @return ?string The rendered points or null when there are no flows
	 */
	protected function drawPoints(axis $labels, array $sets, array &$padding) : ?string {
		$svg = null;
		$set = $sets ? $sets[\array_key_first($sets)] : null;
		if ($set instanceof sankeydata && $set->config->points->display) {
			$columns = \array_values($this->config->sankey->columns);
			$layout = $set->getLayout($columns, $this->spacing);
			$colours = $this->getColours($layout['nodes']);
			$tooltip = new tooltip($this, $this->config->tooltip);
			$prec = $this->config->precision;
			$title = $set->config->title !== null ? $set->config->title.': ' : '';
			$name = fn (array $node) : string => $this->getName($columns[$node['column']], $node['name'], $set->data, labelposition::tooltip);

			// describes a value with its share of the total
			$describe = fn (int|float $value) : string => $title.graph::decorate($value, $set->decorator, graph::context($set->data, null, labelposition::tooltip)).' ('.\round(100 / $layout['total'] * $value).'%)';

			// highlight each flow in its colours at full strength, with a tooltip naming the nodes it joins
			$groups = [];
			foreach ($layout['flows'] AS $flow) {
				$fill = new colour([$colours[$flow['from']], $colours[$flow['to']]], null, null, true);
				$group = [(new slice($flow['x'], $flow['y'], $flow['path'], '0 0 100 100', true, $fill))->draw($this->defs)];
				if ($this->config->tooltip->display) {
					$group[] = $tooltip->drawBox(
						$name($layout['nodes'][$flow['from']]).' → '.$name($layout['nodes'][$flow['to']]),
						[[new colour($colours[$flow['from']]), $describe($flow['value'])]],
						\round($flow['x'], $prec).'%',
						\round($flow['y'], $prec).'%'
					);
				}
				$groups[] = $group;
			}

			// highlight each node, with a tooltip of its total
			foreach ($layout['nodes'] AS $i => $node) {
				$group = [$this->drawNode($node, '#FFFFFF66', null)];
				if ($this->config->tooltip->display) {
					$group[] = $tooltip->drawBox(
						$name($node),
						[[new colour($colours[$i]), $describe($node['value'])]],
						\round($node['x'], $prec).'%',
						\round($node['y'], $prec).'%'
					);
				}
				$groups[] = $group;
			}
			$svg = $groups ? $this->drawPointGroups($groups) : null;
		}
		return $svg;
	}

	/**
	 * Draws the sankey chart, with its flows drawn in percentages so they fill the chart at any width
	 *
	 * @param array<int|string, axis> $axes The axis objects, which are not used by sankey charts
	 * @param array<int|string, dataset> $sets The sankeydata dataset objects, the first supplies the values
	 * @param axis $labels The labels axis object, which is not used
	 * @param array<string, int|float> $padding The padding array
	 * @return ?string The rendered chart or null when there are no values to draw
	 * @throws exception When fewer than two columns are configured
	 */
	protected function drawChart(array $axes, array $sets, axis $labels, array &$padding) : ?string {
		$columns = $this->config->sankey->columns;
		$set = $sets ? $sets[\array_key_first($sets)] : null;
		$svg = null;
		if (\count($columns) < 2) {
			throw new exception('sankey.columns', 'must have at least two columns');
		} elseif ($set instanceof sankeydata) {

			// space the nodes by the spacing in pixels, converted to a percentage of the height
			$titles = $this->drawTitles($columns, $padding);
			$height = \max(1, \floatval($this->attr['height']) - $padding['top'] - $padding['bottom']);
			$this->spacing = $this->config->sankey->spacing / $height * 100;
			$layout = $set->getLayout($columns, $this->spacing);
			if ($layout['flows']) {
				$colours = $this->getColours($layout['nodes']);

				// leave room for the nodes either side of the first and last columns
				$padding['left'] += $this->config->sankey->width / 2;
				$padding['right'] += $this->config->sankey->width / 2;

				// leave room below for the names centred on small nodes at the bottom, which hang below the chart, allowing for descenders and the padding moving the names up
				$extra = 0;
				foreach ($layout['nodes'] AS $node) {
					$centre = ($node['y'] + $node['h'] / 2) / 100 * $height;
					$overhang = $centre + $this->config->font->size * 0.6 - $height;
					if ($overhang > 0) {
						$extra = \max($extra, $overhang * $height / $centre);
					}
				}
				$padding['bottom'] += $extra;
				$content = $this->drawFlows($layout, $colours).$this->drawNodes($columns, $layout, $colours, $set->data).$titles.$this->drawPoints($labels, $sets, $padding);

				// hide the names of the nodes when the chart is narrow, they are still shown in the tooltips
				$responsive = $this->config->responsive;
				if ($responsive) {
					$this->css('.sl', ['display' => 'none'], $responsive[\array_key_last($responsive)]);
				}

				$prec = $this->config->precision;
				$svg = $this->tag('div', [
					'style' => [
						'position' => 'relative',
						'height' => $this->attr['height'].'px',
						'box-sizing' => 'border-box',
						'padding' => \round($padding['top'], $prec).'px '.\round($padding['right'], $prec).'px '.\round($padding['bottom'], $prec).'px '.\round($padding['left'], $prec).'px'
					],
					'xmlns' => 'http://www.w3.org/1999/xhtml'
				], $this->tag('svg', [
					'xmlns' => 'http://www.w3.org/2000/svg', // the parent div is in the XHTML namespace
					'class' => 'sk',
					'width' => '100%',
					'height' => '100%',
					'overflow' => 'visible'
				], $content, false), false);
			}
		}
		return $svg;
	}
}

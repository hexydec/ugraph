<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\{context, exception, labelposition};

class sankeydata extends dataset {

	/**
	 * @var bool Whether each value is coloured from the chart colours by its label, instead of in the colour of the dataset
	 */
	const COLOURVALUES = true;

	/** @var list<node> The node of each name in each column, once laid out */
	public protected(set) array $nodes = [];

	/** @var list<flow> The flow between each pair of nodes in neighbouring columns that rows pass through, once laid out */
	public protected(set) array $flows = [];

	/** @var int The border width of each flow in pixels */
	public protected(set) int $width = 0;

	/** @var int The most nodes drawn in each column, counting the grouped node, the rest are grouped into one at the bottom, 0 for no limit */
	public protected(set) int $otherlimit = 5;

	/** @var int The gap in pixels between the nodes of a column */
	public protected(set) int $spacing = 20;

	/** @var array<string, mixed> The options of the highlight drawn over each node when it is hovered, a flow is highlighted in its own colours */
	public protected(set) array $points = ['background' => '#FFFFFF66'];

	/**
	 * Formats each value with its share of the total, when the decorator is not set
	 *
	 * @param graph $graph The parent graph object
	 * @param data $data The data object containing the dataset values
	 * @param colour $palette The colour picked from the chart colours, used when the dataset does not set its own
	 * @param int $index The index of this dataset within the chart
	 * @param int $total The number of datasets in the chart
	 * @param ?int $spacing The gap in pixels between the nodes of a column
	 * @param mixed ...$options The options of the dataset
	 * @throws exception When an option has an invalid value
	 */
	public function __construct(graph $graph, data $data, colour $palette, int $index = 0, int $total = 1, ?int $spacing = null, mixed ...$options) {
		$number = self::getNumberDecorator();
		$options['decorator'] ??= function (mixed $value, ?context $context) use ($number) : ?string {
			$text = $number($value, $context);
			return $text !== null && $context?->share !== null ? $text.' ('.\round($context->share * 100).'%)' : $text;
		};
		parent::__construct($graph, $data, $palette, $index, $total, ...$options);
		if ($spacing !== null) {
			$this->spacing = exception::range('spacing', $spacing, 0);
		}
	}

	/**
	 * Leaves the rows as they are, as the small names of each column are grouped when the nodes are laid out
	 *
	 * @param data $data The chart data
	 * @return data The data
	 */
	protected function group(data $data) : data {
		return $data;
	}

	/**
	 * Lays out a node for each value in each column, and a flow for each pair of nodes in neighbouring columns that rows pass through, positioned in percentages
	 *
	 * @param list<axis> $columns The labels axis of each column from left to right
	 * @param float $spacing The gap between the nodes of a column, as a percentage of the height
	 */
	public function layout(array $columns, float $spacing) : void {
		if (!$this->nodes) {
			$count = \count($columns);

			// total the value through each name of each column, a row stops at a column without a name
			$rows = [];
			$totals = \array_fill(0, $count, []);
			foreach ($this->get() AS $i => $value) {
				if (($value ?? 0) > 0) {
					$names = \array_map(fn (axis $column) : mixed => $this->data->get($column->sets[0]->field, null, $i), $columns);
					$rows[] = [$value, $names];
					foreach ($names AS $c => $name) {
						if ($name !== null) {
							$totals[$c][$name] = ($totals[$c][$name] ?? 0) + $value;
						}
					}
				}
			}

			// group the small names of each column into one, then total the value through each node and each pair of neighbouring nodes
			$small = \array_map(fn (array $items) : array => $this->getSmall($items), $totals);
			$totals = \array_fill(0, $count, []);
			$pairs = \array_fill(0, \max(0, $count - 1), []);
			foreach ($rows AS [$value, $names]) {
				foreach ($names AS $c => $name) {
					if ($name !== null && isset($small[$c][$name])) {
						$names[$c] = $this->othertitle;
					}
				}
				foreach ($names AS $c => $name) {
					if ($name !== null) {
						$totals[$c][$name] = ($totals[$c][$name] ?? 0) + $value;
						if ($c < $count - 1 && $names[$c + 1] !== null) {
							$pairs[$c][$name][$names[$c + 1]] = ($pairs[$c][$name][$names[$c + 1]] ?? 0) + $value;
						}
					}
				}
			}

			// draw every column to the same scale, the largest that fits each column and its gaps
			$gaps = \array_map(fn (array $items) : float => \min($spacing, 50 / \max(\count($items) - 1, 1)), $totals);
			$scales = [];
			foreach ($totals AS $c => $items) {
				if (($sum = \array_sum($items)) > 0) {
					$scales[] = (100 - $gaps[$c] * (\count($items) - 1)) / $sum;
				}
			}
			$scale = $scales ? \min($scales) : 0;
			$total = $this->sum = $totals ? \max(\array_map(fn (array $items) : int|float => \array_sum($items), $totals)) : 0;

			// stack the nodes of each column from the top, largest first with the grouped node last, coloured by name
			$nodes = [];
			$index = \array_fill(0, $count, []);
			foreach ($totals AS $c => $items) {
				\arsort($items);
				if ($small[$c]) {
					$other = $items[$this->othertitle];
					unset($items[$this->othertitle]);
					$items[$this->othertitle] = $other;
				}
				$y = 0;
				foreach ($items AS $name => $value) {
					$index[$c][$name] = \count($nodes);
					$nodes[] = new node($this, $c, $name, $count > 1 ? 100 / ($count - 1) * $c : 0, $y, $value * $scale, $columns[$c]->ticks->width, ...[
						...$this->points,
						'value' => $value,
						'label' => graph::decorate($name, $columns[$c]->labels->decorator, graph::context($this->data, null, labelposition::tooltip)),
						'colour' => $this->getValueColour($name)
					]);
					$y += $value * $scale + $gaps[$c];
				}
			}

			// draw a flow between each pair of nodes, stacked within each node in the order of the nodes they join
			$prec = $this->graph->precision;
			$flows = [];
			$out = \array_fill(0, \count($nodes), 0);
			$in = $out;
			foreach ($total > 0 ? $pairs : [] AS $c => $sources) {
				foreach ($index[$c] AS $name => $from) {
					foreach ($index[$c + 1] AS $target => $to) {
						if (isset($sources[$name][$target])) {
							$value = $sources[$name][$target];
							$source = $nodes[$from];
							$dest = $nodes[$to];
							$x1 = $source->left;
							$x2 = $dest->left;
							$mid = \round(($x1 + $x2) / 2, $prec);
							$y1 = $source->top + $out[$from];
							$y2 = $dest->top + $in[$to];
							$h = $value * $scale;
							$out[$from] += $h;
							$in[$to] += $h;
							$point = fn (float $x, float $y) : string => \round($x, $prec).','.\round($y, $prec);
							$path = 'M'.$point($x1, $y1).'C'.$point($mid, $y1).' '.$point($mid, $y2).' '.$point($x2, $y2).'L'.$point($x2, $y2 + $h).'C'.$point($mid, $y2 + $h).' '.$point($mid, $y1 + $h).' '.$point($x1, $y1 + $h).'Z';
							$first = $source->colour?->colour;
							$last = $dest->colour?->colour;
							$colour = \is_string($first) && \is_string($last) ? new colour([$first, $last], null, null, true) : null;
							$flows[] = new flow($this, $source, $dest, $path, ($x1 + $x2) / 2, ($y1 + $y2) / 2, ...[
								...$this->points,
								'value' => $value,
								'label' => $source->label.' → '.$dest->label,
								'colour' => $colour,
								'background' => $colour
							]);
						}
					}
				}
			}
			$this->nodes = $nodes;
			$this->flows = $flows;
		}
	}

	/**
	 * Retrieves the flows and then the nodes, once they have been laid out by the chart
	 *
	 * @param axis $labels The labels axis object, which is not used as the nodes are labelled by their columns
	 * @param bool $compare Not used, sankey charts cannot show comparison data
	 * @return list<datapoint>|false The flows and the nodes, or false when they have not been laid out
	 */
	public function getPoints(axis $labels, bool $compare = false) : array|false {
		return $this->nodes ? [...$this->flows, ...$this->nodes] : false;
	}
}

<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class sankeydata extends dataset {

	/** @var ?array{nodes: list<array{column: int, name: string|int, value: int|float, x: float, y: float, h: float}>, flows: list<array{from: int, to: int, value: int|float, path: string, x: float, y: float}>, total: int|float} The layout, calculated once */
	protected ?array $layout = null;

	/**
	 * Flows have no border by default
	 *
	 * @return int The width in pixels
	 */
	protected function getDefaultWidth() : int {
		return 0;
	}

	/**
	 * Lays out a node for each value in each column, and a flow for each pair of nodes in neighbouring columns that rows pass through, positioned in percentages
	 *
	 * @param array<config\column> $columns The columns from left to right
	 * @param float $spacing The gap between the nodes of a column, as a percentage of the height
	 * @return array{nodes: list<array{column: int, name: string|int, value: int|float, x: float, y: float, h: float}>, flows: list<array{from: int, to: int, value: int|float, path: string, x: float, y: float}>, total: int|float} The nodes, the flows, and the total of the column the most rows reach
	 */
	public function getLayout(array $columns, float $spacing) : array {
		if ($this->layout === null) {
			$columns = \array_values($columns);
			$count = \count($columns);

			// total the value through each node and each pair of nodes in neighbouring columns, a row without a name in a column, such as a visitor who left, does not reach it
			$totals = \array_fill(0, $count, []);
			$pairs = \array_fill(0, \max(0, $count - 1), []);
			foreach ($this->get() AS $i => $value) {
				if ($value !== null && $value > 0) {
					$names = \array_map(fn (config\column $column) : mixed => $this->data->get($column->field, null, $i), $columns);
					foreach ($names AS $c => $name) {
						if ($name !== null) {
							$totals[$c][$name] = ($totals[$c][$name] ?? 0) + $value;
							if ($c < $count - 1 && $names[$c + 1] !== null) {
								$pairs[$c][$name][$names[$c + 1]] = ($pairs[$c][$name][$names[$c + 1]] ?? 0) + $value;
							}
						}
					}
				}
			}

			// every column is drawn to the same scale, the largest that fits each column and its gaps, so columns that fewer rows reach are shorter
			$gaps = \array_map(fn (array $items) : float => \min($spacing, 50 / \max(\count($items) - 1, 1)), $totals);
			$scales = [];
			foreach ($totals AS $c => $items) {
				if (($sum = \array_sum($items)) > 0) {
					$scales[] = (100 - $gaps[$c] * (\count($items) - 1)) / $sum;
				}
			}
			$scale = $scales ? \min($scales) : 0;
			$total = $totals ? \max(\array_map(fn (array $items) : int|float => \array_sum($items), $totals)) : 0;

			// stack the nodes of each column largest first from the top
			$nodes = [];
			$index = \array_fill(0, $count, []);
			foreach ($totals AS $c => $items) {
				\arsort($items);
				$y = 0;
				foreach ($items AS $name => $value) {
					$index[$c][$name] = \count($nodes);
					$nodes[] = ['column' => $c, 'name' => $name, 'value' => $value, 'x' => $count > 1 ? 100 / ($count - 1) * $c : 0, 'y' => $y, 'h' => $value * $scale];
					$y += $value * $scale + $gaps[$c];
				}
			}

			// draw a flow between each pair of nodes, stacking the flows within each node in the order of the nodes they join
			$prec = $this->graph->config->precision;
			$flows = [];
			$out = \array_fill(0, \count($nodes), 0);
			$in = $out;
			foreach ($total > 0 ? $pairs : [] AS $c => $sources) {
				foreach ($index[$c] AS $name => $from) {
					foreach ($index[$c + 1] AS $target => $to) {
						if (isset($sources[$name][$target])) {
							$value = $sources[$name][$target];
							$x1 = $nodes[$from]['x'];
							$x2 = $nodes[$to]['x'];
							$mid = \round(($x1 + $x2) / 2, $prec);
							$y1 = $nodes[$from]['y'] + $out[$from];
							$y2 = $nodes[$to]['y'] + $in[$to];
							$h = $value * $scale;
							$out[$from] += $h;
							$in[$to] += $h;
							$point = fn (float $x, float $y) : string => \round($x, $prec).','.\round($y, $prec);
							$flows[] = [
								'from' => $from,
								'to' => $to,
								'value' => $value,
								'path' => 'M'.$point($x1, $y1).'C'.$point($mid, $y1).' '.$point($mid, $y2).' '.$point($x2, $y2).'L'.$point($x2, $y2 + $h).'C'.$point($mid, $y2 + $h).' '.$point($mid, $y1 + $h).' '.$point($x1, $y1 + $h).'Z',
								'x' => ($x1 + $x2) / 2,
								'y' => ($y1 + $y2) / 2
							];
						}
					}
				}
			}
			$this->layout = ['nodes' => $nodes, 'flows' => $flows, 'total' => $total];
		}
		return $this->layout;
	}
}

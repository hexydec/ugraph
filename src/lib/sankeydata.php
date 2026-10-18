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
	 * @return array{nodes: list<array{column: int, name: string|int, value: int|float, x: float, y: float, h: float}>, flows: list<array{from: int, to: int, value: int|float, path: string, x: float, y: float}>, total: int|float} The nodes, the flows, and the total of the values
	 */
	public function getLayout(array $columns, float $spacing) : array {
		if ($this->layout === null) {
			$columns = \array_values($columns);
			$count = \count($columns);

			// total the value through each node and each pair of nodes in neighbouring columns, skipping rows without a value or a name in every column
			$totals = \array_fill(0, $count, []);
			$pairs = \array_fill(0, \max(0, $count - 1), []);
			foreach ($this->get() AS $i => $value) {
				$names = \array_map(fn (config\column $column) : mixed => $this->data->get($column->field, null, $i), $columns);
				if ($value !== null && $value > 0 && !\in_array(null, $names, true)) {
					foreach ($names AS $c => $name) {
						$totals[$c][$name] = ($totals[$c][$name] ?? 0) + $value;
						if ($c < $count - 1) {
							$pairs[$c][$name][$names[$c + 1]] = ($pairs[$c][$name][$names[$c + 1]] ?? 0) + $value;
						}
					}
				}
			}

			// stack the nodes of each column largest first, each sized to its share of the total, which flows through every column
			$total = $totals ? \array_sum($totals[0]) : 0;
			$nodes = [];
			$index = [];
			$scales = [];
			foreach ($totals AS $c => $items) {
				\arsort($items);
				$gap = \min($spacing, 50 / \max(\count($items) - 1, 1));
				$scales[$c] = $total > 0 ? (100 - $gap * (\count($items) - 1)) / $total : 0;
				$y = 0;
				foreach ($items AS $name => $value) {
					$index[$c][$name] = \count($nodes);
					$nodes[] = ['column' => $c, 'name' => $name, 'value' => $value, 'x' => $count > 1 ? 100 / ($count - 1) * $c : 0, 'y' => $y, 'h' => $value * $scales[$c]];
					$y += $value * $scales[$c] + $gap;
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
							$h1 = $value * $scales[$c];
							$h2 = $value * $scales[$c + 1];
							$out[$from] += $h1;
							$in[$to] += $h2;
							$point = fn (float $x, float $y) : string => \round($x, $prec).','.\round($y, $prec);
							$flows[] = [
								'from' => $from,
								'to' => $to,
								'value' => $value,
								'path' => 'M'.$point($x1, $y1).'C'.$point($mid, $y1).' '.$point($mid, $y2).' '.$point($x2, $y2).'L'.$point($x2, $y2 + $h2).'C'.$point($mid, $y2 + $h2).' '.$point($mid, $y1 + $h1).' '.$point($x1, $y1 + $h1).'Z',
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

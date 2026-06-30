<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class treemap extends graph {

	/**
	 * Constructs a treemap chart graph
	 *
	 * @param array $config Configuration array for the treemap chart
	 */
	public function __construct(array $config) {

		// create default dataset
		if (empty($config['datasets'])) {
			$config['datasets'] = [[]];
		}

		// set defaults, the value field is rendered as area so the dataset is a plain dataset
		foreach ($config['datasets'] AS &$item) {
			$item['type'] = 'dataset';
		}
		unset($item);

		// set defaults
		$config = \array_replace_recursive([
			'legend' => [
				'display' => false
			],
			'group' => null, // optional field that groups cells into parent tiles
			'gap' => 6, // breathing space between group boxes, in viewBox units
			'inset' => 7, // padding from a group's edge to its children
			'head' => 22, // group caption strip height
			'prefix' => '', // optional string placed before each formatted value, e.g. a currency symbol
			'suffix' => '', // optional string placed after each formatted value, e.g. a unit
			'thousands' => true, // whether to group value digits with thousands separators
			'attr' => [
				'height' => 460
			]
		], $config);

		// install a default formatting decorator on the value dataset when one is not supplied, so
		// the prefix / suffix / thousands options can format JSON declared examples that cannot
		// carry a closure of their own
		if (!\array_key_exists('decorator', $config['datasets'][0])) {
			$prefix = (string) $config['prefix'];
			$suffix = (string) $config['suffix'];
			$thousands = (bool) $config['thousands'];
			$config['datasets'][0]['decorator'] = static function (int|float|string|null $value) use ($prefix, $suffix, $thousands) : ?string {
				if ($value === null || !\is_numeric($value)) {
					return $value === null ? null : (string) $value;
				}
				$num = (float) $value;
				$decimals = \fmod($num, 1.0) !== 0.0 ? 2 : 0;
				return $prefix.($thousands ? \number_format($num, $decimals) : (string) $num).$suffix;
			};
		}

		// construct parent
		parent::__construct($config);
	}

	/**
	 * Draws the complete treemap chart as a squarified tiling of the value field
	 *
	 * @param array $axes Array of axis objects (unused for treemaps)
	 * @param array $sets Array of dataset objects, the first supplies the values
	 * @param axis $labels The labels axis object, supplies the cell names
	 * @param array $padding The padding array, updated by reference
	 * @return string|null The rendered chart SVG string or null when there is no data
	 */
	protected function drawChart(array $axes, array $sets, axis $labels, array &$padding = []) : ?string {
		$set = $sets[0];
		$values = $set->get();
		if (\array_sum(\array_map('floatval', \array_filter($values, fn ($v) : bool => $v !== null))) <= 0) {
			return null;
		}

		// build the hierarchy from the flat rows, grouping by the group field when one is configured
		$names = $labels->data->get($labels->labels['field'] ?? null);
		$group = $this->config['group'];
		$groups = $group !== null ? $set->data->get($group) : null;
		$tree = $this->build($values, $names, $groups);
		if (!$tree) {
			return null;
		}

		// geometry in viewBox units, the SVG scales to its container width
		$w = 760.0;
		$h = (float) $this->config['attr']['height'];
		$gap = (float) $this->config['gap'];
		$inset = (float) $this->config['inset'];
		$headH = (float) $this->config['head'];
		$prec = $this->config['precision'];
		$colours = $this->config['colors'];
		$len = \count($colours);

		// top level tiles for the groups across the whole canvas
		$tiles = $this->squarify($tree, 0, 0, $w, $h);

		$svg = '';
		$gi = 0;
		foreach ($tiles AS $t) {
			$g = $t['item'];
			$colour = $colours[$gi % $len];

			// shrink each group box by the gap so boxes don't touch
			$gx = $t['x'] + $gap / 2;
			$gy = $t['y'] + $gap / 2;
			$gw = \max(0.0, $t['w'] - $gap);
			$gh = \max(0.0, $t['h'] - $gap);
			$children = $g['children'];
			$grouped = $group !== null;

			// group container, solid colour, children sit inset within it when grouped
			$svg .= $this->tag('rect', [
				'class' => 'g',
				'x' => \round($gx, $prec),
				'y' => \round($gy, $prec),
				'width' => \round($gw, $prec),
				'height' => \round($gh, $prec),
				'rx' => 6,
				'fill' => $colour
			], $this->tag('title', [], \htmlspecialchars($g['name'].': '.$this->format($set,$g['value']))));

			// group caption, name and value in the header strip, when grouped and there is room
			$showHead = $grouped && $gh > $headH + 14 && $gw > 70;
			if ($showHead) {
				$svg .= $this->tag('text', [
					'class' => 'gl',
					'x' => \round($gx + 9, $prec),
					'y' => \round($gy + 15, $prec)
				], \htmlspecialchars($this->clip((string) $g['name'], $gw - 70)));
				$svg .= $this->tag('text', [
					'class' => 'gv',
					'x' => \round($gx + $gw - 9, $prec),
					'y' => \round($gy + 15, $prec),
					'text-anchor' => 'end'
				], \htmlspecialchars($this->format($set,$g['value'])));
			}

			if ($grouped) {

				// children inset within the group, below the caption strip
				$top = $showHead ? $headH : $inset;
				$inX = $gx + $inset;
				$inY = $gy + $top;
				$inW = $gw - $inset * 2;
				$inH = $gh - $top - $inset;
				if ($inW > 8 && $inH > 8 && $children) {
					$svg .= $this->drawCells($set, $children, $colour, true, $inX, $inY, $inW, $inH);
				}
			} elseif ($gw > 44 && $gh > 20) {

				// ungrouped, the tile is a leaf so label it in place, light text on the solid colour
				$light = colour::isDark($colour) ? ' cd' : '';
				$svg .= $this->tag('text', [
					'class' => 'cl'.$light,
					'x' => \round($gx + 9, $prec),
					'y' => \round($gy + 18, $prec)
				], \htmlspecialchars($this->clip((string) $g['name'], $gw - 16)));
				if ($gh > 36) {
					$svg .= $this->tag('text', [
						'class' => 'cv'.$light,
						'x' => \round($gx + 9, $prec),
						'y' => \round($gy + 33, $prec)
					], \htmlspecialchars($this->format($set, $g['value'])));
				}
			}
			$gi++;
		}

		// the inner chart fills the foreignObject box, which the outer SVG sizes to the fixed
		// height, so the chart reserves its vertical space and scales to the container width
		$this->css('.tm', [
			'display' => 'block',
			'width' => '100%',
			'height' => '100%'
		]);
		$this->css('.c', [
			'transition' => 'opacity '.$this->config['tooltips']['duration']
		]);
		$this->css('.c:hover', [
			'opacity' => '0.82'
		]);
		$this->css('.gl,.gv,.cl,.cv', [
			'pointer-events' => 'none'
		]);

		// label styling, group captions in white, cell labels dark by default and switched to
		// white via .cd over dark fills, listed last so it wins the fill cascade
		$this->css('.gl', [
			'font-size' => '12px',
			'font-weight' => 600,
			'fill' => '#fff'
		]);
		$this->css('.gv', [
			'font-size' => '11px',
			'fill' => 'rgba(255,255,255,0.75)'
		]);
		$this->css('.cl', [
			'font-size' => '11px',
			'font-weight' => 600,
			'fill' => '#1a2332'
		]);
		$this->css('.cv', [
			'font-size' => '10px',
			'fill' => 'rgba(26,35,50,0.7)'
		]);
		$this->css('.cd', [
			'fill' => '#fff'
		]);

		// wrap in an xhtml div, like the other charts, so it sits correctly inside the foreignObject
		$this->css('.i', [
			'width' => '100%',
			'height' => '100%'
		]);
		return $this->tag('div', [
			'class' => 'i',
			'xmlns' => 'http://www.w3.org/1999/xhtml'
		], $this->tag('svg', [
			'class' => 'tm',
			'viewBox' => '0 0 '.\round($w, $prec).' '.\round($h, $prec),
			'preserveAspectRatio' => 'xMidYMid meet',
			'width' => '100%',
			'height' => '100%'
		], $svg));
	}

	/**
	 * Draws the cells of a single group, tiled by value with rank graded tints of the group colour
	 *
	 * @param dataset $set The dataset, used to decorate values for tooltips and labels
	 * @param array $children The child items, each with a name and value, value sorted
	 * @param string $colour The base group colour the cell tints are derived from
	 * @param bool $grouped Whether the cells sit within a coloured group container
	 * @param float $x The left edge of the cell area in viewBox units
	 * @param float $y The top edge of the cell area in viewBox units
	 * @param float $w The width of the cell area in viewBox units
	 * @param float $h The height of the cell area in viewBox units
	 * @return string The rendered cell SVG string
	 */
	protected function drawCells(dataset $set, array $children, string $colour, bool $grouped, float $x, float $y, float $w, float $h) : string {
		$prec = $this->config['precision'];
		$tiles = $this->squarify($children, $x, $y, $w, $h);
		$kids = \max(1, \count($tiles) - 1);
		$svg = '';
		$ci = 0;
		foreach ($tiles AS $tile) {
			$c = $tile['item'];
			$cx = $tile['x'] + 1;
			$cy = $tile['y'] + 1;
			$cw = \max(0.0, $tile['w'] - 2);
			$ch = \max(0.0, $tile['h'] - 2);

			// tint graded by rank, biggest cell darkest, children arrive value sorted. When the
			// cells are not grouped they each take a distinct colour from the pool instead.
			if ($grouped) {
				$amount = 0.30 + 0.45 * ($ci / $kids);
				$fill = colour::brightness($colour, (int) \round($amount * 100));
				$dark = $amount < 0.5;
			} else {
				$colours = $this->config['colors'];
				$fill = $colours[$ci % \count($colours)];
				$dark = colour::isDark($fill);
			}

			$svg .= $this->tag('rect', [
				'class' => 'c',
				'x' => \round($cx, $prec),
				'y' => \round($cy, $prec),
				'width' => \round($cw, $prec),
				'height' => \round($ch, $prec),
				'rx' => 3,
				'fill' => $fill
			], $this->tag('title', [], \htmlspecialchars(($grouped ? '' : '').$c['name'].': '.$this->format($set,$c['value']))));

			// label, name plus value on a second line when the cell is tall enough. Light text on
			// dark fills, dark text on light, for contrast.
			if ($cw > 44 && $ch > 20) {
				$light = $dark ? ' cd' : '';
				$svg .= $this->tag('text', [
					'class' => 'cl'.$light,
					'x' => \round($cx + 6, $prec),
					'y' => \round($cy + 15, $prec)
				], \htmlspecialchars($this->clip((string) $c['name'], $cw - 10)));
				if ($ch > 36) {
					$svg .= $this->tag('text', [
						'class' => 'cv'.$light,
						'x' => \round($cx + 6, $prec),
						'y' => \round($cy + 30, $prec)
					], \htmlspecialchars($this->format($set,$c['value'])));
				}
			}
			$ci++;
		}
		return $svg;
	}

	/**
	 * Builds the treemap hierarchy from the flat data columns
	 *
	 * Without a group field every row becomes a top level cell. With a group field rows are
	 * collected under their group, each group's value being the sum of its children, and both
	 * the groups and the children within them are sorted largest first.
	 *
	 * @param array $values The value column
	 * @param array $names The name column, aligned to the values
	 * @param ?array $groups The group column when grouping, otherwise null
	 * @return array<int, array<string, mixed>> The hierarchy, each item with a name, value and children
	 */
	protected function build(array $values, array $names, ?array $groups) : array {
		$tree = [];
		if ($groups === null) {
			foreach ($values AS $i => $value) {
				if ($value !== null && (float) $value > 0) {
					$tree[] = [
						'name' => (string) ($names[$i] ?? ''),
						'value' => (float) $value,
						'children' => []
					];
				}
			}
		} else {
			$index = [];
			foreach ($values AS $i => $value) {
				if ($value !== null && (float) $value > 0) {
					$key = (string) ($groups[$i] ?? '');
					if (!isset($index[$key])) {
						$index[$key] = \count($tree);
						$tree[] = ['name' => $key, 'value' => 0.0, 'children' => []];
					}
					$at = $index[$key];
					$tree[$at]['value'] += (float) $value;
					$tree[$at]['children'][] = [
						'name' => (string) ($names[$i] ?? ''),
						'value' => (float) $value,
						'children' => []
					];
				}
			}
			foreach ($tree AS &$node) {
				\usort($node['children'], fn (array $a, array $b) : int => $b['value'] <=> $a['value']);
			}
			unset($node);
		}

		// strongest first so the layout reads top left to bottom right
		\usort($tree, fn (array $a, array $b) : int => $b['value'] <=> $a['value']);
		return $tree;
	}

	/**
	 * Squarified treemap layout (Bruls/Huizing/van Wijk) of the items into the given rectangle
	 *
	 * Items are laid in the order given, which keeps aspect ratios good without reordering names.
	 *
	 * @param array $items The items to lay out, each with a numeric value
	 * @param float $x The left edge of the rectangle
	 * @param float $y The top edge of the rectangle
	 * @param float $w The width of the rectangle
	 * @param float $h The height of the rectangle
	 * @return array<int, array<string, mixed>> The placed items, each with item, x, y, w and h
	 * @see https://www.win.tue.nl/~vanwijk/stm.pdf
	 */
	protected function squarify(array $items, float $x, float $y, float $w, float $h) : array {
		$areas = \array_map(fn (array $it) : float => (float) $it['value'], $items);
		$sum = \array_sum($areas);
		if ($sum <= 0) {
			return [];
		}

		// scale the values to the available area
		$scale = ($w * $h) / $sum;
		$areas = \array_map(fn (float $v) : float => $v * $scale, $areas);

		$result = [];
		$i = 0;
		$n = \count($items);
		$rx = $x;
		$ry = $y;
		$rw = $w;
		$rh = $h;
		while ($i < $n) {
			$row = [];
			$rowAreas = [];
			$short = \min($rw, $rh);
			$best = \PHP_FLOAT_MAX;

			// grow the row while it improves the worst aspect ratio
			$j = $i;
			$rowSum = 0.0;
			while ($j < $n) {
				$test = $rowAreas;
				$test[] = $areas[$j];
				$ratio = $this->worst($test, $short);
				if ($ratio > $best && $row) {
					break;
				}
				$best = $ratio;
				$rowAreas = $test;
				$row[] = $j;
				$rowSum += $areas[$j];
				$j++;
			}

			// lay the row along the shorter side
			$thickness = $rowSum / ($short ?: 1);
			$pos = 0.0;
			foreach ($row AS $k) {
				$lenItem = $areas[$k] / ($thickness ?: 1);
				if ($rw < $rh) {
					$result[] = ['item' => $items[$k], 'x' => $rx + $pos, 'y' => $ry, 'w' => $lenItem, 'h' => $thickness];
				} else {
					$result[] = ['item' => $items[$k], 'x' => $rx, 'y' => $ry + $pos, 'w' => $thickness, 'h' => $lenItem];
				}
				$pos += $lenItem;
			}

			// shrink the remaining rectangle
			if ($rw < $rh) {
				$ry += $thickness;
				$rh -= $thickness;
			} else {
				$rx += $thickness;
				$rw -= $thickness;
			}
			$i = $j;
		}
		return $result;
	}

	/**
	 * Worst (largest) aspect ratio in a row of areas laid along a side of the given length
	 *
	 * @param array $areas The areas in the row
	 * @param float $side The length of the side the row is laid along
	 * @return float The worst aspect ratio, or PHP_FLOAT_MAX when the row cannot be laid
	 */
	protected function worst(array $areas, float $side) : float {
		$sum = \array_sum($areas);
		if ($sum <= 0 || $side <= 0) {
			return \PHP_FLOAT_MAX;
		}
		$max = \max($areas);
		$min = \min($areas);
		$s2 = $sum * $sum;
		$side2 = $side * $side;
		return \max(($side2 * $max) / $s2, $s2 / ($side2 * $min));
	}

	/**
	 * Formats an aggregated value using the dataset decorator, for tooltips and labels
	 *
	 * Group totals are summed across rows so they do not correspond to a single data index, hence
	 * the value is decorated directly through the static helper rather than the dataset's index
	 * based decorate() method.
	 *
	 * @param dataset $set The dataset, unused but kept for call site clarity
	 * @param float $value The value to format
	 * @return string The formatted value
	 */
	protected function format(dataset $set, float $value) : string {
		$decorator = $this->config['datasets'][0]['decorator'] ?? null;
		return self::decorate($value, $decorator instanceof \Closure ? $decorator : null) ?? (string) $value;
	}

	/**
	 * Roughly clips a label so it does not overflow its cell, around 6.5px per character
	 *
	 * @param string $text The label text
	 * @param float $width The available width in viewBox units
	 * @return string The clipped label, with an ellipsis when shortened
	 */
	protected function clip(string $text, float $width) : string {
		$max = (int) \floor(($width - 8) / 6.5);
		if ($max < 1) {
			return '';
		}
		return \mb_strlen($text) > $max ? \mb_substr($text, 0, \max(1, $max - 1)).'…' : $text;
	}
}

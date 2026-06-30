<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class sankey extends graph {

	/**
	 * Constructs a sankey (flow) chart graph
	 *
	 * @param array $config Configuration array for the sankey chart
	 */
	public function __construct(array $config) {

		// create default dataset, the value field supplies the ribbon thickness
		if (empty($config['datasets'])) {
			$config['datasets'] = [[]];
		}
		foreach ($config['datasets'] AS &$item) {
			$item['type'] = 'dataset';
		}
		unset($item);

		// the labels axis is unused (nodes are named by the source/target fields) but the label
		// dataset must bind to a scalar column, so point it at the source field by default
		if (!isset($config['labels']['field'])) {
			$config['labels']['field'] = $config['source'] ?? 'source';
		}

		// set defaults
		$config = \array_replace_recursive([
			'legend' => [
				'display' => false
			],
			'source' => 'source', // field naming the left hand node of each flow
			'target' => 'target', // field naming the right hand node of each flow
			'headleft' => null, // optional caption above the left column
			'headright' => null, // optional caption above the right column
			'unit' => '', // optional unit appended to tooltip values
			'attr' => [
				'height' => 460
			]
		], $config);

		// construct parent
		parent::__construct($config);
	}

	/**
	 * Draws the complete sankey chart as left to right gradient ribbons
	 *
	 * The graph is treated as bipartite, the left column being the source nodes and the right the
	 * target nodes, so it copes with cyclic relations (A relates to B and B relates to A) that a
	 * layered depth layout cannot. Ribbon thickness encodes the value field.
	 *
	 * @param array $axes Array of axis objects (unused for sankeys)
	 * @param array $sets Array of dataset objects, the first supplies the values
	 * @param axis $labels The labels axis object (unused, nodes are named by the source/target fields)
	 * @param array $padding The padding array, updated by reference
	 * @return string|null The rendered chart SVG string or null when there is no data
	 */
	protected function drawChart(array $axes, array $sets, axis $labels, array &$padding = []) : ?string {
		$set = $sets[0];
		$source = $this->config['source'];
		$target = $this->config['target'];
		$sources = $set->data->get($source);
		$targets = $set->data->get($target);
		$values = $set->get();

		// normalise and collect per side node totals
		$leftTotal = [];
		$rightTotal = [];
		$clean = [];
		foreach ($values AS $i => $value) {
			$from = (string) ($sources[$i] ?? '');
			$to = (string) ($targets[$i] ?? '');
			$val = (float) ($value ?? 0);
			if ($from === '' || $to === '' || $val <= 0) {
				continue;
			}
			$clean[] = ['from' => $from, 'to' => $to, 'value' => $val];
			$leftTotal[$from] = ($leftTotal[$from] ?? 0) + $val;
			$rightTotal[$to] = ($rightTotal[$to] ?? 0) + $val;
		}
		if (!$clean) {
			return null;
		}

		\arsort($leftTotal);
		\arsort($rightTotal);
		$left = \array_keys($leftTotal);
		$right = \array_keys($rightTotal);
		$grand = \array_sum(\array_column($clean, 'value'));

		// stable colour per node name, shared across sides
		$colours = $this->config['colors'];
		$len = \count($colours);
		$colourOf = [];
		$ci = 0;
		foreach (\array_unique(\array_merge($left, $right)) AS $name) {
			$colourOf[$name] = $colours[$ci++ % $len];
		}

		// geometry in viewBox units, the SVG scales to its container width
		$prec = $this->config['precision'];
		$rows = \max(\count($left), \count($right));
		$head = $this->config['headleft'] !== null || $this->config['headright'] !== null ? 26 : 0;
		$w = 760.0;
		$h = \max((float) $this->config['attr']['height'], $rows * 64 + $head);
		$pad = 14.0;
		$nodeW = 14.0;
		$gap = 22.0;
		$cap = 3.0;
		$leftX = $pad;
		$rightX = $w - $pad - $nodeW;

		// vertical layout of a column, each node sized to its share of the column total
		$layout = function (array $named, array $totals) use ($h, $head, $pad, $gap) : array {
			$sum = \array_sum(\array_intersect_key($totals, \array_flip($named))) ?: 1;
			$avail = $h - $head - $pad * 2 - $gap * \max(0, \count($named) - 1);
			$pos = [];
			$y = $head + $pad;
			foreach ($named AS $n) {
				$bh = \max(4.0, ($totals[$n] / $sum) * $avail);
				$pos[$n] = ['y' => $y, 'h' => $bh];
				$y += $bh + $gap;
			}
			return $pos;
		};
		$lPos = $layout($left, $leftTotal);
		$rPos = $layout($right, $rightTotal);

		$lOff = \array_fill_keys($left, 0.0);
		$rOff = \array_fill_keys($right, 0.0);

		// ribbons, thickest first so thin ones stack on top and stay hittable
		\usort($clean, fn (array $a, array $b) : int => $b['value'] <=> $a['value']);
		$defs = '';
		$ribbons = '';
		$id = $this->config['attr']['id'];
		$g = 0;
		foreach ($clean AS $l) {
			$from = $l['from'];
			$to = $l['to'];
			$th = $l['value'] * ($lPos[$from]['h'] / $leftTotal[$from]);
			$rh = $l['value'] * ($rPos[$to]['h'] / $rightTotal[$to]);
			$sy = $lPos[$from]['y'] + $lOff[$from];
			$ty = $rPos[$to]['y'] + $rOff[$to];
			$lOff[$from] += $th;
			$rOff[$to] += $rh;
			$sx = $leftX + $nodeW + $cap;
			$tx = $rightX - $cap;
			$mx = ($sx + $tx) / 2;

			// a gradient per ribbon, fading from the source colour to the target colour
			$gid = $id.'-g'.(++$g);
			$defs .= $this->tag('linearGradient', [
				'id' => $gid,
				'x1' => 0,
				'x2' => 1,
				'y1' => 0,
				'y2' => 0
			], $this->tag('stop', ['offset' => '0%', 'stop-color' => $colourOf[$from]])
				.$this->tag('stop', ['offset' => '100%', 'stop-color' => $colourOf[$to]]));

			$d = 'M'.\round($sx, $prec).','.\round($sy, $prec)
				.' C'.\round($mx, $prec).','.\round($sy, $prec).' '.\round($mx, $prec).','.\round($ty, $prec).' '.\round($tx, $prec).','.\round($ty, $prec).' '
				.'L'.\round($tx, $prec).','.\round($ty + $rh, $prec)
				.' C'.\round($mx, $prec).','.\round($ty + $rh, $prec).' '.\round($mx, $prec).','.\round($sy + $th, $prec).' '.\round($sx, $prec).','.\round($sy + $th, $prec).' Z';

			$pct = $grand > 0 ? (int) \round($l['value'] / $grand * 100) : 0;
			$unit = $this->config['unit'] !== '' ? ' '.$this->config['unit'] : '';
			$title = $from.' → '.$to.': '.$this->format($set,$l['value']).$unit.' ('.$pct.'%)';

			$ribbons .= $this->tag('path', [
				'class' => 'k',
				'd' => $d,
				'fill' => 'url(#'.$gid.')'
			], $this->tag('title', [], \htmlspecialchars($title)));
		}

		// nodes and labels
		$nodes = $this->drawNodes($left, $lPos, $leftTotal, $colourOf, $set, $nodeW, $leftX, 'start');
		$nodes .= $this->drawNodes($right, $rPos, $rightTotal, $colourOf, $set, $nodeW, $rightX, 'end');

		// optional column captions
		$heads = '';
		if ($head) {
			if ($this->config['headleft'] !== null) {
				$heads .= $this->tag('text', ['class' => 'h', 'x' => \round($leftX, $prec), 'y' => 16, 'text-anchor' => 'start'], \htmlspecialchars((string) $this->config['headleft']));
			}
			if ($this->config['headright'] !== null) {
				$heads .= $this->tag('text', ['class' => 'h', 'x' => \round($rightX + $nodeW, $prec), 'y' => 16, 'text-anchor' => 'end'], \htmlspecialchars((string) $this->config['headright']));
			}
		}

		// the inner chart fills the foreignObject box, which the outer SVG sizes to the fixed
		// height, so the chart reserves its vertical space and scales to the container width
		$this->css('.sk', [
			'display' => 'block',
			'width' => '100%',
			'height' => '100%'
		]);

		// hover to focus, pure CSS, no JavaScript. Each ribbon sits at a low base opacity. Hovering
		// the chart dims every ribbon, and the hovered ribbon lifts back up, so its flow stands out.
		// Without hover (print, no pointer) every ribbon stays at its base opacity and the chart
		// still reads fully.
		$this->css('.k', [
			'fill-opacity' => '0.45',
			'transition' => 'fill-opacity '.$this->config['tooltips']['duration'],
			'cursor' => 'pointer'
		]);
		$this->css('.sk:hover .k', [
			'fill-opacity' => '0.07'
		]);
		$this->css('.sk .k:hover', [
			'fill-opacity' => '0.85'
		]);
		$this->css('.n', [
			'cursor' => 'pointer',
			'transition' => 'fill-opacity '.$this->config['tooltips']['duration']
		]);
		$this->css('.nl,.h', [
			'pointer-events' => 'none'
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
			'class' => 'sk',
			'viewBox' => '0 0 '.\round($w, $prec).' '.\round($h, $prec),
			'preserveAspectRatio' => 'xMidYMid meet',
			'width' => '100%',
			'height' => '100%'
		], $this->tag('defs', [], $defs).$heads.$ribbons.$nodes));
	}

	/**
	 * Draws the nodes of one column as rounded rectangles with adjacent labels
	 *
	 * @param array $named The node names in this column, top to bottom
	 * @param array $pos The layout positions keyed by node name, each with y and h
	 * @param array $totals The column totals keyed by node name, for the tooltip
	 * @param array $colourOf The colour keyed by node name
	 * @param dataset $set The dataset whose decorator formats the totals
	 * @param float $nodeW The node width in viewBox units
	 * @param float $x The left edge of the nodes in viewBox units
	 * @param string $anchor The text anchor for the labels, start on the left, end on the right
	 * @return string The rendered node SVG string
	 */
	protected function drawNodes(array $named, array $pos, array $totals, array $colourOf, dataset $set, float $nodeW, float $x, string $anchor) : string {
		$prec = $this->config['precision'];
		$svg = '';
		foreach ($named AS $n) {
			$svg .= $this->tag('rect', [
				'class' => 'n',
				'x' => \round($x, $prec),
				'y' => \round($pos[$n]['y'], $prec),
				'width' => $nodeW,
				'height' => \round($pos[$n]['h'], $prec),
				'rx' => 3,
				'fill' => $colourOf[$n]
			], $this->tag('title', [], \htmlspecialchars($n.': '.$this->format($set,(float) $totals[$n]))));
			$svg .= $this->tag('text', [
				'class' => 'nl',
				'x' => \round($anchor === 'end' ? $x - 8 : $x + $nodeW + 8, $prec),
				'y' => \round($pos[$n]['y'] + $pos[$n]['h'] / 2, $prec),
				'dominant-baseline' => 'middle',
				'text-anchor' => $anchor
			], \htmlspecialchars($n));
		}
		return $svg;
	}

	/**
	 * Formats a flow or node value using the dataset decorator, for tooltips
	 *
	 * Node totals are summed across rows so they do not correspond to a single data index, hence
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
}

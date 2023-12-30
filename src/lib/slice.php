<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class slice extends dataset {

	public function __construct(graph $graph, array $config, array $data = null) {
		parent::__construct($graph, $config, $data);
	}

	/**
	 * @see https://david-gilbertson.medium.com/a-simple-pie-chart-in-svg-dbdd653b6936
	 */
	public function drawGraph(array &$defs) : ?string {
		$svg = '';

		// define constant values
		$prec = $this->config['precision'];
		$count = $this->config['datasets'];
		$index = $this->config['index'];
		$radius = 100;
		$spacing = $this->spacing;
		$div = ($radius - $this->width - $spacing) / $count; // minus off width so the stroke doesn't overflow
		$top = $div * ($count - $index);
		$bottom = $count === 1 && $this->radius === 0 ? null : ($div * ($count - ($index + 1))) + $this->radius;
		$data = $this->config['data'];
		$max = \array_sum($data);
		$colours = $this->config['colors'];
		$len = \count($colours);
		$pi = \pi();

		// define running totals
		$cumulative = 0;
		$prevpercent = -0.25;
		$prevx1 = 0;
		$prevy1 = -$top;
		if ($bottom !== null) {
			$prevx2 = 0;
			$prevy2 = -$bottom;
		}
		$c = 0;

		// build pie slices
		$source = $this->config['source'];
		foreach ($data AS $i => $item) {

			// calculate arc position
			$cumulative += $item;
			$percent = ((1 / $max) * $cumulative) - 0.25; // rotate back to 0
			$arc = 2 * $pi * $percent;
			$x = \cos($arc);
			$y = \sin($arc);

			// render top arc
			$x1 = \round($top * $x, $prec);
			$y1 = \round($top * $y, $prec);
			$largearc = $percent - $prevpercent > 0.5 ? '1' : '0';
			$d = 'M'.$prevx1.','.$prevy1.'A'.$top.','.$top.' 0,'.$largearc.',1 '.$x1.','.$y1;
			$prevx1 = $x1;
			$prevy1 = $y1;

			// render bottom arc
			if ($bottom !== null) {
				$x2 = $bottom * $x;
				$y2 = $bottom * $y;
				$d .= 'L'.$x2.','.$y2.'A'.$bottom.','.$bottom.' 0,'.$largearc.',0 '.$prevx2.','.$prevy2.'Z';
				$prevx2 = $x2;
				$prevy2 = $y2;
			} else {
				$d .= 'L0,0Z';
			}
			$prevpercent = $percent;

			// render path
			$attr = [
				'class' => 'l',
				'd' => $d,
				'stroke' => $this->width ? $this->color : null,
				'stroke-width' => $this->width ?: null,
				'stroke-dasharray' => $this->width ? $this->dash : null,
				'fill' => colour::getFill($source[$i]['background'] ?? $colours[$c++ % $len], $opacity, $defs),
				'fill-opacity' => $opacity,
				'vector-effect' => $this->config['responsive'] && $this->width ? 'non-scaling-stroke' : null
			];
			$svg .= graph::tag('path', $attr);
		}
		return $svg;
	}
}
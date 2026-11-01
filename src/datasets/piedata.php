<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\exception;

class piedata extends dataset {

	/**
	 * @var bool Whether each value is coloured from the chart colours by its label, instead of in the colour of the dataset
	 */
	const COLOURVALUES = true;

	/** @var int The border width of each slice in pixels */
	public protected(set) int $width = 0;

	/** @var array<string, mixed> The options of the highlight drawn over each slice when it is hovered, parsed by each slice */
	public protected(set) array $points = ['background' => '#FFFFFF33'];

	/** @var float The share of the total under which slices are grouped into one at the end, as they are too small to read */
	public protected(set) float $other = 0.02;

	/** @var int The gap in pixels between each ring and the next */
	public protected(set) int $spacing = 0;

	/**
	 * Parses the options of the pie dataset, the other options are parsed as for any dataset
	 *
	 * @param graph $graph The parent graph object
	 * @param data $data The data object containing the dataset values
	 * @param colour $palette The colour picked from the chart colours, used when the dataset does not set its own
	 * @param int $index The index of this dataset within the chart
	 * @param int $total The number of datasets in the chart
	 * @param ?int $spacing The gap in pixels between each ring and the next
	 * @param mixed ...$options The options of the dataset
	 * @throws exception When an option has an invalid value
	 */
	public function __construct(graph $graph, data $data, colour $palette, int $index = 0, int $total = 1, ?int $spacing = null, mixed ...$options) {
		parent::__construct($graph, $data, $palette, $index, $total, ...$options);
		if ($spacing !== null) {
			$this->spacing = exception::range('spacing', $spacing, 0);
		}
	}

	/**
	 * Retrieves the slice objects for the pie dataset, each anchored in its middle at the angle of its middle
	 *
	 * @param axis $labels The labels axis object, which labels each slice
	 * @param bool $compare Not used, pie charts cannot show comparison data
	 * @return array<slice>|false Array of slice objects or false if no data
	 * @see https://david-gilbertson.medium.com/a-simple-pie-chart-in-svg-dbdd653b6936
	 */
	public function getPoints(axis $labels, bool $compare = false) : array|false {
		if (!$this->cached && \is_array($data = $this->get())) {
			$max = \array_sum($data);

			// draw nothing when the total is 0
			if ($max > 0) {

				// size the ring of each dataset inside the previous one, leaving the hole of a doughnut and room for the stroke
				$count = $this->total;
				$index = $this->index;
				$prec = $this->graph->precision;
				$hole = $this->graph->radius;
				$radius = 100;
				$div = ($radius - $this->width - $hole) / $count;
				$top = $div * ($count - $index) + $hole;
				$bottom = $count === 1 && $hole === 0 ? null : ($div * ($count - ($index + 1))) + $hole + $this->spacing;
				$pi = \pi();

				// converts a position from the centre to the viewbox, where the radius is 50
				$point = fn (float $r, float $angle) : string => \round(50 + $r * \cos($angle) / 2, $prec).','.\round(50 + $r * \sin($angle) / 2, $prec);
				$arc = fn (float $r, int $sweep, float $angle) : string => 'A'.\round($r / 2, $prec).','.\round($r / 2, $prec).' 0,0,'.$sweep.' '.$point($r, $angle);

				// build a slice for each value above 0, in two halves as one arc cannot draw a whole circle
				$cumulative = 0;
				$start = -$pi / 2;
				foreach ($data AS $i => $item) {
					if (($item ?? 0) > 0) {
						$cumulative += $item;
						$end = 2 * $pi * ($cumulative / $max) - $pi / 2;
						$mid = ($start + $end) / 2;
						$path = 'M'.$point($top, $start).$arc($top, 1, $mid).$arc($top, 1, $end);
						$path .= $bottom !== null ? 'L'.$point($bottom, $end).$arc($bottom, 0, $mid).$arc($bottom, 0, $start).'Z' : 'L50,50Z';

						// anchor the tooltip and the label in the middle of the slice
						$anchor = (($bottom ?? 0) + $top) / 2;
						$this->cached[] = new slice($this, 50 + $anchor * \cos($mid) / 2, 50 + $anchor * \sin($mid) / 2, $path, ...[
							...$this->points,
							'labels' => $labels,
							'index' => $i,
							'angle' => \rad2deg($mid)
						]);
						$start = $end;
					}
				}
			}
		}
		return $this->cached ?: false;
	}

	/**
	 * Draws the pie chart slices as SVG paths, each in the colour of its value, uncovering them clockwise from the top when animation is on
	 *
	 * @param axis $labels The labels axis object
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @param bool $compare Not used, pie charts cannot show comparison data
	 * @return ?string The rendered SVG string or null if no points
	 */
	public function drawGraph(axis $labels, array &$defs = [], bool $compare = false) : ?string {
		$svg = null;
		if (($points = $this->getPoints($labels)) !== false) {
			$svg = \implode('', \array_map(fn (slice $slice) : string => $slice->drawShape($defs), $points));

			// mask the slices with a circle whose stroke covers the pie, drawing the stroke round from the top
			$animation = $this->drawAnimation('100', '0', 'stroke-dashoffset');
			if ($animation !== null) {
				$circle = graph::tag('circle', [
					'cx' => 50,
					'cy' => 50,
					'r' => 30,
					'fill' => 'none',
					'stroke' => '#FFF',
					'stroke-width' => 60,
					'pathLength' => 100,
					'stroke-dasharray' => 100,
					'stroke-dashoffset' => 100,
					'transform' => 'rotate(-90 50 50)'
				], $animation, false);
				$key = $this->graph->getDefId();
				$defs[$key] = graph::tag('mask', [
					'id' => $key,
					'maskUnits' => 'userSpaceOnUse'
				], $circle, false);
				$svg = graph::tag('g', ['mask' => 'url(#'.$key.')'], $svg, false);
			}
		}
		return $svg;
	}
}

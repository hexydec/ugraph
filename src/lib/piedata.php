<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class piedata extends dataset {

	/**
	 * Slices have no border by default
	 *
	 * @return int The width in pixels
	 */
	protected function getDefaultWidth() : int {
		return 0;
	}

	/**
	 * Each slice is filled with the next colour from the chart palette
	 *
	 * @param int $i The index of the slice
	 * @return colour The fill colour
	 */
	public function getBackgroundAt(int $i) : colour {
		$colours = $this->graph->config->colors;
		return new colour($colours[$i % \count($colours)]);
	}

	/**
	 * Retrieves the slice objects for the pie dataset
	 *
	 * @param axis $labels The labels axis object, which is not used as slices are positioned by their share of the total
	 * @param bool $compare Not used, pie charts cannot show comparison data
	 * @return array<slice>|false Array of slice objects or false if no data
	 * @see https://david-gilbertson.medium.com/a-simple-pie-chart-in-svg-dbdd653b6936
	 */
	public function getPoints(axis $labels, bool $compare = false) : array|false {
		if (!$this->points) {

			// each dataset is a ring, inside the previous one, with a hole in the middle for a doughnut
			$count = $this->total;
			$index = $this->index;
			$prec = $this->graph->config->precision;
			$hole = $this->graph->config->radius;
			$radius = 100;
			$div = ($radius - $this->width - $hole) / $count; // minus off width so the stroke doesn't overflow
			$top = $div * ($count - $index) + $hole;
			$bottom = $count === 1 && $hole === 0 ? null : ($div * ($count - ($index + 1))) + $hole + $this->config->spacing;
			$data = \array_map(fn (int|float|null $value) : int|float => $value ?? 0, $this->get());
			$max = \array_sum($data);
			$pi = \pi();

			// define running totals
			$cumulative = 0;
			$prevpercent = -0.25;
			$prevx1 = 0;
			$prevy1 = -$top;
			$prevx2 = 0;
			$prevy2 = $bottom === null ? 0 : -$bottom;

			// build pie slices
			foreach ($data AS $item) {

				// calculate arc position, and the midpoint so each arc is drawn in two halves - a single arc cannot draw a whole circle
				$cumulative += $item;
				$percent = ((1 / $max) * $cumulative) - 0.25; // rotate back to 0
				$arc = 2 * $pi * $percent;
				$mid = $pi * ($percent + $prevpercent);
				$x = \cos($arc);
				$y = \sin($arc);

				// render top arc
				$x1 = \round($top * $x, $prec);
				$y1 = \round($top * $y, $prec);
				$midx1 = \round($top * \cos($mid), $prec);
				$midy1 = \round($top * \sin($mid), $prec);
				$path = 'M'.$prevx1.','.$prevy1.'A'.$top.','.$top.' 0,0,1 '.$midx1.','.$midy1.'A'.$top.','.$top.' 0,0,1 '.$x1.','.$y1;

				// render bottom arc
				if ($bottom !== null) {
					$x2 = \round($bottom * $x, $prec);
					$y2 = \round($bottom * $y, $prec);
					$midx2 = \round($bottom * \cos($mid), $prec);
					$midy2 = \round($bottom * \sin($mid), $prec);
					$path .= 'L'.$x2.','.$y2.'A'.$bottom.','.$bottom.' 0,0,0 '.$midx2.','.$midy2.'A'.$bottom.','.$bottom.' 0,0,0 '.$prevx2.','.$prevy2.'Z';
				} else {
					$path .= 'L0,0Z';
				}

				// anchor the tooltip in the middle of the slice, halfway between its inner and outer edge
				$anchor = (($bottom ?? 0) + $top) / 2;
				$this->points[] = new slice($anchor * \cos($mid) / 2 + 50, $anchor * \sin($mid) / 2 + 50, $path);

				// remember values for next item
				$prevpercent = $percent;
				$prevx1 = $x1;
				$prevy1 = $y1;
				if ($bottom !== null) {
					$prevx2 = $x2;
					$prevy2 = $y2;
				}
			}
		}
		return $this->points ?: false;
	}

	/**
	 * Draws the pie chart slices as SVG paths, each coloured from the chart palette
	 *
	 * @param axis $labels The labels axis object
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @param bool $compare Not used, pie charts cannot show comparison data
	 * @return ?string The rendered SVG string or null if no points
	 */
	public function drawGraph(axis $labels, array &$defs = [], bool $compare = false) : ?string {
		if (($points = $this->getPoints($labels)) !== false) {
			$svg = '';
			foreach ($points AS $c => $item) {
				$colour = $this->getBackgroundAt($c);
				$svg .= graph::tag('path', [
					'class' => 'l',
					'd' => $item->path,
					'stroke' => $this->width ? $this->color->getFill($defs) : null,
					'stroke-opacity' => $this->width ? $this->color->getOpacity() : null,
					'stroke-width' => $this->width ?: null,
					'stroke-dasharray' => $this->width ? self::getDash($this->config->dash) : null,
					'fill' => $colour->getFill($defs),
					'fill-opacity' => $colour->getOpacity(),
					'vector-effect' => $this->graph->config->responsive && $this->width ? 'non-scaling-stroke' : null
				]);
			}
			return $svg;
		}
		return null;
	}
}

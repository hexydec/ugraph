<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class bar extends line {

	/**
	 * @var bool Whether the chart needs spacing left and right of the tick
	 */
	const SPACE = true;

	/**
	 * @var bool Whether the chart representation is filled by default
	 */
	const FILL = true;

	public function drawGraph(axis $labels, array &$defs = []) : ?string {
		if (($points = $this->getPoints($labels)) !== false) {
			$prec = $this->config['precision'];
			$bars = [];
			$count = \count($points);
			$sets = \count($this->axisobj->sets);
			$start = $this->axisobj->width / $count / 2;
			$width = $this->axisobj->width / $sets / $count;
			$offset = (\array_search($this, $this->axisobj->sets, true) * $width) - $start;

			// render data points
			foreach ($points AS $item) {
				$isarr = \is_array($item);
				$left = \round($item->x + $offset, $prec);
				$right = \round($item->x + $width + $offset, $prec);
				$top = \round($isarr ? $item[0]->y : $item->y, $prec);
				$bottom = \round($isarr ? $item[1]->y : 105, $prec);
				$bars[] = 'M'.$left.','.$bottom.' L'.$left.','.$top.' L'.$right.','.$top.' L'.$right.','.$bottom.($isarr ? 'Z' : '');
			}

			// render path
			$attr = [
				'class' => 'l',
				'd' => \implode(' ', $bars),
				'stroke' => $this->width ? $this->color : null,
				'stroke-width' => $this->width ?: null,
				'stroke-dasharray' => $this->width ? $this->dash : null,
				'fill' => colour::getFill($this->background, $opacity, $defs),
				'fill-opacity' => $opacity,
				'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
			];
			return graph::tag('path', $attr, $animation ?? null);
		}
		return null;
	}
}

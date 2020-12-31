<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class line extends dataset {

	protected $defs = [];

	public function drawGraph(axis $labels, axis $axis, int $width, int $height, array &$defs = []) : ?string {
		if (($points = $this->getPoints($labels, $axis, $width, $height)) !== false) {
			$prec = $this->config['precision'];
			$low = [];
			$high = [];

			// render first part of onpage box
			if (!is_array($points[0]) && $this->background) {
				$low[] = 'M-10,'.round($points[0]->y, $prec);
				$cmd = 'L';
			} else {
				$cmd = 'M';
			}

			// render data points
			foreach ($points AS $item) {
				if (is_array($item)) {
					$low[] = $cmd.round($item[0]->x, $prec).','.round($item[0]->y, $prec);
					$cmd = 'L';
					$high[] = $cmd.round($item[1]->x, $prec).','.round($item[1]->y, $prec);
				} else {
					$low[] = $cmd.round($item->x, $prec).','.round($item->y, $prec);
					$cmd = 'L';
				}
			}

			// render rest of the box
			if ($high) {
				$low = array_merge($low, array_reverse($high));
			} elseif ($this->background) {
				$low[] = 'h10V'.($height + 10).'H-10Z';
			}

			// render path
			$attr = [
				'd' => implode('', $low),
				'stroke' => $this->color,
				'stroke-width' => $this->width,
				'stroke-dasharray' => $this->dash,
				'fill' => colour::getFill($this->background, $opacity, $defs),
				'fill-opacity' => $opacity,
				'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
			];
			return graph::tag('path', $attr);
		}
		return null;
	}
}

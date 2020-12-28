<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class line extends dataset {

	protected $defs = [];

	public function drawGraph(axis $labels, axis $axis, int $width, int $height, array &$defs = []) : ?string {
		if (($points = $this->getPoints($labels, $axis, $width, $height)) !== false) {
			$prec = $this->config['precision'];
			$path = [];

			// render first part of onpage box
			if ($this->background) {
				$path[] = 'M-10,'.round($points[0]->y, $prec);
				$cmd = 'L';
			} else {
				$cmd = 'M';
			}

			// render data points
			foreach ($points AS $item) {
				$path[] = $cmd.round($item->x, $prec).','.round($item->y, $prec);
				$cmd = 'L';
			}

			// render rest of the box
			if ($this->background) {
				$path[] = 'h10V'.($height + 10).'H-10Z';
			}

			// render path
			$attr = [
				// 'd' => $this->getLinePoints($labels, $axis, $this->data, $width, $height, !!$this->background),
				'd' => implode('', $path),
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

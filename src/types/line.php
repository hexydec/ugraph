<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class line extends dataset {

	protected array $defs = [];

	public function drawGraph(axis $labels, int $width, int $height, array &$defs = []) : ?string {
		if (($points = $this->getPoints($labels, $width, $height)) !== false) {
			$prec = $this->config['precision'];
			$low = [];
			$high = [];

			// render first part of onpage box
			if (!\is_array($points[0]) && $this->background) {
				$low[] = 'M-10,'.\round($points[0]->y, $prec);
				$cmd = 'L';
			} else {
				$cmd = 'M';
			}

			// render data points
			foreach ($points AS $item) {
				if (\is_array($item)) {
					$low[] = $cmd.\round($item[0]->x, $prec).','.\round($item[0]->y, $prec);
					$cmd = 'L';
					$high[] = $cmd.\round($item[1]->x, $prec).','.\round($item[1]->y, $prec);
				} else {
					$low[] = $cmd.\round($item->x, $prec).','.\round($item->y, $prec);
					$cmd = 'L';
				}
			}

			// render rest of the box
			if ($high) {
				$low = \array_merge($low, \array_reverse($high));
			} elseif ($this->background) {
				$low[] = 'h10V'.($height + 10).'H-10Z';
			}

			// animate
			$this->graph->css('.l', [
				'stroke-dashoffset' => 5000,
				'stroke-dasharray' => 5000,
				'animation' => 'dash 3s forwards'
			]);
			$this->graph->css('to', [
				'stroke-dashoffset' => 0
			], 'keyframes dash');

			// render path
			$attr = [
				'class' => 'l',
				'd' => \implode('', $low),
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

	public function getPoints(axis $labels, int $width = 100, int $height = 100) : array {
		if (!$this->points) {
			$config = $this->config['points'];

			// make point objects
			foreach ($this->config['data'] AS $i => $item) {
				$value = $labels->type === 'linear' && isset($labels->data[$i]) ? $labels->data[$i] - $labels->min : $i;
				if (is_array($item)) {
					$points = [];
					foreach ($item AS $val) {
						$pos = $this->getPosition($labels, $value, \floatval($val), $width, $height);
						$points[] = new point($config, $val, $pos['x'], $pos['y']);
					}
					$this->points[] = $points;
				} else {
					$pos = $this->getPosition($labels, $value, \floatval($item), $width, $height);
					$this->points[] = new point($config, $item, $pos['x'], $pos['y']);
				}
			}
		}
		return $this->points;
	}

	protected function getPosition(axis $labels, float $x, float $y, int $width, int $height) : array {
		$xdiv = (1 / ($labels->max - $labels->min)) * $width;
		$ydiv = (1 / ($this->axis->max - $this->axis->min)) * $height;
		return [
			'x' => $xdiv * $x,
			'y' => ($this->axis->max - $y) * $ydiv
		];
	}
}

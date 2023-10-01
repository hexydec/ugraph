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

			// render data points
			foreach ($points AS $item) {
				$left = \round($item->x + $item->offset, $prec);
				$right = \round($item->x + $item->offset + $item->width, $prec);
				$top = \round($item->y, $prec);
				$bottom = \round($item->y + $item->height, $prec);
				$bars[] = 'M'.$left.','.$bottom.' L'.$left.','.$top.' L'.$right.','.$top.' L'.$right.','.$bottom.($bottom !== 100 ? 'Z' : '');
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
				'vector-effect' => $this->config['responsive'] && $this->width ? 'non-scaling-stroke' : null
			];
			return graph::tag('path', $attr, $animation ?? null);
		}
		return null;
	}

	public function getPoints(axis $labels) : array {
		if (empty($this->points)) {
			foreach ($this->config['data'] AS $i => $item) {
				$value = $labels->type === 'linear' && isset($labels->data[$i]) ? $labels->data[$i] - $labels->min : $i;
				$this->points[] = new barpoint($this, $labels, $this->axisobj, $labels->data[$i], $value, $item[0] ?? $item, $item[1] ?? null);
			}
		}
		return $this->points;
	}
}

<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class line extends dataset {

	protected $defs = [];

	protected function getLinePoints(axis $labels, axis $axis, array $data, int $width, int $height, bool $box = false) : string {
		$points = [];
		$len = count($data);
		$x = (1 / ($labels->max - $labels->min)) * $width;
		$y = (1 / ($axis->max - $axis->min)) * $height;

		// render first part of onpage box
		if ($box) {
			$points[] = 'M-10,'.round($data[0] * $y, $this->config['precision']);
			$cmd = 'L';
		} else {
			$cmd = 'M';
		}

		// render data points
		foreach ($data AS $i => $item) {
			$value = $labels->type == 'linear' && isset($labels->data[$i]) ? $labels->data[$i] - $labels->min : $i;
			$points[] = $cmd.round($x * $value, $this->config['precision']).','.round(($axis->max - $item) * $y, $this->config['precision']);
			$cmd = 'L';
		}

		// render rest of the box
		if ($box) {
			$points[] = 'h10V'.($height + 10).'H-10Z';
		}
		return implode('', $points);
	}

	public function drawGraph(axis $labels, axis $axis, int $width, int $height, array &$defs = []) : string {

		// render path
		$attr = [
			'd' => $this->getLinePoints($labels, $axis, $this->data, $width, $height, !!$this->background),
			'stroke' => $this->color,
			'stroke-width' => $this->width,
			'stroke-dasharray' => $this->dash,
			'fill' => colour::getFill($this->background, $opacity, $defs),
			'fill-opacity' => $opacity,
			'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
		];
		return graph::tag('path', $attr);
	}
}

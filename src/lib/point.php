<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class point {

	protected $config = [
		'precision' => 2, // to how many decimal places should the SVG positions be calculated to, makes the SVG smaller
		'type' => 'circle',
		'radius' => 6,
		'background' => null,
		'duration' => '.3s',
		'width' => 5, //  controls hit area
		'color' => 'transparent'
	];
	protected $value = null;
	public $x;
	public $y;

	public function __construct(array $config, $value, float $x, float $y) {
		$this->config = array_merge($this->config, $config);
		$this->vvalue = $value;
		$this->x = $x;
		$this->y = $y;
	}

	public function draw() {

		// render circle
		$svg = $this->tag('circle', [
			'r' => $item->points['radius'],
			'class' => 'p'.$key
		]);

		// to make transformas relative, nest circle in SVG
		$pos = ($axes[$item->axis]->max - ($item->data[$i] ?? 0)) * $y[$key];
		if ($pos < $min) {
			$min = $pos;
		}
		$value = $labels->type == 'linear' && isset($labels->data[$i]) ? $labels->data[$i] - $labels->min : $i;
		return $this->tag('svg', [
			'x' => round($x[$key] * $value, $this->config['precision']).'%',
			'y' => round($pos, $this->config['precision']).'%'
		], $svg);
	}
}

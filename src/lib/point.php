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

	public function draw(string $class = null) {

		// render circle
		$svg = graph::tag('circle', [
			'r' => $this->config['radius'],
			'class' => $class
		]);
		return graph::tag('svg', [
			'x' => round($this->x, $this->config['precision']).'%',
			'y' => round($this->y, $this->config['precision']).'%'
		], $svg);
	}
}

<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class point {

	protected array $config = [
		'precision' => 2, // to how many decimal places should the SVG positions be calculated to, makes the SVG smaller
		'radius' => 6,
		'duration' => '.3s',
		'display' => true,
		'type' => 'circle',
		'radius' => 6,
		'background' => null,
		'duration' => '.3s',
		'width' => 5, //  controls hit area
		'color' => 'transparent'
	];
	protected $value = null;
	public float $x;
	public float $y;

	public function __construct(array $config, $value, float $x, float $y) {
		$this->config = \array_merge($this->config, $config);
		$this->value = $value;
		$this->x = $x;
		$this->y = $y;
	}

	public function draw(string $class = null, array &$defs = []) : string {

		// render circle
		$opacity = null;
		$svg = graph::tag('circle', [
			'r' => $this->config['radius'],
			'stroke' => $this->config['color'],
			'stroke-width' => $this->config['width'],
			'fill' => colour::getFill($this->config['background'], $opacity, $defs),
			'fill-opacity' => $opacity,
		]);
		return graph::tag('svg', [
			'class' => 'c',
			'x' => \round($this->x, $this->config['precision']).'%',
			'y' => \round($this->y, $this->config['precision']).'%',
			'overflow' => 'visible'
		], $svg);
	}

	public function __get(string $var) {
		return $this->config[$var] ?? null;
	}
}

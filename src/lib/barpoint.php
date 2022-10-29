<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class point {

	protected array $config = [
		'precision' => 2, // to how many decimal places should the SVG positions be calculated to, makes the SVG smaller
		// 'type' => 'circle',
		'duration' => '.3s',
	];
	protected $value = null;
	public $x;
	public $y;

	public function __construct(array $config, $value, float $x, float $y) {
		$this->config = \array_merge($this->config, $config);
		$this->value = $value;
		$this->x = $x;
		$this->y = $y;
	}

	public function draw(string $class = null) : string {

		// render circle
		$svg = graph::tag('rect', [
			'rx' => $this->config['radius'],
			'ry' => 0,
			'class' => $class
		]);
		return graph::tag('svg', [
			'class' => 'b',
			'x' => \round($this->x, $this->config['precision']).'%',
			'y' => \round($this->y, $this->config['precision']).'%'
		], $svg);
	}

	public function getCss(string $parent) : array {
		return [
			'.c' => [
				'overflow' => 'visible'
			],
			'.c circle' => [
				'opacity' => '0',
				'transition' => 'all '.$this->config['duration']
			],
			$parent.' g:hover .c circle' => [
				'opacity' => '1'
			]
		];
	}
}

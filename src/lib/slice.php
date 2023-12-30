<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class slice {

	protected int $precision = 2; // to how many decimal places should the SVG positions be calculated to, makes the SVG smaller
	public bool $display = true;
	public int $width = 0;
	protected ?string $background = null;  // background colour of the point
	public float $x;
	public float $y;
	public string $path;

	public function __construct(array $config, float $x, float $y, string $path) {
		foreach (\get_class_vars(__CLASS__) AS $key => $item) {
			if (\array_key_exists($key, $config)) {
				$this->{$key} = $config[$key];
			}
		}
		$this->x = $x;
		$this->y = $y;
		$this->path = $path;
	}

	public function draw(string $class = null, array &$defs = []) : string {
	
		// render path
		$attr = [
			'class' => 'l',
			'd' => $this->path
		];
		$path = graph::tag('path', $attr);
		return graph::tag('svg', [
			'viewBox' => '-100 -100 200 200',
			'fill' => colour::getFill('#FFFFFF33', $opacity, $defs),
			'fill-opacity' => $opacity,
		], $path);
	}
}
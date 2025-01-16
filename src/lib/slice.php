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
		foreach (\array_keys(\get_object_vars($this)) AS $key) {
			if (\array_key_exists($key, $config)) {
				$this->{$key} = $config[$key];
			}
		}
		$this->x = $x;
		$this->y = $y;
		$this->path = $path;
	}

	public function draw(?string $class = null, array &$defs = []) : string {
	
		// render path
		$attr = [
			'class' => 'l',
			'd' => $this->path
		];
		$path = graph::tag('path', $attr);
		$colour = new colour('#FFFFFF33');
		return graph::tag('svg', [
			'viewBox' => '-100 -100 200 200',
			'fill' => $colour->getFill($defs),
			'fill-opacity' => $colour->opacity,
		], $path);
	}
}
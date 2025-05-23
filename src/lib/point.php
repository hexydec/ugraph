<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class point {

	protected int $precision = 2; // to how many decimal places should the SVG positions be calculated to, makes the SVG smaller
	public bool $display = true; // whther to display the point on hover
	protected string $type = 'circle'; // type of point
	protected int $radius = 6; // the raduis of the circle
	protected string $duration = '.3s'; // the hover speed
	protected ?colour $background = null;  // background colour of the point
	protected int $width = 5; // controls hit area
	protected ?colour $color = null;
	public ?float $x = null;
	public ?float $y = null;

	public function __construct(array $config, ?float $x = null, ?float $y = null) {

		// copy config to properties
		$colours = ['color', 'background'];
		foreach (\array_keys(\get_object_vars($this)) AS $key) {
			if (\array_key_exists($key, $config)) {
				if (\in_array($key, $colours)) {
					$config[$key] = new colour($config[$key]['color'] ?? $config[$key], $config[$key]['opacity'] ?? null);
				}
				$this->{$key} = $config[$key];
			}
		}
		$this->x = $x;
		$this->y = $y;
	}

	public function draw(?string $class = null, array &$defs = []) : ?string {
		if ($this->x !== null && $this->y !== null) {

			// render circle
			$svg = graph::tag($this->type, [
				'r' => $this->radius,
				'stroke' => $this->color,
				'stroke-width' => $this->width,
				'fill' => $this->background->getFill($defs),
				'fill-opacity' => $this->background->opacity,
			]);
			return graph::tag('svg', [
				'class' => 'c',
				'x' => \round($this->x, $this->precision).'%',
				'y' => \round($this->y, $this->precision).'%',
				'overflow' => 'visible'
			], $svg);
		}
		return null;
	}

	public function __get(string $var) {
		return $this->config[$var] ?? null;
	}
}

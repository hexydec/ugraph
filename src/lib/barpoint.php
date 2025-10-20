<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class barpoint {

	protected string|float $value;
	protected bar $dataset;
	protected axis $labels;
	protected axis $axis;
	protected int $precision = 2; // to how many decimal places should the SVG positions be calculated to, makes the SVG smaller
	public bool $display = true; // whther to display the point on hover
	protected int $radius = 6; // the raduis of the circle
	protected ?colour $background = null;  // background colour of the point
	protected ?colour $color = null;
	protected ?string $dash = null;
	public ?float $x = null;
	public ?float $y = null;
	public float $width;
	public float $height;

	public function __construct(bar $dataset, axis $labels, axis $axis, ?float $x = null, ?float $y = null, ?float $y2 = null) {
		$this->dataset = $dataset;
		$this->labels = $labels;
		$this->axis = $axis;

		// copy config to properties
		$config = $dataset->config['points'];
		$colours = ['color', 'background'];
		foreach (\array_keys(\get_object_vars($this)) AS $key) {
			if (\array_key_exists($key, $config)) {
				if (\in_array($key, $colours)) {
					$config[$key] = new colour($config[$key]['color'] ?? $config[$key], $config[$key]['opacity'] ?? null);
				}
				$this->{$key} = $config[$key];
			}
		}

		// calculate width and X position
		$count = $labels->sets[0]->data->length;
		$sets = \count($axis->sets);
		$this->width = 100 / $sets / $count;
		$this->x = ($this->width * $x * $sets) + ($this->width * $dataset->index);

		// calculate height and Y position
		$range = $axis->max - $axis->min;
		$value = $y - $axis->min;
		$this->height = $value > 0 ? 100 / $range * $value : 0;
		$this->y = 100 - $this->height;
	}

	public function draw(?string $class = null, array &$defs = []) : ?string {
		if ($this->x !== null && $this->y !== null) {
			$prec = $this->precision;
			$dataset = $this->dataset;

			// render rectangle
			return graph::tag('rect', [
				'class' => $class,
				'x' => \round($this->x, $prec).'%',
				'y' => \round($this->y, $prec).'%',
				'width' => \round($this->width, $prec).'%',
				'height' => \round($this->height, $prec).'%',
				'fill' => $this->background?->getFill($defs),
				'fill-opacity' => $this->background?->opacity,
				'stroke' => $this->width ? $this->color : null,
				'stroke-width' => $this->width ?: null,
				'stroke-dasharray' => $this->width ? $this->dash : null,
				'vector-effect' => $dataset->responsive && $dataset->width ? 'non-scaling-stroke' : null
			]);
		}
		return null;
	}

	public function __get(string $var) {
		return $this->config[$var] ?? null;
	}
}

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
	public float $x;
	public float $y;
	public float $width;
	public float $height;
	public float $offset;

	public function __construct(bar $dataset, axis $labels, axis $axis, float $x, float $y, ?float $y2 = null) {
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

		// calculate centre point
		$xdiv = (1 / ($labels->max - $labels->min)) * 100;
		$ydiv = (1 / ($axis->max - $axis->min)) * 100;
		$this->x = $xdiv * $x;
		$this->y = ($axis->max - $y) * $ydiv;

		// calculate height
		$count = $this->labels->sets[0]->data->length;
		$this->width = $this->axis->width / \count($this->axis->sets) / $count;
		$this->height = (($axis->max - ($y2 ?? 0)) * $ydiv) - $this->y;
		$start = $this->axis->width / $count / 2;
		$this->offset = (\array_search($dataset, $this->axis->sets, true) * $this->width) - $start;
	}

	public function draw(?string $class = null, array &$defs = []) : string {
		$prec = $this->precision;
		$dataset = $this->dataset;

		// render rectangle
		return graph::tag('rect', [
			'class' => $class,
			'x' => \round($this->x + $this->offset, $prec).'%',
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

	public function __get(string $var) {
		return $this->config[$var] ?? null;
	}
}

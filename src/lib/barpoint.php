<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class barpoint {

	protected array $config = [
		'precision' => 2, // to how many decimal places should the SVG positions be calculated to, makes the SVG smaller
		'display' => true,
		'radius' => 0,
		'background' => 'red',
		'color' => 'transparent',
		'width' => 0,
		'dash' => null
	];
	protected string|float $value;
	protected dataset $dataset;
	protected axis $labels;
	protected axis $axis;
	public float $x;
	public float $y;
	public float $width;
	public float $height;
	public float $offset;

	public function __construct(dataset $dataset, axis $labels, axis $axis, float|string $value, float $x, float $y, float $y2 = null) {
		$this->config = \array_merge($this->config, $dataset->points);
		$this->dataset = $dataset;
		$this->labels = $labels;
		$this->axis = $axis;

		// calculate centre point
		$xdiv = (1 / ($labels->max - $labels->min)) * 100;
		$ydiv = (1 / ($axis->max - $axis->min)) * 100;
		$this->x = $xdiv * $x;
		$this->y = ($axis->max - $y) * $ydiv;

		// calculate height
		$count = \count($this->labels->data);
		$this->width = $this->axis->width / \count($this->axis->sets) / $count;
		$this->height = (($axis->max - ($y2 ?? 0)) * $ydiv) - $this->y;
		$start = $this->axis->width / $count / 2;
		$this->offset = (\array_search($dataset, $this->axis->sets, true) * $this->width) - $start;

		// save value
		$this->value = $value;
	}

	public function draw(string $class = null, array &$defs = []) : string {
		$prec = $this->config['precision'];
		$dataset = $this->dataset;

		// render rectangle
		$opacity = null;
		return graph::tag('rect', [
			'class' => $class,
			'x' => \round($this->x + $this->offset, $prec).'%',
			'y' => \round($this->y, $prec).'%',
			'width' => \round($this->width, $prec).'%',
			'height' => \round($this->height, $prec).'%',
			'fill' => colour::getFill($this->config['background'], $opacity, $defs),
			'fill-opacity' => $opacity,
			'stroke' => $this->config['width'] ? $this->config['color'] : null,
			'stroke-width' => $this->config['width'] ?: null,
			'stroke-dasharray' => $this->config['width'] ? $this->config['dash'] : null,
			'vector-effect' => $dataset->responsive && $dataset->width ? 'non-scaling-stroke' : null
		]);
	}

	public function __get(string $var) {
		return $this->config[$var] ?? null;
	}
}

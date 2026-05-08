<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class barpoint {

	/** @var string|float The raw data value */
	protected string|float $value;

	/** @var bar The parent bar dataset */
	protected bar $dataset;

	/** @var axis The labels axis */
	protected axis $labels;

	/** @var axis The value axis */
	protected axis $axis;

	/** @var int Decimal places for SVG coordinate rounding */
	protected int $precision = 2;

	/** @var bool Whether to display the bar on hover */
	public bool $display = true;

	/** @var int Radius for rounded bar corners */
	protected int $radius = 6;

	/** @var ?colour Background fill colour of the bar */
	protected ?colour $background = null;

	/** @var ?colour Stroke colour of the bar */
	protected ?colour $color = null;

	/** @var ?string Dash pattern for the bar stroke */
	protected ?string $dash = null;

	/** @var ?float X-coordinate as a percentage position */
	public ?float $x = null;

	/** @var ?float Y-coordinate as a percentage position */
	public ?float $y = null;

	/** @var float Bar width as a percentage */
	public float $width;

	/** @var float Bar height as a percentage */
	public float $height;

	/**
	 * Constructs a bar chart data point
	 *
	 * @param bar $dataset The parent bar dataset
	 * @param axis $labels The labels axis object
	 * @param axis $axis The value axis object
	 * @param float|null $x The data index position
	 * @param float|null $y The primary data value
	 * @param float|null $y2 The secondary range value
	 */
	public function __construct(bar $dataset, axis $labels, axis $axis, ?float $x = null, ?float $y = null, ?float $y2 = null) { // @phpstan-ignore constructor.unusedParameter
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

	/**
	 * Draws the bar point as an SVG rect element
	 *
	 * @param string|null $class Optional CSS class for the element
	 * @param array $defs SVG definitions array, passed by reference
	 * @return string|null The rendered SVG string or null if no position
	 */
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
				'stroke' => $dataset->width ? $this->color : null,
				'stroke-width' => $dataset->width ?: null,
				'stroke-dasharray' => $dataset->width ? $this->dash : null,
				'vector-effect' => $dataset->responsive && $dataset->width ? 'non-scaling-stroke' : null
			]);
		}
		return null;
	}

	/**
	 * Magic getter for accessing protected properties
	 *
	 * @param string $var The property name
	 * @return mixed The property value
	 */
	public function __get(string $var) : mixed {
		return $this->{$var};
	}
}

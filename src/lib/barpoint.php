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
	 * @param int $slot The position of the bar within the label
	 * @param int $slots The number of bars each label is divided into
	 */
	public function __construct(bar $dataset, axis $labels, axis $axis, ?float $x = null, ?float $y = null, ?float $y2 = null, int $slot = 0, int $slots = 1) {
		$this->dataset = $dataset;
		$this->labels = $labels;
		$this->axis = $axis;

		// copy config to properties
		$config = $dataset->config['points'];
		$colours = ['color', 'background'];
		foreach (\array_keys(\get_object_vars($this)) AS $key) {
			if (\array_key_exists($key, $config)) {
				if (\in_array($key, $colours) && $config[$key] !== null) {
					$config[$key] = new colour($config[$key]['color'] ?? $config[$key], $config[$key]['opacity'] ?? null);
				}
				$this->{$key} = $config[$key];
			}
		}

		// calculate width and X position from the slot the bar occupies within the label
		$count = $labels->sets[0]->data->length;
		$slots = \max($slots, 1);
		$this->width = 100 / $slots / $count;
		$this->x = ($this->width * $x * $slots) + ($this->width * $slot);

		// bars grow from zero, or the nearest edge of the axis when it doesn't cross zero, and range bars span from one value to the other
		$base = \max(\min($axis->min, $axis->max), \min(0, \max($axis->min, $axis->max)));
		$from = $this->getPosition($y2 !== null ? $y : $base);
		$to = $this->getPosition($y2 ?? $y ?? $base);
		$this->y = \min($from, $to);
		$this->height = \abs($from - $to);
	}

	/**
	 * Converts a value to a percentage position from the top of the chart, clamped to the axis
	 *
	 * @param float $value The value to convert
	 * @return float The percentage position
	 */
	protected function getPosition(float $value) : float {
		$axis = $this->axis;
		$percent = 100 - (100 / ($axis->max - $axis->min) * ($value - $axis->min));
		return \max(0, \min(100, $percent));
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
				'fill-opacity' => $this->background?->getOpacity(),
				'stroke' => $dataset->width ? $this->color?->getFill($defs) : null,
				'stroke-opacity' => $dataset->width ? $this->color?->getOpacity() : null,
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

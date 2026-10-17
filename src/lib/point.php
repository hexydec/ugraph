<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class point {

	/** @var int Decimal places for SVG coordinate rounding */
	protected int $precision = 2;

	/** @var bool Whether to display the point on hover */
	public bool $display = true;

	/** @var string SVG element type for the point */
	protected string $type = 'circle';

	/** @var int Radius of the point circle in pixels */
	protected int $radius = 6;

	/** @var string CSS transition duration for hover effect */
	protected string $duration = '.3s';

	/** @var ?colour Background fill colour of the point */
	protected ?colour $background = null;

	/** @var int Stroke width controlling the hit area */
	protected int $width = 5;

	/** @var ?colour Stroke colour of the point */
	protected ?colour $color = null;

	/** @var ?float X-coordinate as a percentage position */
	public ?float $x = null;

	/** @var ?float Y-coordinate as a percentage position */
	public ?float $y = null;

	/**
	 * Constructs a data point
	 *
	 * @param array $config Configuration array for the point
	 * @param float|null $x The x-coordinate percentage position
	 * @param float|null $y The y-coordinate percentage position
	 */
	public function __construct(array $config, ?float $x = null, ?float $y = null) {

		// copy config to properties
		$colours = ['color', 'background'];
		foreach (\array_keys(\get_object_vars($this)) AS $key) {
			if (\array_key_exists($key, $config)) {
				if (\in_array($key, $colours) && $config[$key] !== null) {
					$config[$key] = new colour($config[$key]['color'] ?? $config[$key], $config[$key]['opacity'] ?? null);
				}
				$this->{$key} = $config[$key];
			}
		}
		$this->x = $x;
		$this->y = $y;
	}

	/**
	 * Draws the point as an SVG element
	 *
	 * @param string|null $class Optional CSS class for the element
	 * @param array $defs SVG definitions array, passed by reference
	 * @return string|null The rendered SVG string or null if no position
	 */
	public function draw(?string $class = null, array &$defs = []) : ?string {
		if ($this->x !== null && $this->y !== null) {

			// render circle
			$svg = graph::tag($this->type, [
				'r' => $this->radius,
				'stroke' => $this->color?->getFill($defs),
				'stroke-opacity' => $this->color?->getOpacity(),
				'stroke-width' => $this->width,
				'fill' => $this->background?->getFill($defs),
				'fill-opacity' => $this->background?->getOpacity(),
			]);
			return graph::tag('svg', [
				'class' => 'c',
				'x' => \round($this->x, $this->precision).'%',
				'y' => \round($this->y, $this->precision).'%',
				'overflow' => 'visible'
			], $svg, false);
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

<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class slice {

	/** @var int Decimal places for SVG coordinate rounding */
	protected int $precision = 2;

	/** @var bool Whether to display the slice */
	public bool $display = true;

	/** @var int Stroke width of the slice border */
	public int $width = 0;

	/** @var ?string Background colour of the slice */
	protected ?string $background = null;

	/** @var float X-coordinate percentage for tooltip positioning */
	public float $x;

	/** @var float Y-coordinate percentage for tooltip positioning */
	public float $y;

	/** @var string SVG path data for the slice arc */
	public string $path;

	/**
	 * Constructs a pie chart slice
	 *
	 * @param array $config Configuration array for the slice
	 * @param float $x The x-coordinate percentage for tooltip positioning
	 * @param float $y The y-coordinate percentage for tooltip positioning
	 * @param string $path The SVG path data for the slice
	 */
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

	/**
	 * Draws the slice as an SVG path with hover highlight
	 *
	 * @param string|null $class Optional CSS class for the element
	 * @param array $defs SVG definitions array, passed by reference
	 * @return string The rendered SVG string
	 */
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
			'fill-opacity' => $colour->getOpacity(),
		], $path, false);
	}
}
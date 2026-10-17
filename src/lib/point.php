<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class point {

	/**
	 * Constructs a data point
	 *
	 * @param config\points $config The point configuration
	 * @param ?colour $background The fill colour of the point
	 * @param int $precision Decimal places for SVG coordinate rounding
	 * @param ?float $x The x-coordinate percentage position, or null when the point has no value
	 * @param ?float $y The y-coordinate percentage position, or null when the point has no value
	 */
	public function __construct(
		public readonly config\points $config,
		public readonly ?colour $background,
		public readonly int $precision = 2,
		public readonly ?float $x = null,
		public readonly ?float $y = null
	) {}

	/**
	 * Draws the point as an SVG element
	 *
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @return ?string The rendered SVG string or null if no position
	 */
	public function draw(array &$defs = []) : ?string {
		if ($this->x !== null && $this->y !== null) {
			$config = $this->config;

			// render circle
			$svg = graph::tag($config->type, [
				'r' => $config->radius,
				'stroke' => $config->color?->getFill($defs),
				'stroke-opacity' => $config->color?->getOpacity(),
				'stroke-width' => $config->width,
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
}

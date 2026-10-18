<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class slice {

	/**
	 * Constructs the hover highlight of a shape, such as a pie slice, a treemap tile or a sankey flow
	 *
	 * @param float $x The x-coordinate percentage for tooltip positioning
	 * @param float $y The y-coordinate percentage for tooltip positioning
	 * @param string $path The SVG path data for the shape
	 * @param string $viewbox The viewbox the path is drawn in
	 * @param bool $stretch Whether the viewbox is stretched to fill the chart, for shapes drawn in percentages
	 * @param ?colour $fill The colour of the highlight, a translucent white when not set
	 */
	public function __construct(
		public readonly float $x,
		public readonly float $y,
		public readonly string $path,
		public readonly string $viewbox = '-100 -100 200 200',
		public readonly bool $stretch = false,
		public readonly ?colour $fill = null
	) {}

	/**
	 * Draws the slice as an SVG path with hover highlight
	 *
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @return string The rendered SVG string
	 */
	public function draw(array &$defs = []) : string {
		$colour = $this->fill ?? new colour('#FFFFFF33');
		return graph::tag('svg', [
			'viewBox' => $this->viewbox,
			'preserveAspectRatio' => $this->stretch ? 'none' : null,
			'fill' => $colour->getFill($defs),
			'fill-opacity' => $colour->getOpacity(),
		], graph::tag('path', [
			'class' => 'l',
			'd' => $this->path
		]), false);
	}
}

<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class slice {

	/**
	 * Constructs a pie chart slice
	 *
	 * @param float $x The x-coordinate percentage for tooltip positioning
	 * @param float $y The y-coordinate percentage for tooltip positioning
	 * @param string $path The SVG path data for the slice
	 */
	public function __construct(
		public readonly float $x,
		public readonly float $y,
		public readonly string $path
	) {}

	/**
	 * Draws the slice as an SVG path with hover highlight
	 *
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @return string The rendered SVG string
	 */
	public function draw(array &$defs = []) : string {
		$colour = new colour('#FFFFFF33');
		return graph::tag('svg', [
			'viewBox' => '-100 -100 200 200',
			'fill' => $colour->getFill($defs),
			'fill-opacity' => $colour->getOpacity(),
		], graph::tag('path', [
			'class' => 'l',
			'd' => $this->path
		]), false);
	}
}

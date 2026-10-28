<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

/**
 * A slice of a pie chart, with the tooltip anchored in its middle
 */
class slice extends datapoint {

	/** @var string The SVG path data of the slice, drawn in the 0 0 100 100 viewbox */
	public protected(set) string $path;

	/**
	 * Constructs a slice of a pie chart
	 *
	 * @param dataset $dataset The dataset the slice belongs to
	 * @param float $x The x-coordinate percentage for tooltip positioning
	 * @param float $y The y-coordinate percentage for tooltip positioning
	 * @param string $path The SVG path data for the slice
	 * @param mixed ...$options The value the slice describes, and the options of its highlight
	 */
	public function __construct(dataset $dataset, float $x, float $y, string $path, mixed ...$options) {
		parent::__construct($dataset, ...$options);
		$this->x = $x;
		$this->y = $y;
		$this->path = $path;
	}

	/**
	 * Draws the slice in its colour, outlined in the colour of its dataset
	 *
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @return string The rendered SVG string
	 */
	public function drawShape(array &$defs = []) : string {
		$dataset = $this->dataset;
		$width = $dataset->width;
		return graph::tag('path', [
			'class' => 'l',
			'd' => $this->path,
			'stroke' => $width ? $dataset->color->getFill($defs) : null,
			'stroke-opacity' => $width ? $dataset->color->getOpacity() : null,
			'stroke-width' => $width ?: null,
			'stroke-dasharray' => $width ? dataset::getDash($dataset->dash) : null,
			'fill' => $this->colour?->getFill($defs),
			'fill-opacity' => $this->colour?->getOpacity(),
			'vector-effect' => $dataset->graph->responsive && $width ? 'non-scaling-stroke' : null
		]);
	}

	/**
	 * Draws the highlight of the slice
	 *
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @return string The rendered SVG string
	 */
	public function draw(array &$defs = []) : string {
		return graph::tag('svg', [
			'viewBox' => '0 0 100 100',
			'fill' => $this->background?->getFill($defs) ?? 'none',
			'fill-opacity' => $this->background?->getOpacity(),
			'stroke' => $this->color?->getFill($defs),
			'stroke-opacity' => $this->color?->getOpacity()
		], graph::tag('path', [
			'class' => 'l',
			'd' => $this->path
		]), false);
	}
}

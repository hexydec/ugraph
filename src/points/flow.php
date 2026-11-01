<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

/**
 * A flow of a sankey chart, totalling the rows that pass through two nodes in neighbouring columns, with the tooltip anchored in its middle
 */
class flow extends datapoint {

	/** @var node The node the flow leaves */
	public protected(set) node $from;

	/** @var node The node the flow joins */
	public protected(set) node $to;

	/** @var string The SVG path data of the ribbon, drawn in percentages */
	public protected(set) string $path;

	/**
	 * Constructs a flow of a sankey chart
	 *
	 * @param dataset $dataset The dataset the flow belongs to
	 * @param node $from The node the flow leaves
	 * @param node $to The node the flow joins
	 * @param string $path The SVG path data of the ribbon
	 * @param float $x The x-coordinate percentage for tooltip positioning
	 * @param float $y The y-coordinate percentage for tooltip positioning
	 * @param mixed ...$options The value the flow describes, and the options of its highlight
	 */
	public function __construct(dataset $dataset, node $from, node $to, string $path, float $x, float $y, mixed ...$options) {
		parent::__construct($dataset, ...$options);
		$this->from = $from;
		$this->to = $to;
		$this->path = $path;
		$this->x = $x;
		$this->y = $y;
	}

	/**
	 * Draws the ribbon, fading from the colour of the node it leaves to the colour of the node it joins at half strength, uncovering it from left to right in turn when animation is on
	 *
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @param int $step The position of the flow in the order the flows are drawn
	 * @param int $steps The number of flows
	 * @return string The rendered SVG string
	 */
	public function drawShape(array &$defs = [], int $step = 0, int $steps = 1) : string {
		$fill = $this->colour ? clone $this->colour : null;
		if ($fill !== null) {
			$fill->opacity = 0.5;
		}

		// clip the ribbon to a rectangle that widens from the node it leaves to the node it joins
		$clip = null;
		$prec = $this->dataset->graph->precision;
		$animation = $this->dataset->drawAnimation('0', \strval(\round($this->to->left - $this->from->left, $prec)), 'width', $step, $steps);
		if ($animation !== null) {
			$rect = graph::tag('rect', [
				'x' => \round($this->from->left, $prec),
				'y' => -10,
				'width' => 0,
				'height' => 120
			], $animation, false);
			$key = $this->dataset->graph->getDefId();
			$defs[$key] = graph::tag('clipPath', ['id' => $key], $rect, false);
			$clip = 'url(#'.$key.')';
		}
		return graph::tag('path', [
			'class' => 'k',
			'd' => $this->path,
			'fill' => $fill?->getFill($defs),
			'clip-path' => $clip
		]);
	}

	/**
	 * Draws the highlight of the flow, stretched to fill the chart as the flows are positioned in percentages
	 *
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @return string The rendered SVG string
	 */
	public function draw(array &$defs = []) : string {
		return graph::tag('svg', [
			'viewBox' => '0 0 100 100',
			'preserveAspectRatio' => 'none',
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

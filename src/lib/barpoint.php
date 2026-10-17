<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class barpoint {

	/** @var float X-coordinate of the left edge as a percentage */
	public private(set) float $x;

	/** @var float Y-coordinate of the top edge as a percentage */
	public private(set) float $y;

	/** @var float Bar width as a percentage */
	public private(set) float $width;

	/** @var float Bar height as a percentage */
	public private(set) float $height;

	/**
	 * Constructs a bar chart data point
	 *
	 * @param bar $dataset The parent bar dataset
	 * @param axis $labels The labels axis object
	 * @param axis $axis The value axis object
	 * @param int $i The data index position
	 * @param ?float $y The primary data value
	 * @param ?float $y2 The secondary range value
	 * @param int $slot The position of the bar within the label
	 * @param int $slots The number of bars each label is divided into
	 * @param float $gap The share of the label's band left empty, split either side of its group of bars
	 */
	public function __construct(
		public readonly bar $dataset,
		public readonly axis $labels,
		public readonly axis $axis,
		int $i,
		?float $y = null,
		?float $y2 = null,
		int $slot = 0,
		int $slots = 1,
		float $gap = 0
	) {

		// calculate width and X position from the slot the bar occupies within its label's group of bars, which is centred with the gap either side
		$group = $labels->getBand() * (1 - $gap);
		$this->width = $group / \max($slots, 1);
		$this->x = ($labels->getIndexOffset($i) ?? 0) - $group / 2 + $this->width * $slot;

		// bars grow from zero, or the nearest edge of the axis when it doesn't cross zero, and range bars span from one value to the other
		$base = \max(\min($axis->min, $axis->max), \min(0, \max($axis->min, $axis->max)));
		$from = $this->getPosition($y2 !== null ? ($y ?? $base) : $base);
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
		return \max(0, \min(100, 100 - $this->axis->getOffset($value)));
	}

	/**
	 * Draws the bar point as an SVG rect element
	 *
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @return string The rendered SVG string
	 */
	public function draw(array &$defs = []) : string {
		$dataset = $this->dataset;
		$prec = $dataset->graph->config->precision;
		$colour = $dataset->config->points->color ?? $dataset->border;
		$background = $dataset->pointbackground;
		$width = $dataset->width;
		return graph::tag('rect', [
			'x' => \round($this->x, $prec).'%',
			'y' => \round($this->y, $prec).'%',
			'width' => \round($this->width, $prec).'%',
			'height' => \round($this->height, $prec).'%',
			'fill' => $background?->getFill($defs),
			'fill-opacity' => $background?->getOpacity(),
			'stroke' => $width ? $colour->getFill($defs) : null,
			'stroke-opacity' => $width ? $colour->getOpacity() : null,
			'stroke-width' => $width ?: null,
			'vector-effect' => $dataset->graph->config->responsive && $width ? 'non-scaling-stroke' : null
		]);
	}
}

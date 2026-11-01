<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class barpoint extends datapoint {

	/** @var float X-coordinate of the left edge as a percentage */
	public protected(set) float $left = 0;

	/** @var float Y-coordinate of the top edge as a percentage */
	public protected(set) float $top = 0;

	/** @var float Bar width as a percentage */
	public protected(set) float $width = 0;

	/** @var float Bar height as a percentage */
	public protected(set) float $height = 0;

	/** @var float Y-coordinate the bar grows from as a percentage, which is zero, the nearest edge of the axis, or the start of a range */
	public protected(set) float $base = 0;

	/**
	 * Constructs a bar chart data point, with the tooltip anchored at its top left corner
	 *
	 * @param bar $dataset The dataset the bar belongs to, which sets its slot within each label and the gap between the bars of each label
	 * @param axis $labels The labels axis object
	 * @param mixed ...$options The value the bar describes, and the options of its highlight
	 */
	public function __construct(bar $dataset, axis $labels, mixed ...$options) {

		// shade the highlight from the fill, or the colour when the fill is a gradient, when it is not set
		$fill = $dataset->background?->colour;
		$shade = \is_string($fill) ? $fill : $dataset->color->colour;
		$options['background'] ??= \is_string($shade) ? new colour(colour::brightness($shade, colour::isDark($shade) ? 30 : -30)) : false;
		parent::__construct($dataset, $labels, ...$options);
		$axis = $dataset->getAxis();
		$value = $this->value;
		[$y, $y2] = \is_array($value) ? [$value[0] ?? null, $value[1] ?? null] : [$value, null];

		// place the bar in its slot within the bars of its label, centred with the gap either side
		$group = $labels->getBand() * (1 - $dataset->gap);
		$this->width = $group / \max($dataset->slots, 1);
		$this->left = ($labels->getIndexOffset($this->index ?? 0) ?? 0) - $group / 2 + $this->width * $dataset->slot;

		// grow the bar from zero, or the nearest edge of the axis, or between the ends of a range
		$position = fn (float $value) : float => \max(0, \min(100, 100 - $axis->getOffset($value)));
		$base = \max(\min($axis->min, $axis->max), \min(0, \max($axis->min, $axis->max)));
		$from = $position($y2 !== null ? ($y ?? $base) : $base);
		$to = $position($y2 ?? $y ?? $base);
		$this->base = $from;
		$this->top = \min($from, $to);
		$this->height = \abs($from - $to);
		$this->x = $this->left;
		$this->y = $this->top;
	}

	/**
	 * Draws the bar point as an SVG rect element
	 *
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @return string The rendered SVG string
	 */
	public function draw(array &$defs = []) : string {
		$dataset = $this->dataset;
		$prec = $dataset->graph->precision;
		$colour = $this->color ?? $dataset->border;
		$background = $this->background;
		$width = $dataset->width;
		return graph::tag('rect', [
			'x' => \round($this->left, $prec).'%',
			'y' => \round($this->top, $prec).'%',
			'width' => \round($this->width, $prec).'%',
			'height' => \round($this->height, $prec).'%',
			'fill' => $background?->getFill($defs),
			'fill-opacity' => $background?->getOpacity(),
			'stroke' => $width ? $colour->getFill($defs) : null,
			'stroke-opacity' => $width ? $colour->getOpacity() : null,
			'stroke-width' => $width ?: null,
			'vector-effect' => $dataset->graph->responsive && $width ? 'non-scaling-stroke' : null
		]);
	}
}

<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

/**
 * A tile of a treemap, sized to its share of the total, with the tooltip anchored above its middle
 */
class tile extends datapoint {

	/** @var float The left edge of the tile as a percentage */
	public protected(set) float $left;

	/** @var float The top edge of the tile as a percentage */
	public protected(set) float $top;

	/** @var float The width of the tile as a percentage */
	public protected(set) float $width;

	/** @var float The height of the tile as a percentage */
	public protected(set) float $height;

	/**
	 * Constructs a tile of a treemap
	 *
	 * @param dataset $dataset The dataset the tile belongs to
	 * @param float $left The left edge of the tile as a percentage
	 * @param float $top The top edge of the tile as a percentage
	 * @param float $width The width of the tile as a percentage
	 * @param float $height The height of the tile as a percentage
	 * @param mixed ...$options The value the tile describes, and the options of its highlight
	 */
	public function __construct(dataset $dataset, float $left, float $top, float $width, float $height, mixed ...$options) {
		parent::__construct($dataset, ...$options);
		$this->left = $left;
		$this->top = $top;
		$this->width = $width;
		$this->height = $height;
		$this->x = $left + $width / 2;
		$this->y = $top + $height / 2;
	}

	/**
	 * Retrieves the highest position of the tile, its top edge
	 *
	 * @return float The y-coordinate percentage position
	 */
	public function getTop() : float {
		return $this->top;
	}

	/**
	 * Retrieves how much of the tooltip sits left of the tile, centring it over the tile
	 *
	 * @return float The fraction of the tooltip width
	 */
	public function getAlign() : float {
		return 0.5;
	}

	/**
	 * Converts the position of the tile to an SVG path
	 *
	 * @return string The path data
	 */
	public function getPath() : string {
		$prec = $this->dataset->graph->precision;
		return 'M'.\round($this->left, $prec).','.\round($this->top, $prec).'h'.\round($this->width, $prec).'v'.\round($this->height, $prec).'h'.\round(-$this->width, $prec).'Z';
	}

	/**
	 * Draws the tile in its colour, separated from the others by the border of its dataset, growing it from its top left corner in turn when animation is on
	 *
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @param int $step The position of the tile in the order the tiles are drawn
	 * @param int $steps The number of tiles
	 * @return string The rendered SVG string
	 */
	public function drawShape(array &$defs = [], int $step = 0, int $steps = 1) : string {
		$dataset = $this->dataset;
		$prec = $dataset->graph->precision;
		$width = $dataset->width;
		$d = $this->getPath();
		$from = 'M'.\round($this->left, $prec).','.\round($this->top, $prec).'h0v0h0Z';
		return graph::tag('path', [
			'class' => 'l',
			'd' => $dataset->animation ? null : $d,
			'stroke' => $width ? $dataset->border->getFill($defs) : null,
			'stroke-opacity' => $width ? $dataset->border->getOpacity() : null,
			'stroke-width' => $width ?: null,
			'fill' => $this->colour?->getFill($defs),
			'fill-opacity' => $this->colour?->getOpacity(),
			'vector-effect' => $width ? 'non-scaling-stroke' : null
		], $dataset->drawAnimation($from, $d, 'd', $step, $steps), false);
	}

	/**
	 * Draws the highlight of the tile, stretched to fill the chart as the tiles are positioned in percentages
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
			'd' => $this->getPath()
		]), false);
	}
}

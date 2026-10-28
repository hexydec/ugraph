<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

/**
 * A node of a sankey chart, totalling the rows with one name in one column, with the tooltip anchored at its top
 */
class node extends datapoint {

	/** @var int The index of the column the node is in */
	public protected(set) int $column;

	/** @var string|int The name of the node */
	public protected(set) string|int $name;

	/** @var float The horizontal centre of the node as a percentage */
	public protected(set) float $left;

	/** @var float The top of the node as a percentage */
	public protected(set) float $top;

	/** @var float The height of the node as a percentage */
	public protected(set) float $height;

	/** @var int|float The width of the node in pixels, as wide as the ticks of its column */
	public protected(set) int|float $width;

	/**
	 * Constructs a node of a sankey chart
	 *
	 * @param dataset $dataset The dataset the node belongs to
	 * @param int $column The index of the column the node is in
	 * @param string|int $name The name of the node
	 * @param float $left The horizontal centre of the node as a percentage
	 * @param float $top The top of the node as a percentage
	 * @param float $height The height of the node as a percentage
	 * @param int|float $width The width of the node in pixels
	 * @param mixed ...$options The value the node describes, and the options of its highlight
	 */
	public function __construct(dataset $dataset, int $column, string|int $name, float $left, float $top, float $height, int|float $width, mixed ...$options) {
		parent::__construct($dataset, ...$options);
		$this->column = $column;
		$this->name = $name;
		$this->left = $left;
		$this->top = $top;
		$this->height = $height;
		$this->width = $width;
		$this->x = $left;
		$this->y = $top;
	}

	/**
	 * Draws the node as a rectangle, centred on its column
	 *
	 * @param ?colour $fill The fill colour
	 * @param ?colour $stroke The stroke colour
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @return string The rendered SVG string
	 */
	protected function drawRect(?colour $fill, ?colour $stroke, array &$defs) : string {
		$prec = $this->dataset->graph->precision;
		return graph::tag('rect', [
			'x' => \round($this->left, $prec).'%',
			'y' => \round($this->top, $prec).'%',
			'width' => $this->width,
			'height' => \round($this->height, $prec).'%',
			'transform' => 'translate('.($this->width / -2).',0)',
			'fill' => $fill?->getFill($defs) ?? 'none',
			'fill-opacity' => $fill?->getOpacity(),
			'stroke' => $stroke?->getFill($defs),
			'stroke-opacity' => $stroke?->getOpacity()
		]);
	}

	/**
	 * Draws the node in its colour
	 *
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @return string The rendered SVG string
	 */
	public function drawShape(array &$defs = []) : string {
		return $this->drawRect($this->colour, null, $defs);
	}

	/**
	 * Draws the highlight of the node
	 *
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @return string The rendered SVG string
	 */
	public function draw(array &$defs = []) : string {
		return $this->drawRect($this->background, $this->color, $defs);
	}
}
<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\exception;

/**
 * The marker drawn at each value of a line or radar chart when it is hovered or focused, the points of other charts take only display, background and color
 */
class point extends datapoint {

	/**
	 * @var array<string, string> The shapes a point can be drawn as, and the SVG element that draws each
	 */
	const TYPES = ['circle' => 'circle', 'square' => 'rect', 'diamond' => 'path', 'triangle' => 'path'];

	/** @var ?float The y-coordinate percentage position of the other end of a range, or null when the point is not a range or that value is missing */
	public protected(set) ?float $y2 = null;

	/** @var string The shape of each point: circle, square, diamond or triangle */
	public protected(set) string $type = 'circle';

	/** @var int The radius of each point in pixels */
	public protected(set) int $radius = 6;

	/** @var int The stroke width of each point in pixels, which also widens the area that can be hovered */
	public protected(set) int $width = 5;

	/**
	 * Constructs a data point
	 *
	 * @param dataset $dataset The dataset the point belongs to
	 * @param ?float $x The x-coordinate percentage position, or null when the point has no value
	 * @param ?float $y The y-coordinate percentage position, or null when the point has no value
	 * @param ?float $y2 The y-coordinate percentage position of the other end of a range, or null when the point is not a range or that value is missing
	 * @param ?string $type The shape of each point
	 * @param ?int $radius The radius of each point in pixels
	 * @param ?int $width The stroke width of each point in pixels
	 * @param mixed ...$options The value the point describes, and the options of its highlight
	 * @throws exception When an option has an invalid value
	 */
	public function __construct(dataset $dataset, ?float $x = null, ?float $y = null, ?float $y2 = null, ?string $type = null, ?int $radius = null, ?int $width = null, mixed ...$options) {
		$options['background'] ??= $dataset->color;
		parent::__construct($dataset, ...$options);
		$this->x = $x;
		$this->y = $y;
		$this->y2 = $y2;
		if ($type !== null) {
			$this->type = isset(self::TYPES[$type]) ? $type : throw new exception('type', 'must be one of '.\implode(', ', \array_keys(self::TYPES)).', got '.$type);
		}
		if ($radius !== null) {
			$this->radius = exception::range('radius', $radius, 0);
		}
		if ($width !== null) {
			$this->width = exception::range('width', $width, 0);
		}
	}

	/**
	 * Retrieves the highest position of the point, the higher end of a range
	 *
	 * @return ?float The y-coordinate percentage position, or null when the point has no position
	 */
	public function getTop() : ?float {
		return $this->y !== null && $this->y2 !== null ? \min($this->y, $this->y2) : $this->y ?? $this->y2;
	}

	/**
	 * Retrieves how far the marker overhangs its position, which is its radius and its stroke
	 *
	 * @return int The overhang in pixels
	 */
	public function getOverhang() : int {
		return $this->radius + $this->width;
	}

	/**
	 * Draws a marker at the value of the point, and at the other end of a range
	 *
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @return ?string The rendered SVG string or null if no position
	 */
	public function draw(array &$defs = []) : ?string {
		$svg = null;
		if ($this->x !== null) {
			$prec = $this->dataset->graph->precision;

			// render the marker in its shape, sized by its radius around the centre of the point
			$r = $this->radius;
			$marker = graph::tag(self::TYPES[$this->type], [
				...match ($this->type) {
					'square' => ['x' => -$r, 'y' => -$r, 'width' => $r * 2, 'height' => $r * 2],
					'diamond' => ['d' => 'M0,'.-$r.'L'.$r.',0L0,'.$r.'L'.-$r.',0Z'],
					'triangle' => ['d' => 'M0,'.-$r.'L'.$r.','.$r.'L'.-$r.','.$r.'Z'],
					default => ['r' => $r]
				},
				'stroke' => $this->color?->getFill($defs),
				'stroke-opacity' => $this->color?->getOpacity(),
				'stroke-width' => $this->width,
				'fill' => $this->background?->getFill($defs),
				'fill-opacity' => $this->background?->getOpacity(),
			]);

			// place it at each end that has a value
			$svg = '';
			foreach ([$this->y, $this->y2] AS $y) {
				if ($y !== null) {
					$svg .= graph::tag('svg', [
						'class' => 'c',
						'x' => \round($this->x, $prec).'%',
						'y' => \round($y, $prec).'%',
						'overflow' => 'visible'
					], $marker, false);
				}
			}
		}
		return $svg;
	}
}

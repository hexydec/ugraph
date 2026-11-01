<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\exception;

class bar extends line {

	/**
	 * @var bool Whether the chart needs spacing left and right of the tick
	 */
	const SPACE = true;

	/** @var float The share of each label's space left empty between its bars and the next label's */
	public protected(set) float $gap = 0.2;

	/**
	 * Fills the bars with their colour, outlined in a darker shade of it, and fills hovered bars with a lighter or darker shade of their fill, when they are not set
	 *
	 * @param graph $graph The parent graph object
	 * @param data $data The data object containing the dataset values
	 * @param colour $palette The colour picked from the chart colours, used when the dataset does not set its own
	 * @param int $index The index of this dataset within the chart
	 * @param int $total The number of datasets in the chart
	 * @param ?float $gap The share of each label's space left empty between its bars and the next label's
	 * @param mixed ...$options The options of the dataset
	 * @throws exception When an option has an invalid value
	 */
	public function __construct(graph $graph, data $data, colour $palette, int $index = 0, int $total = 1, ?float $gap = null, mixed ...$options) {
		$colour = colour::from($options['color'] ?? null) ?? $palette;
		$filled = ($options['background'] ?? true) === true;
		if ($filled) {
			$options['background'] = $colour;
		}

		parent::__construct($graph, $data, $palette, $index, $total, ...$options);
		if ($gap !== null) {
			$this->gap = exception::range('gap', $gap, 0, 0.9);
		}

		// outline bars filled with their colour in a darker shade of it
		$value = $this->color->colour;
		if ($filled && \is_string($value)) {
			$this->border = new colour(colour::brightness($value, -40), $this->color->opacity);
		}
	}

	/**
	 * Draws the bar graph as an SVG path
	 *
	 * @param axis $labels The labels axis object
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @param bool $compare Whether to draw the comparison graph
	 * @return ?string The rendered SVG string or null if no points
	 */
	public function drawGraph(axis $labels, array &$defs = [], bool $compare = false) : ?string {
		if (($points = $this->getPoints($labels, $compare)) !== false) {
			$prec = $this->graph->precision;
			$bars = [];
			$from = [];

			// render data points, leaving the bottom edge open when it sits on the bottom of the chart, and the flat bars to animate from
			foreach ($points AS $item) {
				$left = \round($item->left, $prec);
				$right = \round($item->left + $item->width, $prec);
				$top = \round($item->top, $prec);
				$bottom = \round($item->top + $item->height, $prec);
				$base = \round($item->base, $prec);
				$close = $bottom !== 100.0 ? 'Z' : '';
				$bars[] = 'M'.$left.','.$bottom.' L'.$left.','.$top.'L'.$right.','.$top.'L'.$right.','.$bottom.$close;
				$from[] = 'M'.$left.','.$base.' L'.$left.','.$base.'L'.$right.','.$base.'L'.$right.','.$base.$close;
			}

			// render path, growing the bars from their base
			$d = \implode(' ', $bars);
			return graph::tag('path', [
				'class' => 'l',
				'd' => $this->animation ? null : $d,
				'stroke' => $this->width ? $this->border->getFill($defs) : null,
				'stroke-opacity' => $this->width ? $this->border->getOpacity() : null,
				'stroke-width' => $this->width ?: null,
				'stroke-dasharray' => $this->width ? self::getDash($this->dash) : null,
				'fill' => $this->background?->getFill($defs) ?? 'none',
				'fill-opacity' => $this->background?->getOpacity(),
				'vector-effect' => $this->graph->responsive && $this->width ? 'non-scaling-stroke' : null
			], $this->drawAnimation(\implode(' ', $from), $d), false);
		}
		return null;
	}

	/**
	 * Retrieves the bar point objects for the dataset, each in the slot of the dataset within its label
	 *
	 * @param axis $labels The labels axis object
	 * @param bool $compare Whether to retrieve comparison points
	 * @return array<barpoint>|false Array of barpoint objects or false if no data
	 */
	public function getPoints(axis $labels, bool $compare = false) : array|false {
		$points = $compare ? $this->comparecached : $this->cached;
		if (!$points) {
			$i = 0;
			while ($this->get($i, $compare) !== false) {
				$points[] = new barpoint($this, $labels, ...$this->points, index: $i, comparison: $compare);
				$i++;
			}

			// cache the points
			if ($compare) {
				$this->comparecached = $points;
			} else {
				$this->cached = $points;
			}
		}
		return $points ?: false;
	}
}

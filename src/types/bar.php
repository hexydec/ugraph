<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class bar extends line {

	/**
	 * @var bool Whether the chart needs spacing left and right of the tick
	 */
	const SPACE = true;

	/**
	 * Bars filled with the dataset colour have a border of a slightly darker shade, so neighbouring bars are separated
	 *
	 * @return colour The border colour
	 */
	protected function getBorderColour() : colour {
		$colour = $this->color->colour;
		return $this->config->background === true && \is_string($colour) ? new colour(colour::brightness($colour, -40), $this->color->opacity) : $this->color;
	}

	/**
	 * Bars are filled with the dataset colour
	 *
	 * @return ?colour The fill colour
	 */
	protected function getDefaultBackground() : ?colour {
		return $this->color;
	}

	/**
	 * Hovered bars are a lighter or darker shade of their fill
	 *
	 * @return ?colour The fill colour
	 */
	protected function getDefaultPointBackground() : ?colour {
		$fill = $this->config->background instanceof colour ? $this->config->background->colour : null;
		$colour = \is_string($fill) ? $fill : $this->color->colour;
		return \is_string($colour) ? new colour(colour::brightness($colour, colour::isDark($colour) ? 30 : -30)) : null;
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
			$prec = $this->graph->config->precision;
			$bars = [];

			// render data points, leaving the bottom edge open when it sits on the bottom of the chart
			foreach ($points AS $item) {
				$left = \round($item->x, $prec);
				$right = \round($item->x + $item->width, $prec);
				$top = \round($item->y, $prec);
				$bottom = \round($item->y + $item->height, $prec);
				$bars[] = 'M'.$left.','.$bottom.' L'.$left.','.$top.'L'.$right.','.$top.'L'.$right.','.$bottom.($bottom !== 100.0 ? 'Z' : '');
			}

			// render path
			return graph::tag('path', [
				'class' => 'l',
				'd' => \implode(' ', $bars),
				'stroke' => $this->width ? $this->border->getFill($defs) : null,
				'stroke-opacity' => $this->width ? $this->border->getOpacity() : null,
				'stroke-width' => $this->width ?: null,
				'stroke-dasharray' => $this->width ? self::getDash($this->config->dash) : null,
				'fill' => $this->background?->getFill($defs) ?? 'none',
				'fill-opacity' => $this->background?->getOpacity(),
				'vector-effect' => $this->graph->config->responsive && $this->width ? 'non-scaling-stroke' : null
			]);
		}
		return null;
	}

	/**
	 * Retrieves the bar point objects for the dataset
	 *
	 * @param axis $labels The labels axis object
	 * @param bool $compare Whether to retrieve comparison points
	 * @return array<barpoint>|false Array of barpoint objects or false if no data
	 */
	public function getPoints(axis $labels, bool $compare = false) : array|false {
		$points = $compare ? $this->comparepoints : $this->points;
		if (!$points) {
			$axis = $this->getAxis();
			[$slot, $slots] = $this->getSlot();
			$gap = $this->config->gap ?? 0.2;
			$i = 0;
			while (($item = $this->get($i, $compare)) !== false) {
				[$y, $y2] = \is_array($item) ? $item : [$item, null];
				$points[] = new barpoint($this, $labels, $axis, $i, $y, $y2, $slot, $slots, $gap);
				$i++;
			}

			// cache the points
			if ($compare) {
				$this->comparepoints = $points;
			} else {
				$this->points = $points;
			}
		}
		return $points ?: false;
	}

	/**
	 * Retrieves where the bars of this dataset sit within each label, side by side with the other bar datasets in the chart
	 *
	 * @return array{int, int} The slot of this dataset, and the number of slots each label is divided into
	 */
	public function getSlot() : array {
		$bars = \array_values(\array_filter($this->graph->datasets, fn (dataset $set) : bool => $set instanceof bar));
		return [\intval(\array_search($this, $bars, true)), \max(\count($bars), 1)];
	}
}

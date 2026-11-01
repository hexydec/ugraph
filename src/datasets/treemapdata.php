<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\exception;

class treemapdata extends dataset {

	/**
	 * @var bool Whether each value is coloured from the chart colours by its label, instead of in the colour of the dataset
	 */
	const COLOURVALUES = true;

	/** @var float The share of the total under which tiles are grouped into one at the end, as they are too small to read */
	public protected(set) float $other = 0.02;

	/** @var int The gap in pixels between the tiles */
	public protected(set) int $spacing = 0;

	/** @var array<string, mixed> The options of the highlight drawn over each tile when it is hovered, parsed by each tile */
	public protected(set) array $points = ['background' => '#FFFFFF33'];

	/**
	 * Separates the tiles with a white border, unless the dataset sets its colour
	 *
	 * @param graph $graph The parent graph object
	 * @param data $data The data object containing the dataset values
	 * @param colour $palette The colour picked from the chart colours, used when the dataset does not set its own
	 * @param int $index The index of this dataset within the chart
	 * @param int $total The number of datasets in the chart
	 * @param ?int $spacing The gap in pixels between the tiles
	 * @param mixed ...$options The options of the dataset
	 * @throws exception When an option has an invalid value
	 */
	public function __construct(graph $graph, data $data, colour $palette, int $index = 0, int $total = 1, ?int $spacing = null, mixed ...$options) {
		$white = !isset($options['color']);
		parent::__construct($graph, $data, $palette, $index, $total, ...$options);
		if ($spacing !== null) {
			$this->spacing = exception::range('spacing', $spacing, 0);
		}
		if ($white) {
			$this->border = new colour('#FFF');
		}
	}

	/**
	 * Lays out a tile for each row with a value, largest first from the top left, the area of each is its share of the total
	 *
	 * @param axis $labels The labels axis object, which labels each tile
	 * @param bool $compare Not used, treemaps cannot show comparison data
	 * @return array<int, tile>|false The tiles largest first, keyed by the index of their row, or false when there are none
	 */
	public function getPoints(axis $labels, bool $compare = false) : array|false {
		if (!$this->cached && \is_array($data = $this->get())) {

			// the area of each row with a value above 0
			$areas = [];
			foreach ($data AS $i => $value) {
				if (($value ?? 0) > 0) {
					$areas[$i] = $value;
				}
			}

			// lay out the tiles largest first against the size of the chart
			\arsort($areas);
			$attr = $this->graph->attr;
			$width = \is_int($attr['width']) ? $attr['width'] : 760;
			$height = $attr['height'] ?? 400;
			$total = \array_sum($areas);
			$scale = $total > 0 ? $width * $height / $total : 0;
			$areas = \array_map(fn (int|float $value) : float => $value * $scale, $areas);

			// convert each tile to percentages, inset by half the spacing on each side
			$x = $this->spacing / 2 / $width * 100;
			$y = $this->spacing / 2 / $height * 100;
			$this->cached = $this->squarify($areas, $width, $height, fn (int $i, float $left, float $top, float $w, float $h) : tile => new tile(
				$this,
				$left / $width * 100 + $x,
				$top / $height * 100 + $y,
				\max(0, $w / $width * 100 - $x * 2),
				\max(0, $h / $height * 100 - $y * 2),
				...$this->points,
				labels: $labels,
				index: $i
			));
		}
		return $this->cached ?: false;
	}

	/**
	 * Lays out areas in rows along the shorter side of the space left, adding to each row while it makes its tiles squarer
	 *
	 * @param array<int, float> $areas The area of each tile, keyed by the index of its row
	 * @param float $width The width of the space
	 * @param float $height The height of the space
	 * @param \Closure(int, float, float, float, float): tile $tile Creates the tile of a row from the index of the row, and the left, top, width and height of the tile
	 * @return array<int, tile> The tiles, keyed by the index of their row
	 * @see https://www.win.tue.nl/~vanwijk/stm.pdf
	 */
	protected function squarify(array $areas, float $width, float $height, \Closure $tile) : array {
		$tiles = [];
		$keys = \array_keys($areas);
		$count = \count($keys);
		$x = 0;
		$y = 0;
		$i = 0;
		while ($i < $count) {

			// add tiles to the row until the next one would make the row less square
			$short = \min($width, $height);
			$row = [$areas[$keys[$i]]];
			$best = $this->worst($row, $short);
			$next = $i + 1;
			while ($next < $count && ($ratio = $this->worst([...$row, $areas[$keys[$next]]], $short)) <= $best) {
				$row[] = $areas[$keys[$next]];
				$best = $ratio;
				$next++;
			}

			// lay the row along the shorter side, then take it off the space left
			$thickness = \array_sum($row) / $short;
			$pos = 0;
			foreach (\array_slice($keys, $i, $next - $i) AS $key) {
				$length = $areas[$key] / $thickness;
				$tiles[$key] = $width < $height ? $tile($key, $x + $pos, $y, $length, $thickness) : $tile($key, $x, $y + $pos, $thickness, $length);
				$pos += $length;
			}
			if ($width < $height) {
				$y += $thickness;
				$height -= $thickness;
			} else {
				$x += $thickness;
				$width -= $thickness;
			}
			$i = $next;
		}
		return $tiles;
	}

	/**
	 * Calculates how far the least square tile in a row is from being square
	 *
	 * @param non-empty-array<float> $row The areas of the tiles in the row
	 * @param float $side The length of the side the row is laid along
	 * @return float The largest ratio of a tile's long side to its short side
	 */
	protected function worst(array $row, float $side) : float {
		$sum = \array_sum($row);
		return \max($side * $side * \max($row) / ($sum * $sum), $sum * $sum / ($side * $side * \min($row)));
	}

	/**
	 * Draws the tiles largest first, each in the colour of its value
	 *
	 * @param axis $labels The labels axis object
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @param bool $compare Not used, treemaps cannot show comparison data
	 * @return ?string The rendered SVG string or null if there are no tiles
	 */
	public function drawGraph(axis $labels, array &$defs = [], bool $compare = false) : ?string {
		$svg = null;
		if (($tiles = $this->getPoints($labels)) !== false) {
			// draw the tiles largest first, animating each in turn
			$svg = '';
			$count = \count($tiles);
			foreach (\array_values($tiles) AS $i => $tile) {
				$svg .= $tile->drawShape($defs, $i, $count);
			}
		}
		return $svg;
	}
}

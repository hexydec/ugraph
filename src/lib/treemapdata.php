<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class treemapdata extends dataset {

	/** @var ?array<int, array{x: float, y: float, w: float, h: float}> The position of each tile as percentages, keyed by the index of its row */
	protected ?array $tiles = null;

	/**
	 * Tiles are separated by a border
	 *
	 * @return int The width in pixels
	 */
	protected function getDefaultWidth() : int {
		return 2;
	}

	/**
	 * Tiles are separated by a white border, unless the dataset sets its colour
	 *
	 * @return colour The border colour
	 */
	protected function getBorderColour() : colour {
		return $this->config->color ?? new colour('#FFF');
	}

	/**
	 * Each tile is filled with the next colour from the chart palette
	 *
	 * @param int $i The index of the tile
	 * @return colour The fill colour
	 */
	public function getBackgroundAt(int $i) : colour {
		$colours = $this->graph->config->colors;
		return new colour($colours[$i % \count($colours)]);
	}

	/**
	 * Lays out the tiles, the area of each is its share of the total, largest first from the top left
	 *
	 * @return array<int, array{x: float, y: float, w: float, h: float}> The position of each tile as percentages, keyed by the index of its row
	 */
	public function getTiles() : array {
		if ($this->tiles === null) {

			// tiles are laid out against the size of the chart, so they are square at that size
			$attr = $this->graph->config->attr;
			$width = \is_int($attr->width) ? $attr->width : 760;
			$height = $attr->height ?? 400;

			// the area of each row with a value, largest first
			$areas = \array_filter($this->get(), fn (int|float|null $value) : bool => $value !== null && $value > 0);
			\arsort($areas);
			$total = \array_sum($areas);
			$scale = $total > 0 ? $width * $height / $total : 0;
			$areas = \array_map(fn (int|float $value) : float => $value * $scale, $areas);

			// convert to percentages, inset by half the spacing on each side so tiles are separated by the spacing
			$x = $this->config->spacing / 2 / $width * 100;
			$y = $this->config->spacing / 2 / $height * 100;
			$this->tiles = \array_map(fn (array $tile) : array => [
				'x' => $tile['x'] / $width * 100 + $x,
				'y' => $tile['y'] / $height * 100 + $y,
				'w' => \max(0, $tile['w'] / $width * 100 - $x * 2),
				'h' => \max(0, $tile['h'] / $height * 100 - $y * 2)
			], $this->squarify($areas, $width, $height));
		}
		return $this->tiles;
	}

	/**
	 * Lays out areas in rows along the shorter side of the space left, adding to each row while it makes its tiles squarer
	 *
	 * @param array<int, float> $areas The area of each tile, keyed by the index of its row
	 * @param float $width The width of the space
	 * @param float $height The height of the space
	 * @return array<int, array{x: float, y: float, w: float, h: float}> The position of each tile, keyed by the index of its row
	 * @see https://www.win.tue.nl/~vanwijk/stm.pdf
	 */
	protected function squarify(array $areas, float $width, float $height) : array {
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
				$tiles[$key] = $width < $height ? ['x' => $x + $pos, 'y' => $y, 'w' => $length, 'h' => $thickness] : ['x' => $x, 'y' => $y + $pos, 'w' => $thickness, 'h' => $length];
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
	 * Retrieves the hover highlight of each tile, with the tooltip anchored in the middle of the tile
	 *
	 * @param axis $labels The labels axis object, which is not used as tiles are positioned by their share of the total
	 * @param bool $compare Not used, treemaps cannot show comparison data
	 * @return array<slice|array{}>|false The highlight of each row, an empty array for rows without a tile, or false when there are no tiles
	 */
	public function getPoints(axis $labels, bool $compare = false) : array|false {
		$tiles = $this->getTiles();
		$points = [];
		if ($tiles) {
			$prec = $this->graph->config->precision;
			for ($i = 0; $i < $this->data->length; $i++) {
				$tile = $tiles[$i] ?? null;
				$points[] = $tile === null ? [] : new slice($tile['x'] + $tile['w'] / 2, $tile['y'] + $tile['h'] / 2, self::getPath($tile, $prec), '0 0 100 100', true);
			}
		}
		return $points ?: false;
	}

	/**
	 * Draws the tiles as SVG rectangles, each coloured from the chart palette
	 *
	 * @param axis $labels The labels axis object
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @param bool $compare Not used, treemaps cannot show comparison data
	 * @return ?string The rendered SVG string or null if there are no tiles
	 */
	public function drawGraph(axis $labels, array &$defs = [], bool $compare = false) : ?string {
		$svg = null;
		if (($tiles = $this->getTiles()) !== []) {
			$prec = $this->graph->config->precision;
			$svg = '';
			foreach ($tiles AS $i => $tile) {
				$colour = $this->getBackgroundAt($i);
				$svg .= graph::tag('path', [
					'class' => 'l',
					'd' => self::getPath($tile, $prec),
					'stroke' => $this->width ? $this->border->getFill($defs) : null,
					'stroke-opacity' => $this->width ? $this->border->getOpacity() : null,
					'stroke-width' => $this->width ?: null,
					'fill' => $colour->getFill($defs),
					'fill-opacity' => $colour->getOpacity(),
					'vector-effect' => $this->width ? 'non-scaling-stroke' : null
				]);
			}
		}
		return $svg;
	}

	/**
	 * Converts the position of a tile to an SVG path
	 *
	 * @param array{x: float, y: float, w: float, h: float} $tile The position of the tile as percentages
	 * @param int $prec The number of decimal places to round to
	 * @return string The path data
	 */
	protected static function getPath(array $tile, int $prec) : string {
		return 'M'.\round($tile['x'], $prec).','.\round($tile['y'], $prec).'h'.\round($tile['w'], $prec).'v'.\round($tile['h'], $prec).'h'.\round(-$tile['w'], $prec).'Z';
	}
}

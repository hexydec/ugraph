<?php
declare(strict_types = 1);
use PHPUnit\Framework\TestCase;

final class treemapTest extends TestCase {

	use svgAssertions;

	protected static array $config = [
		'type' => 'treemap',
		'attr' => ['height' => 400, 'width' => 800],
		'labels' => ['field' => 'name'],
		'datasets' => [['field' => 'value', 'width' => 0, 'animation' => false]]
	];

	protected static array $data = [
		['name' => 'Small', 'value' => 100],
		['name' => 'Large', 'value' => 400],
		['name' => 'Medium', 'value' => 300],
		['name' => 'Smallest', 'value' => 200]
	];

	/**
	 * Retrieves the position of each tile from its path, in the order they are drawn
	 *
	 * @param string $svg The rendered SVG
	 * @return array<array{x: float, y: float, w: float, h: float}> The position of each tile
	 */
	protected function getTiles(string $svg) : array {
		$tiles = [];
		foreach ($this->getAttributes($svg, '//s:svg[@viewBox="0 0 100 100" and not(ancestor::s:svg[@class="p"])]/s:path[@class="l"]', 'd') AS $path) {
			\preg_match('/^M([\d.]+),([\d.]+)h([\d.]+)v([\d.]+)/', $path, $match);
			$tiles[] = ['x' => \floatval($match[1]), 'y' => \floatval($match[2]), 'w' => \floatval($match[3]), 'h' => \floatval($match[4])];
		}
		return $tiles;
	}

	public function testTileAreasAreProportionalToTheirValues() : void {
		$tiles = $this->getTiles($this->render(self::$config, self::$data));
		$this->assertCount(4, $tiles);

		// the tiles fill the chart, so each one's share of the area is its share of the total
		$areas = \array_map(fn (array $tile) : float => $tile['w'] * $tile['h'], $tiles);
		$this->assertEqualsWithDelta(10000, \array_sum($areas), 1);
		$this->assertEqualsWithDelta([4000, 3000, 2000, 1000], $areas, 5);
	}

	public function testTilesAreLaidOutLargestFirstWithinTheChart() : void {
		$tiles = $this->getTiles($this->render(self::$config, self::$data));

		// the largest tile is in the top left, and every tile is inside the chart
		$this->assertSame([0.0, 0.0], [$tiles[0]['x'], $tiles[0]['y']]);
		foreach ($tiles AS $tile) {
			$this->assertLessThanOrEqual(100.01, $tile['x'] + $tile['w']);
			$this->assertLessThanOrEqual(100.01, $tile['y'] + $tile['h']);
		}
	}

	public function testSpacingSeparatesTheTiles() : void {
		$config = self::$config;
		$config['datasets'][0]['spacing'] = 8;
		$tiles = $this->getTiles($this->render($config, self::$data));

		// half the spacing is left at each edge, 4px of 800 wide and 400 high
		$this->assertEqualsWithDelta([0.5, 1], [$tiles[0]['x'], $tiles[0]['y']], 0.01);
	}

	public function testRowsWithoutAPositiveValueHaveNoTile() : void {
		$svg = $this->render(self::$config, [
			['name' => 'A', 'value' => 10],
			['name' => 'B', 'value' => 0],
			['name' => 'C', 'value' => null],
			['name' => 'D', 'value' => 30]
		]);
		$this->assertCount(2, $this->getTiles($svg));
		$this->assertCount(2, $this->getAttributes($svg, '//s:svg[@class="p"]/s:g', 'role'));
	}

	public function testChartWithoutValuesIsNotDrawn() : void {
		$this->assertNull((new \hexydec\ugraph\ugraph(self::$config))->draw([['name' => 'A', 'value' => 0]]));
	}

	public function testTilesAreLabelledWithTheirNameAndValueClippedToTheTile() : void {
		$config = self::$config;
		$config['datasets'][0]['decorator'] = fn (mixed $value) : string => '£'.$value;
		$svg = $this->render($config, [['name' => 'Tom & Jerry', 'value' => 10]]);
		$this->assertSame(['hidden'], $this->getAttributes($svg, '//s:svg[contains(@class, "tl")]', 'overflow'));
		$this->assertSame(['100%'], $this->getAttributes($svg, '//s:svg[contains(@class, "tl")]', 'width'));
		$this->assertStringContainsString('>Tom &amp; Jerry</text>', $svg);
		$this->assertStringContainsString('>£10</text>', $svg);
	}

	public function testLabelsAreHiddenAtTheSmallestBreakpoint() : void {
		$svg = $this->render(self::$config, [
			['name' => 'Big', 'value' => 990],
			['name' => 'Tiny', 'value' => 10]
		]);
		$this->assertSame(['tl r1', 'tl r1'], $this->getAttributes($svg, '//s:svg[contains(@class, "tl")]', 'class'));
		$this->assertMatchesRegularExpression('/@container u \(max-width:600px\)\{#\w+ \.r1\{display:none;\}\}/', $svg);
	}

	public function testTilesAreColouredFromThePaletteWithATooltipEach() : void {
		$config = self::$config;
		$config['colors'] = ['#ff0000', '#00ff00'];
		$config['datasets'][0]['title'] = 'Sales';
		$svg = $this->render($config, self::$data);

		// colours follow the rows, as pie slices do, and each tooltip names its tile
		$this->assertSame(['#00ff00', '#ff0000', '#00ff00', '#ff0000'], $this->getAttributes($svg, '//s:svg[@viewBox="0 0 100 100" and not(ancestor::s:svg[@class="p"])]/s:path[@class="l"]', 'fill'));
		$this->assertCount(4, $this->getAttributes($svg, '//s:svg[@class="u"]', 'class'));
		$this->assertStringContainsString('>Sales: 400</text>', $svg);
	}

	public function testTilesGrowFromTheirTopLeftInTurn() : void {
		$config = self::$config;
		$config['datasets'][0]['animation'] = 0.5;
		$svg = $this->render($config, self::$data);

		// each tile starts as a point at its top left corner, drawn with the same commands as the tile it grows into
		$query = '//s:path[@class="l"]/s:animate';
		foreach ($this->getAttributes($svg, $query, 'values') AS $values) {
			[$from, $to] = \explode(';', $values);
			$this->assertSame(\strstr($to, 'h', true).'h0v0h0Z', $from);
		}

		// the tiles start in turn, overlapping the one before
		$this->assertSame(['', '0.125s', '0.25s', '0.375s'], $this->getAttributes($svg, $query, 'begin'));
	}
}

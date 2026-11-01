<?php
declare(strict_types = 1);
use hexydec\ugraph\ugraph;
use hexydec\ugraph\config\exception;
use PHPUnit\Framework\TestCase;

final class sankeyTest extends TestCase {

	use svgAssertions;

	protected static array $config = [
		'type' => 'sankey',
		'attr' => ['height' => 400, 'width' => 800],
		'labels' => [['field' => 'country'], ['field' => 'device'], ['field' => 'browser']],
		'datasets' => [['title' => 'Sessions', 'field' => 'sessions', 'spacing' => 0, 'animation' => false]]
	];

	protected static array $data = [
		['country' => 'UK', 'device' => 'Mobile', 'browser' => 'Chrome', 'sessions' => 30],
		['country' => 'UK', 'device' => 'Mobile', 'browser' => 'Chrome', 'sessions' => 10],
		['country' => 'UK', 'device' => 'Desktop', 'browser' => 'Firefox', 'sessions' => 20],
		['country' => 'France', 'device' => 'Mobile', 'browser' => 'Safari', 'sessions' => 40]
	];

	/**
	 * Retrieves the position and height of each node, in the order they are drawn
	 *
	 * @param string $svg The rendered SVG
	 * @return array<array{x: float, y: float, h: float, fill: string}> The nodes
	 */
	protected function getNodes(string $svg) : array {
		$query = '//s:rect[not(ancestor::s:svg[@class="p"])]';
		return \array_map(fn (string $x, string $y, string $h, string $fill) : array => [
			'x' => \floatval($x),
			'y' => \floatval($y),
			'h' => \floatval($h),
			'fill' => $fill
		], $this->getAttributes($svg, $query, 'x'), $this->getAttributes($svg, $query, 'y'), $this->getAttributes($svg, $query, 'height'), $this->getAttributes($svg, $query, 'fill'));
	}

	public function testEachColumnHasANodeForEachValueSizedToItsShare() : void {
		$nodes = $this->getNodes($this->render(self::$config, self::$data));

		// UK, France | Mobile, Desktop | Chrome, Safari, Firefox, each column largest first
		$this->assertSame([0.0, 0.0, 50.0, 50.0, 100.0, 100.0, 100.0], \array_column($nodes, 'x'));
		$this->assertEqualsWithDelta([60, 40, 80, 20, 40, 40, 20], \array_column($nodes, 'h'), 0.01);
		$this->assertEqualsWithDelta([0, 60, 0, 80, 0, 40, 80], \array_column($nodes, 'y'), 0.01);
	}

	public function testRowsThroughTheSamePairOfNodesAreSummedIntoOneFlow() : void {
		$svg = $this->render(self::$config, self::$data);

		// UK→Mobile, UK→Desktop, France→Mobile, then Mobile→Chrome, Mobile→Safari, Desktop→Firefox
		$this->assertCount(6, $this->getAttributes($svg, '//s:path[@class="k"]', 'd'));
		$this->assertStringContainsString('>Sessions: 40 (40%)</text>', $svg);
	}

	public function testNodesKeepTheirColourAcrossColumns() : void {
		$config = self::$config;
		$config['labels'] = [['field' => 'from'], ['field' => 'to']];
		$nodes = $this->getNodes($this->render($config, [
			['from' => 'Email', 'to' => 'Web', 'sessions' => 20],
			['from' => 'Web', 'to' => 'Email', 'sessions' => 10]
		]));
		$this->assertSame($nodes[0]['fill'], $nodes[3]['fill']);
		$this->assertSame($nodes[1]['fill'], $nodes[2]['fill']);
		$this->assertNotSame($nodes[0]['fill'], $nodes[1]['fill']);
	}

	public function testSpacingSeparatesTheNodes() : void {
		$config = self::$config;
		$config['datasets'][0]['spacing'] = 40;
		$nodes = $this->getNodes($this->render($config, self::$data));

		// 40px of 400 high is 10%, the last column has three nodes so leaves 80% for them, and every column is drawn to that scale
		$this->assertEqualsWithDelta([48, 32], [$nodes[0]['h'], $nodes[1]['h']], 0.01);
		$this->assertEqualsWithDelta(58, $nodes[1]['y'], 0.01);
	}

	public function testRowsStopAtAColumnWithoutAName() : void {
		$svg = $this->render(self::$config, [
			['country' => 'UK', 'device' => 'Mobile', 'browser' => 'Chrome', 'sessions' => 60],
			['country' => 'UK', 'device' => 'Mobile', 'browser' => null, 'sessions' => 30],
			['country' => 'France', 'device' => null, 'browser' => null, 'sessions' => 10]
		]);
		$nodes = $this->getNodes($svg);

		// the first column has all 100, the second the 90 that went on, and the last the 60 that went on again
		$this->assertSame([0.0, 0.0, 50.0, 100.0], \array_column($nodes, 'x'));
		$this->assertEqualsWithDelta([90, 10, 90, 60], \array_column($nodes, 'h'), 0.01);
		$this->assertCount(2, $this->getAttributes($svg, '//s:path[@class="k"]', 'd'));
	}

	public function testTitlesAreDrawnAboveTheirColumnsWhenSet() : void {
		$svg = $this->render(self::$config, self::$data);
		$this->assertSame([], $this->getAttributes($svg, '//s:svg[@class="st"]', 'x'));

		$config = self::$config;
		$config['labels'][0]['title'] = 'Country';
		$config['labels'][2]['title'] = 'Browser';
		$svg = $this->render($config, self::$data);
		$this->assertSame(['0%', '100%'], $this->getAttributes($svg, '//s:svg[@class="st"]', 'x'));
		$this->assertSame(['start', 'end'], $this->getAttributes($svg, '//s:svg[@class="st"]/s:text', 'text-anchor'));
	}

	public function testSmallNodesAtTheBottomLeaveRoomForTheirNames() : void {
		$config = self::$config;
		$config['labels'] = [['field' => 'from'], ['field' => 'to']];
		$bottom = fn (string $svg) : float => \floatval(\preg_replace('/.*padding:[\d.]+px [\d.]+px ([\d.]+)px.*/s', '$1', $svg));

		// the last node is 1% of 400px high, so its name centred on it hangs half the font size below the chart
		$this->assertEqualsWithDelta(0, $bottom($this->render($config, [
			['from' => 'A', 'to' => 'B', 'sessions' => 50],
			['from' => 'C', 'to' => 'D', 'sessions' => 50]
		])), 0.01);
		$this->assertGreaterThan(5, $bottom($this->render($config, [
			['from' => 'A', 'to' => 'B', 'sessions' => 99],
			['from' => 'C', 'to' => 'D', 'sessions' => 1]
		])));
	}

	public function testNodeNamesAreDecoratedAndEncoded() : void {
		$config = self::$config;
		$config['labels'][0]['labels']['decorator'] = fn (string $name) : string => $name.' & co';
		$svg = $this->render($config, self::$data);
		$this->assertStringContainsString('>UK &amp; co</text>', $svg);
	}

	public function testEachFlowAndNodeHasATooltip() : void {
		$svg = $this->render(self::$config, self::$data);
		$this->assertCount(13, $this->getAttributes($svg, '//s:svg[@class="p"]/s:g', 'role'));
		$this->assertStringContainsString('>UK → Mobile</text>', $svg);
	}

	public function testTooltipsShowTheValueAndShareInTheColoursOfTheFlow() : void {
		$svg = $this->render(self::$config, self::$data);

		// the flow from UK to Mobile carries 40 of the 100 sessions, and its swatch is its gradient
		$this->assertStringContainsString('>Sessions: 40 (40%)</text>', $svg);
		$this->assertStringContainsString('>UK → Mobile</text>', $svg);
		$this->assertStringStartsWith('url(#', $this->getAttributes($svg, '//s:svg[@class="u"]/s:rect[@x]', 'fill')[0]);
	}

	public function testRowsMissingAValueOrANameAreSkipped() : void {
		$svg = $this->render(self::$config, [
			['country' => 'UK', 'device' => 'Mobile', 'browser' => 'Chrome', 'sessions' => 10],
			['country' => 'UK', 'device' => null, 'browser' => 'Chrome', 'sessions' => 10],
			['country' => 'UK', 'device' => 'Mobile', 'browser' => 'Chrome', 'sessions' => 0],
			['country' => 'UK', 'device' => 'Mobile', 'browser' => 'Chrome', 'sessions' => null]
		]);
		$this->assertCount(3, $this->getNodes($svg));
	}

	public function testChartWithoutValuesIsNotDrawn() : void {
		$this->assertNull((new ugraph(self::$config))->draw([['country' => 'UK', 'device' => 'Mobile', 'browser' => 'Chrome', 'sessions' => -5]]));
	}

	public function testFewerThanTwoColumnsThrows() : void {
		$config = self::$config;
		$config['labels'] = [['field' => 'country']];
		$this->expectException(exception::class);
		$this->expectExceptionMessage('labels: must be a list of at least two labels axes, one for each column');
		new ugraph($config);
	}

	public function testColumnsMustBeAListOfLabelsAxes() : void {
		$this->expectException(exception::class);
		$this->expectExceptionMessage('labels: must be a list of at least two labels axes, one for each column');
		new ugraph(['type' => 'sankey', 'labels' => ['field' => 'country']]);
	}

	public function testFlowsAreUncoveredFromLeftToRightInTurn() : void {
		$config = self::$config;
		$config['datasets'][0]['animation'] = 0.5;
		$svg = $this->render($config, self::$data);

		// each flow is clipped by a rectangle that widens from its node across to the next column, starting in turn
		$clips = $this->getAttributes($svg, '//s:path[@class="k"]', 'clip-path');
		$this->assertCount(6, \array_unique($clips));
		$begins = [];
		foreach ($clips AS $clip) {
			$animate = '//s:clipPath[@id="'.\substr($clip, 5, -1).'"]/s:rect/s:animate[@attributeName="width"]';
			$this->assertSame(['0;50'], $this->getAttributes($svg, $animate, 'values'));
			$begins[] = $this->getAttributes($svg, $animate, 'begin')[0];
		}
		$this->assertSame(['', '0.083s', '0.167s', '0.25s', '0.333s', '0.417s'], $begins);

		// there is no clipping without animation
		$this->assertSame([], $this->getAttributes($this->render(self::$config, self::$data), '//s:clipPath', 'id'));
	}
}

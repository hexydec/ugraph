<?php
declare(strict_types = 1);
use PHPUnit\Framework\TestCase;

final class barTest extends TestCase {

	use svgAssertions;

	/**
	 * Retrieves the geometry of the hover rects for each bar
	 *
	 * @param string $svg The rendered SVG
	 * @return array<array{x: float, y: float, width: float, height: float}> The geometry of each bar
	 */
	protected function getBars(string $svg) : array {
		$bars = [];
		$keys = ['x', 'y', 'width', 'height'];
		$values = \array_map(fn (string $key) : array => $this->getAttributes($svg, '//s:svg[@class="p"]/s:g/s:rect', $key), $keys);
		foreach ($values[0] AS $i => $item) {
			$bars[] = \array_combine($keys, \array_map(fn (array $column) : float => \floatval($column[$i]), $values));
		}
		return $bars;
	}

	public function testNumericStringsDrawAsNumbers() : void {
		$config = [
			'type' => 'bar',
			'attr' => ['id' => 'chart'],
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value', 'comparefield' => 'previous', 'animation' => false]]
		];
		$numbers = [['label' => 'A', 'value' => 10, 'previous' => -5], ['label' => 'B', 'value' => 30.5, 'previous' => 20]];
		$strings = [['label' => 'A', 'value' => '10', 'previous' => '-5'], ['label' => 'B', 'value' => '30.5', 'previous' => '20']];
		$this->assertSame($this->render($config, $numbers), $this->render($config, $strings));
	}

	public function testLabelComparisonValuesAreRejected() : void {
		$this->expectException(\hexydec\ugraph\config\exception::class);
		$this->expectExceptionMessage('data: field "previous" row 0 must be a number, got "none"');
		$this->render([
			'type' => 'bar',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value', 'comparefield' => 'previous']]
		], [['label' => 'A', 'value' => 10, 'previous' => 'none']]);
	}

	public function testStrokeWidthRenders() : void {
		$svg = $this->render([
			'type' => 'bar',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value', 'width' => 2, 'color' => '#ff0000']]
		], [
			['label' => 'A', 'value' => 10],
			['label' => 'B', 'value' => 20],
		]);
		$this->assertSame(['#ff0000'], $this->getAttributes($svg, '//s:path[@class="l"]', 'fill'));
		$this->assertSame(['#990000'], $this->getAttributes($svg, '//s:path[@class="l"]', 'stroke'));
		$this->assertSame(['2'], $this->getAttributes($svg, '//s:path[@class="l"]', 'stroke-width'));
	}

	public function testBarsHaveADarkerBorderByDefault() : void {
		$svg = $this->render([
			'type' => 'bar',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value', 'color' => '#336699']]
		], [
			['label' => 'A', 'value' => 10],
			['label' => 'B', 'value' => 20],
		]);

		// the bars and their hover highlights have a border a shade darker than the fill, as wide as a line
		$this->assertSame(['#336699'], $this->getAttributes($svg, '//s:path[@class="l"]', 'fill'));
		$this->assertSame(['#1f3e5c'], $this->getAttributes($svg, '//s:path[@class="l"]', 'stroke'));
		$this->assertSame(['2'], $this->getAttributes($svg, '//s:path[@class="l"]', 'stroke-width'));
		$this->assertSame(['#1f3e5c', '#1f3e5c'], $this->getAttributes($svg, '//s:svg[@class="p"]/s:g/s:rect', 'stroke'));
	}

	public function testBarsWithTheirOwnFillHaveABorderInTheDatasetColour() : void {
		$svg = $this->render([
			'type' => 'bar',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value', 'color' => '#336699', 'background' => '#ccddee']]
		], [
			['label' => 'A', 'value' => 10],
		]);
		$this->assertSame(['#336699'], $this->getAttributes($svg, '//s:path[@class="l"]', 'stroke'));
		$this->assertSame(['2'], $this->getAttributes($svg, '//s:path[@class="l"]', 'stroke-width'));
	}

	public function testNegativeBarsGrowFromZero() : void {
		$svg = $this->render([
			'type' => 'bar',
			'labels' => ['field' => 'label'],
			'axes' => [['min' => -10, 'max' => 10, 'steps' => 5]],
			'datasets' => [['field' => 'value']]
		], [
			['label' => 'A', 'value' => -5],
			['label' => 'B', 'value' => 5],
		]);
		$bars = $this->getBars($svg);

		// the negative bar hangs below the middle and the positive bar sits above it
		$this->assertEqualsWithDelta(['y' => 50, 'height' => 25], ['y' => $bars[0]['y'], 'height' => $bars[0]['height']], 0.01);
		$this->assertEqualsWithDelta(['y' => 25, 'height' => 25], ['y' => $bars[1]['y'], 'height' => $bars[1]['height']], 0.01);
	}

	public function testRangeBarsSpanBetweenValues() : void {
		$svg = $this->render([
			'type' => 'bar',
			'labels' => ['field' => 'label'],
			'axes' => [['min' => 0, 'max' => 100, 'steps' => 10]],
			'datasets' => [['field' => 'low', 'rangefield' => 'high']]
		], [
			['label' => 'A', 'low' => 20, 'high' => 60],
			['label' => 'B', 'low' => 40, 'high' => 80],
		]);
		$bars = $this->getBars($svg);
		$this->assertEqualsWithDelta(['y' => 40, 'height' => 40], ['y' => $bars[0]['y'], 'height' => $bars[0]['height']], 0.01);
		$this->assertEqualsWithDelta(['y' => 20, 'height' => 40], ['y' => $bars[1]['y'], 'height' => $bars[1]['height']], 0.01);
	}

	public function testBarsMixedWithLineUseFullWidth() : void {
		$svg = $this->render([
			'type' => 'line',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value'], ['field' => 'value', 'type' => 'bar', 'gap' => 0]]
		], [
			['label' => 'A', 'value' => 10],
			['label' => 'B', 'value' => 20],
		]);
		$bars = $this->getBars($svg);
		$this->assertCount(2, $bars);
		$this->assertEqualsWithDelta([0, 50], \array_column($bars, 'x'), 0.01);
		$this->assertEqualsWithDelta([50, 50], \array_column($bars, 'width'), 0.01);
	}

	public function testBarsAreSeparatedByAGap() : void {
		$svg = $this->render([
			'type' => 'bar',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'a'], ['field' => 'b']]
		], [
			['label' => 'A', 'a' => 10, 'b' => 20],
			['label' => 'B', 'a' => 20, 'b' => 10],
		]);

		// each label is half the width, the default gap leaves a fifth of it empty either side of the two bars, which touch
		$bars = $this->getBars($svg);
		$this->assertEqualsWithDelta([5, 25, 55, 75], \array_column($bars, 'x'), 0.01);
		$this->assertEqualsWithDelta([20, 20, 20, 20], \array_column($bars, 'width'), 0.01);
	}

	public function testLinePointsAlignWithBarCentres() : void {
		$svg = $this->render([
			'type' => 'line',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value'], ['field' => 'value', 'type' => 'bar']]
		], [
			['label' => 'A', 'value' => 10],
			['label' => 'B', 'value' => 20],
		]);
		$this->assertSame(['25%', '75%'], $this->getAttributes($svg, '//s:svg[@class="p"]/s:g/s:svg[@class="c"]', 'x'));
		$this->assertSame(['25%', '75%'], $this->getAttributes($svg, '//s:g[@class="lx"]/s:svg', 'x'));
	}

	public function testBarDatasetsOnDifferentAxesDoNotOverlap() : void {
		$svg = $this->render([
			'type' => 'bar',
			'labels' => ['field' => 'label'],
			'axes' => [[], ['position' => 'right']],
			'datasets' => [['field' => 'a', 'gap' => 0], ['field' => 'b', 'axis' => 1, 'gap' => 0]]
		], [
			['label' => 'A', 'a' => 10, 'b' => 1000],
			['label' => 'B', 'a' => 20, 'b' => 2000],
		]);
		$bars = $this->getBars($svg);
		$x = \array_column($bars, 'x');
		\sort($x);
		$this->assertEqualsWithDelta([0, 25, 50, 75], $x, 0.01);
		$this->assertEqualsWithDelta([25, 25, 25, 25], \array_column($bars, 'width'), 0.01);
	}

	public function testBackgroundOpacityIsAppliedOnce() : void {
		$svg = $this->render([
			'type' => 'bar',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value', 'background' => ['color' => '#ff0000', 'opacity' => 0.5]]]
		], [
			['label' => 'A', 'value' => 10],
			['label' => 'B', 'value' => 20],
		]);
		$this->assertSame(['#ff00007f'], $this->getAttributes($svg, '//s:path[@class="l"]', 'fill'));
		$this->assertSame([''], $this->getAttributes($svg, '//s:path[@class="l"]', 'fill-opacity'));
	}

	public function testBarsGrowFromTheirBase() : void {
		$svg = $this->render([
			'type' => 'bar',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		], [
			['label' => 'A', 'value' => 10],
			['label' => 'B', 'value' => -10],
		]);

		// the bars start flat on the zero line, drawn with the same commands as the bars they grow into
		[$from, $to] = \explode(';', $this->getAttributes($svg, '//s:path[@class="l"]/s:animate', 'values')[0]);
		$this->assertSame(\preg_replace('/[^a-z]/i', '', $to), \preg_replace('/[^a-z]/i', '', $from));
		\preg_match_all('/,([0-9.]+)/', $from, $match);
		$this->assertCount(1, \array_unique($match[1]));
	}
}

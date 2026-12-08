<?php
declare(strict_types = 1);
use hexydec\ugraph\ugraph;
use PHPUnit\Framework\TestCase;

final class pieTest extends TestCase {

	use svgAssertions;

	public function testSingleSliceDrawsFullCircle() : void {
		$svg = $this->render([
			'type' => 'pie',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		], [
			['label' => 'A', 'value' => 10],
			['label' => 'B', 'value' => 0],
		]);

		// the slice is drawn as two half circles, through the bottom of the circle
		$paths = $this->getAttributes($svg, '//s:path[@class="l"][@fill]', 'd');
		$this->assertStringContainsString('A50,50 0,0,1 50,100A50,50 0,0,1', $paths[0]);
	}

	public function testNumericStringsDrawAsNumbers() : void {
		$config = [
			'type' => 'pie',
			'attr' => ['id' => 'chart'],
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value', 'animation' => false]]
		];
		$numbers = [['label' => 'A', 'value' => 10], ['label' => 'B', 'value' => 30.5]];
		$strings = [['label' => 'A', 'value' => '10'], ['label' => 'B', 'value' => '30.5']];
		$this->assertSame($this->render($config, $numbers), $this->render($config, $strings));
	}

	public function testLabelValuesAreRejected() : void {
		$this->expectException(\hexydec\ugraph\config\exception::class);
		$this->expectExceptionMessage('data: field "value" row 0 must be a number, got "lots"');
		(new ugraph(['type' => 'pie', 'labels' => ['field' => 'label'], 'datasets' => [['field' => 'value']]]))->draw([['label' => 'A', 'value' => 'lots']]);
	}

	public function testMissingAndZeroValuesHaveNoSlice() : void {
		$svg = $this->render([
			'type' => 'pie',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value', 'other' => 0]]
		], [
			['label' => 'A', 'value' => 10],
			['label' => 'B', 'value' => null],
			['label' => 'C', 'value' => 0],
			['label' => 'D', 'value' => 30]
		]);

		// only the rows with a value are drawn, labelled and given a tooltip
		$this->assertCount(2, $this->getAttributes($svg, '//s:path[@class="l"][@fill]', 'd'));
		$this->assertCount(2, $this->getAttributes($svg, '//s:svg[contains(@class, "lx")]', 'class'));
		$this->assertCount(2, $this->getAttributes($svg, '//s:svg[@class="u"]', 'x'));
	}

	public function testTooltipsAreAnchoredInTheMiddleOfTheirSlice() : void {
		$svg = $this->render([
			'type' => 'pie',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		], [
			['label' => 'A', 'value' => 25],
			['label' => 'B', 'value' => 25],
			['label' => 'C', 'value' => 25],
			['label' => 'D', 'value' => 25],
		]);

		// clockwise from the top, the quarters are top right, bottom right, bottom left and top left
		$this->assertSame(['67.68%', '67.68%', '32.32%', '32.32%'], $this->getAttributes($svg, '//s:svg[@class="u"]', 'x'));
		$this->assertSame(['32.32%', '67.68%', '67.68%', '32.32%'], $this->getAttributes($svg, '//s:svg[@class="u"]', 'y'));
	}

	public function testTooltipSwatchesMatchTheirSlice() : void {
		$svg = $this->render([
			'type' => 'pie',
			'labels' => ['field' => 'label'],
			'datasets' => [['title' => 'Value', 'field' => 'value']]
		], [
			['label' => 'A', 'value' => 50],
			['label' => 'B', 'value' => 30],
			['label' => 'C', 'value' => 20],
		]);
		$slices = $this->getAttributes($svg, '//s:path[@class="l"][@fill]', 'fill');
		$this->assertCount(3, \array_unique($slices));
		$this->assertSame($slices, $this->getAttributes($svg, '//s:svg[@class="u"]/s:rect[@x]', 'fill'));
	}

	public function testLabelsAreHiddenAtTheSmallestBreakpoint() : void {
		$svg = $this->render([
			'type' => 'pie',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		], [
			['label' => 'A', 'value' => 50],
			['label' => 'B', 'value' => 50],
		]);

		// the labels are hidden and the padding they needed goes, so the chart fills the space
		$this->assertSame(['lx r1', 'lx r1'], $this->getAttributes($svg, '//s:svg[contains(@class, "lx")]', 'class'));
		$this->assertMatchesRegularExpression('/@container u \(max-width:600px\)\{[^}]*\.r1\{display:none;\}[^}]*\.i\{padding:0px 0 0 0 !important;\}\}/', $svg);
	}

	public function testSlicesWithTheSameNameShareAColour() : void {
		$svg = $this->render([
			'type' => 'pie',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		], [
			['label' => 'A', 'value' => 10],
			['label' => 'B', 'value' => 20],
			['label' => 'A', 'value' => 30],
		]);
		[$first, $second, $third] = $this->getAttributes($svg, '//s:path[@class="l"][@fill]', 'fill');
		$this->assertSame($first, $third);
		$this->assertNotSame($first, $second);
	}

	public function testRendersWithoutDatasets() : void {
		$this->render(['type' => 'pie'], [2, 5, 7, 8, 3]);
	}

	public function testDoughnutSliceHasInnerArc() : void {
		$svg = $this->render([
			'type' => 'pie',
			'radius' => 50,
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		], [
			['label' => 'A', 'value' => 50],
			['label' => 'B', 'value' => 50],
		]);
		$paths = $this->getAttributes($svg, '//s:path[@class="l"][@fill]', 'd');
		$this->assertSame(4, \substr_count($paths[0], 'A'));
		$this->assertStringEndsWith('Z', $paths[0]);
	}

	public function testHiddenLabelsDoNotMoveTheFollowingLabels() : void {
		$data = [
			['label' => 'Tiny', 'value' => 1],
			['label' => 'Half', 'value' => 99],
			['label' => 'Rest', 'value' => 100],
		];
		$svg = $this->render(['type' => 'pie', 'labels' => ['field' => 'label'], 'datasets' => [['field' => 'value']]], $data);

		// the tiny slice's label is hidden, the last label sits in the middle of the left half
		$this->assertSame(['dominant-baseline' => 2], ['dominant-baseline' => \count($this->getAttributes($svg, '//s:svg[contains(@class, "lx")]/s:text', 'dominant-baseline'))]);
		$x = $this->getAttributes($svg, '//s:svg[contains(@class, "lx")]', 'x');
		$this->assertCount(2, $x);
		$this->assertSame('0%', $x[1]);
	}

	public function testPieChartContainsSvg() : void {
		$chart = new ugraph([
			'type' => 'pie',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw([
			['label' => 'A', 'value' => 30],
			['label' => 'B', 'value' => 50],
			['label' => 'C', 'value' => 20],
		]);
		$this->assertNotNull($svg);
		$this->assertStringContainsString('<svg', $svg);
	}

	public function testPieChartContainsPath() : void {
		$chart = new ugraph([
			'type' => 'pie',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw([
			['label' => 'A', 'value' => 30],
			['label' => 'B', 'value' => 50],
			['label' => 'C', 'value' => 20],
		]);
		$this->assertStringContainsString('<path', $svg);
	}

	public function testPieChartContainsLabels() : void {
		$chart = new ugraph([
			'type' => 'pie',
			'labels' => [
				'field' => 'label',
				'labels' => ['decorator' => fn (string $value) : string => $value]
			],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw([
			['label' => 'Alpha', 'value' => 50],
			['label' => 'Beta', 'value' => 50],
		]);
		$this->assertStringContainsString('Alpha', $svg);
		$this->assertStringContainsString('Beta', $svg);
	}

	public function testPieChartZeroSumReturnsNull() : void {
		$chart = new ugraph([
			'type' => 'pie',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw([
			['label' => 'A', 'value' => 0],
			['label' => 'B', 'value' => 0],
		]);
		$this->assertNull($svg);
	}

	public function testPieChartCustomDecoratorOverridesDefault() : void {
		$chart = new ugraph([
			'type' => 'pie',
			'labels' => [
				'field' => 'label',
				'labels' => ['decorator' => fn (string $value) : string => 'CUSTOM_'.$value]
			],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw([
			['label' => 'Alpha', 'value' => 50],
			['label' => 'Beta', 'value' => 50],
		]);
		$this->assertStringContainsString('CUSTOM_', $svg);
		// default percentage decorator must not appear when user provides one
		$this->assertStringNotContainsString('50%)', $svg);
	}

	public function testDoughnutChart() : void {
		$chart = new ugraph([
			'type' => 'pie',
			'radius' => 50,
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw([
			['label' => 'A', 'value' => 60],
			['label' => 'B', 'value' => 40],
		]);
		$this->assertNotNull($svg);
		$this->assertStringContainsString('<svg', $svg);
	}

	public function testSlicesAreUncoveredClockwise() : void {
		$config = ['type' => 'pie', 'labels' => ['field' => 'label'], 'datasets' => [['field' => 'value']]];
		$data = [['label' => 'A', 'value' => 60], ['label' => 'B', 'value' => 40]];
		$svg = $this->render($config, $data);

		// the slices are masked by a stroke drawn round the pie
		$mask = $this->getAttributes($svg, '//s:g[s:path[@class="l"]]', 'mask');
		$this->assertCount(1, $mask);
		$id = \substr($mask[0], 5, -1);
		$this->assertSame(['100;0'], $this->getAttributes($svg, '//s:mask[@id="'.$id.'"]/s:circle/s:animate[@attributeName="stroke-dashoffset"]', 'values'));

		// there is no mask without animation
		$config['datasets'][0]['animation'] = false;
		$this->assertSame([], $this->getAttributes($this->render($config, $data), '//s:mask', 'id'));
	}
}

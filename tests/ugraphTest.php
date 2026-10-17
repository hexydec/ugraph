<?php
declare(strict_types = 1);
use hexydec\ugraph\ugraph;
use PHPUnit\Framework\TestCase;

final class ugraphTest extends TestCase {

	use svgAssertions;

	public function testColorReturnsCorrectIndex() : void {
		$this->assertSame('#1f396f', ugraph::color(0));
		$this->assertSame('#00713d', ugraph::color(1));
	}

	public function testColorWrapsAround() : void {
		$this->assertSame(ugraph::color(0), ugraph::color(7));
		$this->assertSame(ugraph::color(1), ugraph::color(8));
	}

	public function testDrawLineChart() : void {
		$chart = new ugraph([
			'type' => 'line',
			'labels' => [
				'field' => 'label'
			],
			'datasets' => [
				['field' => 'value']
			]
		]);
		$svg = $chart->draw([
			['label' => 'Jan', 'value' => 10],
			['label' => 'Feb', 'value' => 20],
			['label' => 'Mar', 'value' => 30],
		]);
		$this->assertNotNull($svg);
		$this->assertStringContainsString('<svg', $svg);
		$this->assertStringContainsString('<path', $svg);
	}

	public function testDrawBarChart() : void {
		$chart = new ugraph([
			'type' => 'bar',
			'labels' => [
				'field' => 'label'
			],
			'datasets' => [
				['field' => 'value']
			]
		]);
		$svg = $chart->draw([
			['label' => 'Jan', 'value' => 10],
			['label' => 'Feb', 'value' => 20],
			['label' => 'Mar', 'value' => 30],
		]);
		$this->assertNotNull($svg);
		$this->assertStringContainsString('<svg', $svg);
		$this->assertStringContainsString('<rect', $svg);
	}

	public function testDrawEmptyDataReturnsNull() : void {
		$chart = new ugraph([
			'type' => 'line',
			'datasets' => [
				['field' => 'value']
			]
		]);
		$this->assertNull($chart->draw([]));
	}

	public function testBarChartPointRectsHaveNoStrokeWidthByDefault() : void {
		$chart = new ugraph([
			'type' => 'bar',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw([
			['label' => 'A', 'value' => 10],
			['label' => 'B', 'value' => 20],
		]);
		// With default bar config (width=0), the hover-point rect elements should carry
		// no stroke-width. Match only rects with %-based coordinates (barpoint rects).
		\preg_match_all('/<rect\s[^>]*x="\d+%"[^>]*>/', $svg ?? '', $matches);
		$this->assertNotEmpty($matches[0], 'expected barpoint rects to be present');
		foreach ($matches[0] as $rect) {
			$this->assertStringNotContainsString('stroke-width', $rect);
		}
	}

	public function testDrawNullDataReturnsNull() : void {
		$chart = new ugraph([
			'type' => 'line',
			'datasets' => [['field' => 'value']]
		]);
		$this->assertNull($chart->draw(null));
	}

	public function testMissingTypeDefaultsToLineChart() : void {
		$svg = $this->render(['datasets' => [['field' => 'value']]], [['value' => 1], ['value' => 2]]);
		$this->assertStringContainsString('<path', $svg);
	}

	public function testUnsupportedChartTypeThrows() : void {
		$this->expectException(\InvalidArgumentException::class);
		new ugraph(['type' => 'colour']);
	}

	public function testUnsupportedDatasetTypeThrows() : void {
		$this->expectException(\InvalidArgumentException::class);
		(new ugraph(['type' => 'line', 'datasets' => [['type' => 'axis']]]))->draw([1, 2]);
	}

	public function testStringDecoratorIsRejected() : void {
		$this->expectException(\hexydec\ugraph\config\exception::class);
		$this->expectExceptionMessage('datasets[0].decorator: expected Closure|false, got string \'strval\'');
		new ugraph(['type' => 'line', 'datasets' => [['decorator' => 'strval']]]);
	}

	public function testFirstClassCallableDecorator() : void {
		$svg = $this->render([
			'type' => 'line',
			'labels' => ['field' => 'label', 'labels' => ['decorator' => \strtolower(...)]],
			'datasets' => [['field' => 'value', 'decorator' => \number_format(...)]]
		], [['label' => 'JAN', 'value' => 1234], ['label' => 'FEB', 'value' => 5678]]);
		$this->assertStringContainsString('>1,234</text>', $svg);
		$this->assertStringContainsString('>jan</text>', $svg);
	}

	public function testTextIsEncoded() : void {
		$svg = $this->render([
			'type' => 'line',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value', 'title' => 'Tom & Jerry']]
		], [['label' => 'A & <B>', 'value' => 1], ['label' => 'C', 'value' => 2]]);
		$this->assertStringContainsString('Tom &amp; Jerry', $svg);
		$this->assertStringContainsString('A &amp; &lt;B&gt;', $svg);
	}

	public function testDrawingTwiceGeneratesNewIds() : void {
		$chart = new ugraph(['type' => 'line', 'datasets' => [['field' => 'value']]]);
		$data = [['value' => 1], ['value' => 2]];
		$this->assertNotSame(
			$this->getAttributes((string) $chart->draw($data), '/s:svg', 'id'),
			$this->getAttributes((string) $chart->draw($data), '/s:svg', 'id')
		);
	}

	public function testDrawingTwiceWithFixedIdIsIdentical() : void {
		foreach (['line', 'bar', 'radar', 'pie'] AS $type) {
			$chart = new ugraph(['type' => $type, 'attr' => ['id' => 'chart'], 'labels' => ['field' => 'label'], 'datasets' => [['field' => 'value']]]);
			$data = [['label' => 'A', 'value' => 1], ['label' => 'B', 'value' => 2], ['label' => 'C', 'value' => 3]];
			$this->assertSame($chart->draw($data), $chart->draw($data), $type.' chart differs on the second draw');
		}
	}

	public function testChartContentIsInTheSvgNamespace() : void {
		foreach (['line', 'radar', 'pie'] AS $type) {
			$svg = $this->render(['type' => $type, 'labels' => ['field' => 'label'], 'datasets' => [['field' => 'value']]], [
				['label' => 'A', 'value' => 1], ['label' => 'B', 'value' => 2], ['label' => 'C', 'value' => 3]
			]);
			$this->assertNotEmpty($this->getAttributes($svg, '//s:foreignObject//s:path', 'd'), $type.' chart content is not SVG');
		}
	}
}

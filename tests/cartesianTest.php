<?php
declare(strict_types = 1);
use hexydec\ugraph\ugraph;
use PHPUnit\Framework\TestCase;

final class cartesianTest extends TestCase {

	use svgAssertions;

	public function testResponsiveGridMatchesLabels() : void {
		$svg = $this->render([
			'type' => 'line',
			'labels' => ['field' => 'label', 'grid' => ['display' => true]],
			'datasets' => [['field' => 'value']]
		], self::$data);
		foreach (['.lx>', '.gx line', '.tx line'] AS $selector) {
			$this->assertStringContainsString($selector.':nth-child(2n)', $svg);
			$this->assertStringContainsString($selector.':nth-child(4n+3)', $svg);
		}
	}

	public function testValueAxisTicksAreNotOffsetByBarSpacing() : void {
		$svg = $this->render([
			'type' => 'bar',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		], self::$data);
		$this->assertContains('0 0 5 100', $this->getAttributes($svg, '//s:path[@class="ty"]/..', 'viewBox'));
	}

	public function testAxisTitleUsesDefaultSize() : void {
		$svg = $this->render([
			'type' => 'line',
			'labels' => ['field' => 'label'],
			'axes' => [['title' => ['text' => 'Sales']]],
			'datasets' => [['field' => 'value']]
		], self::$data);
		$this->assertSame(['24'], $this->getAttributes($svg, '//s:text[.="Sales"]', 'font-size'));
	}

	public function testReversedAxisRendersLabels() : void {
		$svg = $this->render([
			'type' => 'line',
			'labels' => ['field' => 'label'],
			'axes' => [['reverse' => true]],
			'datasets' => [['field' => 'value']]
		], self::$data);
		$this->assertNotEmpty($this->getAttributes($svg, '//s:g[@class="ly"]/s:text', 'y'));
	}

	protected static array $data = [
		['label' => 'Jan', 'value' => 10, 'value2' => 15],
		['label' => 'Feb', 'value' => 20, 'value2' => 25],
		['label' => 'Mar', 'value' => 30, 'value2' => 35],
		['label' => 'Apr', 'value' => 25, 'value2' => 20],
	];

	public function testLineChartContainsSvg() : void {
		$chart = new ugraph([
			'type' => 'line',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw(self::$data);
		$this->assertNotNull($svg);
		$this->assertStringContainsString('<svg', $svg);
	}

	public function testLineChartContainsPath() : void {
		$chart = new ugraph([
			'type' => 'line',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw(self::$data);
		$this->assertStringContainsString('<path', $svg);
	}

	public function testLineChartWithTitle() : void {
		$chart = new ugraph([
			'type' => 'line',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value', 'title' => 'Sales']]
		]);
		$svg = $chart->draw(self::$data);
		$this->assertStringContainsString('Sales', $svg);
	}

	public function testBarChartContainsRect() : void {
		$chart = new ugraph([
			'type' => 'bar',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw(self::$data);
		$this->assertNotNull($svg);
		$this->assertStringContainsString('<rect', $svg);
	}

	public function testMultipleDatasets() : void {
		$chart = new ugraph([
			'type' => 'line',
			'labels' => ['field' => 'label'],
			'datasets' => [
				['field' => 'value', 'title' => 'Series A'],
				['field' => 'value2', 'title' => 'Series B']
			]
		]);
		$svg = $chart->draw(self::$data);
		$this->assertNotNull($svg);
		$this->assertStringContainsString('Series A', $svg);
		$this->assertStringContainsString('Series B', $svg);
	}

	public function testLineChartContainsLabels() : void {
		$chart = new ugraph([
			'type' => 'line',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw(self::$data);
		$this->assertStringContainsString('Jan', $svg);
		$this->assertStringContainsString('Apr', $svg);
	}

	public function testBarChartMultipleDatasets() : void {
		$chart = new ugraph([
			'type' => 'bar',
			'labels' => ['field' => 'label'],
			'datasets' => [
				['field' => 'value'],
				['field' => 'value2']
			]
		]);
		$svg = $chart->draw(self::$data);
		$this->assertNotNull($svg);
		$this->assertStringContainsString('<rect', $svg);
	}

	public function testSingleDataPointRenders() : void {
		$chart = new ugraph([
			'type' => 'line',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw([
			['label' => 'Only', 'value' => 42],
		]);
		$this->assertNotNull($svg);
		$this->assertStringContainsString('<svg', $svg);
	}
}

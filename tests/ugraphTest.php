<?php
declare(strict_types = 1);
use hexydec\ugraph\ugraph;
use PHPUnit\Framework\TestCase;

final class ugraphTest extends TestCase {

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
}

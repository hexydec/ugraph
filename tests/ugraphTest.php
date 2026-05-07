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
}

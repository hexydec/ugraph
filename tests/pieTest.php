<?php
declare(strict_types = 1);
use hexydec\ugraph\ugraph;
use PHPUnit\Framework\TestCase;

final class pieTest extends TestCase {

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
				'decorator' => fn ($key, $data) => $data[$key] ?? $key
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
				'decorator' => fn ($key, $data) => 'CUSTOM_' . ($data[$key] ?? $key)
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
}

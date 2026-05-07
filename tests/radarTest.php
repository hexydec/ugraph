<?php
declare(strict_types = 1);
use hexydec\ugraph\ugraph;
use PHPUnit\Framework\TestCase;

final class radarTest extends TestCase {

	public function testRadarChartContainsSvg() : void {
		$chart = new ugraph([
			'type' => 'radar',
			'labels' => ['field' => 'label'],
			'axes' => [
				['labels' => ['angle' => 0]]
			],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw([
			['label' => 'Speed', 'value' => 80],
			['label' => 'Power', 'value' => 60],
			['label' => 'Range', 'value' => 70],
			['label' => 'Armor', 'value' => 90],
			['label' => 'Magic', 'value' => 50],
		]);
		$this->assertNotNull($svg);
		$this->assertStringContainsString('<svg', $svg);
	}

	public function testRadarChartContainsPath() : void {
		$chart = new ugraph([
			'type' => 'radar',
			'labels' => ['field' => 'label'],
			'axes' => [
				['labels' => ['angle' => 0]]
			],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw([
			['label' => 'Speed', 'value' => 80],
			['label' => 'Power', 'value' => 60],
			['label' => 'Range', 'value' => 70],
			['label' => 'Armor', 'value' => 90],
			['label' => 'Magic', 'value' => 50],
		]);
		$this->assertStringContainsString('<path', $svg);
	}

	public function testRadarChartContainsLabels() : void {
		$chart = new ugraph([
			'type' => 'radar',
			'labels' => ['field' => 'label'],
			'axes' => [
				['labels' => ['angle' => 0]]
			],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw([
			['label' => 'Speed', 'value' => 80],
			['label' => 'Power', 'value' => 60],
			['label' => 'Range', 'value' => 70],
		]);
		$this->assertStringContainsString('Speed', $svg);
		$this->assertStringContainsString('Power', $svg);
		$this->assertStringContainsString('Range', $svg);
	}

	public function testRadarChartMultipleDatasets() : void {
		$chart = new ugraph([
			'type' => 'radar',
			'labels' => ['field' => 'label'],
			'axes' => [
				['labels' => ['angle' => 0]]
			],
			'datasets' => [
				['field' => 'value', 'title' => 'Player 1'],
				['field' => 'value2', 'title' => 'Player 2']
			]
		]);
		$svg = $chart->draw([
			['label' => 'Speed', 'value' => 80, 'value2' => 60],
			['label' => 'Power', 'value' => 60, 'value2' => 80],
			['label' => 'Range', 'value' => 70, 'value2' => 70],
		]);
		$this->assertNotNull($svg);
		$this->assertStringContainsString('Player 1', $svg);
		$this->assertStringContainsString('Player 2', $svg);
	}
}

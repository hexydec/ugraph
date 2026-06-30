<?php
declare(strict_types = 1);
use hexydec\ugraph\ugraph;
use PHPUnit\Framework\TestCase;

final class treemapTest extends TestCase {

	/**
	 * @return array<int, array<string, string|int>>
	 */
	private function groupedData() : array {
		return [
			['service' => 'Email', 'package' => 'Pro', 'value' => 500],
			['service' => 'Email', 'package' => 'Lite', 'value' => 200],
			['service' => 'Web', 'package' => 'Gold', 'value' => 800],
			['service' => 'Web', 'package' => 'Silver', 'value' => 300],
		];
	}

	public function testTreemapContainsSvg() : void {
		$chart = new ugraph([
			'type' => 'treemap',
			'group' => 'service',
			'labels' => ['field' => 'package'],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw($this->groupedData());
		$this->assertNotNull($svg);
		$this->assertStringContainsString('<svg', $svg);
	}

	public function testTreemapContainsRects() : void {
		$chart = new ugraph([
			'type' => 'treemap',
			'group' => 'service',
			'labels' => ['field' => 'package'],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw($this->groupedData());
		$this->assertStringContainsString('<rect', $svg);
	}

	public function testTreemapContainsGroupLabels() : void {
		$chart = new ugraph([
			'type' => 'treemap',
			'group' => 'service',
			'labels' => ['field' => 'package'],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw($this->groupedData());
		$this->assertStringContainsString('Email', $svg);
		$this->assertStringContainsString('Web', $svg);
	}

	public function testTreemapContainsCellLabels() : void {
		$chart = new ugraph([
			'type' => 'treemap',
			'group' => 'service',
			'labels' => ['field' => 'package'],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw($this->groupedData());
		// the largest cells render their name, Gold (800) is the biggest package
		$this->assertStringContainsString('Gold', $svg);
	}

	public function testTreemapFlatWithoutGroup() : void {
		$chart = new ugraph([
			'type' => 'treemap',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw([
			['label' => 'Alpha', 'value' => 500],
			['label' => 'Beta', 'value' => 300],
			['label' => 'Gamma', 'value' => 120],
		]);
		$this->assertNotNull($svg);
		$this->assertStringContainsString('<rect', $svg);
		$this->assertStringContainsString('Alpha', $svg);
	}

	public function testTreemapDecoratorFormatsValues() : void {
		$chart = new ugraph([
			'type' => 'treemap',
			'group' => 'service',
			'labels' => ['field' => 'package'],
			'datasets' => [[
				'field' => 'value',
				'decorator' => fn ($value) => '£' . number_format((float) $value)
			]]
		]);
		$svg = $chart->draw($this->groupedData());
		$this->assertStringContainsString('£', $svg);
	}

	public function testTreemapZeroSumReturnsNull() : void {
		$chart = new ugraph([
			'type' => 'treemap',
			'group' => 'service',
			'labels' => ['field' => 'package'],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw([
			['service' => 'Email', 'package' => 'Pro', 'value' => 0],
			['service' => 'Web', 'package' => 'Gold', 'value' => 0],
		]);
		$this->assertNull($svg);
	}

	public function testTreemapShipsNoJavascript() : void {
		$chart = new ugraph([
			'type' => 'treemap',
			'group' => 'service',
			'labels' => ['field' => 'package'],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw($this->groupedData());
		$this->assertStringNotContainsStringIgnoringCase('<script', $svg);
		$this->assertStringNotContainsStringIgnoringCase('onclick', $svg);
	}

	public function testTreemapNegativeValuesIgnored() : void {
		$chart = new ugraph([
			'type' => 'treemap',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw([
			['label' => 'Keep', 'value' => 100],
			['label' => 'Drop', 'value' => -50],
		]);
		$this->assertNotNull($svg);
		$this->assertStringContainsString('Keep', $svg);
		$this->assertStringNotContainsString('Drop', $svg);
	}
}

<?php
declare(strict_types = 1);
use hexydec\ugraph\ugraph;
use PHPUnit\Framework\TestCase;

final class sankeyTest extends TestCase {

	/**
	 * @return array<int, array<string, string|int>>
	 */
	private function flowData() : array {
		return [
			['source' => 'Email', 'target' => 'Filtering', 'value' => 30],
			['source' => 'Email', 'target' => 'Training', 'value' => 12],
			['source' => 'Web', 'target' => 'Filtering', 'value' => 20],
			['source' => 'Web', 'target' => 'Email', 'value' => 8],
		];
	}

	public function testSankeyContainsSvg() : void {
		$chart = new ugraph([
			'type' => 'sankey',
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw($this->flowData());
		$this->assertNotNull($svg);
		$this->assertStringContainsString('<svg', $svg);
	}

	public function testSankeyContainsRibbonPaths() : void {
		$chart = new ugraph([
			'type' => 'sankey',
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw($this->flowData());
		$this->assertStringContainsString('<path', $svg);
	}

	public function testSankeyContainsGradients() : void {
		$chart = new ugraph([
			'type' => 'sankey',
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw($this->flowData());
		$this->assertStringContainsString('<linearGradient', $svg);
	}

	public function testSankeyContainsNodeLabels() : void {
		$chart = new ugraph([
			'type' => 'sankey',
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw($this->flowData());
		$this->assertStringContainsString('Email', $svg);
		$this->assertStringContainsString('Filtering', $svg);
	}

	public function testSankeyCustomFields() : void {
		$chart = new ugraph([
			'type' => 'sankey',
			'source' => 'from',
			'target' => 'to',
			'datasets' => [['field' => 'count']]
		]);
		$svg = $chart->draw([
			['from' => 'A', 'to' => 'B', 'count' => 5],
			['from' => 'A', 'to' => 'C', 'count' => 3],
		]);
		$this->assertNotNull($svg);
		$this->assertStringContainsString('<path', $svg);
		$this->assertStringContainsString('>A<', $svg);
	}

	public function testSankeyRendersHeadings() : void {
		$chart = new ugraph([
			'type' => 'sankey',
			'headleft' => 'Bought First',
			'headright' => 'Added Later',
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw($this->flowData());
		$this->assertStringContainsString('Bought First', $svg);
		$this->assertStringContainsString('Added Later', $svg);
	}

	public function testSankeyHoverFocusIsPureCss() : void {
		$chart = new ugraph([
			'type' => 'sankey',
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw($this->flowData());
		// hover focus is achieved with CSS :hover, no JavaScript
		$this->assertStringContainsString(':hover', $svg);
		$this->assertStringNotContainsStringIgnoringCase('<script', $svg);
		$this->assertStringNotContainsStringIgnoringCase('addeventlistener', $svg);
	}

	public function testSankeyTooltipShowsPercentage() : void {
		$chart = new ugraph([
			'type' => 'sankey',
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw($this->flowData());
		// each ribbon carries a <title> with an arrow and a percentage
		$this->assertStringContainsString('→', $svg);
		$this->assertStringContainsString('%)', $svg);
	}

	public function testSankeyEmptyReturnsNull() : void {
		$chart = new ugraph([
			'type' => 'sankey',
			'datasets' => [['field' => 'value']]
		]);
		$svg = $chart->draw([
			['source' => '', 'target' => '', 'value' => 0],
		]);
		$this->assertNull($svg);
	}

	public function testSankeyCyclicRelationships() : void {
		$chart = new ugraph([
			'type' => 'sankey',
			'datasets' => [['field' => 'value']]
		]);
		// A -> B and B -> A, a cyclic graph the bipartite layout must still render
		$svg = $chart->draw([
			['source' => 'A', 'target' => 'B', 'value' => 10],
			['source' => 'B', 'target' => 'A', 'value' => 6],
		]);
		$this->assertNotNull($svg);
		$this->assertStringContainsString('<path', $svg);
	}
}

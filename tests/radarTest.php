<?php
declare(strict_types = 1);
use hexydec\ugraph\ugraph;
use PHPUnit\Framework\TestCase;

final class radarTest extends TestCase {

	use svgAssertions;

	protected static array $data = [
		['label' => 'Speed', 'value' => 80],
		['label' => 'Power', 'value' => 60],
		['label' => 'Range', 'value' => 70],
		['label' => 'Armor', 'value' => 90],
	];

	public function testAllEqualValuesRender() : void {
		$this->render(['type' => 'radar', 'labels' => ['field' => 'label'], 'datasets' => [['field' => 'value']]], [
			['label' => 'A', 'value' => 5],
			['label' => 'B', 'value' => 5],
			['label' => 'C', 'value' => 5],
		]);
	}

	public function testRendersWithoutDatasets() : void {
		$this->render(['type' => 'radar'], [1, 2, 3]);
	}

	public function testNumericLabelsRender() : void {
		$svg = $this->render(['type' => 'radar', 'labels' => ['field' => 'label', 'type' => 'number'], 'datasets' => [['field' => 'value']]], [
			['label' => 1, 'value' => 5],
			['label' => 2, 'value' => 6],
			['label' => 3, 'value' => 7],
		]);
		$this->assertCount(3, $this->getAttributes($svg, '//s:svg[@class="lx"]', 'x'));
	}

	public function testDecoratorReturningNullSkipsOnlyThatLabel() : void {
		$svg = $this->render([
			'type' => 'radar',
			'labels' => ['field' => 'label', 'labels' => ['decorator' => fn (mixed $value) : ?string => $value === 'Power' ? null : $value]],
			'datasets' => [['field' => 'value']]
		], self::$data);
		$labels = new \DOMXPath($this->assertValidSvg($svg));
		$labels->registerNamespace('s', 'http://www.w3.org/2000/svg');
		$text = \array_map(fn (\DOMNode $node) : string => $node->textContent, \iterator_to_array($labels->query('//s:svg[@class="lx"]/s:text') ?: []));
		$this->assertSame(['Speed', 'Range', 'Armor'], $text);
	}

	public function testGridHasOneLinePerItem() : void {
		$svg = $this->render(['type' => 'radar', 'labels' => ['field' => 'label'], 'datasets' => [['field' => 'value']]], self::$data);
		$this->assertCount(4, $this->getAttributes($svg, '//s:line[@x1="50"]', 'x2'));
	}

	public function testReversedAxisPlotsMaximumAtCentre() : void {
		$svg = $this->render([
			'type' => 'radar',
			'labels' => ['field' => 'label'],
			'axes' => [['min' => 0, 'max' => 100, 'reverse' => true]],
			'datasets' => [['field' => 'value', 'animation' => null]]
		], [
			['label' => 'A', 'value' => 100],
			['label' => 'B', 'value' => 0],
			['label' => 'C', 'value' => 100],
		]);
		$this->assertStringStartsWith('M50,50L', $this->getAttributes($svg, '//s:foreignObject//s:path[@d]', 'd')[0]);
	}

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

	public function testLabelsAreHiddenBeforeTheyLeaveNoRoomForTheChart() : void {
		$svg = $this->render([
			'type' => 'radar',
			'attr' => ['height' => 400],
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		], [
			['label' => 'A very long label on the first item', 'value' => 3],
			['label' => 'Another long label', 'value' => 2],
			['label' => 'A third long label for the chart', 'value' => 4],
		]);

		// the breakpoint leaves the chart at least half of its full size beside the labels
		\preg_match('/\.i\{padding:([\d.]+)px ([\d.]+)px ([\d.]+)px ([\d.]+)px;\}/', $svg, $padding);
		\preg_match('/@container\(max-width:(\d+)px\)\{[^}]*\.lx\{display:none;\}/', $svg, $breakpoint);
		$width = \intval($this->getAttributes($svg, '/s:svg', 'width')[0]);
		$square = $width - $padding[2] - $padding[4];
		$this->assertGreaterThanOrEqual($padding[2] + $padding[4] + $square / 2, \intval($breakpoint[1]));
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

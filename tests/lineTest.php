<?php
declare(strict_types = 1);
use PHPUnit\Framework\TestCase;

final class lineTest extends TestCase {

	use svgAssertions;

	protected static array $config = [
		'type' => 'line',
		'attr' => ['id' => 'chart'],
		'labels' => ['field' => 'label'],
		'datasets' => [['field' => 'value', 'animation' => false, 'background' => false]]
	];

	public function testNullValueLeavesGap() : void {
		$svg = $this->render(self::$config, [
			['label' => 'A', 'value' => 10],
			['label' => 'B', 'value' => 20],
			['label' => 'C', 'value' => null],
			['label' => 'D', 'value' => 30],
			['label' => 'E', 'value' => 40],
		]);
		$this->assertSame(['M0,100L25,66.67M75,33.33L100,0'], $this->getAttributes($svg, '//s:path[@class="l"]', 'd'));
	}

	public function testPointsAreDrawnInTheirShape() : void {
		$data = [['label' => 'A', 'value' => 10], ['label' => 'B', 'value' => 20]];
		$shape = fn (string $type) : string => $this->render([...self::$config, 'datasets' => [['field' => 'value', 'points' => ['type' => $type, 'radius' => 4]]]], $data);

		// each shape is sized by the radius around the centre of the point
		$this->assertSame(['4', '4'], $this->getAttributes($shape('circle'), '//s:svg[@class="c"]/s:circle', 'r'));
		$this->assertSame(['8', '8'], $this->getAttributes($shape('square'), '//s:svg[@class="c"]/s:rect', 'width'));
		$this->assertSame(['M0,-4L4,0L0,4L-4,0Z', 'M0,-4L4,0L0,4L-4,0Z'], $this->getAttributes($shape('diamond'), '//s:svg[@class="c"]/s:path', 'd'));
		$this->assertSame(['M0,-4L4,4L-4,4Z', 'M0,-4L4,4L-4,4Z'], $this->getAttributes($shape('triangle'), '//s:svg[@class="c"]/s:path', 'd'));
	}

	public function testUnknownPointShapeIsRejected() : void {
		$this->expectException(\hexydec\ugraph\config\exception::class);
		$this->expectExceptionMessage('type: must be one of circle, square, diamond, triangle, got star');
		$this->render([...self::$config, 'datasets' => [['field' => 'value', 'points' => ['type' => 'star']]]], [['label' => 'A', 'value' => 10]]);
	}

	public function testGapHasNoHoverGroup() : void {
		$svg = $this->render(self::$config, [
			['label' => 'A', 'value' => 10],
			['label' => 'B', 'value' => null],
			['label' => 'C', 'value' => 30]
		]);

		// only the rows with a value can be hovered or focused
		$this->assertCount(2, $this->getAttributes($svg, '//s:g[@tabindex="0"]', 'role'));
	}

	public function testRangeBandIsStrokedWithoutEnds() : void {
		$svg = $this->render([...self::$config, 'datasets' => [['field' => 'value', 'rangefield' => 'high', 'animation' => false]]], [
			['label' => 'A', 'value' => 10, 'high' => 20],
			['label' => 'B', 'value' => 20, 'high' => 40],
			['label' => 'C', 'value' => null, 'high' => null],
			['label' => 'D', 'value' => 30, 'high' => 40],
			['label' => 'E', 'value' => null, 'high' => 30],
			['label' => 'F', 'value' => 20, 'high' => 30]
		]);

		// the band breaks where both values are missing, and its lines are stroked without ends
		$this->assertSame([
			'M0,100L20,66.67L20,0L0,66.67M60,33.33L100,66.67L100,33.33L80,33.33L60,0',
			'M0,100L20,66.67M20,0L0,66.67M60,33.33M100,66.67M100,33.33L80,33.33L60,0'
		], $this->getAttributes($svg, '//s:path[@class="l"]', 'd'));
	}

	public function testNumericStringsDrawAsNumbers() : void {
		$numbers = [['label' => 'A', 'value' => 10], ['label' => 'B', 'value' => 20.5], ['label' => 'C', 'value' => null]];
		$strings = [['label' => 'A', 'value' => '10'], ['label' => 'B', 'value' => '20.5'], ['label' => 'C', 'value' => null]];
		$this->assertSame($this->render(self::$config, $numbers), $this->render(self::$config, $strings));
	}

	public function testLabelValuesAreRejected() : void {
		$this->expectException(\hexydec\ugraph\config\exception::class);
		$this->expectExceptionMessage('data: field "value" row 1 must be a number, got "high"');
		$this->render(self::$config, [['label' => 'A', 'value' => 10], ['label' => 'B', 'value' => 'high']]);
	}

	public function testNumericLabelsAreShownAsGiven() : void {
		$svg = $this->render(self::$config, [['label' => '01234', 'value' => 10], ['label' => '00042', 'value' => 20]]);
		$this->assertStringContainsString('>01234</text>', $svg);
		$this->assertStringContainsString('>00042</text>', $svg);
	}

	public function testComparisonValuesSpanTheirDataWithoutZero() : void {
		$data = new \hexydec\ugraph\data([
			['label' => 'A', 'value' => 40, 'previous' => 55],
			['label' => 'B', 'value' => 60, 'previous' => null],
			['label' => 'C', 'value' => 50, 'previous' => 35],
		]);
		$dataset = new \hexydec\ugraph\line(new \hexydec\ugraph\cartesian(), $data, new \hexydec\ugraph\colour('#000'), field: 'value', comparefield: 'previous');
		$axis = new \hexydec\ugraph\axis([$dataset]);

		// the limits cover both sets of values, and the axis calculates its own minimum rather than starting at zero
		$this->assertSame([35, 60], [$dataset->getMin(), $dataset->getMax()]);
		$this->assertGreaterThan(0, $axis->min);
	}

	public function testNullValueWithAreaFillsAndStrokesSeparately() : void {
		$config = self::$config;
		unset($config['datasets'][0]['background']);
		$svg = $this->render($config, [
			['label' => 'A', 'value' => 10],
			['label' => 'B', 'value' => null],
			['label' => 'C', 'value' => 30],
			['label' => 'D', 'value' => 20],
		]);

		// one path is filled without a stroke, the other is stroked without a fill
		$fills = $this->getAttributes($svg, '//s:path[@class="l"]', 'fill');
		$strokes = $this->getAttributes($svg, '//s:path[@class="l"]', 'stroke');
		$this->assertCount(2, $fills);
		$this->assertStringStartsWith('url(#', $fills[0]);
		$this->assertSame('', $strokes[0]);
		$this->assertSame('none', $fills[1]);
		$this->assertNotSame('', $strokes[1]);
	}

	public function testLabelHrefFieldLinksLabels() : void {
		$config = self::$config;
		$config['labels']['labels'] = ['hreffield' => 'url'];
		$svg = $this->render($config, [
			['label' => 'Jan', 'value' => 1, 'url' => '/jan'],
			['label' => 'Feb', 'value' => 2, 'url' => '/feb'],
		]);
		$hrefs = $this->getAttributes($svg, '//s:g[@class="lx"]//s:a', 'href');
		$this->assertSame(['/jan', '/feb'], $hrefs);
	}

	public function testNullBackgroundLegendSwatchIsUnfilled() : void {
		$config = self::$config;
		$config['datasets'][0]['title'] = 'Sales';
		$svg = $this->render($config, [
			['label' => 'A', 'value' => 1],
			['label' => 'B', 'value' => 2],
		]);
		$this->assertSame(['none'], $this->getAttributes($svg, '//s:svg[@role="graphics-legend"]/s:rect', 'fill'));
	}

	public function testPointColourRenders() : void {
		$config = self::$config;
		$config['datasets'][0]['points'] = ['color' => '#123456'];
		$svg = $this->render($config, [
			['label' => 'A', 'value' => 1],
			['label' => 'B', 'value' => 2],
		]);
		$this->assertSame(['#123456', '#123456'], $this->getAttributes($svg, '//s:circle', 'stroke'));
	}

	public function testAnimationStartsWithMove() : void {
		$config = self::$config;
		$config['datasets'][0]['animation'] = 0.5;
		$svg = $this->render($config, [
			['label' => 'A', 'value' => 1],
			['label' => 'B', 'value' => 2],
		]);
		foreach ($this->getAttributes($svg, '//s:animate', 'values') AS $values) {
			foreach (\explode(';', $values) AS $path) {
				$this->assertStringStartsWith('M', $path);
			}
		}
	}
}

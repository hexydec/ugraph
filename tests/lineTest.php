<?php
declare(strict_types = 1);
use PHPUnit\Framework\TestCase;

final class lineTest extends TestCase {

	use svgAssertions;

	protected static array $config = [
		'type' => 'line',
		'attr' => ['id' => 'chart'],
		'labels' => ['field' => 'label'],
		'datasets' => [['field' => 'value', 'animation' => null, 'background' => null]]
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

	public function testComparisonValuesSpanTheirDataWithoutZero() : void {
		$config = self::$config;
		$config['datasets'][0]['comparefield'] = 'previous';
		$obj = new \hexydec\ugraph\ugraph($config);
		$obj->draw([
			['label' => 'A', 'value' => 40, 'previous' => 55],
			['label' => 'B', 'value' => 60, 'previous' => null],
			['label' => 'C', 'value' => 50, 'previous' => 35],
		]);

		// the limits cover both sets of values, and the axis calculates its own minimum rather than starting at zero
		$dataset = $obj->obj->datasets[0];
		$this->assertSame([35, 60], [$dataset->min, $dataset->max]);
		$this->assertGreaterThan(0, $dataset->axis->min);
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

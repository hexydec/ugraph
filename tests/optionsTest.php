<?php
declare(strict_types = 1);
use hexydec\ugraph\{cartesian, colour, data, line, pie, piedata, ugraph};
use hexydec\ugraph\config\exception;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class optionsTest extends TestCase {

	use svgAssertions;

	protected static array $data = [
		['label' => 'A', 'value' => 10],
		['label' => 'B', 'value' => 20],
		['label' => 'C', 'value' => 30]
	];

	public function testTypeDefaultIsOverriddenByTheUsersValue() : void {

		// pie slices have no border by default, which a width on the dataset overrides
		$pie = new pie(labels: ['field' => 'label']);
		$data = new data(self::$data);
		$this->assertSame(0, (new piedata($pie, $data, new colour('#000'), field: 'value'))->width);
		$this->assertSame(3, (new piedata($pie, $data, new colour('#000'), field: 'value', width: 3))->width);

		// pie charts draw no legend by default
		$this->assertFalse((new pie())->legend->display);
		$this->assertTrue((new pie(legend: ['display' => true]))->legend->display);
	}

	public function testPartsTakeTheChartFontUnlessTheySetTheirOwn() : void {
		$chart = new cartesian(font: 'Arial', size: 12, legend: ['font' => 'Georgia'], tooltip: ['size' => 20]);

		// each part takes the font settings of the chart that it does not set itself
		$this->assertSame(['Georgia', 12], [$chart->legend->font, $chart->legend->size]);
		$this->assertSame(['Arial', 20], [$chart->tooltip->font, $chart->tooltip->size]);
	}

	public function testFalseTurnsOffAWorkedOutDefault() : void {
		$chart = new cartesian(labels: ['field' => 'label']);
		$data = new data(self::$data);

		// a line is filled with a fade from its colour, unless its background is false
		$this->assertNotNull((new line($chart, $data, new colour('#000'), field: 'value'))->background);
		$this->assertNull((new line($chart, $data, new colour('#000'), field: 'value', background: false))->background);
	}

	/**
	 * @return array<string, array{array<string, mixed>, string}> The options and the message they throw
	 */
	public static function invalidOptions() : array {
		return [
			'precision' => [['precision' => -1], 'precision: must be at least 0, got -1'],
			'radius' => [['type' => 'pie', 'radius' => 101], 'radius: must be at least 0 and at most 100, got 101'],
			'colors' => [['colors' => []], 'colors: must not be empty'],
			'type' => [['type' => 'colour'], 'type: must be one of'],
			'font size' => [['size' => 0], 'size: must be greater than 0, got 0'],
			'legend spacing' => [['legend' => ['spacing' => -5]], 'spacing: must be at least 0, got -5'],
			'tooltip padding' => [['tooltip' => ['padding' => -1]], 'padding: must be at least 0, got -1']
		];
	}

	#[DataProvider('invalidOptions')]
	public function testInvalidOptionThrowsNamingIt(array $config, string $message) : void {
		$this->expectException(exception::class);
		$this->expectExceptionMessage($message);
		new ugraph($config);
	}

	public function testInvalidDatasetOptionThrowsWhenDrawn() : void {
		$this->expectException(exception::class);
		$this->expectExceptionMessage('gap: must be at least 0 and at most 0.9, got 1');
		(new ugraph(['type' => 'bar', 'datasets' => [['gap' => 1.0]]]))->draw([1, 2]);
	}

	public function testUnknownOptionIsRejected() : void {
		$this->expectException(\Error::class);
		$this->expectExceptionMessage('Unknown named parameter $colour');
		new ugraph(['colour' => '#f00']);
	}

	public function testNamedArgumentsAndAnArrayDrawTheSameChart() : void {
		$options = [
			'attr' => ['id' => 'chart'],
			'labels' => ['field' => 'label'],
			'axes' => [['min' => 0]],
			'datasets' => [['title' => 'Sales', 'field' => 'value', 'color' => '#d62330']]
		];
		$named = new cartesian(...$options);
		$array = new ugraph(['type' => 'cartesian', ...$options]);
		$this->assertSame($array->draw(self::$data), $named->draw(self::$data));
	}
}

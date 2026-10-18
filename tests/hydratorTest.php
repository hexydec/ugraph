<?php
declare(strict_types = 1);
use hexydec\ugraph\colour;
use hexydec\ugraph\config\{chart, charttype, dataset, exception, hydrator, labelaxis, position, valuetype};
use PHPUnit\Framework\Attributes\{CoversClass, DataProvider};
use PHPUnit\Framework\TestCase;

#[CoversClass(hydrator::class)]
final class hydratorTest extends TestCase {

	public function testEmptyArrayUsesDefaults() : void {
		$chart = chart::fromArray([]);
		$this->assertSame(charttype::cartesian, $chart->type);
		$this->assertSame(chart::COLORS, $chart->colors);
		$this->assertCount(1, $chart->axes);
		$this->assertCount(1, $chart->datasets);
	}

	public function testLabelAxisHasItsOwnDefaults() : void {
		$chart = chart::fromArray(['labels' => ['field' => 'date']]);
		$this->assertInstanceOf(labelaxis::class, $chart->labels);
		$this->assertSame('date', $chart->labels->field);
		$this->assertSame(position::bottom, $chart->labels->position);
		$this->assertSame(valuetype::labels, $chart->labels->type);
		$this->assertSame(30, $chart->labels->lines);
	}

	public function testMappedKeysAreRead() : void {
		$chart = chart::fromArray([
			'config' => ['font' => 'Arial', 'font-width' => 0.6],
			'tooltips' => ['display' => false]
		]);
		$this->assertSame('Arial', $chart->font->font);
		$this->assertSame(0.6, $chart->font->fontwidth);
		$this->assertFalse($chart->tooltip->display);
	}

	public function testNestedOptionsAreBuilt() : void {
		$chart = chart::fromArray(['axes' => ['sales' => ['position' => 'right', 'grid' => ['steps' => 2], 'title' => 'Sales']]]);
		$axis = $chart->axes['sales'];
		$this->assertSame(position::right, $axis->position);
		$this->assertSame(2.0, $axis->grid->steps);
		$this->assertSame('Sales', $axis->title->text);
	}

	public function testListKeysArePreserved() : void {
		$chart = chart::fromArray(['datasets' => ['views' => ['field' => 'views', 'axis' => 'left']]]);
		$this->assertSame(['views'], \array_keys($chart->datasets));
		$this->assertSame('left', $chart->datasets['views']->axis);
	}

	public function testIntegersAreAcceptedForFloats() : void {
		$chart = chart::fromArray(['axes' => [['min' => 0, 'max' => 10]]]);
		$this->assertSame(0.0, $chart->axes[0]->min);
		$this->assertSame(10.0, $chart->axes[0]->max);
	}

	public function testColoursAreConverted() : void {
		$set = dataset::fromArray([
			'color' => '#ff0000',
			'background' => ['color' => '#00ff00', 'opacity' => 0.5],
			'comparecolor' => ['#000', '#fff']
		]);
		$this->assertInstanceOf(colour::class, $set->color);
		$this->assertSame('#ff0000', $set->color->colour);
		$this->assertInstanceOf(colour::class, $set->background);
		$this->assertSame(0.5, $set->background->opacity);
		$this->assertIsArray($set->comparecolor?->colour);
	}

	public function testBackgroundDefaultsToDerivedAndNullIsNoFill() : void {
		$this->assertTrue(dataset::fromArray([])->background);
		$this->assertNull(dataset::fromArray(['background' => null])->background);
		$this->assertNull(dataset::fromArray(['background' => false])->background);
	}

	public function testObjectsArePassedThrough() : void {
		$axis = new labelaxis(field: 'x');
		$this->assertSame($axis, chart::fromArray(['labels' => $axis])->labels);
	}

	public function testClosuresArePassedThrough() : void {
		$decorator = fn (mixed $value) : string => 'x';
		$this->assertSame($decorator, dataset::fromArray(['decorator' => $decorator])->decorator);
	}

	public function testMatchesNamedArguments() : void {
		$this->assertEquals(
			new chart(type: charttype::bar, labels: new labelaxis(field: 'month'), datasets: [new dataset(field: 'sales', color: '#123456')]),
			chart::fromArray(['type' => 'bar', 'labels' => ['field' => 'month'], 'datasets' => [['field' => 'sales', 'color' => '#123456']]])
		);
	}

	/**
	 * @return array<string, array{0: array<mixed>, 1: string}>
	 */
	public static function invalid() : array {
		return [
			'unknown option' => [['colour' => '#000'], 'colour: is not a valid option, expected one of type, precision'],
			'unknown nested option' => [['labels' => ['Title' => 'X']], 'labels.Title: is not a valid option'],
			'wrong type' => [['precision' => '2'], 'precision: expected int, got string \'2\''],
			'invalid enum' => [['type' => 'donut'], 'type: expected "cartesian"|"line"|"bar"|"radar"|"pie"|"treemap"|"sankey", got string \'donut\''],
			'nested list item' => [['datasets' => ['views' => ['points' => ['radius' => 'big']]]], 'datasets[views].points.radius: expected int, got string \'big\''],
			'list of scalars' => [['responsive' => [1000, 'small']], 'responsive[1]: expected int, got string \'small\''],
			'array for a scalar' => [['radius' => []], 'radius: expected int, got array'],
			'null for a required option' => [['precision' => null], 'precision: expected int, got null'],
			'out of range' => [['radius' => 150], 'radius: must be at least 0 and at most 100, got 150'],
			'nested out of range' => [['axes' => [['steps' => -1]]], 'axes[0].steps: must be greater than 0, got -1'],
			'empty' => [['colors' => []], 'colors: must not be empty'],
			'mapped key' => [['config' => ['font-width' => 0]], 'config.font-width: must be greater than 0, got 0']
		];
	}

	#[DataProvider('invalid')]
	public function testInvalidOptionsNameTheirPath(array $config, string $message) : void {
		$this->expectException(exception::class);
		$this->expectExceptionMessage($message);
		chart::fromArray($config);
	}

	public function testExceptionIsAnInvalidArgument() : void {
		$this->expectException(\InvalidArgumentException::class);
		chart::fromArray(['nope' => true]);
	}

	public function testNamedArgumentsAreValidated() : void {
		$this->expectException(exception::class);
		$this->expectExceptionMessage('precision: must be at least 0, got -1');
		new chart(precision: -1);
	}

	public function testExceptionPath() : void {
		try {
			chart::fromArray(['datasets' => [1 => ['width' => -2]]]);
			$this->fail('expected an exception');
		} catch (exception $e) {
			$this->assertSame('datasets[1].width', $e->path);
			$this->assertSame('must be at least 0, got -2', $e->reason);
		}
	}
}

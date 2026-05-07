<?php
declare(strict_types = 1);
use hexydec\ugraph\{axis, dataset, graph, data};
use PHPUnit\Framework\TestCase;

final class axisTest extends TestCase {

	protected function createAxis(array $data, array $config = []) : axis {
		$graph = new graph(['colors' => ['#000']]);
		$dataObj = new data($data);
		$set = new dataset($graph, ['field' => 'value'], $dataObj);
		return new axis(\array_merge([
			'position' => 'left',
			'lines' => 11
		], $config), [$set]);
	}

	public function testAutoDetectsNumberType() : void {
		$axis = $this->createAxis([
			['value' => 10],
			['value' => 20],
		]);
		$this->assertSame('number', $axis->type);
	}

	public function testAutoDetectsLabelsType() : void {
		$axis = $this->createAxis([
			['value' => 'Jan'],
			['value' => 'Feb'],
		]);
		$this->assertSame('labels', $axis->type);
	}

	public function testCalculatesMinMax() : void {
		$axis = $this->createAxis([
			['value' => 10],
			['value' => 50],
		]);
		$this->assertLessThanOrEqual(10, $axis->min);
		$this->assertGreaterThanOrEqual(50, $axis->max);
	}

	public function testGetLabelReturnsString() : void {
		$axis = $this->createAxis([
			['value' => 'Jan'],
			['value' => 'Feb'],
			['value' => 'Mar'],
		]);
		$this->assertSame('Jan', $axis->getLabel(0));
		$this->assertSame('Feb', $axis->getLabel(1));
	}

	public function testGetLabelWithDecorator() : void {
		$axis = $this->createAxis([
			['value' => 'Jan'],
			['value' => 'Feb'],
		]);
		$decorator = fn ($value) => \strtoupper($value);
		$this->assertSame('JAN', $axis->getLabel(0, $decorator));
	}

	public function testGetLabelOutOfBoundsReturnsNull() : void {
		$axis = $this->createAxis([
			['value' => 'Jan'],
		]);
		$this->assertNull($axis->getLabel(99));
	}
}

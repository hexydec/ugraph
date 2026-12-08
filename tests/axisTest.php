<?php
declare(strict_types = 1);
use hexydec\ugraph\{axis, cartesian, colour, data, line};
use hexydec\ugraph\config;
use hexydec\ugraph\config\valuetype;
use PHPUnit\Framework\TestCase;

final class axisTest extends TestCase {

	protected function createAxis(array $data, array $config = []) : axis {
		$set = new line(new cartesian(), new data($data), new colour('#000'), field: 'value');
		return new axis([$set], false, ...$config);
	}

	public function testDefaultsToNumberType() : void {
		$axis = $this->createAxis([
			['value' => 10],
			['value' => 20],
		]);
		$this->assertSame(valuetype::number, $axis->type);
	}

	public function testNumberTypeRejectsLabels() : void {
		$this->expectException(config\exception::class);
		$this->expectExceptionMessage('data: field "value" row 0 must be a number, got "Jan"');
		$this->createAxis([
			['value' => 'Jan'],
			['value' => 'Feb'],
		]);
	}

	public function testNumberTypeReadsNumericStrings() : void {
		$axis = $this->createAxis([['value' => '804'], ['value' => '1802.5']]);
		$this->assertSame(800.0, $axis->min);
		$this->assertSame(1900.0, $axis->max);
		$this->assertEqualsWithDelta($axis->getOffset(804), $axis->getIndexOffset(0), 0.001);
	}

	public function testLabelsTypePositionsByIndex() : void {
		$axis = $this->createAxis([
			['value' => 'Jan'],
			['value' => 'Feb'],
			['value' => 'Mar'],
		], ['type' => 'labels']);
		$this->assertSame([0.0, 2.0], [$axis->min, $axis->max]);
		$this->assertSame(50.0, $axis->getIndexOffset(1));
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
		], ['type' => 'labels']);
		$this->assertSame('Jan', $axis->getLabel(0, $axis->labels->decorator));
		$this->assertSame('Feb', $axis->getLabel(1, $axis->labels->decorator));
	}

	public function testGetLabelWithDecorator() : void {
		$axis = $this->createAxis([
			['value' => 'Jan'],
			['value' => 'Feb'],
		], ['type' => 'labels']);
		$decorator = fn ($value) => \strtoupper($value);
		$this->assertSame('JAN', $axis->getLabel(0, $decorator));
	}

	public function testGetLabelOutOfBoundsReturnsNull() : void {
		$axis = $this->createAxis([
			['value' => 'Jan'],
		], ['type' => 'labels']);
		$this->assertNull($axis->getLabel(99, $axis->labels->decorator));
	}

	public function testFractionalStepsHaveDistinctLabels() : void {
		$axis = $this->createAxis([['value' => 0.1], ['value' => 0.7], ['value' => 1.4]], ['min' => 0, 'max' => 1, 'steps' => 0.25]);
		$values = $axis->getStepValues($axis->labelsteps);
		$this->assertSame([0.0, 0.25, 0.5, 0.75, 1.0], $values);
		$this->assertSame(['0', '0.25', '0.5', '0.75', '1'], \array_map(fn (float $value) : ?string => $axis->getLabel($value, $axis->labels->decorator), $values));
	}

	public function testStepValuesDoNotAccumulateFloatingPointError() : void {
		$axis = $this->createAxis([['value' => 0], ['value' => 1]], ['min' => 0, 'max' => 1, 'steps' => 0.1]);
		$values = $axis->getStepValues(0.1);
		$this->assertCount(11, $values);
		$this->assertSame(0.3, $values[3]);
		$this->assertSame(1.0, $values[10]);
	}

	public function testAllEqualValuesExpandTheRange() : void {
		$axis = $this->createAxis([['value' => 5], ['value' => 5]]);
		$this->assertLessThan($axis->max, $axis->min);
		$this->assertGreaterThan(0, $axis->steps);
	}

	public function testReversedAxisHasPositiveSteps() : void {
		$axis = $this->createAxis([['value' => 0], ['value' => 100]], ['reverse' => true]);
		$this->assertGreaterThan($axis->max, $axis->min);
		$this->assertGreaterThan(0, $axis->steps);
		$values = $axis->getStepValues($axis->steps);
		$this->assertSame($axis->min, \reset($values));
		$this->assertEqualsWithDelta(0, $axis->getOffset($axis->min), 0.001);
		$this->assertEqualsWithDelta(100, $axis->getOffset($axis->max), 0.001);
	}

	public function testNegativeMinimumIsRoundedDown() : void {
		$axis = $this->createAxis([['value' => -37], ['value' => 50]]);
		$this->assertLessThanOrEqual(-37, $axis->min);
	}

	#[\PHPUnit\Framework\Attributes\TestWith([110, 200.0])]
	#[\PHPUnit\Framework\Attributes\TestWith([100, 100.0])]
	#[\PHPUnit\Framework\Attributes\TestWith([0.13, 0.2])]
	#[\PHPUnit\Framework\Attributes\TestWith([3, 5.0])]
	#[\PHPUnit\Framework\Attributes\TestWith([2.2, 2.5])]
	#[\PHPUnit\Framework\Attributes\TestWith([7, 10.0])]
	#[\PHPUnit\Framework\Attributes\TestWith([0.07, 0.1])]
	#[\PHPUnit\Framework\Attributes\TestWith([2700, 5000.0])]
	public function testNiceStep(float $steps, float $expected) : void {
		$this->assertSame($expected, axis::getNiceStep($steps));
	}

	public function testCalculatedRangeExtendsToWholeSteps() : void {
		$axis = $this->createAxis([['value' => 804], ['value' => 1802]]);
		$this->assertSame(800.0, $axis->min);
		$this->assertSame(1900.0, $axis->max);
		$this->assertSame(100.0, $axis->steps);
	}

	public function testConfiguredMinIsKept() : void {
		$axis = $this->createAxis([['value' => 804], ['value' => 1950]], ['min' => 0]);
		$this->assertSame(0.0, $axis->min);
		$this->assertSame(2000.0, $axis->max);
	}

	public function testZeroStepsThrows() : void {
		$this->expectException(config\exception::class);
		$this->expectExceptionMessage('steps: must be greater than 0, got 0');
		$this->createAxis([['value' => 1], ['value' => 2]], ['steps' => 0]);
	}

	public function testValueAxisLinesAreNotLimitedByRowCount() : void {
		$axis = $this->createAxis([['value' => 0], ['value' => 100]]);
		$this->assertGreaterThan(2, \count($axis->getStepValues($axis->steps)));
	}

	public function testGetValueAcceptsFloatAndReturnsString() : void {
		$axis = $this->createAxis([['value' => 1, 'id' => 7], ['value' => 2, 'id' => 8]]);
		$this->assertSame('8', $axis->getValue(1.0, 'id'));
		$this->assertNull($axis->getValue(5, 'id'));
	}
}

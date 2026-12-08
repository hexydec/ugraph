<?php
declare(strict_types = 1);
use hexydec\ugraph\data;
use hexydec\ugraph\config\exception;
use PHPUnit\Framework\TestCase;

final class dataTest extends TestCase {

	protected static array $dataset = [
		['label' => 'Jan', 'value' => 10, 'range' => 15],
		['label' => 'Feb', 'value' => 20, 'range' => 25],
		['label' => 'Mar', 'value' => 30, 'range' => 35],
	];

	public function testLength() : void {
		$data = new data(self::$dataset);
		$this->assertSame(3, $data->length);
	}

	public function testLengthEmpty() : void {
		$data = new data([]);
		$this->assertSame(0, $data->length);
	}

	public function testGetAllData() : void {
		$data = new data(self::$dataset);
		$this->assertSame(self::$dataset, $data->get(null));
	}

	public function testGetField() : void {
		$data = new data(self::$dataset);
		$this->assertSame([10, 20, 30], $data->get('value'));
	}

	public function testGetFieldWithRange() : void {
		$data = new data(self::$dataset);
		$result = $data->get('value', 'range');
		$this->assertSame([10, 20, 30, 15, 25, 35], $result);
	}

	public function testGetSingleItemByIndex() : void {
		$data = new data(self::$dataset);
		$this->assertSame(20, $data->get('value', null, 1));
	}

	public function testIntegerRangeIsAField() : void {
		$data = new data([[10, 15], [20, 25]]);
		$this->assertSame([20, 25], $data->get(0, 1, 1));
		$this->assertSame(25, $data->max(0, 1));
	}

	public function testKeysAreDiscarded() : void {
		$data = new data(['a' => ['value' => 1], 'b' => ['value' => 2]]);
		$this->assertSame(2, $data->get('value', null, 1));
	}

	public function testGetSingleItemWithFieldAndRange() : void {
		$data = new data(self::$dataset);
		$result = $data->get('value', 'range', 0);
		$this->assertSame([10, 15], $result);
	}

	public function testGetOutOfBoundsReturnsFalse() : void {
		$data = new data(self::$dataset);
		$this->assertFalse($data->get('value', null, 99));
	}

	public function testGetMissingFieldReturnsNulls() : void {
		$data = new data(self::$dataset);
		$this->assertSame([null, null, null], $data->get('missing'));
	}

	public function testMinNumeric() : void {
		$data = new data(self::$dataset);
		$this->assertSame(10, $data->min('value'));
	}

	public function testMaxNumeric() : void {
		$data = new data(self::$dataset);
		$this->assertSame(30, $data->max('value'));
	}

	public function testMinWithRange() : void {
		$data = new data(self::$dataset);
		$this->assertSame(10, $data->min('value', 'range'));
	}

	public function testMaxWithRange() : void {
		$data = new data(self::$dataset);
		$this->assertSame(35, $data->max('value', 'range'));
	}

	public function testMinAllNullReturnsNull() : void {
		$data = new data([
			['value' => null],
			['value' => null],
		]);
		$this->assertNull($data->min('value'));
	}

	public function testMaxAllNullReturnsNull() : void {
		$data = new data([
			['value' => null],
			['value' => null],
		]);
		$this->assertNull($data->max('value'));
	}

	public function testMinOfLabelsThrows() : void {
		$this->expectException(exception::class);
		$this->expectExceptionMessage('data: field "label" row 0 must be a number, got "Jan"');
		(new data(self::$dataset))->min('label');
	}

	public function testMinAndMaxOfNumericStrings() : void {
		$data = new data([['value' => '12'], ['value' => '1.5'], ['value' => null], ['value' => '-3']]);
		$this->assertSame(-3, $data->min('value'));
		$this->assertSame(12, $data->max('value'));
	}

	public function testGetNumericConvertsNumericStrings() : void {
		$data = new data([['value' => '12'], ['value' => '1.5'], ['value' => 7], ['value' => 2.5], ['value' => null]]);
		$this->assertSame([12, 1.5, 7, 2.5, null], $data->get('value', null, null, true));
		$this->assertSame(1.5, $data->get('value', null, 1, true));
	}

	public function testGetNumericConvertsRangePairs() : void {
		$data = new data([['value' => '10', 'range' => '15.5']]);
		$this->assertSame([10, 15.5], $data->get('value', 'range', 0, true));
		$this->assertSame([10, 15.5], $data->get('value', 'range', null, true));
	}

	public function testGetNumericConvertsRowsWithoutAField() : void {
		$data = new data(['2', 5, null]);
		$this->assertSame([2, 5, null], $data->get(null, null, null, true));
		$this->assertSame(2, $data->get(null, null, 0, true));
	}

	public function testGetNumericRejectsLabels() : void {
		$this->expectException(exception::class);
		$this->expectExceptionMessage('data: field "value" row 1 must be a number, got "n/a"');
		(new data([['value' => 1], ['value' => 'n/a']]))->get('value', null, null, true);
	}

	public function testGetNumericRejectsOtherTypes() : void {
		$this->expectException(exception::class);
		$this->expectExceptionMessage('data: row 0 must be a number, got bool');
		(new data([true]))->get(null, null, 0, true);
	}

	public function testGetLeavesValuesAsTheyAre() : void {
		$data = new data([['label' => '01234', 'value' => '12']]);
		$this->assertSame('01234', $data->get('label', null, 0));
		$this->assertSame('12', $data->get('value', null, 0));
	}
}

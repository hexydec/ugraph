<?php
declare(strict_types = 1);
use hexydec\ugraph\data;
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

	public function testDataCannotBeChanged() : void {
		$this->expectException(\LogicException::class);
		$data = new data(self::$dataset);
		$data[0] = ['value' => 1];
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

	public function testMinStringLabels() : void {
		$data = new data(self::$dataset);
		$result = $data->min('label');
		$this->assertSame(0, $result); // returns array key for string data
	}

	public function testMaxStringLabels() : void {
		$data = new data(self::$dataset);
		$result = $data->max('label');
		$this->assertSame(2, $result);
	}

	public function testOffsetExists() : void {
		$data = new data(self::$dataset);
		$this->assertTrue(isset($data[0]));
		$this->assertTrue(isset($data[2]));
		$this->assertFalse(isset($data[5]));
	}

	public function testOffsetGet() : void {
		$data = new data(self::$dataset);
		$this->assertSame(self::$dataset[1], $data[1]);
	}
}

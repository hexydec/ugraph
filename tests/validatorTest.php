<?php
declare(strict_types = 1);
use hexydec\ugraph\config\{notempty, range};
use PHPUnit\Framework\Attributes\{CoversClass, TestWith};
use PHPUnit\Framework\TestCase;

#[CoversClass(range::class)]
#[CoversClass(notempty::class)]
final class validatorTest extends TestCase {

	#[TestWith([5, null])]
	#[TestWith([0, null])]
	#[TestWith([10, null])]
	#[TestWith([-1, 'must be at least 0 and at most 10, got -1'])]
	#[TestWith([11, 'must be at least 0 and at most 10, got 11'])]
	#[TestWith([[1, 2, 20], 'must be at least 0 and at most 10, got 20'])]
	#[TestWith(['text', null])]
	public function testRange(mixed $value, ?string $error) : void {
		$this->assertSame($error, (new range(min: 0, max: 10))->check($value));
	}

	#[TestWith([0, 'must be greater than 0, got 0'])]
	#[TestWith([0.1, null])]
	public function testExclusiveRange(mixed $value, ?string $error) : void {
		$this->assertSame($error, (new range(min: 0, exclusive: true))->check($value));
	}

	public function testRangeDescription() : void {
		$this->assertSame('greater than 0 and at most 5', (new range(min: 0, max: 5, exclusive: true))->describe());
	}

	#[TestWith(['', 'must not be empty'])]
	#[TestWith([[], 'must not be empty'])]
	#[TestWith(['a', null])]
	#[TestWith([[1], null])]
	public function testNotEmpty(mixed $value, ?string $error) : void {
		$this->assertSame($error, (new notempty())->check($value));
	}
}

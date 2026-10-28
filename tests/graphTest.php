<?php
declare(strict_types = 1);
use hexydec\ugraph\graph;
use PHPUnit\Framework\TestCase;

final class graphTest extends TestCase {

	public function testTagSelfClosing() : void {
		$this->assertSame('<rect/>', graph::tag('rect'));
	}

	public function testTagWithAttributes() : void {
		$result = graph::tag('rect', ['x' => '10', 'y' => '20']);
		$this->assertSame('<rect x="10" y="20"/>', $result);
	}

	public function testTagWithContent() : void {
		$result = graph::tag('g', [], 'inner');
		$this->assertSame('<g>inner</g>', $result);
	}

	public function testTagWithContentAndAttributes() : void {
		$result = graph::tag('text', ['x' => '5'], 'Hello');
		$this->assertSame('<text x="5">Hello</text>', $result);
	}

	public function testTagOmitsNullAttributes() : void {
		$result = graph::tag('rect', ['x' => '10', 'y' => null, 'width' => '50']);
		$this->assertSame('<rect x="10" width="50"/>', $result);
	}

	public function testTagWithCdata() : void {
		$result = graph::tag('style', [], 'body{color:red}', false, true);
		$this->assertSame('<style><![CDATA[body{color:red}]]></style>', $result);
	}

	public function testTagEscapesHtmlInAttributes() : void {
		$result = graph::tag('a', ['href' => 'test&foo']);
		$this->assertSame('<a href="test&amp;foo"/>', $result);
	}

	public function testTagStyleAttribute() : void {
		$result = graph::tag('div', ['style' => ['display' => 'block', 'color' => 'red']]);
		$this->assertSame('<div style="display:block;color:red;"/>', $result);
	}

	public function testTagNumericAttribute() : void {
		$result = graph::tag('circle', ['r' => 5]);
		$this->assertSame('<circle r="5"/>', $result);
	}

	public function testDecorateScalarWithTextDecorator() : void {
		$this->assertSame('42', graph::decorate(42, graph::getTextDecorator()));
	}

	public function testDecorateStringWithTextDecorator() : void {
		$this->assertSame('hello', graph::decorate('hello', graph::getTextDecorator()));
	}

	public function testDecorateFloatWithTextDecorator() : void {
		$this->assertSame('3.14', graph::decorate(3.14, graph::getTextDecorator()));
	}

	public function testDecorateWithDecorator() : void {
		$decorator = fn ($value) => '£'.$value;
		$this->assertSame('£100', graph::decorate(100, $decorator));
	}

	public function testDecorateArrayJoinsValues() : void {
		$result = graph::decorate([10, 20], graph::getTextDecorator());
		$this->assertSame('10 - 20', $result);
	}

	public function testDecorateArrayFiltersNulls() : void {
		$result = graph::decorate([10, null, 20], graph::getTextDecorator());
		$this->assertSame('10 - 20', $result);
	}

	public function testDecorateArrayWithDecorator() : void {
		$decorator = fn ($value) => '£'.$value;
		$result = graph::decorate([10, 20], $decorator);
		$this->assertSame('£10 - £20', $result);
	}

	public function testDecorateNullWithTextDecorator() : void {
		$this->assertSame('', graph::decorate(null, graph::getTextDecorator()));
	}

	public function testDecorateNullWithDecorator() : void {
		$decorator = fn ($value) => $value === null ? 'N/A' : \strval($value);
		$this->assertSame('N/A', graph::decorate(null, $decorator));
	}

	public function testTagEncodesContentByDefault() : void {
		$this->assertSame('<text>A &amp; &lt;B&gt;</text>', graph::tag('text', [], 'A & <B>'));
	}

	public function testTagDoesNotEncodeWhenDisabled() : void {
		$this->assertSame('<g><rect/></g>', graph::tag('g', [], '<rect/>', false));
	}

	public function testDecorateArrayKeepsZero() : void {
		$this->assertSame('0 - 10', graph::decorate([0, 10], graph::getTextDecorator()));
	}
}

<?php
declare(strict_types = 1);
use hexydec\ugraph\colour;
use PHPUnit\Framework\TestCase;

final class colourTest extends TestCase {

	public function testConstructorStoresColour() : void {
		$c = new colour('#FF0000');
		$this->assertSame('#FF0000', $c->colour);
	}

	public function testConstructorStoresOpacity() : void {
		$c = new colour('#FF0000', 0.5);
		$this->assertSame(0.5, $c->opacity);
	}

	public function testConstructorWithNullColour() : void {
		$c = new colour(null);
		$this->assertNull($c->colour);
	}

	public function testHorizontalGradientRunsLeftToRight() : void {
		$defs = [];
		$vertical = (new colour(['#FF0000', '#0000FF']))->getFill($defs);
		$horizontal = (new colour(['#FF0000', '#0000FF'], null, null, true))->getFill($defs);

		// the same stops in each direction are separate gradients
		$this->assertNotSame($vertical, $horizontal);
		$this->assertStringContainsString('x1="0" x2="1" y1="0" y2="0"', $defs[\substr($horizontal, 5, -1)]);
		$this->assertStringContainsString('x1="0" x2="0" y1="0" y2="1"', $defs[\substr($vertical, 5, -1)]);
	}

	public function testConstructorWithGradientArray() : void {
		$c = new colour([
			['color' => '#FF0000', 'opacity' => 1.0, 'offset' => '0%'],
			['color' => '#0000FF', 'opacity' => 0.5, 'offset' => '100%']
		]);
		$this->assertIsArray($c->colour);
		$this->assertCount(2, $c->colour);
		$this->assertInstanceOf(colour::class, $c->colour[0]);
		$this->assertInstanceOf(colour::class, $c->colour[1]);
	}

	public function testGetFillReturnsColourString() : void {
		$c = new colour('#FF0000');
		$defs = [];
		$this->assertSame('#FF0000', $c->getFill($defs));
	}

	public function testGetFillWithOpacity() : void {
		$c = new colour('#FF0000', 0.5);
		$defs = [];
		$result = $c->getFill($defs);
		$this->assertStringStartsWith('#FF0000', $result);
		$this->assertNotSame('#FF0000', $result); // hex opacity appended
	}

	public function testGetFillNullReturnsNone() : void {
		$c = new colour(null);
		$defs = [];
		$this->assertSame('none', $c->getFill($defs));
	}

	public function testGetFillGradientReturnsUrl() : void {
		$c = new colour([
			['color' => '#FF0000', 'opacity' => 1.0, 'offset' => '0%'],
			['color' => '#0000FF', 'opacity' => 0.5, 'offset' => '100%']
		]);
		$defs = [];
		$result = $c->getFill($defs);
		$this->assertStringStartsWith('url(#', $result);
		$this->assertNotEmpty($defs);
	}

	public function testBrightnessLightens() : void {
		$result = colour::brightness('#000000', 50);
		$this->assertNotSame('#000000', $result);
		$this->assertStringStartsWith('#', $result);
		$this->assertSame(7, \strlen($result));
	}

	public function testBrightnessDarkens() : void {
		$result = colour::brightness('#FFFFFF', -50);
		$this->assertNotSame('#FFFFFF', $result);
		$this->assertStringStartsWith('#', $result);
	}

	public function testBrightnessZeroUnchanged() : void {
		$this->assertSame('#ff0000', colour::brightness('#FF0000', 0));
	}

	public function testIsDarkWithDarkColour() : void {
		$this->assertTrue(colour::isDark('#000000'));
		$this->assertTrue(colour::isDark('#333333'));
	}

	public function testIsDarkWithLightColour() : void {
		$this->assertFalse(colour::isDark('#FFFFFF'));
	}

	public function testNormalisesShortHex() : void {
		// short hex should produce same result as expanded
		$short = colour::brightness('#F00', 0);
		$long = colour::brightness('#FF0000', 0);
		$this->assertSame($short, $long);
	}

	public function testGetFillGradientIsDeterministic() : void {
		$stops = [
			['color' => '#FF0000', 'opacity' => 1.0, 'offset' => '0%'],
			['color' => '#0000FF', 'opacity' => 0.5, 'offset' => '100%'],
		];
		$defs1 = [];
		$defs2 = [];
		$url1 = (new colour($stops))->getFill($defs1);
		$url2 = (new colour($stops))->getFill($defs2);
		// same colours must produce same gradient ID across independent renders
		$this->assertSame($url1, $url2);
	}

	public function testGetFillGradientDeduplicatesWithinSameDefs() : void {
		$stops = [
			['color' => '#FF0000', 'opacity' => 1.0, 'offset' => '0%'],
			['color' => '#0000FF', 'opacity' => 0.5, 'offset' => '100%'],
		];
		$defs = [];
		(new colour($stops))->getFill($defs);
		(new colour($stops))->getFill($defs);
		// identical gradients used twice must produce only one defs entry
		$this->assertCount(1, $defs);
	}

	public function testGetFillDistinctGradientsGetDistinctIds() : void {
		$defs = [];
		$url1 = (new colour([['color' => '#FF0000', 'opacity' => 1.0, 'offset' => '0%'], ['color' => '#0000FF', 'opacity' => 1.0, 'offset' => '100%']]))->getFill($defs);
		$url2 = (new colour([['color' => '#00FF00', 'opacity' => 1.0, 'offset' => '0%'], ['color' => '#FF0000', 'opacity' => 1.0, 'offset' => '100%']]))->getFill($defs);
		$this->assertNotSame($url1, $url2);
		$this->assertCount(2, $defs);
	}

	public function testHexOpacityIsNotRepeatedAsAttribute() : void {
		$c = new colour('#FF0000', 0.5);
		$this->assertSame('#FF00007f', $c->getFill());
		$this->assertNull($c->getOpacity());
	}

	public function testShortHexIsExpandedBeforeAddingOpacity() : void {
		$this->assertSame('#ff00007f', (new colour('#f00', 0.5))->getFill());
	}

	public function testNamedColourOpacityIsAnAttribute() : void {
		$c = new colour('red', 0.5);
		$this->assertSame('red', $c->getFill());
		$this->assertSame(0.5, $c->getOpacity());
	}

	public function testGradientFromStringsIsSpreadEvenly() : void {
		$defs = [];
		(new colour(['#f00', '#0f0', '#00f']))->getFill($defs);
		$svg = \implode('', $defs);
		$this->assertStringContainsString('offset="0%"', $svg);
		$this->assertStringContainsString('offset="50%"', $svg);
		$this->assertStringContainsString('offset="100%"', $svg);
	}

	public function testGradientCombinesStopAndOverallOpacity() : void {
		$defs = [];
		(new colour([['color' => '#f00', 'opacity' => 0.5], ['color' => '#00f']], 0.5))->getFill($defs);
		$svg = \implode('', $defs);
		$this->assertStringContainsString('stop-color="#f00" stop-opacity="0.25"', $svg);
		$this->assertStringContainsString('stop-color="#00f" stop-opacity="0.5"', $svg);
	}

	public function testBrightnessIgnoresNonHexColours() : void {
		$this->assertSame('rgb(0, 0, 0)', colour::brightness('rgb(0, 0, 0)', 30));
		$this->assertFalse(colour::isDark('rgb(0, 0, 0)'));
	}
}

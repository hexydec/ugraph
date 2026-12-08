<?php
declare(strict_types = 1);
use hexydec\ugraph\config\{context, labelposition};
use PHPUnit\Framework\TestCase;

final class groupingTest extends TestCase {

	use svgAssertions;

	protected static array $data = [
		['label' => 'A', 'value' => 50],
		['label' => 'B', 'value' => 40],
		['label' => 'C', 'value' => 6],
		['label' => 'D', 'value' => 4]
	];

	public function testSmallRowsAreGroupedOnAnyDataset() : void {
		$svg = $this->render([
			'type' => 'bar',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value', 'other' => 0.1]]
		], self::$data);

		// the rows under 10% are totalled into one row at the end, whose tooltip lists them largest first
		$this->assertSame(['A', 'B', 'Other'], $this->getTexts($svg, '//s:g[@class="lx"]/s:svg/s:text'));
		$this->assertContains('10', $this->getTexts($svg, '//s:svg[@class="u"]/s:text'));
		$this->assertContains('C: 6', $this->getTexts($svg, '//s:svg[@class="u"]/s:text'));
		$this->assertContains('D: 4', $this->getTexts($svg, '//s:svg[@class="u"]/s:text'));
	}

	public function testNumericStringsAreGroupedByValue() : void {
		$svg = $this->render([
			'type' => 'bar',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value', 'other' => 0.1]]
		], \array_map(fn (array $row) : array => [...$row, 'value' => \strval($row['value'])], self::$data));

		// the string values are grouped exactly as their numbers are
		$this->assertSame(['A', 'B', 'Other'], $this->getTexts($svg, '//s:g[@class="lx"]/s:svg/s:text'));
		$this->assertContains('10', $this->getTexts($svg, '//s:svg[@class="u"]/s:text'));
	}

	public function testOneSmallRowIsNotGrouped() : void {
		$svg = $this->render([
			'type' => 'bar',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value', 'other' => 0.05]]
		], self::$data);
		$this->assertSame(['A', 'B', 'C', 'D'], $this->getTexts($svg, '//s:g[@class="lx"]/s:svg/s:text'));
	}

	public function testGroupedRowListsAreShortenedWithTheNumberLeft() : void {
		$svg = $this->render([
			'type' => 'bar',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value', 'other' => 0.1, 'otheritems' => 1, 'othertitle' => 'Rest', 'othermore' => 'and %d more']]
		], self::$data);
		$texts = $this->getTexts($svg, '//s:svg[@class="u"]/s:text');
		$this->assertContains('Rest', $this->getTexts($svg, '//s:g[@class="lx"]/s:svg/s:text'));
		$this->assertContains('C: 6', $texts);
		$this->assertContains('and 1 more', $texts);
		$this->assertNotContains('D: 4', $texts);
	}

	public function testRowsBeyondTheLimitAreGroupedCountingTheGroupedRow() : void {
		$svg = $this->render([
			'type' => 'bar',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value', 'otherlimit' => 3]]
		], [
			['label' => 'D', 'value' => 4],
			['label' => 'A', 'value' => 50],
			['label' => 'C', 'value' => 6],
			['label' => 'B', 'value' => 40]
		]);

		// the two largest rows are kept in their order, the rest are grouped largest first
		$texts = $this->getTexts($svg, '//s:svg[@class="u"]/s:text');
		$this->assertSame(['A', 'B', 'Other'], $this->getTexts($svg, '//s:g[@class="lx"]/s:svg/s:text'));
		$this->assertSame(['C: 6', 'D: 4'], \array_values(\array_filter($texts, fn (string $text) : bool => \in_array($text, ['C: 6', 'D: 4'], true))));
	}

	public function testRowsWithinTheLimitAreNotGrouped() : void {
		$svg = $this->render([
			'type' => 'bar',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value', 'otherlimit' => 4]]
		], self::$data);
		$this->assertSame(['A', 'B', 'C', 'D'], $this->getTexts($svg, '//s:g[@class="lx"]/s:svg/s:text'));
	}

	public function testSankeyGroupsTheNamesOfEachColumnBeyondFive() : void {
		$data = [];
		foreach (['A' => 60, 'B' => 50, 'C' => 40, 'D' => 30, 'E' => 20, 'F' => 10] AS $name => $value) {
			$data[] = ['from' => $name, 'to' => 'X', 'value' => $value];
		}
		$svg = $this->render([
			'type' => 'sankey',
			'labels' => [['field' => 'from'], ['field' => 'to']],
			'datasets' => [['field' => 'value']]
		], $data);

		// the four largest names are drawn, and the rest are grouped into one node at the bottom of the column
		$this->assertSame(['A', 'B', 'C', 'D', 'Other', 'X'], $this->getTexts($svg, '//s:svg[contains(@class, "sl")]/s:text'));
	}

	public function testEveryDatasetDrawsTheRowsOfTheFirst() : void {
		$svg = $this->render([
			'type' => 'bar',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value', 'other' => 0.1], ['field' => 'value']]
		], self::$data);

		// three bars for each dataset, both total their values in the grouped row, which lists the rows it holds once
		$texts = $this->getTexts($svg, '//s:svg[@class="u"]/s:text');
		$this->assertCount(3, $this->getTexts($svg, '//s:g[@class="lx"]/s:svg/s:text'));
		$this->assertSame(2, \count(\array_keys($texts, '10', true)));
		$this->assertSame(1, \count(\array_keys($texts, 'C: 6', true)));
	}

	public function testPieSlicesUnderTwoPercentAreGroupedByDefault() : void {
		$svg = $this->render([
			'type' => 'pie',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		], [
			['label' => 'A', 'value' => 980],
			['label' => 'B', 'value' => 10],
			['label' => 'C', 'value' => 10]
		]);
		$this->assertSame(['A (98%)', 'Other (2%)'], $this->getTexts($svg, '//s:svg[contains(@class, "lx")]/s:text'));
	}

	public function testDecoratorIsGivenTheShareOfTheValue() : void {
		$shares = [];
		$this->render([
			'type' => 'pie',
			'labels' => ['field' => 'label', 'labels' => ['decorator' => function (mixed $value, context $context) use (&$shares) : string {
				if ($context->position === labelposition::axis) {
					$shares[$value] = $context->share;
				}
				return \strval($value);
			}]],
			'datasets' => [['field' => 'value']]
		], [
			['label' => 'A', 'value' => 75],
			['label' => 'B', 'value' => 25]
		]);
		$this->assertSame(['A' => 0.75, 'B' => 0.25], $shares);
	}

	/**
	 * Retrieves the text of each element matching an XPath query
	 *
	 * @param string $svg The rendered SVG
	 * @param string $query The XPath query, the SVG namespace is bound to the prefix s
	 * @return list<string> The text of each element
	 */
	protected function getTexts(string $svg, string $query) : array {
		$xpath = new \DOMXPath($this->assertValidSvg($svg));
		$xpath->registerNamespace('s', 'http://www.w3.org/2000/svg');
		return \array_values(\array_map(fn (\DOMNode $node) : string => $node->textContent, \iterator_to_array($xpath->query($query) ?: [])));
	}
}

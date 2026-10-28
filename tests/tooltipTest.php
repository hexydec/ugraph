<?php
declare(strict_types = 1);
use PHPUnit\Framework\TestCase;

final class tooltipTest extends TestCase {

	use svgAssertions;

	public function testHeadingIsSetOnTheTooltip() : void {
		$svg = $this->render([
			'type' => 'line',
			'labels' => ['field' => 'label'],
			'tooltip' => ['heading' => ['decorator' => fn (string $value) : string => 'Day '.$value]],
			'datasets' => [['field' => 'value']]
		], [
			['label' => 'A', 'value' => 10],
			['label' => 'B', 'value' => 20],
		]);
		$this->assertStringContainsString('>Day A<', $svg);
		$this->assertStringContainsString('>Day B<', $svg);
	}

	public function testComparisonIsChangeFromCompareValue() : void {
		$svg = $this->render([
			'type' => 'line',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value', 'comparefield' => 'previous', 'title' => 'Sales']]
		], [
			['label' => 'A', 'value' => 120, 'previous' => 100],
			['label' => 'B', 'value' => 50, 'previous' => 100],
		]);
		$this->assertStringContainsString('>+20.0%<', $svg);
		$this->assertStringContainsString('>-50.0%<', $svg);
	}

	public function testComparisonWithZeroCompareValue() : void {
		$svg = $this->render([
			'type' => 'line',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value', 'comparefield' => 'previous']]
		], [
			['label' => 'A', 'value' => 10, 'previous' => 0],
			['label' => 'B', 'value' => 20, 'previous' => 10],
		]);
		$this->assertStringContainsString('>0.0%<', $svg);
	}

	public function testValueWithoutTitleHasNoSeparator() : void {
		$svg = $this->render([
			'type' => 'line',
			'labels' => ['field' => 'label'],
			'datasets' => [['field' => 'value']]
		], [
			['label' => 'A', 'value' => 10],
			['label' => 'B', 'value' => 20],
		]);
		$this->assertStringContainsString('>10</text>', $svg);
		$this->assertStringNotContainsString(': 10', $svg);
	}

	public function testTooltipColoursAcceptStrings() : void {
		$svg = $this->render([
			'type' => 'line',
			'labels' => ['field' => 'label'],
			'tooltip' => ['color' => '#ff0000', 'background' => 'white'],
			'datasets' => [['field' => 'value']]
		], [
			['label' => 'A', 'value' => 10],
			['label' => 'B', 'value' => 20],
		]);
		$this->assertContains('#ff0000', $this->getAttributes($svg, '//s:svg[@class="u"]/s:rect', 'stroke'));
		$this->assertContains('white', $this->getAttributes($svg, '//s:svg[@class="u"]/s:rect', 'fill'));
	}
}

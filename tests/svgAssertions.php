<?php
declare(strict_types = 1);
use hexydec\ugraph\ugraph;

trait svgAssertions {

	/**
	 * Asserts that the output is a well-formed SVG document
	 *
	 * @param ?string $svg The rendered SVG
	 * @return \DOMDocument The parsed document, for further assertions
	 */
	protected function assertValidSvg(?string $svg) : \DOMDocument {
		$this->assertNotNull($svg, 'expected the chart to render');
		$doc = new \DOMDocument();
		$internal = \libxml_use_internal_errors(true);
		$loaded = $doc->loadXML($svg);
		$errors = \array_map(fn (\LibXMLError $error) : string => \trim($error->message), \libxml_get_errors());
		\libxml_clear_errors();
		\libxml_use_internal_errors($internal);
		$this->assertTrue($loaded, 'SVG is not well-formed XML: '.\implode(', ', $errors));
		$this->assertSame('svg', $doc->documentElement?->nodeName);
		return $doc;
	}

	/**
	 * Renders a chart, asserting the output is a well-formed SVG document
	 *
	 * @param array $config The chart configuration
	 * @param array $data The chart data
	 * @return string The rendered SVG
	 */
	protected function render(array $config, array $data) : string {
		$svg = (new ugraph($config))->draw($data);
		$this->assertValidSvg($svg);
		return $svg;
	}

	/**
	 * Retrieves the value of an attribute from each element matching an XPath query
	 *
	 * @param string $svg The rendered SVG
	 * @param string $query The XPath query, the SVG namespace is bound to the prefix s
	 * @param string $attribute The attribute to retrieve
	 * @return array<string> The attribute values
	 */
	protected function getAttributes(string $svg, string $query, string $attribute) : array {
		$xpath = new \DOMXPath($this->assertValidSvg($svg));
		$xpath->registerNamespace('s', 'http://www.w3.org/2000/svg');
		$values = [];
		foreach ($xpath->query($query) ?: [] AS $node) {
			if ($node instanceof \DOMElement) {
				$values[] = $node->getAttribute($attribute);
			}
		}
		return $values;
	}
}

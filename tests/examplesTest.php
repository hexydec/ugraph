<?php
declare(strict_types = 1);
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class examplesTest extends TestCase {

	use svgAssertions;

	/**
	 * Lists each JSON example
	 *
	 * @return array<string, array{0: string}> The example files, keyed by name
	 */
	public static function examples() : array {
		$files = [];
		foreach (\glob(\dirname(__DIR__).'/examples/*.json') ?: [] AS $file) {
			$files[\basename($file)] = [$file];
		}
		return $files;
	}

	#[DataProvider('examples')]
	public function testExampleRendersValidSvg(string $file) : void {
		$json = \json_decode((string) \file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
		$this->render($json['config'], $json['data']);
	}
}

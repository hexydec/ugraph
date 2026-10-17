<?php
declare(strict_types = 1);
use hexydec\ugraph\examples\catalogue;
use hexydec\ugraph\ugraph;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once \dirname(__DIR__).'/examples/autoload.php';

final class examplesTest extends TestCase {

	use svgAssertions;

	/**
	 * Lists each example in the gallery
	 *
	 * @return array<string, array{0: string}> The class or file of each example, keyed by its ID
	 */
	public static function examples() : array {
		$examples = [];
		foreach (catalogue::list() AS $items) {
			foreach ($items AS $id => $source) {
				$examples[$id] = [$source];
			}
		}
		return $examples;
	}

	/**
	 * Renders an example with the generated ID replaced, so the output can be compared between runs
	 *
	 * @param string $source The class or file of the example
	 * @return string The rendered SVG
	 */
	protected function renderExample(string $source) : string {
		$example = catalogue::get($source);
		$svg = (new ugraph($example['config']))->draw($example['data']);
		$this->assertValidSvg($svg);
		return (string) \preg_replace('/ugraph[0-9a-f]{13}/', 'ugraph', (string) $svg);
	}

	#[DataProvider('examples')]
	public function testExampleRendersValidSvg(string $source) : void {
		$this->renderExample($source);
	}

	#[DataProvider('examples')]
	public function testExampleMatchesSnapshot(string $source) : void {
		$id = (string) \array_search([$source], self::examples(), true);
		$file = __DIR__.'/snapshots/'.$id.'.svg';
		$svg = $this->renderExample($source);

		// write the snapshot when it does not exist or is being updated
		if (\getenv('UPDATE_SNAPSHOTS') || !\is_file($file)) {
			\file_put_contents($file, $svg);
			$this->markTestSkipped('Snapshot written to '.\basename($file));
		} else {
			$this->assertSame(\file_get_contents($file), $svg, 'The output of '.$id.' has changed, run the tests with UPDATE_SNAPSHOTS=1 to accept the change');
		}
	}

	public function testSameOutputOnEachDraw() : void {
		$example = catalogue::get(\hexydec\ugraph\examples\cartesian\axes::class);
		$chart = new ugraph($example['config']);
		$first = (string) \preg_replace('/ugraph[0-9a-f]{13}/', 'ugraph', (string) $chart->draw($example['data']));
		$second = (string) \preg_replace('/ugraph[0-9a-f]{13}/', 'ugraph', (string) $chart->draw($example['data']));
		$this->assertSame($first, $second);
	}
}

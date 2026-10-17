<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\line;

use hexydec\ugraph\config\{axislabels, chart, dataset, labelaxis};

/**
 * Downloads of each release, where each label links to its release notes
 */
class links {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, config: chart, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Linked labels',
			'description' => 'The href field links each label, and the tooltip heading, to a URL from the data.',
			'class' => 'ugraph-examples__item--half',
			'data' => [
				['release' => 'v1.0', 'downloads' => 820, 'url' => 'https://github.com/hexydec/ugraph/releases'],
				['release' => 'v1.1', 'downloads' => 1340, 'url' => 'https://github.com/hexydec/ugraph/releases'],
				['release' => 'v1.2', 'downloads' => 1205, 'url' => 'https://github.com/hexydec/ugraph/releases'],
				['release' => 'v2.0', 'downloads' => 2410, 'url' => 'https://github.com/hexydec/ugraph/releases'],
				['release' => 'v2.1', 'downloads' => 2980, 'url' => 'https://github.com/hexydec/ugraph/releases']
			],
			'config' => new chart(
				labels: new labelaxis(field: 'release', labels: new axislabels(hreffield: 'url')),
				datasets: [
					new dataset(title: 'Downloads', field: 'downloads')
				]
			)
		];
	}
}

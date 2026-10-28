<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\sankey;

use hexydec\ugraph\sankey;

/**
 * Where visitors to the pricing page came from and went next, including those who left
 */
class journey {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, chart: sankey, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Sankey chart of visitor journeys',
			'description' => 'A row stops at a column where its page is null, so visitors who left after a page do not flow on to the next column, which is shorter.',
			'data' => [
				['from' => 'Google', 'page' => 'Pricing', 'next' => 'Sign up', 'then' => 'Welcome', 'visits' => 420],
				['from' => 'Google', 'page' => 'Pricing', 'next' => 'Features', 'then' => 'Sign up', 'visits' => 260],
				['from' => 'Google', 'page' => 'Pricing', 'next' => 'Features', 'then' => null, 'visits' => 180],
				['from' => 'Google', 'page' => 'Pricing', 'next' => null, 'then' => null, 'visits' => 340],
				['from' => 'Homepage', 'page' => 'Pricing', 'next' => 'Sign up', 'then' => 'Welcome', 'visits' => 310],
				['from' => 'Homepage', 'page' => 'Pricing', 'next' => 'Contact', 'then' => null, 'visits' => 120],
				['from' => 'Homepage', 'page' => 'Pricing', 'next' => null, 'then' => null, 'visits' => 150],
				['from' => 'Newsletter', 'page' => 'Pricing', 'next' => 'Sign up', 'then' => 'Welcome', 'visits' => 140],
				['from' => 'Newsletter', 'page' => 'Pricing', 'next' => null, 'then' => null, 'visits' => 60]
			],
			'chart' => new sankey(
				attr: ['height' => 400],
				labels: [
					['field' => 'from', 'title' => 'Came from'],
					['field' => 'page', 'title' => 'Page'],
					['field' => 'next', 'title' => 'Next page'],
					['field' => 'then', 'title' => 'Then']
				],
				datasets: [['title' => 'Visits', 'field' => 'visits']]
			)
		];
	}
}

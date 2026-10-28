<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\{charttype, context, labelposition};

class pie extends circular {

	/** @var charttype The type of chart */
	public protected(set) charttype $type = charttype::pie;

	/**
	 * Labels the slices with their share of the total instead of drawing a legend, when they are not set
	 *
	 * @param mixed ...$options The options of the chart
	 */
	public function __construct(mixed ...$options) {

		// turn off the legend, as each slice is labelled
		$options['legend'] = [...['display' => false], ...$options['legend'] ?? []];

		// add the share of the total to each label
		$options['labels']['labels']['decorator'] ??= self::getPercentageDecorator();
		parent::__construct(...$options);
	}

	/**
	 * Creates the default label decorator, which adds the percentage of the total to each label, hiding the labels of slices under 2% around the chart
	 *
	 * @return \Closure The decorator
	 */
	public static function getPercentageDecorator() : \Closure {
		return function (mixed $value, ?context $context) : ?string {
			$share = $context?->share;
			$result = null;
			if ($share !== null && ($share >= 0.02 || $context->position !== labelposition::axis)) {
				$result = (\is_scalar($value) ? \strval($value) : '').' ('.\round($share * 100).'%)';
			}
			return $result;
		};
	}
}

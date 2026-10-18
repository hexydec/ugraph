<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * The configuration of a chart
 */
final readonly class chart extends options {

	/** @var array<string> The default colour palette */
	const COLORS = ['#1f396f', '#00713d', '#d62330', '#fb5d36', '#6b4598', '#f9bc5b', '#00b9ea'];

	/** @var non-empty-array<int|string, axis> The value axes, keyed by the name datasets use to refer to them */
	public array $axes;

	/** @var non-empty-array<int|string, dataset> The datasets to draw */
	public array $datasets;

	/**
	 * @param charttype $type The type of chart
	 * @param int $precision The number of decimal places coordinates are rounded to, fewer makes a smaller SVG
	 * @param array<int> $responsive The container widths in pixels at which alternate labels are hidden, halving them at each width
	 * @param font $font The default text settings
	 * @param array<string> $colors The colours datasets are given when they do not set their own
	 * @param attributes $attr The attributes of the outer SVG element
	 * @param legend $legend The legend
	 * @param tooltip $tooltip The tooltips
	 * @param labelaxis $labels The labels axis, which positions each row of data
	 * @param array<int|string, axis> $axes The value axes, keyed by the name datasets use to refer to them, a single axis when empty
	 * @param array<int|string, dataset> $datasets The datasets to draw, a single dataset of the row values when empty
	 * @param int $radius The size of the hole in the middle of a pie chart as a percentage, making it a doughnut
	 * @param sankey $sankey The columns of a sankey chart
	 */
	public function __construct(
		public charttype $type = charttype::cartesian,
		#[range(min: 0)] public int $precision = 2,
		#[listof('int'), range(min: 1)] public array $responsive = [1000, 600],
		#[key('config')] public font $font = new font(),
		#[listof('string'), notempty] public array $colors = self::COLORS,
		public attributes $attr = new attributes(),
		public legend $legend = new legend(),
		#[key('tooltips')] public tooltip $tooltip = new tooltip(),
		public labelaxis $labels = new labelaxis(),
		#[listof(axis::class)] array $axes = [],
		#[listof(dataset::class)] array $datasets = [],
		#[range(min: 0, max: 100)] public int $radius = 0,
		public sankey $sankey = new sankey()
	) {
		$this->axes = $axes ?: [new axis()];
		$this->datasets = $datasets ?: [new dataset()];
		validator::validate($this);
	}
}

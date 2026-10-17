<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * The labels axis, which positions each row of data, the x-axis of a cartesian chart
 */
final readonly class labelaxis extends axis {

	/**
	 * @param string|int|null $field The field in the data to label each row with, or null to use the row value or index
	 * @param position $position The edge of the chart the axis is drawn on
	 * @param valuetype $type Whether each row is a category, or is positioned by the numeric value of the field
	 * @param bool $display Whether to draw the axis
	 * @param ?float $min The minimum value of the axis, calculated from the data when not set
	 * @param ?float $max The maximum value of the axis, calculated from the data when not set
	 * @param ?float $steps The interval between each value on the axis, calculated when not set
	 * @param int $lines The maximum number of labels to show
	 * @param bool $reverse Whether the axis runs from its maximum to its minimum
	 * @param title|string|null $title The title of the axis, or its text
	 * @param axislabels $labels The labels drawn along the axis
	 * @param axistooltip $tooltip The heading of each tooltip
	 * @param ticks $ticks The tick marks drawn along the axis
	 * @param grid $grid The grid lines drawn from the axis
	 */
	public function __construct(
		public string|int|null $field = null,
		position $position = position::bottom,
		valuetype $type = valuetype::labels,
		bool $display = true,
		?float $min = null,
		?float $max = null,
		?float $steps = null,
		int $lines = 30,
		bool $reverse = false,
		title|string|null $title = null,
		axislabels $labels = new axislabels(),
		axistooltip $tooltip = new axistooltip(),
		ticks $ticks = new ticks(),
		grid $grid = new grid()
	) {
		parent::__construct($position, $type, $display, $min, $max, $steps, $lines, $reverse, $title, $labels, $tooltip, $ticks, $grid);
	}
}

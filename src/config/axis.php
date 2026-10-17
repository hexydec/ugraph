<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * A value axis, which datasets are plotted against
 */
readonly class axis extends options {

	/** @var title The title of the axis */
	public title $title;

	/**
	 * @param position $position The edge of the chart the axis is drawn on
	 * @param ?valuetype $type The type of value the axis represents, detected from the data when not set
	 * @param bool $display Whether to draw the axis
	 * @param ?float $min The minimum value of the axis, calculated from the data when not set
	 * @param ?float $max The maximum value of the axis, calculated from the data when not set
	 * @param ?float $steps The interval between each value on the axis, calculated when not set
	 * @param int $lines The number of lines to aim for when calculating the steps
	 * @param bool $reverse Whether the axis runs from its maximum to its minimum
	 * @param title|string|null $title The title of the axis, or its text
	 * @param axislabels $labels The labels drawn along the axis
	 * @param axistooltip $tooltip The heading of each tooltip, only used by the labels axis
	 * @param ticks $ticks The tick marks drawn along the axis
	 * @param grid $grid The grid lines drawn from the axis
	 */
	public function __construct(
		public position $position = position::left,
		public ?valuetype $type = null,
		public bool $display = true,
		public ?float $min = null,
		public ?float $max = null,
		#[range(min: 0, exclusive: true)] public ?float $steps = null,
		#[range(min: 2)] public int $lines = 11,
		public bool $reverse = false,
		title|string|null $title = null,
		public axislabels $labels = new axislabels(),
		public axistooltip $tooltip = new axistooltip(),
		public ticks $ticks = new ticks(),
		public grid $grid = new grid()
	) {
		$this->title = \is_string($title) ? new title(text: $title) : ($title ?? new title());
		validator::validate($this);
	}
}

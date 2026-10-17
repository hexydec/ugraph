<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

use hexydec\ugraph\colour;

/**
 * A series of values from the data, drawn as a line, bars, a radar area or pie slices
 */
final readonly class dataset extends options {

	/** @var ?colour The line or border colour, picked from the chart colours when not set */
	public ?colour $color;

	/** @var colour|true|null The fill colour, true to derive it from the colour, or null for no fill */
	public colour|true|null $background;

	/** @var ?colour The line colour of the comparison data, a faded version of the colour when not set */
	public ?colour $comparecolor;

	/** @var ?colour The fill colour of the comparison data, or null for no fill */
	public ?colour $comparebackground;

	/**
	 * @param ?datasettype $type How the dataset is drawn, set by the chart type when not set
	 * @param ?string $title The name of the dataset, shown in the legend and tooltips
	 * @param string|int|null $field The field in the data containing the values, or null when each row is a value
	 * @param string|int|null $rangefield The field containing the other end of a range, drawn as a band or a floating bar
	 * @param string|int|null $comparefield The field containing values to compare against, such as the previous period
	 * @param string|int|null $comparerangefield The field containing the other end of the comparison range
	 * @param int|string $axis The key of the axis to plot the dataset against
	 * @param colour|string|array<mixed>|null $color The line or border colour, picked from the chart colours when not set
	 * @param ?int $width The line or border width in pixels, set by the dataset type when not set
	 * @param array<float>|int|float|null $dash The dash pattern of the line, as a length or a list of lengths
	 * @param colour|string|array<mixed>|bool|null $background The fill colour, true to derive it from the colour, or null or false for no fill
	 * @param colour|string|array<mixed>|null $comparecolor The line colour of the comparison data, a faded version of the colour when not set
	 * @param ?int $comparewidth The line width of the comparison data in pixels
	 * @param array<float>|int|float|null $comparedash The dash pattern of the comparison line
	 * @param colour|string|array<mixed>|null $comparebackground The fill colour of the comparison data, or null for no fill
	 * @param ?float $animation The duration of the drawing animation in seconds, or null for no animation
	 * @param \Closure|false|null $decorator Formats each value, receiving the value and a context object, numbers are formatted when not set, false shows values as they are
	 * @param int $spacing The gap in pixels between the rings of a multi-dataset pie chart
	 * @param ?float $gap The share of each label's space left empty between its bars and the next label's, set by the dataset type when not set
	 * @param points $points The markers drawn at each data point
	 */
	public function __construct(
		public ?datasettype $type = null,
		public ?string $title = null,
		public string|int|null $field = null,
		public string|int|null $rangefield = null,
		public string|int|null $comparefield = null,
		public string|int|null $comparerangefield = null,
		public int|string $axis = 0,
		colour|string|array|null $color = null,
		#[range(min: 0)] public ?int $width = null,
		#[listof('float'), range(min: 0)] public array|int|float|null $dash = null,
		colour|string|array|bool|null $background = true,
		colour|string|array|null $comparecolor = null,
		#[range(min: 0)] public ?int $comparewidth = 2,
		#[listof('float'), range(min: 0)] public array|int|float|null $comparedash = [6, 3],
		colour|string|array|null $comparebackground = null,
		#[range(min: 0)] public ?float $animation = 0.5,
		public \Closure|false|null $decorator = null,
		#[range(min: 0)] public int $spacing = 0,
		#[range(min: 0, max: 0.9)] public ?float $gap = null,
		public points $points = new points()
	) {
		$this->color = colour::from($color);
		$this->background = \is_bool($background) ? ($background ?: null) : colour::from($background);
		$this->comparecolor = colour::from($comparecolor);
		$this->comparebackground = colour::from($comparebackground);
		validator::validate($this);
	}
}

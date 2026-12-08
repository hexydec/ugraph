<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\{exception, labelposition};

/**
 * A series of values from the data, each type of dataset is drawn by a class that extends it
 */
class dataset {

	/**
	 * @var bool Whether the chart needs spacing left and right of the tick
	 */
	const SPACE = false;

	/**
	 * @var bool Whether each value is coloured from the chart colours by its label, instead of in the colour of the dataset
	 */
	const COLOURVALUES = false;

	/** @var ?string The name of the dataset, shown in the legend and tooltips */
	public protected(set) ?string $title = null;

	/** @var string|int|null The field in the data containing the values, or null when each row is a value */
	public protected(set) string|int|null $field = null;

	/** @var string|int|null The field containing the other end of a range, drawn as a band or a floating bar */
	public protected(set) string|int|null $rangefield = null;

	/** @var string|int|null The field containing values to compare against, such as the previous period */
	public protected(set) string|int|null $comparefield = null;

	/** @var string|int|null The field containing the other end of the comparison range */
	public protected(set) string|int|null $comparerangefield = null;

	/** @var int|string The key of the axis to plot the dataset against */
	public protected(set) int|string $axis = 0;

	/** @var colour The line or border colour, picked from the chart colours when not set */
	public protected(set) colour $color;

	/** @var int The line or border width in pixels */
	public protected(set) int $width = 2;

	/** @var array<int|float>|int|float|null The dash pattern of the line, as a length or a list of lengths, solid when not set */
	public protected(set) array|int|float|null $dash = null;

	/** @var ?colour The fill colour, derived from the colour by the dataset type when not set, false for no fill */
	public protected(set) ?colour $background = null;

	/** @var ?colour The line colour of the comparison data, derived from the colour by the dataset type when not set, false for no line */
	public protected(set) ?colour $comparecolor = null;

	/** @var int The line width of the comparison data in pixels */
	public protected(set) int $comparewidth = 2;

	/** @var array<int|float>|int|float|null The dash pattern of the comparison line, false for a solid line */
	public protected(set) array|int|float|null $comparedash = [6, 3];

	/** @var ?colour The fill colour of the comparison data, none when not set */
	public protected(set) ?colour $comparebackground = null;

	/** @var \Closure Formats each value, receiving the value and a context object, numbers are formatted with thousand separators when not set, false to show values as they are */
	public protected(set) \Closure $decorator;

	/** @var array<string, mixed> The options of the highlight drawn at each data point, parsed by each point, which works out the ones not set */
	public protected(set) array $points = [];

	/** @var ?float The duration of the drawing animation in seconds, false for no animation */
	public protected(set) ?float $animation = 0.5;

	/** @var float The share of the total under which rows are grouped into one at the end, 0 to draw every row, set by the first dataset for all of them */
	public protected(set) float $other = 0;

	/** @var int The most rows drawn, counting the grouped row, the rest are grouped into one at the end, 0 for no limit, set by the first dataset for all of them */
	public protected(set) int $otherlimit = 0;

	/** @var string The label of the grouped row */
	public protected(set) string $othertitle = 'Other';

	/** @var int The most grouped rows listed in the tooltip of the grouped row */
	public protected(set) int $otheritems = 10;

	/** @var string The line ending the list when more rows are grouped than are listed, where %d is the number not listed */
	public protected(set) string $othermore = '+%d more';

	/** @var data The data the dataset is drawn from, with any small rows grouped into one */
	public protected(set) data $data;

	/** @var colour The colour the line or border is drawn in, which a dataset type may shade differently from its colour */
	public protected(set) colour $border;

	/** @var ?axis The axis the dataset is plotted against */
	public protected(set) ?axis $axisobj = null;

	/** @var int|float|null|false Minimum value across all data points, null when there are none, false until it is worked out */
	protected int|float|null|false $min = false;

	/** @var int|float|null|false Maximum value across all data points, null when there are none, false until it is worked out */
	protected int|float|null|false $max = false;

	/** @var array<int, mixed> Calculated data points, typed by each subclass */
	protected array $cached = [];

	/** @var array<int, mixed> Calculated comparison data points, typed by each subclass */
	protected array $comparecached = [];

	/** @var int|float|false The total of the values above 0, which the share of each value is worked out from, false until it is worked out */
	protected int|float|false $sum = false;

	/** @var ?int The index of the row the small rows are grouped into, or null when none are */
	public protected(set) ?int $grouprow = null;

	/** @var ?data The rows grouped into that row, largest first, or null when none are */
	public protected(set) ?data $grouped = null;

	/** @var array<string|int, int> The position in the chart colours of each label, in the order they are first coloured */
	protected array $names = [];

	/**
	 * Parses the options of the dataset, and binds it to the data
	 *
	 * @param graph $graph The parent graph object
	 * @param data $data The data object containing the dataset values
	 * @param colour $palette The colour picked from the chart colours, used when the dataset does not set its own
	 * @param int $index The index of this dataset within the chart
	 * @param int $total The number of datasets in the chart
	 * @param int $slot The position of the dataset amongst the datasets drawn beside each value, such as bars
	 * @param int $slots The number of datasets drawn beside each value
	 * @param ?string $title The name of the dataset, shown in the legend and tooltips
	 * @param string|int|null $field The field in the data containing the values
	 * @param string|int|null $rangefield The field containing the other end of a range
	 * @param string|int|null $comparefield The field containing values to compare against
	 * @param string|int|null $comparerangefield The field containing the other end of the comparison range
	 * @param int|string|null $axis The key of the axis to plot the dataset against
	 * @param colour|string|array<mixed>|null $color The line or border colour
	 * @param ?int $width The line or border width in pixels
	 * @param array<int|float>|int|float|false|null $dash The dash pattern of the line, false for a solid line
	 * @param colour|string|array<mixed>|bool|null $background The fill colour, false for no fill
	 * @param colour|string|array<mixed>|false|null $comparecolor The line colour of the comparison data, false for no line
	 * @param ?int $comparewidth The line width of the comparison data in pixels
	 * @param array<int|float>|int|float|false|null $comparedash The dash pattern of the comparison line, false for a solid line
	 * @param colour|string|array<mixed>|false|null $comparebackground The fill colour of the comparison data, false for no fill
	 * @param \Closure|false|null $decorator Formats each value, false to show values as they are
	 * @param ?array<string, mixed> $points The markers drawn at each data point
	 * @param float|false|null $animation The duration of the drawing animation in seconds, false for no animation
	 * @param ?float $other The share of the total under which rows are grouped into one at the end, 0 to draw every row
	 * @param ?int $otherlimit The most rows drawn, counting the grouped row, 0 for no limit
	 * @param ?string $othertitle The label of the grouped row
	 * @param ?int $otheritems The most grouped rows listed in the tooltip of the grouped row
	 * @param ?string $othermore The line ending the list when more rows are grouped than are listed, where %d is the number not listed
	 * @throws exception When an option has an invalid value
	 */
	public function __construct(
		public readonly graph $graph,
		data $data,
		colour $palette,
		public readonly int $index = 0,
		public readonly int $total = 1,
		public readonly int $slot = 0,
		public readonly int $slots = 1,
		?string $title = null,
		string|int|null $field = null,
		string|int|null $rangefield = null,
		string|int|null $comparefield = null,
		string|int|null $comparerangefield = null,
		int|string|null $axis = null,
		colour|string|array|null $color = null,
		?int $width = null,
		array|int|float|false|null $dash = null,
		colour|string|array|bool|null $background = null,
		colour|string|array|false|null $comparecolor = null,
		?int $comparewidth = null,
		array|int|float|false|null $comparedash = null,
		colour|string|array|false|null $comparebackground = null,
		\Closure|false|null $decorator = null,
		?array $points = null,
		float|false|null $animation = null,
		?float $other = null,
		?int $otherlimit = null,
		?string $othertitle = null,
		?int $otheritems = null,
		?string $othermore = null
	) {

		// parse the options
		if ($title !== null) {
			$this->title = $title;
		}
		if ($field !== null) {
			$this->field = $field;
		}
		if ($rangefield !== null) {
			$this->rangefield = $rangefield;
		}
		if ($comparefield !== null) {
			$this->comparefield = $comparefield;
		}
		if ($comparerangefield !== null) {
			$this->comparerangefield = $comparerangefield;
		}
		if ($axis !== null) {
			$this->axis = $axis;
		}
		$this->color = colour::from($color) ?? $palette;
		if ($width !== null) {
			$this->width = exception::range('width', $width, 0);
		}
		if ($dash !== null) {
			$this->dash = $dash === false ? null : exception::range('dash', $dash, 0);
		}
		if ($background !== null) {
			$this->background = \is_bool($background) ? null : colour::from($background);
		}
		if ($comparecolor !== null) {
			$this->comparecolor = $comparecolor === false ? null : colour::from($comparecolor);
		}
		if ($comparewidth !== null) {
			$this->comparewidth = exception::range('comparewidth', $comparewidth, 0);
		}
		if ($comparedash !== null) {
			$this->comparedash = $comparedash === false ? null : exception::range('comparedash', $comparedash, 0);
		}
		if ($comparebackground !== null) {
			$this->comparebackground = $comparebackground === false ? null : colour::from($comparebackground);
		}
		$this->decorator = $decorator === false ? graph::getTextDecorator() : ($decorator ?? self::getNumberDecorator());
		$this->points = [...$this->points, ...$points ?? []];
		if ($animation !== null) {
			$this->animation = $animation === false ? null : exception::range('animation', $animation, 0);
		}
		$this->border = $this->color;
		if ($other !== null) {
			$this->other = exception::range('other', $other, 0, 1);
		}
		if ($otherlimit !== null) {
			$this->otherlimit = exception::range('otherlimit', $otherlimit, 0);
		}
		if ($othertitle !== null) {
			$this->othertitle = $othertitle;
		}
		if ($otheritems !== null) {
			$this->otheritems = exception::range('otheritems', $otheritems, 0);
		}
		if ($othermore !== null) {
			$this->othermore = $othermore;
		}

		// the first dataset groups the small rows, and the datasets after it are given its rows
		$this->data = $index === 0 ? $this->group($data) : $data;
	}

	/**
	 * Creates the decorator datasets use when none is set, which formats numbers with thousand separators, keeping their decimal places
	 *
	 * @return \Closure The decorator
	 */
	public static function getNumberDecorator() : \Closure {
		return function (int|float|null $value) : ?string {
			$result = null;
			if ($value !== null) {
				$dec = \strpos(\strrev(\strval($value)), '.');
				$result = \number_format($value, $dec !== false ? $dec : 0);
			}
			return $result;
		};
	}

	/**
	 * Retrieves the smallest value, spanning the values and the comparison values so both fit on the axis
	 *
	 * @return int|float|null The smallest value, or null when there are no values
	 * @throws exception When a value is not a number
	 */
	public function getMin() : int|float|null {
		if ($this->min === false) {
			$min = \array_filter([
				$this->data->min($this->field, $this->rangefield),
				$this->comparefield !== null ? $this->data->min($this->comparefield, $this->comparerangefield) : null
			], fn (int|float|null $value) : bool => $value !== null);
			$this->min = $min ? \min($min) : null;
		}
		return $this->min;
	}

	/**
	 * Retrieves the largest value, spanning the values and the comparison values so both fit on the axis
	 *
	 * @return int|float|null The largest value, or null when there are no values
	 * @throws exception When a value is not a number
	 */
	public function getMax() : int|float|null {
		if ($this->max === false) {
			$max = \array_filter([
				$this->data->max($this->field, $this->rangefield),
				$this->comparefield !== null ? $this->data->max($this->comparefield, $this->comparerangefield) : null
			], fn (int|float|null $value) : bool => $value !== null);
			$this->max = $max ? \max($max) : null;
		}
		return $this->max;
	}

	/**
	 * Retrieves the total of the values above 0, which the share of each value is worked out from
	 *
	 * @return int|float The total
	 * @throws exception When a value is not a number
	 */
	public function getSum() : int|float {
		if ($this->sum === false) {
			$this->sum = \array_sum(\array_filter($this->data->get($this->field, null, null, true), fn (int|float|null $value) : bool => $value > 0));
		}
		return $this->sum;
	}

	/**
	 * Creates a fill that fades from a colour to transparent
	 *
	 * @param colour $colour The colour to fade
	 * @return colour The gradient, or the colour when it is itself a gradient
	 */
	protected static function getFade(colour $colour) : colour {
		$value = $colour->colour;
		return \is_string($value) ? new colour([
			['color' => $value, 'opacity' => 0.3, 'offset' => '0%'],
			['color' => $value, 'opacity' => 0, 'offset' => '100%']
		]) : $colour;
	}

	/**
	 * Creates a faded version of a colour
	 *
	 * @param colour $colour The colour to fade
	 * @param float $opacity The opacity of the faded colour
	 * @return colour The faded colour, or the colour when it is a gradient
	 */
	protected static function getFaded(colour $colour, float $opacity) : colour {
		$value = $colour->colour;
		return \is_string($value) ? new colour($value, $opacity) : $colour;
	}

	/**
	 * Picks the items to group into one, those under the share of the total and those beyond the most drawn, where there is more than one of them
	 *
	 * @param array<int|string, int|float> $values The value of each item
	 * @return array<int|string, int|float> The values of the items to group keyed as given, largest first, or none
	 */
	protected function getSmall(array $values) : array {
		$total = \array_sum($values);
		$count = \count($values);
		$keep = $this->otherlimit > 0 && $count > $this->otherlimit ? $this->otherlimit - 1 : $count;
		\arsort($values);

		// pick the items beyond those kept and those under the share, largest first
		$small = [];
		$n = 0;
		foreach ($values AS $key => $value) {
			if ($n++ >= $keep || ($total > 0 && $value / $total < $this->other)) {
				$small[$key] = $value;
			}
		}
		return \count($small) > 1 ? $small : [];
	}

	/**
	 * Groups the rows under the share of the total, and those beyond the most drawn, into one at the end, totalling the values of every dataset so they all draw the same rows
	 *
	 * @param data $data The chart data
	 * @return data The data with the small rows grouped
	 */
	protected function group(data $data) : data {
		$label = $this->graph->labels[0]['field'] ?? null;
		$field = $this->field;
		if (($this->other > 0 || $this->otherlimit > 0) && $label !== null && $field !== null) {

			// pick the rows to group by their value
			$rows = $data->get(null);
			$small = $this->getSmall(\array_map(fn (int|float|null $value) : int|float => $value ?? 0, $data->get($field, null, null, true)));

			// total each field of the small rows into one row at the end, keeping them largest first
			if ($small) {
				$grouped = \array_map(fn (int|string $key) : array => $rows[$key], \array_keys($small));
				$keep = \array_values(\array_diff_key($rows, $small));
				$other = [$label => $this->othertitle];
				foreach ($this->graph->datasets AS $set) {
					foreach ([$set['field'] ?? null, $set['comparefield'] ?? null] AS $key) {
						if (\is_string($key) || \is_int($key)) {
							$values = \array_filter(\array_intersect_key($data->get($key, null, null, true), $small), fn (int|float|null $value) : bool => $value !== null);
							$other[$key] = $values ? \array_sum($values) : null;
						}
					}
				}
				$this->grouped = new data($grouped);
				$this->grouprow = \count($keep);
				$keep[] = $other;
				$data = new data($keep);
			}
		}
		return $data;
	}

	/**
	 * Retrieves the colour of a value, which is the fill of the dataset, or a colour from the chart colours picked by the label of the value when the dataset colours its values
	 *
	 * @param int $i The index of the row
	 * @param axis $labels The labels axis, which labels the row
	 * @return ?colour The colour, or null for no fill
	 */
	public function getBackgroundAt(int $i, axis $labels) : ?colour {
		$colour = $this->background;
		if (static::COLOURVALUES) {
			$field = $labels->sets[0]->field;

			// colour each label by where it first appears in the data
			if (!$this->names) {
				for ($n = 0; $n < $this->data->length; $n++) {
					$this->getValueColour(($field !== null ? $labels->getValue($n, $field) : null) ?? $n);
				}
			}
			$colour = $this->getValueColour(($field !== null ? $labels->getValue($i, $field) : null) ?? $i);
		}
		return $colour;
	}

	/**
	 * Picks a colour from the chart colours for a label, in the order the labels are first coloured, so a label keeps its colour wherever it is drawn
	 *
	 * @param string|int $name The label
	 * @return colour The colour
	 */
	public function getValueColour(string|int $name) : colour {
		$this->names[$name] ??= \count($this->names);
		return $this->graph->getColour($this->names[$name]);
	}

	/**
	 * Binds the dataset to the axis it is plotted against
	 *
	 * @param axis $axis The axis
	 * @return void
	 */
	public function bind(axis $axis) : void {
		$this->axisobj = $axis;
	}

	/**
	 * Retrieves the axis the dataset is plotted against
	 *
	 * @return axis The axis
	 * @throws \LogicException When the dataset refers to an axis that does not exist
	 */
	public function getAxis() : axis {
		return $this->axisobj ?? throw new \LogicException('Dataset '.$this->index.' refers to axis "'.$this->axis.'", which does not exist');
	}

	/**
	 * Retrieves the data value at the specified index.
	 *
	 * @param ?int $i The data index to retrieve, or null for all
	 * @param bool $compare Whether to retrieve comparison data
	 * @param bool $numeric Whether the values are numbers, which converts numeric strings and rejects anything else
	 * @return mixed The data value at the given index, or false if the index does not exist
	 * @throws exception When the values are numeric and one is not a number
	 */
	public function get(?int $i = null, bool $compare = false, bool $numeric = true) : mixed {
		return $this->data->get($compare ? $this->comparefield : $this->field, $compare ? $this->comparerangefield : $this->rangefield, $i, $numeric);
	}

	/**
	 * Formats a data value with the decorator of the dataset
	 *
	 * @param int $i The data index to decorate
	 * @param bool $compare Whether to decorate comparison data
	 * @return ?string The decorated string value, or null
	 */
	public function decorate(int $i, bool $compare = false) : ?string {
		$value = $this->get($i, $compare);
		$main = $this->get($i);
		$sum = $this->getSum();
		$share = $main !== null && !\is_array($main) && $sum > 0 ? $main / $sum : null;
		return graph::decorate($value === false ? null : $value, $this->decorator, graph::context($this->data, $i, labelposition::tooltip, $share));
	}

	/**
	 * Retrieves the point objects for the dataset
	 *
	 * @param axis $labels The labels axis object
	 * @param bool $compare Whether to retrieve comparison points
	 * @return array<datapoint>|false The point objects, or false if there are none
	 */
	public function getPoints(axis $labels, bool $compare = false) : array|false {
		return false;
	}

	/**
	 * Draws the dataset
	 *
	 * @param axis $labels The labels axis object
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @param bool $compare Whether to draw the comparison data
	 * @return ?string The rendered SVG, or null if there is nothing to draw
	 */
	public function drawGraph(axis $labels, array &$defs = [], bool $compare = false) : ?string {
		return null;
	}

	/**
	 * Draws the animation of an attribute from the value it starts at, beginning once the datasets before it have animated, and staggered by its step through the shapes of the dataset
	 *
	 * @param string $from The value to animate from
	 * @param string $to The value to animate to
	 * @param string $attribute The name of the attribute to animate
	 * @param int $step The position of the shape amongst the shapes of the dataset that animate in turn
	 * @param int $steps The number of shapes that animate in turn
	 * @return ?string The animate element, or null when animation is off
	 */
	public function drawAnimation(string $from, string $to, string $attribute = 'd', int $step = 0, int $steps = 1) : ?string {
		$duration = $this->animation;
		$animation = null;
		if ($duration !== null) {
			$begin = \round($this->index * $duration + $step * $duration / $steps, 3);
			$animation = graph::tag('animate', [
				'attributeName' => $attribute,
				'dur' => $duration.'s',
				'values' => $from.';'.$to,
				'fill' => 'freeze',
				'calcMode' => 'spline',
				'keySplines' => '0 0.25 0.25 1',
				'begin' => $begin ? $begin.'s' : null
			]);
		}
		return $animation;
	}

	/**
	 * Converts a dash pattern to an SVG attribute value
	 *
	 * @param array<int|float>|int|float|null $dash The dash pattern
	 * @param float $scale A multiplier for each length
	 * @return ?string The dash pattern attribute, or null for a solid line
	 */
	public static function getDash(array|int|float|null $dash, float $scale = 1) : ?string {
		return $dash === null ? null : \implode(' ', \array_map(fn (int|float $item) : float => $item * $scale, \is_array($dash) ? $dash : [$dash]));
	}
}

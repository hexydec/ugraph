<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\{valuetype, labelposition};

class dataset {

	/**
	 * @var bool Whether the chart needs spacing left and right of the tick
	 */
	const SPACE = false;

	/** @var valuetype Whether the values of the dataset are categories or numbers, detected from the first value */
	public private(set) valuetype $type = valuetype::number;

	/** @var ?axis The axis the dataset is plotted against */
	public private(set) ?axis $axis = null;

	/** @var float|int|null Minimum value across all data points */
	public private(set) float|int|null $min = null;

	/** @var float|int|null Maximum value across all data points */
	public private(set) float|int|null $max = null;

	/** @var int The line or border width in pixels */
	public private(set) int $width;

	/** @var colour The colour the line or border is drawn in, which a dataset type may shade differently from its colour */
	public private(set) colour $border;

	/** @var ?colour The fill colour, or null for no fill */
	public private(set) ?colour $background;

	/** @var ?colour The line colour of the comparison data */
	public private(set) ?colour $comparecolor;

	/** @var ?colour The fill colour of the comparison data */
	public private(set) ?colour $comparebackground;

	/** @var ?colour The fill colour of the points */
	public private(set) ?colour $pointbackground;

	/** @var ?\Closure Formats each value */
	public private(set) ?\Closure $decorator;

	/** @var array<int, mixed> Calculated data points, typed by each subclass */
	protected array $points = [];

	/** @var array<int, mixed> Calculated comparison data points, typed by each subclass */
	protected array $comparepoints = [];

	/**
	 * Initialises the dataset with graph configuration and data.
	 *
	 * @param graph $graph The parent graph object
	 * @param config\dataset $config The dataset configuration
	 * @param data $data The data object containing the dataset values
	 * @param colour $color The line or border colour, from the config or the chart palette
	 * @param int $index The index of this dataset within the chart
	 * @param int $total The number of datasets in the chart
	 */
	public function __construct(
		public readonly graph $graph,
		public readonly config\dataset $config,
		public readonly data $data,
		public readonly colour $color,
		public readonly int $index = 0,
		public readonly int $total = 1
	) {

		// resolve the settings that default to values derived from the dataset type and colour
		$this->width = $config->width ?? $this->getDefaultWidth();
		$this->background = $config->background === true ? $this->getDefaultBackground() : $config->background;
		$this->border = $this->getBorderColour();
		$this->comparecolor = $config->comparecolor ?? $this->getDefaultCompareColor();
		$this->comparebackground = $config->comparebackground;
		$this->pointbackground = $config->points->background ?? $this->getDefaultPointBackground();
		$this->decorator = $config->decorator === false ? null : ($config->decorator ?? $this->getDefaultDecorator());

		// bind data, comparison data is plotted on an axis that includes zero
		if ($data->length) {
			if ($config->comparefield !== null) {
				$callback = fn (int|float|null $value) : bool => $value !== null;
				$this->min = \min(0, ...\array_filter([$data->min($config->field, $config->rangefield), $data->min($config->comparefield, $config->comparerangefield)], $callback));
				$this->max = \max(0, ...\array_filter([$data->max($config->field, $config->rangefield), $data->max($config->comparefield, $config->comparerangefield)], $callback));
			} else {
				$this->min = $data->min($config->field, $config->rangefield);
				$this->max = $data->max($config->field, $config->rangefield);
			}
		}

		// set type
		$value = $this->get(0);
		if (\is_string($value)) {
			$this->type = valuetype::labels;
		}
	}

	/**
	 * Retrieves the colour the line or border is drawn in
	 *
	 * @return colour The border colour
	 */
	protected function getBorderColour() : colour {
		return $this->color;
	}

	/**
	 * Retrieves the default line or border width, when the config does not set it
	 *
	 * @return int The width in pixels
	 */
	protected function getDefaultWidth() : int {
		return 2;
	}

	/**
	 * Retrieves the default fill colour, when the config does not set it
	 *
	 * @return ?colour The fill colour, or null for no fill
	 */
	protected function getDefaultBackground() : ?colour {
		return null;
	}

	/**
	 * Retrieves the default line colour of the comparison data, when the config does not set it
	 *
	 * @return ?colour The line colour
	 */
	protected function getDefaultCompareColor() : ?colour {
		return null;
	}

	/**
	 * Retrieves the default fill colour of the points, when the config does not set it
	 *
	 * @return ?colour The fill colour
	 */
	protected function getDefaultPointBackground() : ?colour {
		return $this->color;
	}

	/**
	 * Creates a fill that fades from the dataset colour to transparent
	 *
	 * @return colour The gradient, or the dataset colour when it is itself a gradient
	 */
	protected function getFade() : colour {
		$colour = $this->color->colour;
		return \is_string($colour) ? new colour([
			['color' => $colour, 'opacity' => 0.3, 'offset' => '0%'],
			['color' => $colour, 'opacity' => 0, 'offset' => '100%']
		]) : $this->color;
	}

	/**
	 * Creates a faded version of the dataset colour
	 *
	 * @param float $opacity The opacity of the faded colour
	 * @return colour The faded colour, or the dataset colour when it is a gradient
	 */
	protected function getFaded(float $opacity) : colour {
		$colour = $this->color->colour;
		return \is_string($colour) ? new colour($colour, $opacity) : $this->color;
	}

	/**
	 * Retrieves the default decorator, which formats numbers with thousand separators, keeping their decimal places
	 *
	 * @return \Closure The decorator
	 */
	protected function getDefaultDecorator() : \Closure {
		return function (mixed $value) : ?string {
			$result = $value === null ? null : \strval($value);
			if (\is_int($value) || \is_float($value)) {
				$dec = \strpos(\strrev(\strval($value)), '.');
				$result = \number_format($value, $dec !== false ? $dec : 0);
			}
			return $result;
		};
	}

	/**
	 * Retrieves the fill colour of a data point, which dataset types that colour each point differently override
	 *
	 * @param int $i The index of the data point
	 * @return ?colour The fill colour, or null for no fill
	 */
	public function getBackgroundAt(int $i) : ?colour {
		return $this->background;
	}

	/**
	 * Binds the dataset to the axis it is plotted against
	 *
	 * @param axis $axis The axis
	 * @return void
	 */
	public function bind(axis $axis) : void {
		$this->axis = $axis;
	}

	/**
	 * Retrieves the axis the dataset is plotted against
	 *
	 * @return axis The axis
	 * @throws \LogicException When the dataset refers to an axis that does not exist
	 */
	protected function getAxis() : axis {
		return $this->axis ?? throw new \LogicException('Dataset '.$this->index.' refers to axis "'.$this->config->axis.'", which does not exist');
	}

	/**
	 * Retrieves the data value at the specified index.
	 *
	 * @param ?int $i The data index to retrieve, or null for all
	 * @param bool $compare Whether to retrieve comparison data
	 * @return mixed The data value at the given index, or false if the index does not exist
	 */
	public function get(?int $i = null, bool $compare = false) : mixed {
		$config = $this->config;
		return $this->data->get($compare ? $config->comparefield : $config->field, $compare ? $config->comparerangefield : $config->rangefield, $i);
	}

	/**
	 * Formats a data value using the configured or specified decorator.
	 *
	 * @param int $i The data index to decorate
	 * @param ?\Closure $decorator An optional custom decorator function
	 * @param bool $compare Whether to decorate comparison data
	 * @return ?string The decorated string value, or null
	 */
	public function decorate(int $i, ?\Closure $decorator = null, bool $compare = false) : ?string {
		$value = $this->get($i, $compare);
		return graph::decorate($value === false ? null : $value, $decorator ?? $this->decorator, graph::context($this->data, $i, labelposition::tooltip));
	}

	/**
	 * Retrieves the point objects for the dataset
	 *
	 * @param axis $labels The labels axis object
	 * @param bool $compare Whether to retrieve comparison points
	 * @return array<point|barpoint|slice|array<point>>|false The point objects, or false if there are none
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
	 * Converts the dash pattern from the config to an SVG attribute value
	 *
	 * @param array<float>|int|float|null $dash The dash pattern
	 * @param float $scale A multiplier for each length
	 * @return ?string The dash pattern attribute, or null for a solid line
	 */
	public static function getDash(array|int|float|null $dash, float $scale = 1) : ?string {
		return $dash === null ? null : \implode(' ', \array_map(fn (int|float $item) : float => $item * $scale, \is_array($dash) ? $dash : [$dash]));
	}
}

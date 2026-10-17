<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

/**
 * @property-read array $config
 * @property-read ?string $title
 * @property-read string $type
 * @property-read int $index
 * @property-read int|string $axis
 * @property-read string|int|null $field
 * @property-read string|int|null $comparefield
 * @property-read float|int|null $min
 * @property-read float|int|null $max
 * @property-read data $data
 * @property-read ?colour $color
 * @property-read ?colour $background
 * @property-read ?int $width
 * @property-read array<int|float>|int|float|null $dash
 * @property-read int $precision
 */
class dataset {

	/** @var graph The parent graph object */
	protected graph $graph;

	/** @var array<string, mixed> Raw configuration array */
	protected array $config = [];

	/** @var ?string Dataset title shown in legends and tooltips */
	protected ?string $title = null;
	protected string $type = 'number';

	/** @var ?array<int> Responsive breakpoint widths */
	protected ?array $responsive = null;

	/** @var int Index of this dataset within the chart */
	protected int $index = 0;

	/** @var int|string The axis key this dataset is bound to */
	protected int|string $axis = 0;

	/** @var ?axis The resolved axis object for this dataset */
	public ?axis $axisobj = null;

	/** @var string|int|null Data field key for primary values */
	protected string|int|null $field = null;

	/** @var string|int|null Data field key for range upper bound values */
	protected string|int|null $rangefield = null;

	/** @var float|int|null Minimum value across all data points */
	protected float|int|null $min = null;

	/** @var float|int|null Maximum value across all data points */
	protected float|int|null $max = null;

	/** @var string|int|null Data field key for comparison values */
	protected string|int|null $comparefield = null;

	/** @var string|int|null Data field key for comparison range values */
	protected string|int|null $comparerangefield = null;

	/** @var data The data object containing dataset values */
	protected data $data;

	/** @var array<point|barpoint|slice|array<point>> Calculated data points */
	protected array $points = [];

	/** @var array<point|barpoint|array<point>> Calculated comparison data points */
	protected array $comparepoints = [];

	/** @var ?colour Stroke colour for the dataset line or border */
	protected ?colour $color = null;

	/** @var ?int Stroke width in pixels */
	protected ?int $width = 2;

	/** @var array<int|float>|int|float|null Dash pattern for the stroke */
	protected array|int|float|null $dash = null;

	/** @var ?colour Fill colour for the dataset area */
	protected ?colour $background = null;

	/** @var ?colour Stroke colour for comparison data */
	protected ?colour $comparecolor = null;

	/** @var ?int Stroke width for comparison data in pixels */
	protected ?int $comparewidth = 2;

	/** @var array<int|float>|int|float|null Dash pattern for comparison stroke */
	protected array|int|float|null $comparedash = [6, 3];

	/** @var ?colour Fill colour for comparison data area */
	protected ?colour $comparebackground = null;

	/** @var ?float Animation duration in seconds */
	protected ?float $animation = 0.5;

	/** @var ?\Closure Decorator callback for formatting data values, pass built-in functions as a first-class callable e.g. strval(...) */
	protected ?\Closure $decorator = null;

	/** @var int Spacing between items in pixels */
	protected int $spacing = 0;

	/** @var int Decimal places for SVG coordinate rounding */
	protected int $precision = 2;

	/**
	 * @var bool Whether the chart needs spacing left and right of the tick
	 */
	const SPACE = false;

	/**
	 * @var bool Whether the chart representation is filled by default
	 */
	const FILL = false;

	/**
	 * Initialises the dataset with graph configuration and data.
	 *
	 * @param graph $graph The parent graph object
	 * @param array $config Configuration options for the dataset
	 * @param data $data The data object containing the dataset values
	 */
	public function __construct(graph $graph, array $config, data $data) {
		$this->graph = $graph;
		$this->data = $data;
		$this->config = $config;

		// set default decorator
		if (!\array_key_exists('decorator', $config)) {
			$config['decorator'] = function (mixed $value) : ?string {
				if (\is_numeric($value)) {
					$dec = \strpos(\strrev(\strval($value)), '.');
					return \number_format(\floatval($value), $dec !== false ? $dec : 0);
				}
				return $value === null ? null : \strval($value);
			};
		}

		// copy config to properties - the type in the config is the class of the dataset, not the type of its values
		$colours = ['color', 'background', 'comparecolor', 'comparebackground'];
		foreach (\array_keys(\get_object_vars($this)) AS $key) {
			if ($key !== 'points' && $key !== 'type' && \array_key_exists($key, $config)) {
				if (\in_array($key, $colours) && $config[$key] !== null) {
					$colour = $config[$key];
					$config[$key] = new colour($colour['color'] ?? $colour, $colour['opacity'] ?? null, $colour['offset'] ?? null);
				}
				$this->{$key} = $config[$key];
			}
		}

		// bind data
		if ($data->length) {
			if ($this->comparefield !== null) {

				// filter out null datasets
				$callback = fn (int|float|null $value) : bool => $value !== null;
				$this->min = \min(\array_filter(
					[$data->min($this->field, $this->rangefield), $data->min($this->comparefield, $this->comparerangefield), 0],
					$callback
				));
				$this->max = \max(\array_filter(
					[$data->max($this->field, $this->rangefield), $data->max($this->comparefield, $this->comparerangefield), 0],
					$callback
				));
			} else {
				$this->min = $data->min($this->field, $this->rangefield);
				$this->max = $data->max($this->field, $this->rangefield);
			}
		}

		// set type
		if (($value = $this->get(0)) !== false) {
			if (\is_string($value) && !\is_numeric($value)) {
				$this->type = 'labels';
			} elseif ($value instanceof \DateTime) {
				$this->type = 'date';
			}
		}
	}

	/**
	 * Retrieves a protected property value by name.
	 *
	 * @param string $var The property name to retrieve
	 * @return mixed The value of the requested property
	 */
	public function __get(string $var) : mixed {
		return $this->{$var};
	}

	/**
	 * Retrieves the data value at the specified index.
	 *
	 * @param ?int $i The data index to retrieve, or null for all
	 * @param bool $compare Whether to retrieve comparison data
	 * @return mixed The data value at the given index
	 */
	public function get(?int $i = null, bool $compare = false) : mixed {
		return $this->data->get($compare ? $this->comparefield : $this->field, $compare ? $this->comparerangefield : $this->rangefield, $i);
	}

	/**
	 * Formats a data value using the configured or specified decorator.
	 *
	 * @param ?int $i The data index to decorate, or null for all
	 * @param ?\Closure $decorator An optional custom decorator function
	 * @param bool $compare Whether to decorate comparison data
	 * @return ?string The decorated string value, or null
	 */
	public function decorate(?int $i = null, ?\Closure $decorator = null, bool $compare = false) : ?string {
		$label = $this->data->get($compare ? $this->comparefield : $this->field, $compare ? $this->comparerangefield : $this->rangefield, $i);
		return $this->graph->decorate($label, $decorator ?? $this->decorator, ['data' => $this->data, 'index' => $i]);
	}
}

<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class dataset {

	protected graph $graph;
	protected array $config = [];
	protected ?string $title = null;
	protected string $type = 'number';
	protected ?array $responsive = null;

	// mapping
	protected int $index = 0;
	protected int|string $axis = 0;
	public ?axis $axisobj = null;
	protected string|int|null $field = null; // the key in the data which contains the data for this dataset
	protected string|int|null $rangefield = null; // the key in the data that contains a second set of data which forms a data range
	protected float|int|null $min = null;
	protected float|int|null $max = null;
	protected string|int|null $comparefield = null; // the key in the data which contains the data for this dataset
	protected string|int|null $comparerangefield = null; // the key in the data that contains a second set of data which forms a data range

	// data
	protected data $data;
	protected array $points = [];
	protected array $comparepoints = [];

	// display
	protected ?colour $color = null;
	protected ?int $width = 2;
	protected array|int|float|null $dash = null;
	protected ?colour $background = null;
	protected ?colour $comparecolor = null;
	protected ?int $comparewidth = 2;
	protected array|int|float|null $comparedash = [6, 3];
	protected ?colour $comparebackground = null;
	protected ?float $animation = 0.5;
	protected ?\Closure $decorator = null;
	protected int $spacing = 0; // how far apart items should be spaced
	protected int $precision = 2; // to how many decimal places should the SVG positions be calculated to; makes the SVG smaller

	/**
	 * @var bool Whether the chart needs spacing left and right of the tick
	 */
	const SPACE = false;

	/**
	 * @var bool Whether the chart representation is filled by default
	 */
	const FILL = false;

	public function __construct(graph $graph, array $config, data $data) {
		$this->graph = $graph;
		$this->data = $data;
		$this->config = $config;

		// set default decorator
		if (!\array_key_exists('decorator', $config)) {
			$config['decorator'] = function (array|int|float|null $value) : string|int|float|array|null {
				if ($value !== null) {
					$isarr = \is_array($value);
					foreach ($isarr ? $value : [$value] AS $key => $item) {
						if (\is_numeric($item)) {
							$item = \number_format($item, ($dec = \strpos(\strrev(\strval($item)), '.')) !== false ? $dec : 0);
						}
						if ($isarr) {
							$value[$key] = $item;
						} else {
							return $item;
						}
					}
					return \implode(' - ', \array_reverse($value));
				}
				return $value;
			};
		}

		// copy config to properties
		$colours = ['color', 'background', 'comparecolor', 'comparebackground'];
		foreach (\array_keys(\get_object_vars($this)) AS $key) {
			if ($key !== 'points' && \array_key_exists($key, $config)) {
				if (\in_array($key, $colours)) {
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
				$this->min = $data->min($this->field, $this->rangefield, 0);
				$this->max = $data->max($this->field, $this->rangefield, 0);
			}
		}

		// set type
		if (($value = $this->get(0)) !== false) {
			if (\is_string($value)) {
				$this->type = 'labels';
			} elseif ($value instanceof \DateTime) {
				$this->type = 'date';
			}
		}
	}

	public function __get(string $var) {
		return $this->{$var};
	}

	public function get(?int $i = null, bool $compare = false) : mixed {
		return $this->data->get($compare ? $this->comparefield : $this->field, $compare ? $this->comparerangefield : $this->rangefield, $i);
	}

	public function decorate(?int $i = null, ?\Closure $decorator = null, bool $compare = false) : ?string {
		$label = $this->data->get($compare ? $this->comparefield : $this->field, $compare ? $this->comparerangefield : $this->rangefield, $i);
		return $this->graph->decorate($label, $decorator ?? $this->decorator, ['data' => $this->data, 'index' => $i]);
	}
}

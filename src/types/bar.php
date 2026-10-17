<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class bar extends line {

	/**
	 * @var bool Whether the chart needs spacing left and right of the tick
	 */
	const SPACE = true;

	/**
	 * @var bool Whether the chart representation is filled by default
	 */
	const FILL = true;

	/**
	 * Constructs a bar chart dataset
	 *
	 * @param graph $graph The parent graph object
	 * @param array $config Configuration array for the bar dataset
	 * @param data|null $data Optional data object
	 */
	public function __construct(graph $graph, array $config, ?data $data = null) {

		// set background
		if (!\array_key_exists('background', $config)) {
			$config['background'] = $config['color'];
			if (empty($config['width'])) {
				$config['width'] = 0; // no border
			}
		}
		
		// set default point colour
		if (empty($config['points']['background'])) {
			$colour = $config['background']['color'] ?? $config['background'];
			if (!\is_string($colour)) {
				$colour = $config['color']['color'] ?? $config['color'];
			}
			if (\is_string($colour)) {
				$config['points']['background'] = colour::brightness($colour, colour::isDark($colour) ? 30 : -30);
			}
		}
		parent::__construct($graph, $config, $data);
	}

	/**
	 * Draws the bar graph as an SVG path
	 *
	 * @param axis $labels The labels axis object
	 * @param array $defs SVG definitions array, passed by reference
	 * @param bool $compare Whether to draw the comparison graph
	 * @return string|null The rendered SVG string or null if no points
	 */
	public function drawGraph(axis $labels, array &$defs = [], bool $compare = false) : ?string {
		if (($points = $this->getPoints($labels, $compare)) !== false) {
			$prec = $this->precision;
			$bars = [];
			// $start = [];

			// render data points
			foreach ($points AS $item) {
				$left = \round($item->x, $prec);
				$right = \round($item->x + $item->width, $prec);
				$top = \round($item->y, $prec);
				$bottom = \round($item->y + $item->height, $prec);
				$bars[] = 'M'.$left.','.$bottom.' L'.$left.','.$top.'L'.$right.','.$top.'L'.$right.','.$bottom.($bottom !== 100.0 ? 'Z' : '');
			}

			// render path
			$attr = [
				'class' => 'l',
				'd' => \implode(' ', $bars),
				'stroke' => $this->width ? $this->color?->getFill($defs) : null,
				'stroke-opacity' => $this->width ? $this->color?->getOpacity() : null,
				'stroke-width' => $this->width ?: null,
				'stroke-dasharray' => $this->width ? $this->dash : null,
				'fill' => $this->background?->getFill($defs) ?? 'none',
				'fill-opacity' => $this->background?->getOpacity(),
				'vector-effect' => $this->responsive && $this->width ? 'non-scaling-stroke' : null
			];
			return graph::tag('path', $attr);
		}
		return null;
	}

	/**
	 * Retrieves the bar point objects for the dataset
	 *
	 * @param axis $labels The labels axis object
	 * @param bool $compare Whether to retrieve comparison points
	 * @return array|false Array of barpoint objects or false if no data
	 */
	public function getPoints(axis $labels, bool $compare = false) : array|false {
		$key = $compare ? 'comparepoints' : 'points';
		if (empty($this->{$key})) {
			$i = 0;
			$field = $compare ? $this->comparefield : $this->field;
			$range= $compare ? $this->comparerangefield : $this->rangefield;
			[$slot, $slots] = $this->getSlot();
			while (($item = $this->data->get($field, $range, $i)) !== false) {
				[$y, $y2] = \array_map(
					fn (mixed $value) : ?float => \is_numeric($value) ? \floatval($value) : null,
					\is_array($item) ? $item : [$item, null]
				);
				$this->{$key}[] = new barpoint($this, $labels, $this->axisobj, $i, $y, $y2, $slot, $slots);
				$i++;
			}
		}
		return $this->{$key} ?: false;
	}

	/**
	 * Retrieves where the bars of this dataset sit within each label, side by side with the other bar datasets in the chart
	 *
	 * @return array{int, int} The slot of this dataset, and the number of slots each label is divided into
	 */
	public function getSlot() : array {
		$bars = \array_values(\array_filter($this->graph->datasets, fn (dataset $set) : bool => $set instanceof bar));
		return [\intval(\array_search($this, $bars, true)), \max(\count($bars), 1)];
	}
}

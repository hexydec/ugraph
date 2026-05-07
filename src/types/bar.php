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
			$colour = \is_string($config['background']) ? $config['background'] : $config['color'];
			$config['points']['background'] = colour::brightness($colour, colour::isDark($colour) ? 30 : -30);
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
				// $start[] = 'M'.\round($item->x, $prec).',100';
			}

			// animate
			// if ($this->animation !== null) {
			// 	$animation = graph::tag('animate', [
			// 		'attributeName' => 'd',
			// 		'dur' => $this->animation.'s',
			// 		'values' => \implode('', $start), //.';'.\implode('', $low),
			// 		'fill' => 'freeze',
			// 		'calcMode' => 'spline',
			// 		'keySplines' => '0 0.25 0.25 1',
			// 		'begin' => $this->index ? ($this->index * $this->animation).'s' : null
			// 	]);
			// }

			// render path
			$attr = [
				'class' => 'l',
				'd' => \implode(' ', $bars),
				'stroke' => $this->width ? $this->color : null,
				'stroke-width' => $this->width ?: null,
				'stroke-dasharray' => $this->width ? $this->dash : null,
				'fill' => $this->background->getFill($defs),
				'fill-opacity' => $this->background->opacity,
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
			while (($item = $this->data->get($field, $range, $i)) !== false) {
				$this->{$key}[] = new barpoint($this, $labels, $this->axisobj, $i, $item[0] ?? $item, $item[1] ?? null);
				$i++;
			}
		}
		return $this->{$key} ?: false;
	}
}

<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class piedata extends dataset {

	/** @var ?int Inner radius for doughnut hole as a percentage */
	protected ?int $radius = null;

	/**
	 * Constructs a pie data dataset
	 *
	 * @param graph $graph The parent graph object
	 * @param array $config Configuration array for the pie dataset
	 * @param data $data The data object
	 */
	public function __construct(graph $graph, array $config, data $data) {
		if (!\array_key_exists('background', $config)) {
			$config['background'] = $config['color'];
		}
		parent::__construct($graph, $config, $data);
	}

	/**
	 * Retrieves the slice objects for the pie dataset
	 *
	 * @return array|false Array of slice objects or false if no data
	 * @see https://david-gilbertson.medium.com/a-simple-pie-chart-in-svg-dbdd653b6936
	 */
	public function getPoints() : array|false {
		if (empty($this->points)) {
			$config = $this->config;

			// define constant values
			$count = $config['datasets'];
			$index = $this->index;
			$prec = $this->precision;
			$radius = 100;
			$div = ($radius - $this->width - $this->radius) / $count; // minus off width so the stroke doesn't overflow
			$top = $div * ($count - $index) + $this->radius;
			$bottom = $count === 1 && $this->radius === 0 ? null : ($div * ($count - ($index + 1))) + $this->radius + $this->spacing;
			$data = $this->data->get($this->field);
			$max = \array_sum($data);
			$pi = \pi();
	
			// define running totals
			$cumulative = 0;
			$prevpercent = -0.25;
			$prevx1 = 0;
			$prevy1 = -$top;
			$prevx2 = 0;
			$prevy2 = -$bottom;
	
			// build pie slices
			foreach ($data AS $item) {
				if ($item !== null) {
	
					// calculate arc position
					$cumulative += $item;
					$percent = ((1 / $max) * $cumulative) - 0.25; // rotate back to 0
					$arc = 2 * $pi * $percent;
					$x = \cos($arc);
					$y = \sin($arc);
		
					// render top arc
					$x1 = \round($top * $x, $prec);
					$y1 = \round($top * $y, $prec);
					$largearc = $percent - $prevpercent > 0.5 ? '1' : '0';
					$path = 'M'.$prevx1.','.$prevy1.'A'.$top.','.$top.' 0,'.$largearc.',1 '.$x1.','.$y1;
		
					// render bottom arc
					if ($bottom !== null) {
						$x2 = \round($bottom * $x, $prec);
						$y2 = \round($bottom * $y, $prec);
						$path .= 'L'.$x2.','.$y2.'A'.$bottom.','.$bottom.' 0,'.$largearc.',0 '.$prevx2.','.$prevy2.'Z';
					} else {
						$x2 = $y2 = 0;
						$path .= 'L0,0Z';
					}

					// work out tooltip positions
					$ty = \min($prevy1, $y1, $prevy2, $y2);
					$left = \min($prevx1, $x1, $prevx2, $x2);
					$right = \max($prevx1, $x1, $prevx2, $x2);
					$tx = $left + ($right / 2);

					// create slice
					$this->points[] = new slice($config, $tx / 2 + 50, $ty / 2 + 50, $path);

					// remember values for next item
					$prevpercent = $percent;
					$prevx1 = $x1;
					$prevy1 = $y1;
					if ($bottom !== null) {
						$prevx2 = $x2;
						$prevy2 = $y2;
					}
				}
			}
		}
		return $this->points ?: false;
	}

	/**
	 * Draws the pie chart slices as SVG paths
	 *
	 * @param array $defs SVG definitions array, passed by reference
	 * @return string|null The rendered SVG string or null if no points
	 */
	public function drawGraph(array &$defs = []) : ?string {
		if (($points = $this->getPoints()) !== false) {
			$colours = $this->config['colors'];
			$len = \count($colours);
			$svg = '';
			$c = 0;
			foreach ($points AS $item) {
				$colour = new colour($item->background ?? $colours[$c++ % $len]);
				$attr = [
					'class' => 'l',
					'd' => $item->path,
					'stroke' => $this->width ? $this->color : null,
					'stroke-width' => $this->width ?: null,
					'stroke-dasharray' => $this->width ? $this->dash : null,
					'fill' => $colour->getFill($defs),
					// 'fill-opacity' => $opacity : null,
					'vector-effect' => $this->responsive && $this->width ? 'non-scaling-stroke' : null
				];
				$svg .= graph::tag('path', $attr);
			}
			return $svg;
		}
		return null; // pie slices are rendered as points
	}
}
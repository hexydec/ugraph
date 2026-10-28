<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\labelposition;

/**
 * A value of a dataset, positioned and described where the dataset lays out its values, each type of point draws its own shape and highlight
 */
abstract class datapoint {

	/** @var ?float The horizontal position the tooltip is anchored at as a percentage, or null when the point has no position */
	public protected(set) ?float $x = null;

	/** @var ?float The vertical position the tooltip is anchored at as a percentage, or null when the point has no position */
	public protected(set) ?float $y = null;

	/** @var ?int The index of the row the point is drawn from, or null when it totals several rows, such as a sankey flow */
	public protected(set) ?int $index = null;

	/** @var int|float|array<int|float|null>|null The value of the point, or the two ends of a range */
	public protected(set) int|float|array|null $value = null;

	/** @var int|float|null The value the point is compared against */
	public protected(set) int|float|null $compare = null;

	/** @var ?float The share of the total of the dataset the value makes up, between 0 and 1 */
	public protected(set) ?float $share = null;

	/** @var ?string The label of the point, decorated for the heading of its tooltip */
	public protected(set) ?string $label = null;

	/** @var ?string The value of the point, decorated for its tooltip */
	public protected(set) ?string $text = null;

	/** @var ?colour The colour the value is drawn in, and its swatch in the tooltip */
	public protected(set) ?colour $colour = null;

	/** @var list<string> Further lines describing the point in its tooltip, such as the rows grouped into it */
	public protected(set) array $details = [];

	/** @var ?float The angle in degrees around a round chart that the point sits at, where -90 is the top */
	public protected(set) ?float $angle = null;

	/** @var bool Whether to draw the points, which also controls the tooltips */
	public protected(set) bool $display = true;

	/** @var ?colour The fill colour of the highlight, false for no fill */
	public protected(set) ?colour $background = null;

	/** @var ?colour The stroke colour of the highlight */
	public protected(set) ?colour $color = null;

	/**
	 * Describes the row the point is drawn from, where it is not given, and parses the options of its highlight
	 *
	 * @param dataset $dataset The dataset the point belongs to
	 * @param ?axis $labels The labels axis, which labels the row, or null for a point that totals several rows
	 * @param ?int $index The index of the row the point is drawn from, or null for a point that totals several rows
	 * @param bool $comparison Whether the point is drawn from the comparison values
	 * @param int|float|array<int|float|null>|null $value The value of the point, read from its row when not given
	 * @param ?string $label The label of the point, read from its row when not given
	 * @param ?string $text The decorated value of the point, decorated from its row or its value when not given
	 * @param ?colour $colour The colour the value is drawn in, picked for its row when not given
	 * @param ?float $angle The angle around a round chart the point sits at
	 * @param ?bool $display Whether to draw the points
	 * @param colour|string|array<mixed>|false|null $background The fill colour of the highlight, false for no fill
	 * @param colour|string|array<mixed>|null $color The stroke colour of the highlight
	 */
	public function __construct(
		public readonly dataset $dataset,
		?axis $labels = null,
		?int $index = null,
		bool $comparison = false,
		int|float|array|null $value = null,
		?string $label = null,
		?string $text = null,
		?colour $colour = null,
		?float $angle = null,
		?bool $display = null,
		colour|string|array|false|null $background = null,
		colour|string|array|null $color = null
	) {

		// set what the point describes, as given by a point that totals several rows
		$this->index = $index;
		$this->value = $value;
		$this->label = $label;
		$this->text = $text;
		$this->colour = $colour;
		$this->angle = $angle;

		// read the values of a point drawn from a row
		if ($labels !== null && $index !== null) {
			$item = $dataset->get($index, $comparison);
			$other = $dataset->comparefield !== null && !$comparison ? $dataset->get($index, true) : null;
			$this->value ??= \is_int($item) || \is_float($item) || \is_array($item) ? $item : null;
			$this->compare = \is_int($other) || \is_float($other) ? $other : null;
		}

		// work out the share of the total the value makes up
		$total = $dataset->sum;
		$this->share = (\is_int($this->value) || \is_float($this->value)) && $total > 0 ? $this->value / $total : null;

		// describe the point from its row, or from its value when it totals several rows
		if ($labels !== null && $index !== null) {
			$this->label ??= $labels->getLabel($index, $dataset->graph->tooltip->heading->decorator, labelposition::tooltip, $this->share);
			$this->text ??= $dataset->decorate($index, $comparison);
			$this->colour ??= $dataset->getBackgroundAt($index, $labels);
			$this->details = $this->getDetails($labels, $index);
		} else {
			$this->text ??= graph::decorate($this->value, $dataset->decorator, graph::context($dataset->data, null, labelposition::tooltip, $this->share));
		}

		// parse the options of the highlight
		if ($display !== null) {
			$this->display = $display;
		}
		$this->background = $background === false ? null : colour::from($background);
		$this->color = colour::from($color);
	}

	/**
	 * Retrieves further lines describing the point, which for the row small rows are grouped into lists the rows it holds with their values
	 *
	 * @param axis $labels The labels axis, which labels the rows
	 * @param int $index The index of the row the point is drawn from
	 * @return list<string> The lines, none for the other rows
	 */
	protected function getDetails(axis $labels, int $index) : array {
		$dataset = $this->dataset;
		$field = $labels->sets[0]->field;
		$lines = [];
		if ($index === $dataset->grouprow && $field !== null && $dataset->field !== null) {

			// list each grouped row as its name and value
			$context = graph::context($dataset->data, null, labelposition::tooltip);
			foreach (\array_slice($dataset->grouped, 0, $dataset->otheritems) AS $row) {
				$lines[] = graph::decorate($row[$field] ?? null, $dataset->graph->tooltip->heading->decorator, $context).': '.graph::decorate($row[$dataset->field] ?? null, $dataset->decorator, $context);
			}

			// say how many are not listed
			$more = \count($dataset->grouped) - $dataset->otheritems;
			if ($more > 0) {
				$lines[] = \sprintf($dataset->othermore, $more);
			}
		}
		return $lines;
	}

	/**
	 * Retrieves the highest position of the point, which the tooltip of its group is anchored above
	 *
	 * @return ?float The y-coordinate percentage position, or null when the point has no position
	 */
	public function getTop() : ?float {
		return $this->y;
	}

	/**
	 * Retrieves how much of the tooltip of its group sits left of the point, so tooltips at the edges stay inside the chart
	 *
	 * @return float The fraction of the tooltip width
	 */
	public function getAlign() : float {
		return ($this->x ?? 0) / 100;
	}

	/**
	 * Retrieves how far the highlight of the point overhangs its position, which the sides of the chart are padded by
	 *
	 * @return int The overhang in pixels
	 */
	public function getOverhang() : int {
		return 0;
	}

	/**
	 * Draws the highlight of the point
	 *
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @return ?string The rendered SVG string, or null when the point has no position
	 */
	abstract public function draw(array &$defs = []) : ?string;
}

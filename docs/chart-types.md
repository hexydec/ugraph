# Chart types

Each type of chart is drawn by its own class, which decides how the chart is laid out, and the type of dataset used when a dataset does not set its own. When a chart is configured with an array, `ugraph` creates the class of its `type`.

| Chart type | Class | Layout | Default dataset type |
|---|---|---|---|
| `cartesian`, `line` | `cartesian` | Labels along the bottom, values up the side | `line` |
| `bar` | `cartesian` | Labels along the bottom, values up the side | `bar` |
| `radar` | `radar` | Labels around a circle, values out from the centre | `radar` |
| `pie` | `pie` | Slices around a circle | `pie` |
| `treemap` | `treemap` | Tiles filling a rectangle | `treemap` |
| `sankey` | `sankey` | Flows between columns of nodes | `sankey` |

A `cartesian` chart draws lines unless its `type` is `bar`, such as `new cartesian(type: charttype::bar)`.

## Line charts

Each dataset is drawn as a line through its values, filled with a fade from the line colour. Set the dataset's `background` to `false` for a line without a fill.

```php
new cartesian(
	type: charttype::line,
	labels: ['field' => 'month'],
	datasets: [
		['title' => 'Total views', 'field' => 'views'],
		['title' => 'Unique views', 'field' => 'unique', 'background' => false, 'dash' => [6, 3]]
	]
);
```

A line can also draw:

- a band between two values, by setting `rangefield`
- a faded, dashed line of values to compare against, by setting `comparefield`. The tooltip shows the percentage change
- gaps where values are missing, see [data](data.md)

By default rows are spaced evenly. To position them by a numeric field, set the labels axis `type` to `valuetype::number`.

## Bar charts

Bars grow from zero, so negative values hang below it. When the axis does not cross zero, bars grow from the nearest edge. Each bar dataset is given its own slot within each label, so several datasets sit side by side. A fifth of each label's space is left empty between its bars and the next label's, set the dataset's `gap` to change this, or to `0` for bars that touch.

Bars are filled with the dataset colour and outlined in a darker shade of it, as wide as the line of a line chart. Setting a `background` outlines them in the dataset colour instead, so a faded gradient makes them look like the fill of a line chart, as in the outlined bars example. Set `width` to `0` for no outline.

```php
new cartesian(
	type: charttype::bar,
	labels: ['field' => 'quarter'],
	axes: [['min' => 0]],
	datasets: [
		['title' => 'North', 'field' => 'north'],
		['title' => 'South', 'field' => 'south']
	]
);
```

Setting `rangefield` draws floating bars that span from one value to the other.

## Cartesian charts: mixing types and axes

A chart can mix line and bar datasets by setting `type` on each dataset. Lines are positioned at the centre of each bar.

A chart can have more than one value axis. Axes are keyed by name, and each dataset sets `axis` to the key of the axis it is plotted against. Put the second axis on the right with `'position' => position::right`:

```php
new cartesian(
	labels: ['field' => 'month'],
	axes: [
		'rain' => ['title' => 'Rainfall (mm)', 'min' => 0],
		'temp' => ['position' => position::right, 'title' => 'Temperature (°C)', 'grid' => ['display' => false]]
	],
	datasets: [
		['type' => datasettype::bar, 'title' => 'Rainfall', 'field' => 'rain', 'axis' => 'rain'],
		['type' => datasettype::line, 'title' => 'Temperature', 'field' => 'temp', 'axis' => 'temp', 'background' => false]
	]
);
```

## Radar charts

Each row is a spoke around the circle, labelled from the labels axis field. Each dataset is drawn as an area joining its values. Setting `min`, `max` and `steps` on the axis gives the rings round numbers.

```php
new radar(
	labels: ['field' => 'skill'],
	axes: [['min' => 0, 'max' => 5, 'steps' => 1]],
	datasets: [
		['title' => 'Current', 'field' => 'current'],
		['title' => 'Target', 'field' => 'target', 'background' => false, 'dash' => [5, 5]]
	]
);
```

Radar charts keep a square, which grows and shrinks with the space inside a fixed padding for the labels. Set the height with `attr: ['height' => 400]`.

## Pie and doughnut charts

Each row is a slice, coloured from the chart `colors` by its label, so slices with the same label share a colour. The labels show each slice's share of the total. Slices under 2% of the total are grouped into one slice labelled `Other`, whose tooltip lists the slices it holds, see [grouping small rows](data.md#grouping-small-rows). Set a label decorator to replace the labels, which also hides the label of a slice under 2% around the chart.

```php
new pie(
	radius: 50,
	labels: ['field' => 'device'],
	datasets: [['title' => 'Visitors', 'field' => 'visitors']]
);
```

`radius` makes a doughnut, setting the size of the hole as a percentage. Several datasets are drawn as rings, each inside the previous one, and every dataset of a pie chart is drawn as a pie whatever its `type`. Set `spacing` on a dataset to leave a gap between its ring and the next. Pie charts do not draw a legend, because each slice is labelled.

## Treemaps

A treemap is configured like a pie chart, with one row for each tile: the labels axis names each tile, and the dataset gives its value. Each tile's area is its share of the total. Tiles are laid out largest first from the top left, coloured from the chart `colors` by their label, and labelled with their name and value. Tiles under 2% of the total are grouped into one, as for pie charts.

```php
new treemap(
	labels: ['field' => 'product'],
	datasets: [['title' => 'Revenue', 'field' => 'revenue']]
);
```

The tiles are drawn in percentages, so they fill the chart at any width. They are laid out to be square at the configured size, and stretch when the chart is wider or narrower, which keeps their areas in proportion. Labels are clipped to their tile, and are hidden at the smallest `responsive` width. Tiles are separated by a white border, set `width` and `color` on the dataset to change it, or `spacing` to leave a gap. Only the first dataset is drawn, and treemaps do not draw a legend.

## Sankey charts

A sankey chart shows values flowing through columns of nodes. Each row names a node in every column, and has a value that flows through them. Each column is a labels axis, so `labels` is a list of them from left to right, each naming the field of its nodes, and the dataset sets the value:

```php
new sankey(
	labels: [
		['field' => 'country', 'title' => 'Country'],
		['field' => 'device', 'title' => 'Device'],
		['field' => 'browser', 'title' => 'Browser']
	],
	datasets: [['title' => 'Visits', 'field' => 'sessions']]
);
```

Each column has a node for each value of its field, sized to its share of the total and sorted largest first. Rows that pass through the same two nodes in neighbouring columns are added together into one flow, which fades from the colour of one node to the other. Nodes are coloured by name, so a name in more than one column keeps its colour. Rows without a value are skipped.

A row stops at a column where its name is `null`, so it does not reach that column. For example, in a journey through a site, a visitor who left after the third page has a `null` fourth page. Every column is drawn to the same scale, so a column that fewer rows reach is shorter, and nothing flows on from the visitors who left.

A column's `title` is drawn above it, styled by its title options, and its labels `decorator` formats the names of its nodes. Hovering a flow or a node shows its total and its share, which the dataset's default decorator adds to the value. Nodes are highlighted with the dataset's `points` `background`, and flows in their own colours. The names of the nodes are hidden at the smallest `responsive` width, and are still shown in the tooltips. Set `spacing` on the dataset to change the gap between the nodes in pixels, and the `ticks` `width` of a column to change the width of its nodes, as they sit on the column like tick marks. Only the first dataset is drawn, and sankey charts do not draw a legend.

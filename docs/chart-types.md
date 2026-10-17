# Chart types

The chart type is set by `type` on the `chart`. It decides how the chart is laid out, and the type of dataset used when a dataset does not set its own.

| Chart type | Layout | Default dataset type |
|---|---|---|
| `cartesian`, `line` | Labels along the bottom, values up the side | `line` |
| `bar` | Labels along the bottom, values up the side | `bar` |
| `radar` | Labels around a circle, values out from the centre | `radial` |
| `pie` | Slices around a circle | `pie` |

## Line charts

Each dataset is drawn as a line through its values, filled with a fade from the line colour. Set `background: null` for a line without a fill.

```php
new chart(
	type: charttype::line,
	labels: new labelaxis(field: 'month'),
	datasets: [
		new dataset(title: 'Total views', field: 'views'),
		new dataset(title: 'Unique views', field: 'unique', background: null, dash: [6, 3])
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
new chart(
	type: charttype::bar,
	labels: new labelaxis(field: 'quarter'),
	axes: [new axis(min: 0)],
	datasets: [
		new dataset(title: 'North', field: 'north'),
		new dataset(title: 'South', field: 'south')
	]
);
```

Setting `rangefield` draws floating bars that span from one value to the other.

## Cartesian charts: mixing types and axes

A chart can mix line and bar datasets by setting `type` on each dataset. Lines are positioned at the centre of each bar.

A chart can have more than one value axis. Axes are keyed by name, and each dataset sets `axis` to the key of the axis it is plotted against. Put the second axis on the right with `position: position::right`:

```php
new chart(
	labels: new labelaxis(field: 'month'),
	axes: [
		'rain' => new axis(title: 'Rainfall (mm)', min: 0),
		'temp' => new axis(position: position::right, title: 'Temperature (°C)', grid: new grid(display: false))
	],
	datasets: [
		new dataset(type: datasettype::bar, title: 'Rainfall', field: 'rain', axis: 'rain'),
		new dataset(type: datasettype::line, title: 'Temperature', field: 'temp', axis: 'temp', background: null)
	]
);
```

## Radar charts

Each row is a spoke around the circle, labelled from the labels axis field. Each dataset is drawn as an area joining its values. Setting `min`, `max` and `steps` on the axis gives the rings round numbers.

```php
new chart(
	type: charttype::radar,
	labels: new labelaxis(field: 'skill'),
	axes: [new axis(min: 0, max: 5, steps: 1)],
	datasets: [
		new dataset(title: 'Current', field: 'current'),
		new dataset(title: 'Target', field: 'target', background: null, dash: [5, 5])
	]
);
```

Radar charts are kept square. Set the size with `attr: new attributes(height: 400)`, and the width is set to fit the labels.

## Pie and doughnut charts

Each row is a slice, coloured from the chart `colors` in order. The labels show each slice's share of the total. Labels of slices under 2% are hidden around the chart, but still shown in the tooltip. Set a label decorator to replace this.

```php
new chart(
	type: charttype::pie,
	radius: 50,
	labels: new labelaxis(field: 'device'),
	datasets: [new dataset(title: 'Visitors', field: 'visitors')]
);
```

`radius` makes a doughnut, setting the size of the hole as a percentage. Several datasets are drawn as rings, each inside the previous one. Set `spacing` on a dataset to leave a gap between its ring and the next. Pie charts do not draw a legend, because each slice is labelled.

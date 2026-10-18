# Data

`draw()` accepts an array of rows, or a `hexydec\ugraph\data` object. The keys of the rows are discarded, so rows are always read in order.

## Rows of fields

Usually each row is an array of fields, such as a row from a database. Each dataset reads one field, and the labels axis reads another:

```php
$rows = [
	['month' => 'Jan', 'sales' => 120],
	['month' => 'Feb', 'sales' => 150]
];

new chart(
	labels: new labelaxis(field: 'month'),
	datasets: [new dataset(field: 'sales')]
);
```

Fields can also be numeric indexes, for rows such as `['Jan', 120]`.

## A flat list of values

When each row is a single value, leave `field` unset and the row itself is used:

```php
$chart = new ugraph(new chart());
echo $chart->draw([2, 5, 7, 8, 3, 5]);
```

## Numbers

Values must be integers or floats. Numeric strings are not converted, so cast values from sources that return strings, such as some PDO drivers, before drawing them. A field whose first value is a string is treated as labels.

## Missing values

A value that is `null`, or a row without the field, leaves a gap in a line or radar chart instead of being drawn as zero. A line with a fill is filled and stroked separately, so the line does not run down the edges of the gap. Missing values are skipped in the tooltip.

## Ranges

Set `rangefield` to the field that holds the other end of a range. Lines draw a band between the two values, bars float between them, and the tooltip shows both:

```php
new dataset(title: 'Temperature', field: 'low', rangefield: 'high');
```

## Comparisons

Set `comparefield` to a field of values to compare against, such as the same day last week. The comparison is drawn behind the data in a faded colour, and the tooltip shows the percentage change from the comparison to the value. The value axis spans both sets of values. Set the axis `min` to `0` to show them in proportion to zero.

```php
new dataset(title: 'Orders', field: 'orders', comparefield: 'previous');
```

`comparerangefield`, `comparecolor`, `comparewidth`, `comparedash` and `comparebackground` style the comparison.

## Linking labels

Set `hreffield` on the labels of the labels axis to a field holding a URL. Each label, and the heading of each tooltip, links to it:

```php
new labelaxis(field: 'release', labels: new axislabels(hreffield: 'url'));
```

## Axis scale

A value axis is calculated from the datasets plotted against it. The step between values is rounded to 1, 2, 2.5 or 5 times a power of ten, aiming for about `lines` values. The calculated minimum and maximum are then extended to a whole step. Set `min`, `max` or `steps` to fix them, and `reverse` to run the axis from its maximum down to its minimum.

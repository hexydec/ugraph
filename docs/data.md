# Data

`draw()` accepts an array of rows, or a `hexydec\ugraph\data` object. The keys of the rows are discarded, so rows are always read in order.

## Rows of fields

Usually each row is an array of fields, such as a row from a database. Each dataset reads one field, and the labels axis reads another:

```php
$rows = [
	['month' => 'Jan', 'sales' => 120],
	['month' => 'Feb', 'sales' => 150]
];

new cartesian(
	labels: ['field' => 'month'],
	datasets: [['field' => 'sales']]
);
```

Fields can also be numeric indexes, for rows such as `['Jan', 120]`.

## A flat list of values

When each row is a single value, leave `field` unset and the row itself is used:

```php
$chart = new cartesian();
echo $chart->draw([2, 5, 7, 8, 3, 5]);
```

## Numbers

Dataset values must be numbers. Integers and floats are used as they are, and numeric strings, such as those returned by some PDO drivers, are converted to numbers, so `'12'` is drawn as `12`. Any other value throws a `hexydec\ugraph\config\exception` naming the field and row. Labels are shown as given, so a label such as `'01234'` keeps its leading zero, unless the labels axis is set to `'type' => 'number'`, where its values are read as numbers too.

## Missing values

A value that is `null`, or a row without the field, leaves a gap in a line or radar chart instead of being drawn as zero. A line with a fill is filled and stroked separately, so the line does not run down the edges of the gap. A range band only has a gap where both of its values are missing, when only one is missing the band carries on and its line breaks there. Missing values are skipped in the tooltip.

## Ranges

Set `rangefield` to the field that holds the other end of a range. Lines draw a band between the two values, bars float between them, and the tooltip shows both:

```php
['title' => 'Temperature', 'field' => 'low', 'rangefield' => 'high'];
```

## Grouping small rows

Set `other` on the first dataset to a share of the total, and rows under it are grouped into one row at the end. The grouped row totals the values of every dataset, and its tooltip lists the rows it holds, largest first. Rows are only grouped when there are at least two of them. Pie charts and treemaps group rows under 2% by default, set `other` to `0` to draw every row.

Set `otherlimit` to the most rows to draw, and the smallest rows beyond it are grouped too, so the grouped row is the last of them. Both can be set, and a row is grouped when either catches it. Sankey charts group the names of each column instead of the rows, and draw at most 5 nodes in each column by default, set `otherlimit` to `0` to draw every node.

```php
['field' => 'visits', 'other' => 0.05, 'otherlimit' => 10, 'othertitle' => 'Other pages', 'otheritems' => 5, 'othermore' => '+%d more'];
```

`othertitle` labels the grouped row, `otheritems` limits how many rows its tooltip lists, and `othermore` ends the list, where `%d` is the number not listed. The other datasets draw the rows of the first, so their `other` and `otherlimit` are not used.

## Comparisons

Set `comparefield` to a field of values to compare against, such as the same day last week. The comparison is drawn behind the data in a faded colour, and the tooltip shows the percentage change from the comparison to the value. The value axis spans both sets of values. Set the axis `min` to `0` to show them in proportion to zero.

```php
['title' => 'Orders', 'field' => 'orders', 'comparefield' => 'previous'];
```

`comparerangefield`, `comparecolor`, `comparewidth`, `comparedash` and `comparebackground` style the comparison.

## Linking labels

Set `hreffield` on the labels of the labels axis to a field holding a URL. Each label, and the heading of each tooltip, links to it:

```php
['field' => 'release', 'labels' => ['hreffield' => 'url']];
```

## Axis scale

A value axis is calculated from the datasets plotted against it. The step between values is rounded to 1, 2, 2.5 or 5 times a power of ten, aiming for about `lines` values. The calculated minimum and maximum are then extended to a whole step. Set `min`, `max` or `steps` to fix them, and `reverse` to run the axis from its maximum down to its minimum.

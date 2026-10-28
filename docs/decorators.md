# Decorators

A decorator is a closure that formats a label or value before it is drawn. Decorators can be set on:

| Option | Formats |
|---|---|
| `decorator` of a dataset | The values of the dataset in the tooltip |
| `labels` `decorator` of an axis | The labels along an axis |
| `heading` `decorator` of the chart `tooltip` | The heading of each tooltip |
| `decorator` of the `legend` | The title of each dataset in the legend, see below |

A decorator receives the value and a `hexydec\ugraph\config\context` object, and returns the text to draw, or `null` to draw nothing:

```php
use hexydec\ugraph\config\{context, labelposition};

[
	'field' => 'revenue',
	'decorator' => fn (mixed $value, context $context) : ?string => $value === null ? null : '£'.\number_format($value)
];
```

The context holds:

| Property | Contents |
|---|---|
| `data` | The chart data, as a `hexydec\ugraph\data` object |
| `index` | The index of the row being formatted, or `null` when the text is not from a row |
| `position` | Where the text is drawn, `labelposition::axis`, `labelposition::tooltip` or `labelposition::legend` |
| `share` | The share of the total of the dataset the value makes up, between 0 and 1, or `null` when it is not known |

The position lets one decorator format text differently in different places, for example a short date on the axis and a long date in the tooltip:

```php
['decorator' => fn (string $value, context $context) : string => \date(
	$context->position === labelposition::axis ? 'M' : 'F Y',
	\strtotime($value)
)];
```

## Built-in functions

Every decorator receives the value and the context, so a built-in function is wrapped in a closure that passes it only the value:

```php
['decorator' => fn (string $value) : string => \strtoupper($value)];
['field' => 'sales', 'decorator' => fn (int|float $value) : string => \number_format($value)];
```

The value is passed with its type from the data, so choose a function that accepts it. For example `strtoupper()` cannot take an integer.

Decorators cannot be written in JSON. When a chart is configured with an array, add the closures to the array before passing it to `ugraph`.

## Defaults

Each part of the chart sets its decorator when it is created, so one is always set. Dataset values are formatted as numbers with thousand separators, keeping their decimal places, and labels and tooltip headings are shown as they are. Set a dataset's `decorator` to `false` to show its values as they are in the data.

Pie charts set the labels decorator to show each slice's share of the total from the context, such as `Images (33%)`, and hide the labels of slices under 2% around the chart. Sankey charts set the dataset decorator to add the share to each value. Setting a label decorator replaces this, and `false` shows the names as they are.

## Encoding

The text a decorator returns is encoded, so it can contain any characters. The legend decorator is the exception: its output is drawn as SVG markup inside a nested `<svg>`, so it must encode any text it includes. See [security](security.md).

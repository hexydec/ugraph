# Configuration reference

This file is generated from the config classes by `composer docs`, do not edit it by hand.

Each section is an options class in the `hexydec\ugraph\config` namespace. Options can be passed to its constructor as named arguments, or as keys of an array passed to `ugraph` or `chart::fromArray()`. Where the array key differs from the named argument, both are shown.

A `colour` can be a colour object, a CSS colour string, an array with `color`, `opacity` and `offset` keys, or an array of these for a vertical gradient. Opacity is only combined into hex colours, other colours set it as a separate attribute.

## chart

The configuration of a chart.

| Option | Type | Default | Description |
|---|---|---|---|
| `type` | "cartesian" \| "line" \| "bar" \| "radar" \| "pie" \| "treemap" \| "sankey" | `"cartesian"` | The type of chart. |
| `precision` | int | `2` | The number of decimal places coordinates are rounded to, fewer makes a smaller SVG. Must be at least 0. |
| `responsive` | array of int | `[1000,600]` | The container widths in pixels at which alternate labels are hidden, halving them at each width. Must be at least 1. |
| `config`<br>named argument `font` | [font](#font) | see [font](#font) | The default text settings. |
| `colors` | array of string | `["#1f396f","#00713d","#d62330","#fb5d36","#6b4598","#f9bc5b","#00b9ea"]` | The colours datasets are given when they do not set their own. Must be non-empty. |
| `attr` | [attributes](#attributes) | see [attributes](#attributes) | The attributes of the outer SVG element. |
| `legend` | [legend](#legend) | see [legend](#legend) | The legend. |
| `tooltips`<br>named argument `tooltip` | [tooltip](#tooltip) | see [tooltip](#tooltip) | The tooltips. |
| `labels` | [labelaxis](#labelaxis) | see [labelaxis](#labelaxis) | The labels axis, which positions each row of data. |
| `axes` | array of [axis](#axis) | `[]` | The value axes, keyed by the name datasets use to refer to them, a single axis when empty. |
| `datasets` | array of [dataset](#dataset) | `[]` | The datasets to draw, a single dataset of the row values when empty. |
| `radius` | int | `0` | The size of the hole in the middle of a pie chart as a percentage, making it a doughnut. Must be at least 0 and at most 100. |
| `sankey` | [sankey](#sankey) | see [sankey](#sankey) | The columns of a sankey chart. |

## font

The default text settings for the chart.

| Option | Type | Default | Description |
|---|---|---|---|
| `font` | string \| null | `null` | The font family, inherited from the page when not set. |
| `size` | int \| float | `16` | The font size in pixels. Must be greater than 0. |
| `font-width`<br>named argument `fontwidth` | float | `0.5` | The average width of a character as a proportion of the font size, used to estimate how much space text takes up. Must be greater than 0. |

## attributes

The attributes of the outer SVG element.

| Option | Type | Default | Description |
|---|---|---|---|
| `height` | int \| null | `400` | The height of the chart in pixels, radar and pie charts may set this from the width. Must be greater than 0. |
| `width` | string \| int \| null | `"100%"` | The width of the chart in pixels, or a CSS width such as 100%. |
| `id` | string \| null | `null` | The ID of the chart, which scopes its CSS, generated on each draw when not set. Must be non-empty. |
| `class` | string \| null | `null` | A class name for the chart. |
| `role` | string | `"graphics-datachart"` | The ARIA role of the chart. |
| `overflow` | string | `"visible"` | Whether content outside of the chart is visible. |
| `style` | array | `{"display":"block"}` | CSS properties to set on the chart. |

## legend

The legend, which names each dataset above the chart.

| Option | Type | Default | Description |
|---|---|---|---|
| `display` | bool | `true` | Whether to draw the legend, datasets without a title are not shown. |
| `font` | string \| null | `null` | The font family, the chart font when not set. |
| `size` | int \| float \| null | `null` | The font size in pixels, the chart font size when not set. Must be greater than 0. |
| `font-width`<br>named argument `fontwidth` | float \| null | `null` | The average width of a character as a proportion of the font size, the chart setting when not set. Must be greater than 0. |
| `spacing` | int | `5` | The space between each swatch and its title in pixels. Must be at least 0. |
| `decorator` | Closure \| null | `null` | Formats each title, receiving the title and a context object, its output is SVG markup so must be encoded. |

## tooltip

The tooltips shown when a data point is hovered or focused.

| Option | Type | Default | Description |
|---|---|---|---|
| `display` | bool | `true` | Whether to show tooltips. |
| `duration` | string | `".3s"` | The CSS transition duration when tooltips and points are shown and hidden. |
| `font` | string \| null | `null` | The font family, the chart font when not set. |
| `size` | int \| float \| null | `null` | The font size in pixels, the chart font size when not set. Must be greater than 0. |
| `font-width`<br>named argument `fontwidth` | float \| null | `null` | The average width of a character as a proportion of the font size, the chart setting when not set. Must be greater than 0. |
| `background` | colour \| array \| string | `"#FFF"` | The fill colour of the box. |
| `width` | int | `2` | The border width of the box in pixels. Must be at least 0. |
| `radius` | int | `3` | The corner radius of the box in pixels. Must be at least 0. |
| `color` | colour \| array \| string | `"#000"` | The border colour of the box. |
| `spacing` | int | `5` | The space between each swatch and its value in pixels. Must be at least 0. |
| `padding` | int | `10` | The space inside the box in pixels. Must be at least 0. |

## labelaxis

The labels axis, which positions each row of data, the x-axis of a cartesian chart.

| Option | Type | Default | Description |
|---|---|---|---|
| `field` | string \| int \| null | `null` | The field in the data to label each row with, or null to use the row value or index. |
| `position` | "left" \| "right" \| "top" \| "bottom" | `"bottom"` | The edge of the chart the axis is drawn on. |
| `type` | "labels" \| "number" | `"labels"` | Whether each row is a category, or is positioned by the numeric value of the field. |
| `display` | bool | `true` | Whether to draw the axis. |
| `min` | float \| null | `null` | The minimum value of the axis, calculated from the data when not set. |
| `max` | float \| null | `null` | The maximum value of the axis, calculated from the data when not set. |
| `steps` | float \| null | `null` | The interval between each value on the axis, calculated when not set. |
| `lines` | int | `30` | The maximum number of labels to show. |
| `reverse` | bool | `false` | Whether the axis runs from its maximum to its minimum. |
| `title` | [title](#title) \| string \| null | `null` | The title of the axis, or its text. |
| `labels` | [axislabels](#axislabels) | see [axislabels](#axislabels) | The labels drawn along the axis. |
| `tooltip` | [axistooltip](#axistooltip) | see [axistooltip](#axistooltip) | The heading of each tooltip. |
| `ticks` | [ticks](#ticks) | see [ticks](#ticks) | The tick marks drawn along the axis. |
| `grid` | [grid](#grid) | see [grid](#grid) | The grid lines drawn from the axis. |

## axis

A value axis, which datasets are plotted against.

| Option | Type | Default | Description |
|---|---|---|---|
| `position` | "left" \| "right" \| "top" \| "bottom" | `"left"` | The edge of the chart the axis is drawn on. |
| `type` | "labels" \| "number" \| null | `null` | The type of value the axis represents, detected from the data when not set. |
| `display` | bool | `true` | Whether to draw the axis. |
| `min` | float \| null | `null` | The minimum value of the axis, calculated from the data when not set. |
| `max` | float \| null | `null` | The maximum value of the axis, calculated from the data when not set. |
| `steps` | float \| null | `null` | The interval between each value on the axis, calculated when not set. Must be greater than 0. |
| `lines` | int | `11` | The number of lines to aim for when calculating the steps. Must be at least 2. |
| `reverse` | bool | `false` | Whether the axis runs from its maximum to its minimum. |
| `title` | [title](#title) \| string \| null | `null` | The title of the axis, or its text. |
| `labels` | [axislabels](#axislabels) | see [axislabels](#axislabels) | The labels drawn along the axis. |
| `tooltip` | [axistooltip](#axistooltip) | see [axistooltip](#axistooltip) | The heading of each tooltip, only used by the labels axis. |
| `ticks` | [ticks](#ticks) | see [ticks](#ticks) | The tick marks drawn along the axis. |
| `grid` | [grid](#grid) | see [grid](#grid) | The grid lines drawn from the axis. |

## title

The title of an axis.

| Option | Type | Default | Description |
|---|---|---|---|
| `text` | string \| null | `null` | The text of the title, nothing is drawn when not set. |
| `font` | string \| null | `null` | The font family. |
| `size` | int \| float \| null | `null` | The font size in pixels, 1.5 times the chart font size when not set. Must be greater than 0. |
| `weight` | string \| null | `null` | The font weight. |
| `style` | string \| null | `null` | The font style. |
| `color` | string \| null | `null` | The text colour. |
| `padding` | int \| float | `10` | The space between the title and the axis labels in pixels. Must be at least 0. |
| `display` | bool | `true` | Whether to draw the title. |

## axislabels

The labels drawn along an axis.

| Option | Type | Default | Description |
|---|---|---|---|
| `font` | string \| null | `null` | The font family. |
| `size` | int \| float \| null | `null` | The font size in pixels, the chart font size when not set. Must be greater than 0. |
| `font-width`<br>named argument `fontwidth` | float \| null | `null` | The average width of a character as a proportion of the font size, the chart setting when not set. Must be greater than 0. |
| `weight` | string \| null | `null` | The font weight. |
| `style` | string \| null | `null` | The font style. |
| `color` | string \| null | `null` | The text colour. |
| `decorator` | Closure \| null | `null` | Formats each label, receiving the value and a context object, built-in functions can be passed as a first-class callable e.g. strtoupper(...). |
| `steps` | float \| null | `null` | The interval between labels, the axis steps when not set. Must be greater than 0. |
| `display` | bool | `true` | Whether to draw the labels. |
| `angle` | int \| float \| null | `null` | The angle to rotate horizontal labels by, they are rotated automatically when long. |
| `hreffield` | string \| int \| null | `null` | The field in the data containing a URL to link each label to. |

## axistooltip

The heading of each tooltip, which shows the label of the data point.

| Option | Type | Default | Description |
|---|---|---|---|
| `font` | string \| null | `null` | The font family. |
| `size` | int \| float \| null | `null` | The font size in pixels, the tooltip font size when not set. Must be greater than 0. |
| `weight` | string \| null | `"bold"` | The font weight. |
| `style` | string \| null | `null` | The font style. |
| `color` | string \| null | `null` | The text colour. |
| `decorator` | Closure \| null | `null` | Formats the heading, receiving the value and a context object. |
| `display` | bool | `true` | Whether to draw the heading. |

## ticks

The tick marks drawn along an axis.

| Option | Type | Default | Description |
|---|---|---|---|
| `width` | int \| float | `5` | The length of each tick in pixels. Must be at least 0. |
| `stroke` | int \| float | `1` | The thickness of each tick in pixels. Must be at least 0. |
| `padding` | int \| float | `5` | The space between the ticks and the labels in pixels. Must be at least 0. |
| `steps` | float \| null | `null` | The interval between ticks, the axis steps when not set. Must be greater than 0. |
| `color` | string | `"#999"` | The colour of the ticks. |
| `display` | bool | `true` | Whether to draw the ticks. |

## grid

The grid lines drawn across the chart from an axis.

| Option | Type | Default | Description |
|---|---|---|---|
| `stroke` | int \| float | `1` | The thickness of each line in pixels. Must be at least 0. |
| `steps` | float \| null | `null` | The interval between lines, the axis steps when not set. Must be greater than 0. |
| `color` | string | `"#DDD"` | The colour of the lines. |
| `display` | bool | `true` | Whether to draw the lines. |

## dataset

A series of values from the data, drawn as a line, bars, a radar area or pie slices.

| Option | Type | Default | Description |
|---|---|---|---|
| `type` | "line" \| "bar" \| "radial" \| "pie" \| "treemap" \| "sankey" \| null | `null` | How the dataset is drawn, set by the chart type when not set. |
| `title` | string \| null | `null` | The name of the dataset, shown in the legend and tooltips. |
| `field` | string \| int \| null | `null` | The field in the data containing the values, or null when each row is a value. |
| `rangefield` | string \| int \| null | `null` | The field containing the other end of a range, drawn as a band or a floating bar. |
| `comparefield` | string \| int \| null | `null` | The field containing values to compare against, such as the previous period. |
| `comparerangefield` | string \| int \| null | `null` | The field containing the other end of the comparison range. |
| `axis` | string \| int | `0` | The key of the axis to plot the dataset against. |
| `color` | colour \| array \| string \| null | `null` | The line or border colour, picked from the chart colours when not set. |
| `width` | int \| null | `null` | The line or border width in pixels, set by the dataset type when not set. Must be at least 0. |
| `dash` | array of float \| int \| float \| null | `null` | The dash pattern of the line, as a length or a list of lengths. Must be at least 0. |
| `background` | colour \| array \| string \| bool \| null | `true` | The fill colour, true to derive it from the colour, or null or false for no fill. |
| `comparecolor` | colour \| array \| string \| null | `null` | The line colour of the comparison data, a faded version of the colour when not set. |
| `comparewidth` | int \| null | `2` | The line width of the comparison data in pixels. Must be at least 0. |
| `comparedash` | array of float \| int \| float \| null | `[6,3]` | The dash pattern of the comparison line. Must be at least 0. |
| `comparebackground` | colour \| array \| string \| null | `null` | The fill colour of the comparison data, or null for no fill. |
| `animation` | float \| null | `0.5` | The duration of the drawing animation in seconds, or null for no animation. Must be at least 0. |
| `decorator` | Closure \| false \| null | `null` | Formats each value, receiving the value and a context object, numbers are formatted when not set, false shows values as they are. |
| `spacing` | int | `0` | The gap in pixels between the rings of a multi-dataset pie chart. Must be at least 0. |
| `gap` | float \| null | `null` | The share of each label's space left empty between its bars and the next label's, set by the dataset type when not set. Must be at least 0 and at most 0.9. |
| `points` | [points](#points) | see [points](#points) | The markers drawn at each data point. |

## points

The markers drawn at each data point when it is hovered or focused.

| Option | Type | Default | Description |
|---|---|---|---|
| `display` | bool | `true` | Whether to draw the points, which also controls the tooltips. |
| `type` | string | `"circle"` | The SVG element to draw each point with. Must be non-empty. |
| `radius` | int | `6` | The radius of each point in pixels. Must be at least 0. |
| `duration` | string | `".3s"` | The CSS transition duration of the hover effect. |
| `background` | colour \| array \| string \| null | `null` | The fill colour, derived from the dataset colour when not set. |
| `width` | int | `5` | The stroke width of each point in pixels, which also widens the area that can be hovered. Must be at least 0. |
| `color` | colour \| array \| string \| null | `null` | The stroke colour. |

## sankey

The columns of a sankey chart, the values flowing between them are read from the dataset.

| Option | Type | Default | Description |
|---|---|---|---|
| `columns` | array of [column](#column) | `[]` | The columns from left to right, a sankey chart needs at least two. |
| `spacing` | int | `20` | The gap in pixels between the nodes of a column. Must be at least 0. |
| `width` | int | `14` | The width of each node in pixels. Must be at least 1. |

## column

A column of a sankey chart, which has a node for each value of its field.

| Option | Type | Default | Description |
|---|---|---|---|
| `field` | string \| int | required | The field in the data naming the node each row flows through in this column. |
| `title` | string \| null | `null` | The caption drawn above the column. |
| `decorator` | Closure \| null | `null` | Formats the name of each node, receiving the name and a context object. |

## Values

### charttype

The type of chart to draw: `cartesian`, `line`, `bar`, `radar`, `pie`, `treemap`, `sankey`.

### datasettype

The way a dataset is drawn: `line`, `bar`, `radial`, `pie`, `treemap`, `sankey`.

### position

The edge of the chart an axis is drawn on: `left`, `right`, `top`, `bottom`.

### valuetype

The type of value an axis represents: `labels`, `number`.

### labelposition

Where text formatted by a decorator is drawn: `axis`, `tooltip`, `legend`.

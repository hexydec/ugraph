# Configuration reference

This file is generated from the options each class parses by `composer docs`, do not edit it by hand.

A chart is created as the class of its type, with its options as named arguments, such as `new pie(radius: 50, datasets: [['field' => 'visits']])`, or from one array with `new ugraph(['type' => 'pie', ...])`. The options of the axes, datasets and other parts of the chart are arrays, keyed by the options in each section below.

Options that are not set take their default, which a chart or dataset type may change, see [defaults by type](#defaults-by-type). Where an option is worked out from others when it is not set, such as a fill derived from the colour, set it to `false` for none.

A `colour` can be a colour object, a CSS colour string, an array with `color`, `opacity` and `offset` keys, or an array of these for a vertical gradient. Opacity is only combined into hex colours, other colours set it as a separate attribute.

## chart

The options and drawing of every type of chart, each type of chart is drawn by a class that extends it.

| Option | Type | Default | Description |
|---|---|---|---|
| `type` | "cartesian" \| "line" \| "bar" \| "radar" \| "pie" \| "treemap" \| "sankey" | `"cartesian"` | The type of chart. |
| `precision` | int | `2` | The number of decimal places coordinates are rounded to, fewer makes a smaller SVG. |
| `responsive` | array | `[1000,600]` | The container widths in pixels at which alternate labels are hidden, halving them at each width, from widest to narrowest. |
| `font` | string | `null` | The font family, inherited from the page when not set, passed to each part of the chart that does not set its own. |
| `size` | int \| float | `16` | The font size in pixels, passed to each part of the chart that does not set its own. |
| `fontwidth` | float | `0.5` | The average width of a character as a proportion of the font size, used to estimate how much space text takes up, passed to each part of the chart that does not set its own. |
| `colors` | array | `["#1f396f","#00713d","#d62330","#fb5d36","#6b4598","#f9bc5b","#00b9ea"]` | The colours datasets are given when they do not set their own. |
| `attr` | array | `{"overflow":"visible","height":400,"width":"100%","role":"graphics-datachart","style":{"display":"block"},"id":null}` | The attributes of the outer SVG element, merged over these defaults, where the height and width size the chart. |
| `legend` | array, see [legend](#legend) | see [legend](#legend) | The legend. |
| `tooltip` | array, see [tooltip](#tooltip) | see [tooltip](#tooltip) | The tooltips. |
| `labels` | array, see [labels](#labels) | `[[]]` | The options of each labels axis, which positions each row of data, a sankey chart has one for each column. |
| `axes` | array, see [axis](#axis) | `[[]]` | The options of each value axis, keyed by the name datasets use to refer to them. |
| `datasets` | array, see [dataset](#dataset) | `[[]]` | The options of each dataset. |
| `radius` | int | `0` | The size of the hole in the middle of a pie chart as a percentage, making it a doughnut. |

## legend

.

| Option | Type | Default | Description |
|---|---|---|---|
| `display` | bool | `true` | Whether to draw the legend, datasets without a title are not shown. |
| `font` | string | `null` | The font family, the chart font when not set. |
| `size` | int \| float | worked out | The font size in pixels, the chart font size when not set. |
| `fontwidth` | float | worked out | The average width of a character as a proportion of the font size, the chart setting when not set. |
| `spacing` | int | `5` | The space between each swatch and its title in pixels. |
| `decorator` | Closure | `null` | Formats each title, receiving the title and a context object, its output is SVG markup so must be encoded, the title is drawn as text when not set. |

## tooltip

The tooltip shown when a value is hovered or focused, headed by the label of its row with a line for each dataset.

| Option | Type | Default | Description |
|---|---|---|---|
| `display` | bool | `true` | Whether to show tooltips. |
| `duration` | string | `".3s"` | The CSS transition duration when tooltips and points are shown and hidden. |
| `font` | string | `null` | The font family, the chart font when not set. |
| `size` | int \| float | worked out | The font size in pixels, the chart font size when not set. |
| `fontwidth` | float | worked out | The average width of a character as a proportion of the font size, the chart setting when not set. |
| `background` | colour \| array \| string | worked out | The fill colour of the box. |
| `width` | int | `2` | The border width of the box in pixels. |
| `radius` | int | `3` | The corner radius of the box in pixels. |
| `color` | colour \| array \| string | worked out | The border colour of the box. |
| `spacing` | int | `5` | The space between each swatch and its value in pixels. |
| `padding` | int | `10` | The space inside the box in pixels. |
| `heading` | array, see [heading](#heading) | see [heading](#heading) | The heading of each tooltip, the label of the row from the labels axis. |

## labels

The labels axis, which positions each row of data, such as the x-axis of a cartesian chart or a column of a sankey chart. Its `type` is `"labels"` when it is not set, see [chart types](#chart-types) for the other defaults each chart sets.

| Option | Type | Default | Description |
|---|---|---|---|
| `field` | string \| int | `null` | The field in the data to label each row with, or null to use the row value or index. |
| Every option of [axis](#axis) | | | |

## axis

A value axis, which datasets are plotted against.

| Option | Type | Default | Description |
|---|---|---|---|
| `position` | "left" \| "right" \| "top" \| "bottom" | `"left"` | The edge of the chart the axis is drawn on. |
| `type` | "labels" \| "number" | worked out | The type of value the axis represents, detected from the data when not set. |
| `display` | bool | `true` | Whether to draw the axis. |
| `min` | int \| float | worked out | The value at the start of the axis, calculated from the data when not set, larger than the max when the axis is reversed. |
| `max` | int \| float | worked out | The value at the end of the axis, calculated from the data when not set. |
| `steps` | float | worked out | The interval between each value on the axis, calculated when not set. |
| `lines` | int | `11` | The number of lines to aim for when calculating the steps. |
| `reverse` | bool | `false` | Whether the axis runs from its maximum to its minimum. |
| `font` | string | `null` | The font family, the chart font when not set, passed to each part of the axis that does not set its own. |
| `size` | int \| float | worked out | The font size in pixels, the chart font size when not set, passed to each part of the axis that does not set its own. |
| `fontwidth` | float | worked out | The average width of a character as a proportion of the font size, the chart setting when not set, passed to the labels when they do not set their own. |
| `title` | array, see [title](#title) \| string | see [title](#title) | The title of the axis. |
| `labels` | array, see [axislabels](#axislabels) | see [axislabels](#axislabels) | The labels drawn along the axis. |
| `ticks` | array, see [ticks](#ticks) | see [ticks](#ticks) | The tick marks drawn along the axis. |
| `grid` | array, see [grid](#grid) | see [grid](#grid) | The grid lines drawn from the axis. |

## title

The title of an axis.

| Option | Type | Default | Description |
|---|---|---|---|
| `text` | string | `null` | The text of the title, nothing is drawn when not set. |
| `font` | string | `null` | The font family, the axis font when not set. |
| `size` | int \| float | `20` | The font size in pixels, 1.25 times the axis font size when not set. |
| `weight` | string | `null` | The font weight. |
| `style` | string | `null` | The font style. |
| `color` | string | `null` | The text colour. |
| `padding` | int \| float | `10` | The space between the title and the axis labels in pixels. |
| `display` | bool | `true` | Whether to draw the title. |

## axislabels

The labels drawn along an axis.

| Option | Type | Default | Description |
|---|---|---|---|
| `font` | string | `null` | The font family, the axis font when not set. |
| `size` | int \| float | `16` | The font size in pixels, the axis font size when not set. |
| `fontwidth` | float | `0.5` | The average width of a character as a proportion of the font size, the axis setting when not set. |
| `weight` | string | `null` | The font weight. |
| `style` | string | `null` | The font style. |
| `color` | string | `null` | The text colour. |
| `decorator` | Closure \| false | worked out | Formats each label, receiving the value and a context object, shows the value as it is when not set or false. |
| `steps` | float | `null` | The interval between labels, the axis steps when not set. |
| `display` | bool | `true` | Whether to draw the labels. |
| `angle` | int \| float | `null` | The angle to rotate horizontal labels by, they are rotated automatically when long. |
| `hreffield` | string \| int | `null` | The field in the data containing a URL to link each label to. |

## heading

The heading of each tooltip, which shows the label of the data point.

| Option | Type | Default | Description |
|---|---|---|---|
| `font` | string | `null` | The font family, the tooltip font when not set. |
| `size` | int \| float | `16` | The font size in pixels, the tooltip font size when not set. |
| `weight` | string \| false | `"bold"` | The font weight, false for the normal weight. |
| `style` | string | `null` | The font style. |
| `color` | string | `null` | The text colour. |
| `decorator` | Closure \| false | worked out | Formats the heading, receiving the value and a context object, shows the value as it is when not set or false. |
| `display` | bool | `true` | Whether to draw the heading. |

## ticks

The tick marks drawn along an axis.

| Option | Type | Default | Description |
|---|---|---|---|
| `width` | int \| float | `5` | The length of each tick in pixels, or the width of each node of a sankey column. |
| `stroke` | int \| float | `1` | The thickness of each tick in pixels. |
| `padding` | int \| float | `5` | The space between the ticks and the labels in pixels. |
| `steps` | float | `null` | The interval between ticks, the axis steps when not set. |
| `color` | string | `"#999"` | The colour of the ticks. |
| `display` | bool | `true` | Whether to draw the ticks. |

## grid

The grid lines drawn from an axis.

| Option | Type | Default | Description |
|---|---|---|---|
| `stroke` | int \| float | `1` | The thickness of each line in pixels. |
| `steps` | float | `null` | The interval between lines, the axis steps when not set. |
| `color` | string | `"#DDD"` | The colour of the lines. |
| `display` | bool | `true` | Whether to draw the lines. |

## dataset

A series of values from the data, each type of dataset is drawn by a class that extends it.

| Option | Type | Default | Description |
|---|---|---|---|
| `title` | string | `null` | The name of the dataset, shown in the legend and tooltips. |
| `field` | string \| int | `null` | The field in the data containing the values, or null when each row is a value. |
| `rangefield` | string \| int | `null` | The field containing the other end of a range, drawn as a band or a floating bar. |
| `comparefield` | string \| int | `null` | The field containing values to compare against, such as the previous period. |
| `comparerangefield` | string \| int | `null` | The field containing the other end of the comparison range. |
| `axis` | string \| int | `0` | The key of the axis to plot the dataset against. |
| `color` | colour \| array \| string | worked out | The line or border colour, picked from the chart colours when not set. |
| `width` | int | `2` | The line or border width in pixels. |
| `dash` | array \| int \| float \| false | `null` | The dash pattern of the line, as a length or a list of lengths, solid when not set. |
| `background` | colour \| array \| string \| bool | `null` | The fill colour, derived from the colour by the dataset type when not set, false for no fill. |
| `comparecolor` | colour \| array \| string \| false | `null` | The line colour of the comparison data, derived from the colour by the dataset type when not set, false for no line. |
| `comparewidth` | int | `2` | The line width of the comparison data in pixels. |
| `comparedash` | array \| int \| float \| false | `[6,3]` | The dash pattern of the comparison line, false for a solid line. |
| `comparebackground` | colour \| array \| string \| false | `null` | The fill colour of the comparison data, none when not set. |
| `decorator` | Closure \| false | worked out | Formats each value, receiving the value and a context object, numbers are formatted with thousand separators when not set, false to show values as they are. |
| `points` | array | `[]` | The options of the highlight drawn at each data point, parsed by each point, which works out the ones not set. |
| `animation` | float \| false | `0.5` | The duration of the drawing animation in seconds, false for no animation. |
| `other` | float | `0` | The share of the total under which rows are grouped into one at the end, 0 to draw every row, set by the first dataset for all of them. |
| `otherlimit` | int | `0` | The most rows drawn, counting the grouped row, the rest are grouped into one at the end, 0 for no limit, set by the first dataset for all of them. |
| `othertitle` | string | `"Other"` | The label of the grouped row. |
| `otheritems` | int | `10` | The most grouped rows listed in the tooltip of the grouped row. |
| `othermore` | string | `"+%d more"` | The line ending the list when more rows are grouped than are listed, where %d is the number not listed. |

## points

The marker drawn at each value of a line or radar chart when it is hovered or focused, the points of other charts take only display, background and color.

| Option | Type | Default | Description |
|---|---|---|---|
| `x` | float | `null` | The horizontal position the tooltip is anchored at as a percentage, or null when the point has no position. |
| `y` | float | `null` | The vertical position the tooltip is anchored at as a percentage, or null when the point has no position. |
| `y2` | float | `null` | The y-coordinate percentage position of the other end of a range, or null when the point is not a range or that value is missing. |
| `type` | string | `"circle"` | The shape of each point: circle, square, diamond or triangle. |
| `radius` | int | `6` | The radius of each point in pixels. |
| `width` | int | `5` | The stroke width of each point in pixels, which also widens the area that can be hovered. |

## Defaults by type

### Chart types

Each chart type is drawn by its own class, which sets these defaults under the options it is given.

| Type | Defaults |
|---|---|
| `cartesian` | Draws the labels axis along the bottom with up to 30 labels, when they are not set. |
| `radar` | Draws a spoke for each of up to 30 labels, when it is not set. |
| `pie` | Labels the slices with their share of the total instead of drawing a legend, when they are not set. |
| `treemap` | Labels the tiles instead of drawing a legend, when it is not set. |
| `sankey` | Labels the nodes instead of drawing a legend, and draws the nodes 14 pixels wide, when they are not set. |

### Dataset types

Each dataset is drawn by the class of its type, which adds the options it alone uses and sets these defaults under the options it is given.

| Type | Defaults |
|---|---|
| `line` | Fills the line with a fade from its colour and draws the comparison in a faded version of it, when they are not set. |
| `bar` | Adds `gap`: `0.2`, the share of each label's space left empty between its bars and the next label's.<br>Fills the bars with their colour, outlined in a darker shade of it, and fills hovered bars with a lighter or darker shade of their fill, when they are not set. |
| `radar` | Fills the area with a fade from its colour and draws the comparison in a faded version of it, when they are not set. |
| `pie` | `width`: `0`<br>`points`: `{"background":"#FFFFFF33"}`<br>`other`: `0.02`<br>Adds `spacing`: `0`, the gap in pixels between each ring and the next. |
| `treemap` | `other`: `0.02`<br>Adds `spacing`: `0`, the gap in pixels between the tiles.<br>`points`: `{"background":"#FFFFFF33"}`<br>Separates the tiles with a white border, unless the dataset sets its colour. |
| `sankey` | `width`: `0`<br>`otherlimit`: `5`<br>Adds `spacing`: `20`, the gap in pixels between the nodes of a column.<br>`points`: `{"background":"#FFFFFF66"}`<br>Formats each value with its share of the total, when the decorator is not set. |

## Values

### charttype

The type of chart to draw: `cartesian`, `line`, `bar`, `radar`, `pie`, `treemap`, `sankey`.

### datasettype

The way a dataset is drawn: `line`, `bar`, `radar`, `pie`, `treemap`, `sankey`.

### position

The edge of the chart an axis is drawn on: `left`, `right`, `top`, `bottom`.

### valuetype

The type of value an axis represents: `labels`, `number`.

### labelposition

Where text formatted by a decorator is drawn: `axis`, `tooltip`, `legend`.

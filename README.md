# uGraph: PHP SVG Charts
A PHP based responsive SVG Chart generator.

![Licence: MIT](https://img.shields.io/badge/Licence-MIT-lightgrey.svg)
![Status: Alpha](https://img.shields.io/badge/Status-Alpha-red.svg)

## Another Charting Package?

Yes there are a number of well established charting packages available, most are Javascript based. But there are a number of advantages to server-side generation such as:

- No library to download
- No Javascript to parse and process
- Loads faster than Javascript counterparts
- Uses less battery to render
- Can be pre-generated and cached
- Can be rendered inline, reducing HTTP requests/overhead
- Compresses well with Gzip or Brotli
- Harder to extract the source data from the code

SVG2 reached its latest draft in February 2020, and is now well supported in all evergreen browsers. So it seemed like it could be possible to develop a package to generate static, responsive SVG charts.

## Browser Support

This package has been designed to output SVG code that will render in evergreen browsers:

- Any browser based on Blink/Chromium, such as Chrome, Opera, and new Edge
- Gecko based browsers, such as Mozilla Firefox
- Safari based browser on MacOS and iOS

Due to lack of SVG2 support (Specifically the `<ForeignObject>` tag), output will likely render mostly blank in any version of Internet Explorer. Support in Microsoft Edge Legacy (EdgeHTML rendering engine) is currently unknown.

### Safari Shim

Safari has historically had limited or broken support for the SVG `<foreignObject>` element, which uGraph uses to apply CSS padding to the chart content area. To work around this, the library automatically detects Safari via the `HTTP_USER_AGENT` header and switches to an alternative pure-SVG rendering path.

**How it works:**

- Safari is detected server-side by checking for `AppleWebKit` in the user agent, excluding Chrome, CriOS, and Android (which share the WebKit string but support `foreignObject` correctly).
- When Safari is detected, `<foreignObject>` wrappers are omitted throughout all chart types.
- For **cartesian charts** (line, bar), padding is applied using a nested `<svg>` element with CSS `calc()` sizing (`width: calc(100% - Npx)`) instead of an HTML `<div>` with CSS padding.
- For **pie/doughnut** and **radar charts**, a similar nested SVG structure replaces the `foreignObject`-based layout, using SVG `x`/`y` attributes and CSS `calc()` for positioning.

**Known limitations:**

- Right-axis titles and labels may be positioned slightly differently in Safari compared to other browsers. This is due to a fundamental constraint of SVG's percentage coordinate resolution, which resolves against the SVG viewport (determined by SVG `width`/`height` attributes) rather than the CSS-rendered size. A full fix would require either JavaScript-assisted layout or a viewBox-based coordinate system.

## Usage

To create an SVG chart:

```php
$obj = new \hexydec\ugraph\ugraph();
$svg = $obj->draw($data);

\header('Content-Type: image/svg+xml; charset=UTF-8');
exit($svg);
```

With zero config `$data` should be a single dimensional array containing a sequence of values.

To use a multi-dimensional array, and to have multiple axes, you will need to specify some datasets/axes and set the `field` option to the key in `$data` to extract the data from, like this:

```php
$config = [
	'labels': {
		'field': 'date'
	},
	'datasets': [
		{
			'title': 'Views',
			'field': 'views'
		},
		{
			'title': 'Unique Views',
			'field': 'unique'
		}
	]
];
$obj = new \hexydec\ugraph\ugraph($config);
$svg = $obj->draw($data);

header('Content-Type: image/svg+xml; charset=UTF-8');
exit($svg);
```

There is currently no documentation, so you will have to look at the source code to find the options.

## Project Aims

- To generate responsive SVG charts with little or no Javascript
- To support the latest browsers
- To render a number of different chart types, such as:
    - line
	- bar
	- radar
	- pie*
	- doughnut*
- To integrate easily with a multi-dimensional datasource such as from a database
- To be able to produce charts with near zero configuration
- To be easy to configure, with sensible defaults, global options, and finite control
- To have enough configuration options to customise charts to the desired layout/style/brand

*Not working yet

## Status

**Currently this software is in Alpha**, there will be bugs, unimplemented featured, and untested ways of using it, but it will render a chart.

## Contributing

If you find an issue with uGraph, please create an issue in the tracker.

If you wish to fix an issue yourself, please fork the code, fix the issue, then create a pull request, and I will evaluate your submission.

## Licence

The MIT License (MIT). Please see [License File](LICENCE) for more information.

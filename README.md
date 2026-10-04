# uGraph: PHP SVG Chart Generator

A powerful, lightweight PHP library for generating responsive SVG charts on the server-side. uGraph produces crisp, scalable charts with minimal overhead and excellent performance characteristics.

![Licence: MIT](https://img.shields.io/badge/Licence-MIT-lightgrey.svg)
![Status: Alpha](https://img.shields.io/badge/Status-Alpha-red.svg)
![PHP Version](https://img.shields.io/badge/PHP-%3E%3D8.1-blue.svg)

## Why Server-Side Chart Generation?

Whilst there are numerous established charting libraries available, most rely on client-side JavaScript. Server-side SVG generation offers significant advantages:

**Performance Benefits:**
- No JavaScript library downloads required
- No client-side parsing or processing overhead
- Faster initial page loads
- Reduced battery consumption on mobile devices
- Charts render immediately without JavaScript delays

**Technical Advantages:**
- Charts can be pre-generated and cached for optimal performance
- Inline rendering eliminates additional HTTP requests
- Excellent compression ratios with Gzip or Brotli
- Enhanced data security (harder to extract raw data from rendered output)
- Works in environments where JavaScript is disabled

**Scalability:**
- Server-side generation reduces client-side computational load
- Consistent rendering across all devices and browsers
- Better suited for high-traffic applications

## Browser Support

uGraph generates standards-compliant SVG2 output optimised for modern browsers:

**Fully Supported:**
- Chrome, Edge, Opera (Blink/Chromium engine)
- Firefox (Gecko engine)
- Safari (WebKit engine on macOS and iOS)

**Limited Support:**
- Internet Explorer: Minimal support due to lack of SVG2 features (particularly `<foreignObject>`)
- Edge Legacy: Support status unknown

## Installation

Install via Composer:

```bash
composer require hexydec/ugraph
```

**Requirements:**
- PHP 8.1 or higher
- No additional dependencies required

## Quick Start

### Basic Line Chart

```php
<?php
use hexydec\ugraph\ugraph;

// Simple array data
$data = [2, 5, 7, 8, 3, 5, 8, 4, 1, 0, 5, 3, 8, 4, 6, 10, 9, 6, 4, 1];

// Create chart with minimal configuration
$chart = new ugraph(['type' => 'line']);
$svg = $chart->draw($data);

// Output as SVG
header('Content-Type: image/svg+xml; charset=UTF-8');
echo $svg;
?>
```

### Multi-Dimensional Data

```php
<?php
use hexydec\ugraph\ugraph;

// Multi-dimensional dataset
$data = [
    ['date' => '1st Jan', 'views' => 120, 'unique' => 95],
    ['date' => '2nd Jan', 'views' => 150, 'unique' => 110],
    ['date' => '3rd Jan', 'views' => 89,  'unique' => 75],
    ['date' => '4th Jan', 'views' => 200, 'unique' => 145],
    // ... more data points
];

$config = [
    'type' => 'line',
    'attr' => [
        'height' => 400,
        'width' => '100%'
    ],
    'labels' => [
        'field' => 'date'
    ],
    'datasets' => [
        [
            'title' => 'Total Views',
            'field' => 'views',
            'color' => '#1f396f'
        ],
        [
            'title' => 'Unique Views', 
            'field' => 'unique',
            'color' => '#00713d'
        ]
    ]
];

$chart = new ugraph($config);
$svg = $chart->draw($data);

echo $svg;
?>
```

## Chart Types

### Line Charts

Perfect for displaying trends over time or continuous data.

```php
$config = [
    'type' => 'line', // or 'cartesian'
    'datasets' => [
        [
            'title' => 'Revenue',
            'field' => 'revenue',
            'color' => '#1f396f',
            'points' => [
                'display' => true,
                'radius' => 3
            ]
        ]
    ]
];
```

### Bar Charts

Ideal for comparing discrete categories or values.

```php
$config = [
    'type' => 'bar', 
    'datasets' => [
        [
            'type' => 'bar',
            'title' => 'Sales',
            'field' => 'sales',
            'color' => '#00713d'
        ]
    ],
    'axes' => [
        [
            'grid' => [
                'steps' => 2
            ]
        ]
    ]
];
```

### Radar Charts

Excellent for multi-dimensional comparisons and performance metrics.

```php
$data = [
    ['skill' => 'PHP', 'current' => 4, 'target' => 5],
    ['skill' => 'JavaScript', 'current' => 3, 'target' => 4],
    ['skill' => 'CSS', 'current' => 4, 'target' => 4],
    ['skill' => 'SQL', 'current' => 3, 'target' => 4]
];

$config = [
    'type' => 'radar',
    'attr' => ['height' => 400],
    'labels' => ['field' => 'skill'],
    'datasets' => [
        [
            'title' => 'Current Level',
            'field' => 'current',
            'color' => '#1f396f'
        ],
        [
            'title' => 'Target Level',
            'field' => 'target', 
            'color' => '#d62330',
            'dash' => [5, 5] // Dashed line
        ]
    ],
    'axes' => [
        [
            'min' => 0,
            'max' => 5,
            'steps' => 1
        ]
    ]
];
```

### Pie Charts (Development)

Note: Pie and doughnut charts are currently under development.

```php
$config = [
    'type' => 'pie',
    'radius' => 0, // 0 for pie, >0 for doughnut (percentage)
    // Configuration pending implementation
];
```

## Configuration Reference

### Chart Container

```php
$config = [
    'attr' => [
        'height' => 400,           // Chart height in pixels
        'width' => '100%',         // Chart width (pixels or percentage)
        'id' => 'my-chart',        // Custom ID (auto-generated if omitted)
        'role' => 'graphics-datachart' // Accessibility role
    ],
    'responsive' => [1000, 600],   // Breakpoints for responsive behaviour
    'precision' => 2               // Decimal precision for SVG coordinates
];
```

### Styling and Colours

```php
$config = [
    'colors' => [                  // Default colour palette
        '#1f396f', '#00713d', '#d62330', '#fb5d36', 
        '#6b4598', '#f9bc5b', '#00b9ea'
    ],
    'config' => [
        'font' => 'Arial, sans-serif',
        'size' => 16,              // Font size in pixels
        'font-width' => 0.5        // Font width multiplier
    ]
];
```

### Legend Configuration

```php
$config = [
    'legend' => [
        'display' => true          // Show/hide legend
    ]
];
```

### Labels and Axes

```php
$config = [
    'labels' => [
        'field' => 'date',         // Data field for x-axis labels
        'position' => 'bottom',    // Label position
        'display' => true,         // Show/hide labels
        'lines' => 30              // Maximum label lines
    ],
    'axes' => [
        [
            'min' => 0,            // Minimum axis value
            'max' => 100,          // Maximum axis value
            'steps' => 10,         // Step interval
            'labels' => [
                'display' => true
            ],
            'grid' => [
                'display' => true,
                'steps' => 2        // Grid line frequency
            ],
            'ticks' => [
                'display' => true
            ]
        ]
    ]
];
```

### Dataset Configuration

```php
$config = [
    'datasets' => [
        [
            'title' => 'Dataset Name',    // Legend label
            'field' => 'data_field',      // Source data field
            'color' => '#1f396f',         // Line/bar colour
            'background' => '#e6f2ff',    // Fill colour (optional)
            'dash' => [5, 5],             // Dashed line pattern
            'points' => [
                'display' => true,        // Show data points
                'radius' => 3             // Point radius
            ],
            'axis' => 0                   // Axis index for this dataset
        ]
    ]
];
```

### Tooltips

```php
$config = [
    'tooltips' => [
        'display' => true,
        'duration' => '.3s'        // Transition duration
    ]
];
```

## Advanced Examples

### Financial Dashboard

```php
$stockData = [
    ['date' => '2023-01-01', 'open' => 100, 'close' => 105, 'volume' => 1000000],
    ['date' => '2023-01-02', 'open' => 105, 'close' => 102, 'volume' => 1200000],
    ['date' => '2023-01-03', 'open' => 102, 'close' => 108, 'volume' => 980000]
];

$config = [
    'type' => 'line',
    'attr' => ['height' => 300],
    'labels' => ['field' => 'date'],
    'datasets' => [
        [
            'title' => 'Opening Price',
            'field' => 'open',
            'color' => '#1f396f'
        ],
        [
            'title' => 'Closing Price',
            'field' => 'close', 
            'color' => '#00713d'
        ]
    ],
    'axes' => [
        [
            'grid' => ['display' => true],
            'labels' => ['display' => true]
        ]
    ]
];

$chart = new ugraph($config);
echo $chart->draw($stockData);
```

### Performance Metrics Radar

```php
$metrics = [
    ['metric' => 'Speed', 'score' => 85, 'target' => 90],
    ['metric' => 'Memory Usage', 'score' => 72, 'target' => 80],
    ['metric' => 'CPU Efficiency', 'score' => 91, 'target' => 85],
    ['metric' => 'Network I/O', 'score' => 68, 'target' => 75],
    ['metric' => 'Database Queries', 'score' => 89, 'target' => 95]
];

$config = [
    'type' => 'radar',
    'attr' => ['height' => 500],
    'labels' => ['field' => 'metric'],
    'datasets' => [
        [
            'title' => 'Current Performance',
            'field' => 'score',
            'color' => '#00713d',
            'background' => 'rgba(0, 113, 61, 0.1)'
        ],
        [
            'title' => 'Target Performance',
            'field' => 'target',
            'color' => '#d62330',
            'dash' => [3, 3],
            'background' => null
        ]
    ],
    'axes' => [
        [
            'min' => 0,
            'max' => 100,
            'steps' => 20,
            'lines' => 5
        ]
    ]
];
```

### Minimal Chart (Sparkline Style)

```php
$data = [23, 45, 32, 67, 89, 34, 56, 78, 23, 45];

$config = [
    'type' => 'line',
    'attr' => ['height' => 60],
    'labels' => ['display' => false],
    'legend' => ['display' => false],
    'datasets' => [
        [
            'points' => ['display' => false],
            'color' => '#1f396f'
        ]
    ],
    'axes' => [
        [
            'labels' => ['display' => false],
            'grid' => ['display' => false],
            'ticks' => ['display' => false]
        ]
    ]
];
```

## Integration Examples

### Laravel Integration

```php
// In a Laravel controller
public function chartData()
{
    $data = User::select('created_at', 'active_users')
                ->where('created_at', '>=', now()->subDays(30))
                ->get()
                ->toArray();
    
    $config = [
        'type' => 'line',
        'labels' => ['field' => 'created_at'],
        'datasets' => [
            [
                'title' => 'Active Users',
                'field' => 'active_users'
            ]
        ]
    ];
    
    $chart = new ugraph($config);
    
    return response($chart->draw($data))
           ->header('Content-Type', 'image/svg+xml');
}
```

### Caching for Performance

```php
function generateCachedChart($data, $config, $cacheKey)
{
    $cache = new Cache(); // Your caching implementation
    
    if ($svg = $cache->get($cacheKey)) {
        return $svg;
    }
    
    $chart = new ugraph($config);
    $svg = $chart->draw($data);
    
    $cache->set($cacheKey, $svg, 3600); // Cache for 1 hour
    
    return $svg;
}
```

## Performance Optimisation

### Output Compression

uGraph generates compact SVG output that compresses exceptionally well:

```php
// Enable output compression
if (extension_loaded('zlib')) {
    ob_start('ob_gzhandler');
}

header('Content-Type: image/svg+xml; charset=UTF-8');
header('Content-Encoding: gzip');

$chart = new ugraph($config);
echo $chart->draw($data);
```

**Typical compression ratios:**
- Raw SVG: 15-25kb
- Gzipped: 2-4kb (80-90% compression)

### Responsive Design

uGraph charts are inherently responsive and adapt to container sizes:

```css
.chart-container {
    width: 100%;
    max-width: 800px;
    margin: 0 auto;
}

.chart-container svg {
    width: 100%;
    height: auto;
}
```

## Troubleshooting

### Common Issues

**Charts not displaying:**
- Ensure your server supports SVG output
- Check that the `Content-Type` header is set correctly
- Verify browser compatibility (avoid Internet Explorer)

**Performance concerns:**
- Implement caching for frequently accessed charts
- Reduce dataset size for complex charts
- Use appropriate precision settings to minimise SVG file size

**Styling problems:**
- Ensure CSS selectors don't conflict with chart IDs
- Use the chart's generated ID prefix for custom styling
- Check colour values are valid CSS colours

## Project Status

**Current Version: Alpha**

uGraph is actively under development. While functional for basic chart types, some features remain incomplete:

**Working Features:**
- Line charts (cartesian)
- Bar charts  
- Radar charts
- Multi-dimensional datasets
- Responsive design
- Tooltips and legends
- Custom styling

**In Development:**
- Pie charts
- Doughnut charts
- Additional axis types
- Enhanced tooltip customisation

## Contributing

Contributions are welcomed and appreciated:

1. **Report Issues:** Use the GitHub issue tracker for bug reports and feature requests
2. **Submit Pull Requests:** Fork the repository, implement your changes, and submit a pull request
3. **Improve Documentation:** Help expand examples and documentation

### Development Setup

```bash
git clone https://github.com/hexydec/ugraph.git
cd ugraph
composer install
composer run-script test
```

## Licence

Released under the MIT Licence. See [LICENCE](LICENCE) file for details.

---

**uGraph** - Efficient server-side SVG chart generation for modern web applications.

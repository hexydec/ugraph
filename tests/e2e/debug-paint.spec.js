// @ts-check
const { test, expect } = require('@playwright/test');

const EXAMPLES_URL = '/examples/index.php';

test.describe('Paint debugging', () => {

	test('check if path inside foreignObject>div>svg is painted', async ({ page }) => {
		await page.goto(EXAMPLES_URL + '?graph=basic-line-graph.json');
		await page.waitForSelector('svg');

		// Get pixel data from the chart area to see if anything is painted
		const result = await page.evaluate(() => {
			const root = document.querySelector('svg[id^="ugraph"]');
			if (!root) return { error: 'no root' };

			// Check the SVG outerHTML structure
			const fo = root.querySelector('foreignObject');
			const div = fo?.querySelector('div');
			const innerSvg = div?.querySelector('svg');
			const graphSvg = innerSvg?.querySelector('svg[viewBox]');
			const path = graphSvg?.querySelector('path');

			return {
				foHTML: fo?.outerHTML.substring(0, 200),
				divXmlns: div?.getAttribute('xmlns'),
				divNamespace: div?.namespaceURI,
				innerSvgNamespace: innerSvg?.namespaceURI,
				pathD: path?.getAttribute('d')?.substring(0, 100),
				pathFill: path?.getAttribute('fill'),
				pathStroke: path?.getAttribute('stroke'),

				// Check if the foreignObject is in the SVG namespace
				foNamespace: fo?.namespaceURI,

				// Does the root SVG have a viewBox?
				rootViewBox: root.getAttribute('viewBox'),
				rootHeight: root.getAttribute('height'),
				rootWidth: root.getAttribute('width'),

				// Check computed visibility
				foVisibility: fo ? window.getComputedStyle(fo).visibility : null,
				divVisibility: div ? window.getComputedStyle(div).visibility : null,
				pathVisibility: path ? window.getComputedStyle(path).visibility : null,

				// Check if the root SVG clips
				rootOverflow: root.getAttribute('overflow'),
			};
		});

		console.log('=== PAINT DEBUG ===');
		console.log(JSON.stringify(result, null, 2));
	});

	test('test inline SVG without foreignObject renders', async ({ page }) => {
		// Create a test page with a simple SVG to verify WebKit SVG rendering works at all
		await page.setContent(`
			<html><body>
				<svg width="200" height="100" style="display:block; border: 1px solid red;">
					<path d="M0,50 L50,10 L100,80 L150,30 L200,60" stroke="blue" stroke-width="2" fill="none"/>
				</svg>
				<svg width="200" height="100" style="display:block; border: 1px solid green;">
					<foreignObject width="100%" height="100%" overflow="visible">
						<div xmlns="http://www.w3.org/1999/xhtml" style="position:absolute;top:0;right:0;bottom:0;left:0;">
							<svg width="100%" height="100%">
								<svg width="100%" height="100%" viewBox="0 0 100 100" preserveAspectRatio="none">
									<path d="M0,50 L25,10 L50,80 L75,30 L100,60" stroke="red" stroke-width="2" fill="rgba(255,0,0,0.3)"/>
								</svg>
							</svg>
						</div>
					</foreignObject>
				</svg>
			</body></html>
		`);

		await page.waitForTimeout(500);

		const screenshot = await page.screenshot();
		// Take full page screenshot
		await page.screenshot({ path: 'tests/e2e/test-results/paint-test.png' });

		// Check if both SVGs have content
		const result = await page.evaluate(() => {
			const svgs = document.querySelectorAll('svg');
			return Array.from(svgs).map((svg, i) => {
				const rect = svg.getBoundingClientRect();
				return {
					index: i,
					rect: { width: Math.round(rect.width), height: Math.round(rect.height) }
				};
			});
		});

		console.log('=== INLINE SVG TEST ===');
		console.log(JSON.stringify(result, null, 2));
	});

	test('screenshot the foreignObject paint test', async ({ page }) => {
		await page.setContent(`
			<html><body style="padding:20px">
				<h3>1. Plain SVG (should work everywhere)</h3>
				<svg width="300" height="80" style="display:block; border:1px solid #ccc;">
					<path d="M0,40 L50,10 L100,70 L150,20 L200,60 L250,30 L300,50" stroke="blue" stroke-width="2" fill="rgba(0,0,255,0.2)"/>
				</svg>

				<h3>2. SVG inside foreignObject (the ugraph pattern)</h3>
				<svg width="300" height="80" style="display:block; border:1px solid #ccc;" overflow="visible">
					<foreignObject width="100%" height="100%" overflow="visible" x="0" y="0">
						<div xmlns="http://www.w3.org/1999/xhtml" style="position:absolute;top:0;right:0;bottom:0;left:0;box-sizing:border-box;">
							<svg width="100%" height="100%" overflow="visible">
								<svg width="100%" height="105%" y="-5%" viewBox="0 -5 100 105" preserveAspectRatio="none">
									<path d="M0,40 L16.7,10 L33.3,70 L50,20 L66.7,60 L83.3,30 L100,50" stroke="red" stroke-width="2" fill="rgba(255,0,0,0.2)" class="l" vector-effect="non-scaling-stroke"/>
								</svg>
							</svg>
						</div>
					</foreignObject>
				</svg>

				<h3>3. SVG inside foreignObject (no position:absolute)</h3>
				<svg width="300" height="80" style="display:block; border:1px solid #ccc;" overflow="visible">
					<foreignObject width="100%" height="100%" overflow="visible" x="0" y="0">
						<div xmlns="http://www.w3.org/1999/xhtml" style="width:100%;height:100%;box-sizing:border-box;">
							<svg width="100%" height="100%" overflow="visible">
								<svg width="100%" height="105%" y="-5%" viewBox="0 -5 100 105" preserveAspectRatio="none">
									<path d="M0,40 L16.7,10 L33.3,70 L50,20 L66.7,60 L83.3,30 L100,50" stroke="green" stroke-width="2" fill="rgba(0,128,0,0.2)" class="l" vector-effect="non-scaling-stroke"/>
								</svg>
							</svg>
						</div>
					</foreignObject>
				</svg>
			</body></html>
		`);

		await page.waitForTimeout(500);
		await expect(page).toHaveScreenshot('paint-test-patterns.png', {
			maxDiffPixelRatio: 0.01,
		});
	});
});

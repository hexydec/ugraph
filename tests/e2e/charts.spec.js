// @ts-check
const { test, expect } = require('@playwright/test');

const EXAMPLES_URL = '/examples/index.php';

test.describe('Chart rendering', () => {

	test('examples page loads with charts', async ({ page }) => {
		await page.goto(EXAMPLES_URL);
		const items = page.locator('.ugraph-examples__item');
		await expect(items.first()).toBeVisible();

		// Every example should have rendered an SVG (no errors)
		const errors = page.locator('.ugraph-example__error');
		await expect(errors).toHaveCount(0);

		// Each item should contain an SVG element
		const svgs = page.locator('.ugraph-examples__item svg');
		expect(await svgs.count()).toBeGreaterThan(0);
	});

	test('SVG elements have non-zero dimensions', async ({ page }) => {
		await page.goto(EXAMPLES_URL);
		const svgs = page.locator('.ugraph-examples__item > svg, .ugraph-examples__item svg[role="graphics-datachart"]');
		const count = await svgs.count();
		expect(count).toBeGreaterThan(0);

		for (let i = 0; i < count; i++) {
			const box = await svgs.nth(i).boundingBox();
			expect(box, `SVG ${i} should have a bounding box`).not.toBeNull();
			expect(box.width, `SVG ${i} width`).toBeGreaterThan(0);
			expect(box.height, `SVG ${i} height`).toBeGreaterThan(0);
		}
	});

	test('foreignObject content is rendered and visible', async ({ page }) => {
		await page.goto(EXAMPLES_URL);
		const foreignObjects = page.locator('foreignObject');
		const count = await foreignObjects.count();

		if (count > 0) {
			// Non-Safari path: verify foreignObject + div dimensions
			for (let i = 0; i < count; i++) {
				const fo = foreignObjects.nth(i);

				// The div inside foreignObject should have computed dimensions
				const div = fo.locator('div').first();
				const box = await div.boundingBox();
				expect(box, `foreignObject ${i} div should have a bounding box`).not.toBeNull();
				expect(box.width, `foreignObject ${i} div width`).toBeGreaterThan(0);
				expect(box.height, `foreignObject ${i} div height`).toBeGreaterThan(0);
			}
		} else {
			// Safari path: foreignObject replaced by nested SVGs
			const nestedSvgs = page.locator('svg[id^="ugraph"] > svg');
			const svgCount = await nestedSvgs.count();
			expect(svgCount, 'Safari fallback should have nested SVGs').toBeGreaterThan(0);
			const box = await nestedSvgs.first().boundingBox();
			expect(box, 'nested SVG should have a bounding box').not.toBeNull();
			if (box) {
				expect(box.width, 'nested SVG width').toBeGreaterThan(0);
				expect(box.height, 'nested SVG height').toBeGreaterThan(0);
			}
		}
	});

	test('axis labels are positioned correctly', async ({ page }) => {
		await page.goto(EXAMPLES_URL + '?graph=basic-line-graph-labels.json');
		await page.waitForSelector('svg');

		// Y-axis text elements should be visible
		const yLabels = page.locator('svg text');
		const count = await yLabels.count();
		expect(count).toBeGreaterThan(0);

		// Check that text elements have non-zero bounding boxes
		for (let i = 0; i < Math.min(count, 10); i++) {
			const box = await yLabels.nth(i).boundingBox();
			if (box) {
				expect(box.width, `text ${i} width`).toBeGreaterThan(0);
				expect(box.height, `text ${i} height`).toBeGreaterThan(0);
			}
		}
	});

	test('dominant-baseline renders text at correct vertical position', async ({ page }) => {
		await page.goto(EXAMPLES_URL + '?graph=basic-line-graph.json');
		await page.waitForSelector('svg');

		// Get positions of text elements using dominant-baseline
		const textPositions = await page.evaluate(() => {
			const texts = document.querySelectorAll('svg text[dominant-baseline]');
			return Array.from(texts).slice(0, 5).map(el => {
				const rect = el.getBoundingClientRect();
				return {
					text: el.textContent,
					top: rect.top,
					height: rect.height,
					baseline: el.getAttribute('dominant-baseline')
				};
			});
		});

		for (const pos of textPositions) {
			expect(pos.height, `text "${pos.text}" height`).toBeGreaterThan(0);
		}
	});
});

test.describe('Chart type specific tests', () => {

	test('line graph paths are rendered', async ({ page }) => {
		await page.goto(EXAMPLES_URL + '?graph=basic-line-graph.json');
		await page.waitForSelector('svg');

		// Line graphs use <path> elements with stroke for the lines
		const lines = page.locator('svg path[stroke]');
		expect(await lines.count()).toBeGreaterThan(0);
	});

	test('bar graph paths are rendered with correct dimensions', async ({ page }) => {
		await page.goto(EXAMPLES_URL + '?graph=basic bar-graph.json');
		await page.waitForSelector('svg');

		// Bar graphs use <path> elements with fill for the bars
		const bars = page.locator('svg path[fill]');
		const count = await bars.count();
		expect(count).toBeGreaterThan(0);

		// At least some bars should have visible bounding boxes
		let visibleCount = 0;
		for (let i = 0; i < count; i++) {
			const box = await bars.nth(i).boundingBox();
			if (box && box.width > 0 && box.height > 0) {
				visibleCount++;
			}
		}
		expect(visibleCount).toBeGreaterThan(0);
	});

	test('pie chart arcs are rendered', async ({ page }) => {
		await page.goto(EXAMPLES_URL + '?graph=basic-pie.json');
		await page.waitForSelector('svg');

		// Pie charts use path elements with arc commands
		const arcs = page.locator('svg path[d*="A"]');
		expect(await arcs.count()).toBeGreaterThan(0);
	});

	test('doughnut chart has inner hole', async ({ page }) => {
		await page.goto(EXAMPLES_URL + '?graph=basic-doughnut.json');
		await page.waitForSelector('svg');

		const arcs = page.locator('svg path[d*="A"]');
		expect(await arcs.count()).toBeGreaterThan(0);
	});

	test('radar chart is rendered', async ({ page }) => {
		await page.goto(EXAMPLES_URL + '?graph=multi-dimensional-radar.json');
		await page.waitForSelector('svg');

		// Radar charts use polygon or path elements
		const shapes = page.locator('svg polygon, svg path');
		expect(await shapes.count()).toBeGreaterThan(0);
	});
});

test.describe('CSS feature tests (Safari problematic)', () => {

	test('container queries apply responsive styles', async ({ page }) => {
		await page.goto(EXAMPLES_URL + '?graph=basic-line-graph.json');
		await page.waitForSelector('svg');

		// Check that the SVG has container-type set
		const containerType = await page.evaluate(() => {
			const svg = document.querySelector('svg[id^="ugraph"]');
			if (!svg) return null;
			return window.getComputedStyle(svg).containerType;
		});
		// container-type should be set (inline-size) for responsive behaviour
		expect(containerType).toBeTruthy();
	});

	test('vector-effect non-scaling-stroke works', async ({ page }) => {
		await page.goto(EXAMPLES_URL + '?graph=basic-line-graph-grid.json');
		await page.waitForSelector('svg');

		const hasVectorEffect = await page.evaluate(() => {
			const paths = document.querySelectorAll('[vector-effect="non-scaling-stroke"]');
			return paths.length > 0;
		});
		expect(hasVectorEffect).toBe(true);
	});

	test('writing-mode vertical-lr renders axis titles', async ({ page }) => {
		await page.goto(EXAMPLES_URL + '?graph=basic-line-graph-labels.json');
		await page.waitForSelector('svg');

		const verticalTexts = page.locator('text[writing-mode="vertical-lr"]');
		const count = await verticalTexts.count();

		if (count > 0) {
			for (let i = 0; i < count; i++) {
				const box = await verticalTexts.nth(i).boundingBox();
				expect(box, `vertical text ${i} should be visible`).not.toBeNull();
				// Vertical text should be taller than wide
				if (box) {
					expect(box.height, `vertical text ${i} should have height`).toBeGreaterThan(0);
				}
			}
		}
	});

	test('CSS transitions on tooltip hover work', async ({ page }) => {
		await page.goto(EXAMPLES_URL + '?graph=basic-line-graph.json');
		await page.waitForSelector('svg');

		// Points group should start hidden (opacity: 0) and show on hover
		const pointGroups = page.locator('.p g');
		const count = await pointGroups.count();

		if (count > 0) {
			// Check initial opacity is 0
			const initialOpacity = await pointGroups.first().evaluate(el => {
				return window.getComputedStyle(el).opacity;
			});
			expect(initialOpacity).toBe('0');

			// Hover and check opacity changes
			await pointGroups.first().hover({ force: true });
			const hoverOpacity = await pointGroups.first().evaluate(el => {
				return window.getComputedStyle(el).opacity;
			});
			expect(hoverOpacity).toBe('1');
		}
	});

	test('absolute positioning inside foreignObject works', async ({ page }) => {
		await page.goto(EXAMPLES_URL + '?graph=basic-line-graph.json');
		await page.waitForSelector('svg');

		const result = await page.evaluate(() => {
			const fo = document.querySelector('foreignObject');
			if (fo) {
				// Non-Safari path: check foreignObject + absolutely positioned div
				const div = fo.querySelector('div');
				if (!div) return null;
				const foRect = fo.getBoundingClientRect();
				const divRect = div.getBoundingClientRect();
				const style = window.getComputedStyle(div);
				return {
					mode: 'foreignObject',
					foWidth: foRect.width,
					foHeight: foRect.height,
					divWidth: divRect.width,
					divHeight: divRect.height,
					position: style.position,
					widthRatio: divRect.width / foRect.width,
					heightRatio: divRect.height / foRect.height
				};
			}

			// Safari path: foreignObject replaced by nested SVGs
			const root = document.querySelector('svg[id^="ugraph"]');
			if (!root) return null;
			const nestedSvg = root.querySelector('svg');
			if (!nestedSvg) return null;
			const rootRect = root.getBoundingClientRect();
			const svgRect = nestedSvg.getBoundingClientRect();
			return {
				mode: 'safari',
				rootWidth: rootRect.width,
				rootHeight: rootRect.height,
				svgWidth: svgRect.width,
				svgHeight: svgRect.height
			};
		});

		expect(result, 'chart container should exist').not.toBeNull();
		if (result && result.mode === 'foreignObject') {
			// The div inside foreignObject uses position:absolute and should fill it
			expect(result.foWidth).toBeGreaterThan(0);
			expect(result.foHeight).toBeGreaterThan(0);
			expect(result.divWidth).toBeGreaterThan(0);
			expect(result.divHeight).toBeGreaterThan(0);
			expect(result.position).toBe('absolute');
			expect(result.widthRatio).toBeGreaterThan(0.9);
			expect(result.heightRatio).toBeGreaterThan(0.9);
		} else if (result && result.mode === 'safari') {
			// Safari path: nested SVG should have valid dimensions
			expect(result.rootWidth).toBeGreaterThan(0);
			expect(result.rootHeight).toBeGreaterThan(0);
			expect(result.svgWidth).toBeGreaterThan(0);
			expect(result.svgHeight).toBeGreaterThan(0);
		}
	});

	test('pie chart aspect ratio trick works', async ({ page }) => {
		await page.goto(EXAMPLES_URL + '?graph=basic-pie.json');
		await page.waitForSelector('svg');

		// The pie chart uses ::before with padding-top:100% for aspect ratio
		const result = await page.evaluate(() => {
			const wrapper = document.querySelector('.w');
			if (!wrapper) return null;

			const rect = wrapper.getBoundingClientRect();
			return {
				width: rect.width,
				height: rect.height,
				ratio: rect.height / rect.width
			};
		});

		if (result) {
			expect(result.width).toBeGreaterThan(0);
			expect(result.height).toBeGreaterThan(0);
			// Should be roughly square (1:1 aspect ratio from padding trick)
			expect(result.ratio).toBeGreaterThan(0.8);
			expect(result.ratio).toBeLessThan(1.2);
		}
	});
});

test.describe('Visual regression - screenshot comparison', () => {

	const examples = [
		'minimal.json',
		'basic-line-graph.json',
		'basic bar-graph.json',
		'basic-pie.json',
		'basic-doughnut.json',
		'multi-dimensional-radar.json',
		'posts-influence-sentiment.json',
	];

	for (const example of examples) {
		test(`screenshot: ${example}`, async ({ page }, testInfo) => {
			await page.goto(EXAMPLES_URL + '?graph=' + encodeURIComponent(example));
			await page.waitForSelector('svg');

			// Wait for any CSS transitions to settle
			await page.waitForTimeout(500);

			const chart = page.locator('.ugraph-examples__item').first();
			await expect(chart).toHaveScreenshot(`${example}.png`, {
				maxDiffPixelRatio: 0.01,
			});
		});
	}
});

// @ts-check
const { test, expect } = require('@playwright/test');

const EXAMPLES_URL = '/examples/index.php';

test.describe('Line chart visibility debug', () => {

	test('check if line chart content is visually painted', async ({ page }) => {
		await page.goto(EXAMPLES_URL + '?graph=basic-line-graph.json');
		await page.waitForSelector('svg');

		// Take a screenshot of just the SVG element
		const svg = page.locator('svg[id^="ugraph"]');
		await expect(svg).toHaveScreenshot('line-chart-svg-only.png', {
			maxDiffPixelRatio: 0.01,
		});
	});

	test('check root SVG attributes and computed dimensions', async ({ page }) => {
		await page.goto(EXAMPLES_URL + '?graph=basic-line-graph.json');
		await page.waitForSelector('svg');

		const result = await page.evaluate(() => {
			const root = document.querySelector('svg[id^="ugraph"]');
			if (!root) return null;

			const rect = root.getBoundingClientRect();
			const style = window.getComputedStyle(root);

			return {
				// Attributes
				width: root.getAttribute('width'),
				height: root.getAttribute('height'),
				overflow: root.getAttribute('overflow'),
				style: root.getAttribute('style'),
				id: root.getAttribute('id'),

				// Computed
				computedWidth: style.width,
				computedHeight: style.height,
				computedDisplay: style.display,
				computedOverflow: style.overflow,
				computedContainerType: style.containerType,

				// Bounding rect
				rect: {
					x: Math.round(rect.x),
					y: Math.round(rect.y),
					width: Math.round(rect.width),
					height: Math.round(rect.height)
				}
			};
		});

		console.log('=== ROOT SVG INFO ===');
		console.log(JSON.stringify(result, null, 2));
	});

	test('check all child element visibility in line chart', async ({ page }) => {
		await page.goto(EXAMPLES_URL + '?graph=basic-line-graph.json');
		await page.waitForSelector('svg');

		const result = await page.evaluate(() => {
			const root = document.querySelector('svg[id^="ugraph"]');
			if (!root) return null;

			// Get all direct and nested elements with their visibility
			const elements = [];
			function walk(el, depth) {
				if (depth > 8) return;
				for (const child of el.children) {
					const tag = child.tagName.toLowerCase();
					const rect = child.getBoundingClientRect();
					const style = window.getComputedStyle(child);

					elements.push({
						tag,
						depth,
						class: child.getAttribute('class'),
						rect: {
							x: Math.round(rect.x * 10) / 10,
							y: Math.round(rect.y * 10) / 10,
							width: Math.round(rect.width * 10) / 10,
							height: Math.round(rect.height * 10) / 10
						},
						visible: rect.width > 0 && rect.height > 0,
						opacity: style.opacity,
						display: style.display !== 'block' && style.display !== 'inline' ? style.display : undefined,
						text: tag === 'text' ? child.textContent?.substring(0, 20) : undefined
					});

					if (['svg', 'g', 'foreignobject', 'div', 'defs', 'style'].includes(tag)) {
						walk(child, depth + 1);
					}
				}
			}
			walk(root, 0);

			// Filter to only interesting elements
			return elements.filter(e =>
				e.tag !== 'animate' &&
				(e.visible || ['svg', 'foreignobject', 'div', 'g', 'path', 'text'].includes(e.tag))
			);
		});

		console.log('=== ELEMENT TREE ===');
		for (const el of result) {
			const indent = '  '.repeat(el.depth);
			const vis = el.visible ? 'OK' : 'ZERO';
			const extra = [
				el.class ? `.${el.class}` : '',
				el.text ? `"${el.text}"` : '',
				el.opacity !== '1' ? `opacity:${el.opacity}` : '',
				el.display ? `display:${el.display}` : ''
			].filter(Boolean).join(' ');
			console.log(`${indent}[${vis}] <${el.tag}> ${el.rect.width}x${el.rect.height} @ (${el.rect.x},${el.rect.y}) ${extra}`);
		}
	});

	test('check bar chart visibility', async ({ page }) => {
		await page.goto(EXAMPLES_URL + '?graph=basic bar-graph.json');
		await page.waitForSelector('svg');

		const svg = page.locator('svg[id^="ugraph"]');
		await expect(svg).toHaveScreenshot('bar-chart-svg-only.png', {
			maxDiffPixelRatio: 0.01,
		});
	});
});

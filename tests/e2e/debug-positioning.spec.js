// @ts-check
const { test, expect } = require('@playwright/test');

const EXAMPLES_URL = '/examples/index.php';

test.describe('Line chart positioning debug', () => {

	test('foreignObject dimensions and positioning', async ({ page }) => {
		await page.goto(EXAMPLES_URL + '?graph=basic-line-graph.json');
		await page.waitForSelector('svg');

		const result = await page.evaluate(() => {
			const root = document.querySelector('svg[id^="ugraph"]');
			if (!root) return { error: 'no root svg' };

			const rootRect = root.getBoundingClientRect();
			const rootStyle = window.getComputedStyle(root);

			const fo = root.querySelector('foreignObject');
			if (!fo) return { error: 'no foreignObject', rootRect };

			const foRect = fo.getBoundingClientRect();
			const foAttrs = {
				width: fo.getAttribute('width'),
				height: fo.getAttribute('height'),
				x: fo.getAttribute('x'),
				y: fo.getAttribute('y'),
				overflow: fo.getAttribute('overflow')
			};

			const div = fo.querySelector('div');
			const divRect = div ? div.getBoundingClientRect() : null;
			const divStyle = div ? window.getComputedStyle(div) : null;

			// Check inner SVG inside the div
			const innerSvg = div ? div.querySelector('svg') : null;
			const innerSvgRect = innerSvg ? innerSvg.getBoundingClientRect() : null;

			// Check the graph paths
			const paths = root.querySelectorAll('path[stroke]');
			const pathInfo = Array.from(paths).slice(0, 3).map(p => {
				const r = p.getBoundingClientRect();
				return {
					d: p.getAttribute('d')?.substring(0, 80),
					rect: { x: r.x, y: r.y, width: r.width, height: r.height }
				};
			});

			return {
				root: {
					rect: { x: rootRect.x, y: rootRect.y, width: rootRect.width, height: rootRect.height },
					overflow: rootStyle.overflow,
					display: rootStyle.display,
					containerType: rootStyle.containerType
				},
				foreignObject: {
					rect: { x: foRect.x, y: foRect.y, width: foRect.width, height: foRect.height },
					attrs: foAttrs
				},
				div: divRect ? {
					rect: { x: divRect.x, y: divRect.y, width: divRect.width, height: divRect.height },
					position: divStyle.position,
					top: divStyle.top,
					right: divStyle.right,
					bottom: divStyle.bottom,
					left: divStyle.left,
					padding: divStyle.padding,
					boxSizing: divStyle.boxSizing
				} : null,
				innerSvg: innerSvgRect ? {
					rect: { x: innerSvgRect.x, y: innerSvgRect.y, width: innerSvgRect.width, height: innerSvgRect.height }
				} : null,
				paths: pathInfo
			};
		});

		console.log('=== LINE CHART POSITIONING ===');
		console.log(JSON.stringify(result, null, 2));

		if (result.error === 'no foreignObject') {
			// Safari path: foreignObject replaced by nested SVGs
			expect(result.rootRect?.width, 'root SVG width').toBeGreaterThan(0);
			expect(result.rootRect?.height, 'root SVG height').toBeGreaterThan(0);
			return;
		}

		// The root SVG should have dimensions
		expect(result.root.rect.width, 'root SVG width').toBeGreaterThan(0);
		expect(result.root.rect.height, 'root SVG height').toBeGreaterThan(0);

		// foreignObject should have dimensions
		expect(result.foreignObject.rect.width, 'foreignObject width').toBeGreaterThan(0);
		expect(result.foreignObject.rect.height, 'foreignObject height').toBeGreaterThan(0);

		// The div inside foreignObject should have dimensions
		expect(result.div, 'div should exist').not.toBeNull();
		expect(result.div.rect.width, 'div width').toBeGreaterThan(0);
		expect(result.div.rect.height, 'div height').toBeGreaterThan(0);

		// The inner SVG should have dimensions
		expect(result.innerSvg, 'inner SVG should exist').not.toBeNull();
		expect(result.innerSvg.rect.width, 'inner SVG width').toBeGreaterThan(0);
		expect(result.innerSvg.rect.height, 'inner SVG height').toBeGreaterThan(0);
	});

	test('line chart viewBox and graph SVG chain', async ({ page }) => {
		await page.goto(EXAMPLES_URL + '?graph=basic-line-graph.json');
		await page.waitForSelector('svg');

		const result = await page.evaluate(() => {
			const root = document.querySelector('svg[id^="ugraph"]');
			if (!root) return { error: 'no root svg' };

			// Walk the full SVG nesting chain
			const chain = [];
			function walkSvgs(el, depth = 0) {
				if (depth > 10) return;
				const children = el.children;
				for (let i = 0; i < children.length; i++) {
					const child = children[i];
					const tag = child.tagName.toLowerCase();
					if (tag === 'svg' || tag === 'foreignobject' || tag === 'div') {
						const rect = child.getBoundingClientRect();
						const entry = {
							tag,
							depth,
							rect: { x: Math.round(rect.x), y: Math.round(rect.y), width: Math.round(rect.width), height: Math.round(rect.height) },
							attrs: {}
						};
						for (const attr of ['width', 'height', 'x', 'y', 'viewBox', 'overflow', 'class', 'preserveAspectRatio']) {
							const val = child.getAttribute(attr);
							if (val !== null) entry.attrs[attr] = val;
						}
						if (tag === 'div') {
							const style = window.getComputedStyle(child);
							entry.computedStyle = {
								position: style.position,
								width: style.width,
								height: style.height,
								top: style.top,
								left: style.left,
								padding: style.padding
							};
						}
						chain.push(entry);
						walkSvgs(child, depth + 1);
					}
				}
			}
			walkSvgs(root);
			return { chain };
		});

		console.log('=== SVG NESTING CHAIN ===');
		for (const item of result.chain) {
			const indent = '  '.repeat(item.depth);
			console.log(`${indent}<${item.tag}> ${item.attrs.class || ''} ${JSON.stringify(item.rect)} ${JSON.stringify(item.attrs)}`);
			if (item.computedStyle) {
				console.log(`${indent}  style: ${JSON.stringify(item.computedStyle)}`);
			}
		}
	});

	test('complex chart positioning - posts influence sentiment', async ({ page }) => {
		await page.goto(EXAMPLES_URL + '?graph=posts-influence-sentiment.json');
		await page.waitForSelector('svg');

		const result = await page.evaluate(() => {
			const root = document.querySelector('svg[id^="ugraph"]');
			if (!root) return { error: 'no root svg' };

			const rootRect = root.getBoundingClientRect();

			// Check writing-mode vertical text
			const verticalTexts = root.querySelectorAll('text[writing-mode="vertical-lr"]');
			const verticalInfo = Array.from(verticalTexts).map(t => {
				const r = t.getBoundingClientRect();
				return {
					text: t.textContent,
					rect: { x: Math.round(r.x), y: Math.round(r.y), width: Math.round(r.width), height: Math.round(r.height) },
					withinRoot: r.x >= rootRect.x && r.right <= rootRect.right
				};
			});

			// Check the div positioning
			const fo = root.querySelector('foreignObject');
			const div = fo?.querySelector('div');
			const divRect = div?.getBoundingClientRect();

			return {
				rootRect: { x: Math.round(rootRect.x), y: Math.round(rootRect.y), width: Math.round(rootRect.width), height: Math.round(rootRect.height) },
				divRect: divRect ? { x: Math.round(divRect.x), y: Math.round(divRect.y), width: Math.round(divRect.width), height: Math.round(divRect.height) } : null,
				verticalTexts: verticalInfo
			};
		});

		console.log('=== COMPLEX CHART POSITIONING ===');
		console.log(JSON.stringify(result, null, 2));

		// Vertical text elements should be visible (have non-zero dimensions)
		for (const vt of result.verticalTexts ?? []) {
			expect(vt.rect.width, `"${vt.text}" should have width`).toBeGreaterThan(0);
			expect(vt.rect.height, `"${vt.text}" should have height`).toBeGreaterThan(0);
		}
	});
});

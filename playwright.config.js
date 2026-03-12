// @ts-check
const { defineConfig, devices } = require('@playwright/test');

module.exports = defineConfig({
	testDir: './tests/e2e',
	outputDir: './tests/e2e/test-results',
	snapshotDir: './tests/e2e/snapshots',
	fullyParallel: true,
	retries: 0,
	workers: 1,
	reporter: 'html',
	use: {
		baseURL: 'http://localhost:8080',
		trace: 'on-first-retry',
	},
	projects: [
		{
			name: 'chromium',
			use: { ...devices['Desktop Chrome'], channel: 'chrome' },
		},
		{
			name: 'webkit',
			use: { ...devices['Desktop Safari'] },
		},
	],
	webServer: {
		command: 'php -S localhost:8080 -t .',
		port: 8080,
		reuseExistingServer: !process.env.CI,
	},
});

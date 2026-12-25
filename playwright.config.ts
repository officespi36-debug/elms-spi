import { defineConfig } from '@playwright/test'

// Browser tests of the built site (npm run build) on this computer's database. Run: npm run test:e2e
// PHP and Chrome come from this computer; set PHP_BINARY when php is not on the PATH.
// PHP's own server answers one request at a time, so each worker gets a server (see fixtures.ts).
const PORTS = [8124, 8125, 8126]

export default defineConfig({
  testDir: 'tests/e2e',
  timeout: 60_000,
  expect: { timeout: 15_000 },
  workers: PORTS.length,
  fullyParallel: true,
  reporter: 'list',
  outputDir: 'storage/framework/testing/playwright',
  globalSetup: './tests/e2e/setup.ts',
  use: {
    channel: 'chrome',
    storageState: 'storage/framework/testing/student.json',
    screenshot: 'only-on-failure',
  },
  webServer: PORTS.map(port => ({
    command: `"${process.env.PHP_BINARY || 'php'}" -d zend_extension=opcache -d opcache.enable_cli=1 -S 127.0.0.1:${port} ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`,
    cwd: 'public',
    url: `http://127.0.0.1:${port}/up`,
    reuseExistingServer: false,
  })),
})

import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import vue from '@vitejs/plugin-vue'
import tailwindcss from '@tailwindcss/vite'
import ui from '@nuxt/ui/vite'
import { VitePWA } from 'vite-plugin-pwa'
import path from 'path'

export default defineConfig({
  plugins: [
    laravel({
      input: ['resources/css/app.css', 'resources/js/app.ts'],
      ssr: 'resources/js/ssr.ts',
      refresh: true,
    }),
    vue(),
    tailwindcss(),
    // colorMode: false — the app's own theme (useTheme, localStorage "theme") owns the
    // `dark` class. Nuxt UI's colour mode (VueUse useDark) followed the device setting
    // instead, so it could fight the student's choice and restyled the whole page on load.
    ui({ ui: { colors: { primary: 'blue', neutral: 'slate' } }, colorMode: false }),
    VitePWA({
      registerType: 'autoUpdate',
      strategies: 'injectManifest',
      srcDir: 'resources/js',
      filename: 'sw.ts',
      manifest: {
        name: 'E.LMS — Learn Anywhere',
        short_name: 'E.LMS',
        theme_color: '#1e40af',
        display: 'standalone',
        start_url: '/dashboard',
        icons: [
          { src: '/pwa-192.png', sizes: '192x192', type: 'image/png' },
          { src: '/pwa-512.png', sizes: '512x512', type: 'image/png', purpose: 'any maskable' },
        ],
      },
      injectManifest: {
        globPatterns: ['assets/app-*.{js,css}', 'assets/vendor-vue-*.js', 'assets/vendor-ui-*.js'],
        maximumFileSizeToCacheInBytes: 5 * 1024 * 1024,
      },
      devOptions: { enabled: true, type: 'module' },
    }),
  ],
  resolve: { alias: { '@': path.resolve(__dirname, 'resources/js'), stream: path.resolve(__dirname, 'resources/js/lab/node-stream.ts') } },
  build: {
    target: 'es2020',
    cssTarget: 'safari14',
    minify: 'esbuild',
    cssMinify: true,
    reportCompressedSize: false,
    rollupOptions: {
      output: {
        // Only the framework that every page needs goes into one shared, long-cached
        // chunk. Every other library is left to the bundler, so a page downloads only
        // what it imports. Grouping all node_modules into named chunks (as before)
        // made every page load the chart library, the code editor and a 1.4 MB
        // catch-all vendor chunk, which froze the student dashboard while loading.
        manualChunks(id) {
          if (/[\\/]node_modules[\\/](vue|@vue|@inertiajs|pinia)[\\/]/.test(id)) {
            return 'vendor-vue'
          }
        },
      },
    },
    chunkSizeWarningLimit: 1200,
  },
})

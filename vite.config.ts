import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import vue from '@vitejs/plugin-vue'
import tailwindcss from '@tailwindcss/vite'
import ui from '@nuxt/ui/vite'
import path from 'path'

export default defineConfig({
  plugins: [
    // KaTeX lists every font in three formats; all browsers this site is built for read woff2.
    { name: 'katex-woff2', enforce: 'pre', transform: (code, id) => (/katex[^?]*\.css/.test(id) ? code.replace(/,url\([^)]*\.(?:woff|ttf)\) format\("[^"]*"\)/g, '') : undefined) },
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

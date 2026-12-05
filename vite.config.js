import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import path from 'path'

const projectFolder = path.basename(__dirname)

export default defineConfig({
  plugins: [vue()],

  define: {
    __APP_BUILD_ID__: JSON.stringify(new Date().toISOString())
  },

  resolve: {
    alias: {
      '@': path.resolve(__dirname, './src')
    }
  },

  server: {
    watch: {
      usePolling: true,
      interval: 500
    },

    proxy: {
      '/src_my_source/': {
        target: 'http://localhost',
        changeOrigin: true,
        rewrite: (url) => `/${projectFolder}${url}`
      }
    }
  }
})
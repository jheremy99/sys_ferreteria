import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import { VitePWA } from 'vite-plugin-pwa'
// En GitHub Pages el sistema vive en una subcarpeta; `npm run publicar` define BASE_PATH.
const base = process.env.BASE_PATH || '/'
export default defineConfig(({ mode }) => ({
  base,
  plugins: [react(), VitePWA({ disable: mode === 'muestra', registerType: 'autoUpdate', workbox: { navigateFallbackDenylist: [/\/demo(\/|$)/] }, manifest: { name: 'SysFerretería', short_name: 'Ferretería', lang: 'es', theme_color: '#0f2a33', background_color: '#e8ecee', display: 'standalone', id: base, scope: base, start_url: base, icons: [{ src: 'icono.svg', sizes: 'any', type: 'image/svg+xml', purpose: 'any' }] } })],
  optimizeDeps: { exclude: ['@electric-sql/pglite'] },
  server: { port: 5180 },
}))

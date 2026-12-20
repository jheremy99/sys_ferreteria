import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import { VitePWA } from 'vite-plugin-pwa'
// En GitHub Pages el sistema vive en una subcarpeta; `npm run publicar` define BASE_PATH.
const base = process.env.BASE_PATH || '/'
export default defineConfig({
  base,
  plugins: [react(), VitePWA({ registerType: 'autoUpdate', manifest: { name: 'SysFerretería', short_name: 'Ferretería', lang: 'es', theme_color: '#0f2a33', background_color: '#e8ecee', display: 'standalone', id: base, scope: base, start_url: base, icons: [{ src: 'icono.svg', sizes: 'any', type: 'image/svg+xml', purpose: 'any' }] } })],
  server: { port: 5180 },
})

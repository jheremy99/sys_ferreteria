import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import { VitePWA } from 'vite-plugin-pwa'
export default defineConfig({
  plugins: [react(), VitePWA({ registerType: 'autoUpdate', manifest: { name: 'SysFerretería', short_name: 'Ferretería', lang: 'es', theme_color: '#0f2a33', background_color: '#e8ecee', display: 'standalone', start_url: '/', icons: [{ src: '/icono.svg', sizes: 'any', type: 'image/svg+xml', purpose: 'any' }] } })],
  server: { port: 5180 },
})

// Compila y publica en GitHub Pages. Solo sube la app compilada, nunca el código ni los datos.
// Uso: npm run publicar            (--probar compila sin subir)
import { execFileSync, execSync } from 'node:child_process'; import fs from 'node:fs'; import os from 'node:os'; import path from 'node:path'
const REPO = process.env.PAGES_REPO || 'https://github.com/jheremy99/sys_ferreteria.git'
const [, dueno, nombre] = REPO.match(/github\.com\/([^/]+)\/(.+?)(?:\.git)?$/), raiz = path.join(import.meta.dirname, '..'), dist = path.join(raiz, 'dist')
execSync('npm run build', { cwd: raiz, stdio: 'inherit', env: { ...process.env, BASE_PATH: `/${nombre}/` } })
// 404.html permite abrir o recargar cualquier pantalla; las de la demostración vuelven a /demo/.
const demo = `/${nombre}/demo/`, salto = `<script>var p=location.pathname;if(p.indexOf('${demo}')===0)location.replace('${demo}?ir='+encodeURIComponent(p.slice(${demo.length})+location.search))</script>`
fs.writeFileSync(path.join(dist, '404.html'), fs.readFileSync(path.join(dist, 'index.html'), 'utf8').replace('<head>', '<head>' + salto))
execSync('npx vite build --mode muestra --outDir dist/demo', { cwd: raiz, stdio: 'inherit', env: { ...process.env, BASE_PATH: demo } })
fs.writeFileSync(path.join(dist, '.nojekyll'), '')
if (process.argv.includes('--probar')) process.exit()
const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'pages-')), git = (...a) => execFileSync('git', a, { cwd: tmp, stdio: 'inherit' })
fs.cpSync(dist, tmp, { recursive: true })
git('init', '-q', '-b', 'gh-pages'); git('config', 'core.autocrlf', 'false'); git('add', '-A')
git('-c', `user.name=${dueno}`, '-c', `user.email=${dueno}@users.noreply.github.com`, 'commit', '-q', '-m', 'Publicación')
git('push', '-f', REPO, 'gh-pages'); fs.rmSync(tmp, { recursive: true, force: true })
console.log(`\nPublicado: https://${dueno}.github.io/${nombre}/ (puede tardar un par de minutos)`)

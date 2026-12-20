// Compila y publica en GitHub Pages. Solo sube la app compilada, nunca el código ni los datos.
// Uso: npm run publicar            (--probar compila sin subir)
import { execFileSync, execSync } from 'node:child_process'; import fs from 'node:fs'; import os from 'node:os'; import path from 'node:path'
const REPO = process.env.PAGES_REPO || 'https://github.com/jheremy99/sys_ferreteria.git'
const [, dueno, nombre] = REPO.match(/github\.com\/([^/]+)\/(.+?)(?:\.git)?$/), raiz = path.join(import.meta.dirname, '..'), dist = path.join(raiz, 'dist')
execSync('npm run build', { cwd: raiz, stdio: 'inherit', env: { ...process.env, BASE_PATH: `/${nombre}/` } })
fs.copyFileSync(path.join(dist, 'index.html'), path.join(dist, '404.html')) // permite abrir o recargar cualquier pantalla
fs.writeFileSync(path.join(dist, '.nojekyll'), '')
if (process.argv.includes('--probar')) process.exit()
const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'pages-')), git = (...a) => execFileSync('git', a, { cwd: tmp, stdio: 'inherit' })
fs.cpSync(dist, tmp, { recursive: true })
git('init', '-q', '-b', 'gh-pages'); git('config', 'core.autocrlf', 'false'); git('add', '-A')
git('-c', `user.name=${dueno}`, '-c', `user.email=${dueno}@users.noreply.github.com`, 'commit', '-q', '-m', 'Publicación')
git('push', '-f', REPO, 'gh-pages'); fs.rmSync(tmp, { recursive: true, force: true })
console.log(`\nPublicado: https://${dueno}.github.io/${nombre}/ (puede tardar un par de minutos)`)

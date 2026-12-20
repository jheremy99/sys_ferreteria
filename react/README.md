# SysFerretería · React + Supabase

Sistema de ferretería: ventas, caja, compras, inventario, clientes, cuentas, reportes, administración e IA.

## Usarlo

1. `npm run dev` (la primera vez instala lo que falta)
2. Abre http://localhost:5180
3. Ingresa con el correo y la contraseña de tu cuenta.

### La cuenta de acceso

Hay una sola y se crea en Supabase → **Authentication → Users → Add user → Create new user**, con **Auto Confirm User** marcado. Queda como administrador automáticamente. Desde ese momento la base rechaza cualquier otra cuenta. Si la borras allí, puedes crear una nueva.

La conexión está en `.env`. Para usar otro proyecto, crea un `.env.local` a partir de `.env.example`. La clave *publishable* puede estar en el navegador. La *secret* o *service_role* nunca debe ponerse aquí.

## Comandos

| Comando | Qué hace |
|---|---|
| `npm run dev` | Abre el sistema conectado a Supabase |
| `npm run build` | Revisa tipos y genera `dist/` para publicar |
| `npm test` | Prueba las reglas del negocio en una base temporal, sin tocar Supabase. Necesita `datos/respaldo-mysql.json`, que no está en Git |
| `npm run demo` y, en otra ventana, `npx vite --mode demo` | Demostración local; los cambios se pierden al cerrar |

## Publicarlo en GitHub Pages

`npm run publicar` compila y sube solo la app a la rama `gh-pages` del repositorio `jheremy99/sys_ferreteria`, que debe ser público. Los datos no se publican. Enlace: https://jheremy99.github.io/sys_ferreteria/ Para usar otro repositorio, define `PAGES_REPO` con su dirección.

También publica una **demostración** en https://jheremy99.github.io/sys_ferreteria/demo/. Funciona entera en el navegador con datos inventados (`src/demo/datos.sql`), no se conecta a Supabase y se reinicia al recargar. Su acceso está en `src/demo/cuenta.ts`.

En otros servicios (Vercel, Netlify) basta con subir `dist/` y hacer que toda ruta devuelva `index.html`.

## Cómo está hecho

- `src/`: pantallas. `nucleo.ts` tiene la conexión y los formatos; `ui.tsx`, los componentes; `paginas/`, los módulos.
- `supabase/migrations/`: base de datos, en orden. Para un proyecto nuevo, ejecuta los archivos del 001 al 006.
- `supabase/functions/ia`: el asistente. Valida la sesión por dentro, así que se despliega sin `verify_jwt`. La función `usuarios` está desactivada.
- `datos/respaldo-mysql.json`: datos convertidos del sistema PHP (solo en tu computadora). Se pueden volver a cargar desde Administración → Respaldo.
- `scripts/convertir-mysql.mjs`: convierte un volcado de MySQL a ese formato.

Las ventas, compras, caja y stock se registran con funciones de la base: cada operación se completa entera o no se hace. Los permisos se validan en la base, no solo en la pantalla.

## Atajos

Ctrl+K buscar en todo · F2 buscar producto · F8 dejar en espera · F9 cobrar

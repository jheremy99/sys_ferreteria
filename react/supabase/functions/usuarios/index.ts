// Desactivada: la única cuenta se crea en Supabase → Authentication → Users.
Deno.serve(() => new Response(JSON.stringify({ error: 'La creación de cuentas está desactivada.' }), { status: 410, headers: { 'Content-Type': 'application/json' } }))

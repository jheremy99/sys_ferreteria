<?php
/** Chat con IA para consultar el sistema (solo administrador). Historial en la sesión del servidor. */
class ChatController extends IaApi
{
    public function index(): void
    {
        $this->view('chat/index', ['pageTitle' => 'Chat IA']);
    }

    public function api(): void
    {
        $a = $this->arrancar(['estado']);
        $hist = $_SESSION['chat'] ?? [];
        switch ($a) {
        case 'estado':
            $c = ia_cfg();
            $this->salida(['listo' => $this->listo(), 'proveedor' => IA_PRESETS[$c['proveedor']]['nombre'], 'empresa' => empresa('nombre_comercial', 'tu ferretería'),
                'historial' => array_map(fn($h) => ['q' => $h['q'], 'a' => $h['a']], $hist)]);

        case 'enviar':
            $msg = trim((string)($this->body['mensaje'] ?? ''));
            if (mb_strlen($msg) < 2) $this->salir('Escribe tu mensaje.');
            if (mb_strlen($msg) > 400) $this->salir('El mensaje es demasiado largo (máx. 400 caracteres).');
            $now = time(); $_SESSION['chat_t'] = array_values(array_filter($_SESSION['chat_t'] ?? [], fn($t) => $t > $now - 600));
            if (count($_SESSION['chat_t']) >= 40) $this->salir('Demasiados mensajes seguidos. Espera unos minutos.', 429);
            $_SESSION['chat_t'][] = $now;
            try { $r = ia_chat($msg, $hist); } catch (Throwable $e) { $this->salir($e->getMessage()); }
            $hist[] = ['q' => $msg, 'sql' => $r['sql'] ?? null, 'a' => mb_substr($r['texto'], 0, 800)];
            $_SESSION['chat'] = array_slice($hist, -12);
            if (!empty($r['sql'])) audit('ia', 'Chat: ' . mb_substr($msg, 0, 200));
            $this->salida(['texto' => $r['texto'], 'tabla' => $r['tabla'] ?? null, 'sql' => $r['sql'] ?? null]);

        case 'limpiar':
            $_SESSION['chat'] = []; $this->salida();
        }
        $this->salir('Acción no válida');
    }
}

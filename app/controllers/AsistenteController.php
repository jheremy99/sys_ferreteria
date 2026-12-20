<?php
/** Asistente de reportes con IA (solo administrador) */
class AsistenteController extends IaApi
{
    public function index(): void
    {
        $this->view('asistente/index', ['pageTitle' => 'Asistente IA']);
    }

    private function consulta(int $id): array
    {
        $c = Database::one('SELECT * FROM ia_consultas WHERE id=? AND usuario_id=?', [$id, (int)user()['id']]);
        if (!$c) $this->salir('Consulta no encontrada.', 404);
        return $c;
    }

    public function api(): void
    {
        $a = $this->arrancar(['estado', 'csv', 'esquema']);
        $uid = (int)user()['id']; $b = $this->body;
        switch ($a) {
        case 'estado':
            $c = ia_cfg();
            $fav = Database::all('SELECT id,pregunta,titulo FROM ia_consultas WHERE usuario_id=? AND favorito=1 ORDER BY ultimo_uso DESC', [$uid]);
            $his = Database::all('SELECT id,pregunta,titulo,favorito FROM ia_consultas WHERE usuario_id=? AND favorito=0 ORDER BY ultimo_uso DESC LIMIT 15', [$uid]);
            $this->salida(['cfg' => ['proveedor' => $c['proveedor'], 'url' => $c['url'], 'modelo' => $c['modelo'], 'clave_puesta' => $c['clave'] !== '', 'resumen' => $c['resumen']],
                'listo' => $this->listo(), 'presets' => IA_PRESETS, 'favoritos' => $fav, 'historial' => $his]);

        case 'guardar_config':
            $p = (string)($b['proveedor'] ?? '');
            if (!isset(IA_PRESETS[$p])) $this->salir('Proveedor no válido.');
            $url = trim((string)($b['url'] ?? '')); $modelo = trim((string)($b['modelo'] ?? ''));
            if (!preg_match('#^https?://[^\s]+$#i', $url)) $this->salir('La URL debe empezar por http:// o https://');
            if ($modelo === '' || mb_strlen($modelo) > 100) $this->salir('Indica el nombre del modelo.');
            ia_set('proveedor', $p); ia_set('url', $url); ia_set('modelo', $modelo); ia_set('resumen', !empty($b['resumen']) ? '1' : '0');
            $k = trim((string)($b['clave'] ?? ''));
            if ($k === '__borrar__') ia_set('clave', '');
            elseif ($k !== '') {
                if (mb_strlen($k) < 8 || mb_strlen($k) > 200 || preg_match('/\s/', $k)) $this->salir('La clave no parece válida.');
                ia_set('clave', ia_cifrar($k));
            }
            audit('ia', 'Configuración del Asistente IA: ' . $p . ' / ' . $modelo);
            $this->salida();

        case 'probar':
            try { $t = ia_llamar([['role' => 'user', 'content' => 'Responde solo con la palabra OK.']], 20); } catch (Throwable $e) { $this->salir($e->getMessage()); }
            $this->salida(['respuesta' => mb_substr(trim($t), 0, 60)]);

        case 'preguntar':
            $pregunta = trim((string)($b['pregunta'] ?? ''));
            if (mb_strlen($pregunta) < 4) $this->salir('Escribe tu pregunta (mínimo 4 caracteres).');
            if (mb_strlen($pregunta) > 500) $this->salir('La pregunta es demasiado larga (máx. 500 caracteres).');
            $now = time(); $_SESSION['ia_hist'] = array_values(array_filter($_SESSION['ia_hist'] ?? [], fn($t) => $t > $now - 600));
            if (count($_SESSION['ia_hist']) >= 30) $this->salir('Demasiadas consultas seguidas. Espera unos minutos.', 429);
            $_SESSION['ia_hist'][] = $now;
            $previo = is_array($b['previo'] ?? null) ? $b['previo'] : null;
            try { $r = ia_preguntar($pregunta, $previo); } catch (Throwable $e) { $this->salir($e->getMessage()); }
            if (isset($r['mensaje'])) $this->salida(['mensaje' => $r['mensaje']]);
            Database::run('INSERT INTO ia_consultas (usuario_id,pregunta,titulo,sql_texto,grafico) VALUES (?,?,?,?,?)', [$uid, $pregunta, $r['titulo'], $r['sql'], json_encode($r['grafico'])]);
            $id = Database::insertId();
            Database::run('DELETE FROM ia_consultas WHERE usuario_id=? AND favorito=0 AND id NOT IN (SELECT id FROM (SELECT id FROM ia_consultas WHERE usuario_id=? AND favorito=0 ORDER BY id DESC LIMIT 60) x)', [$uid, $uid]);
            audit('ia', 'Consulta #' . $id . ': ' . mb_substr($pregunta, 0, 200));
            $this->salida(['id' => $id] + $r);

        case 'ejecutar':    // volver a correr una consulta guardada, sin gastar IA
            $c = $this->consulta((int)($b['id'] ?? 0));
            try { $r = ia_ejecutar($c['sql_texto']); } catch (Throwable $e) { $this->salir($e->getMessage()); }
            Database::run('UPDATE ia_consultas SET veces=veces+1, ultimo_uso=NOW() WHERE id=?', [$c['id']]);
            $this->salida(['id' => (int)$c['id'], 'pregunta' => $c['pregunta'], 'titulo' => $c['titulo'] ?: $c['pregunta'], 'grafico' => json_decode((string)$c['grafico'], true) ?: ['tipo' => 'none'], 'favorito' => (int)$c['favorito']] + $r);

        case 'resumir':
            if (!ia_cfg()['resumen']) $this->salir('El resumen está desactivado.');
            $c = $this->consulta((int)($b['id'] ?? 0));
            try {
                $r = ia_ejecutar($c['sql_texto']);
                if (!$r['filas']) $this->salida(['resumen' => 'La consulta no devolvió resultados para ese período.']);
                $t = ia_resumir($c['pregunta'], $r['columnas'], $r['filas']);
            } catch (Throwable $e) { $this->salir($e->getMessage()); }
            $this->salida(['resumen' => $t]);

        case 'favorito':
            $c = $this->consulta((int)($b['id'] ?? 0)); $v = !empty($b['valor']) ? 1 : 0;
            Database::run('UPDATE ia_consultas SET favorito=? WHERE id=?', [$v, $c['id']]); $this->salida(['favorito' => $v]);

        case 'borrar':
            $c = $this->consulta((int)($b['id'] ?? 0)); Database::run('DELETE FROM ia_consultas WHERE id=?', [$c['id']]); $this->salida();

        case 'csv':
            $c = $this->consulta((int)($_GET['id'] ?? 0));
            try { $r = ia_ejecutar($c['sql_texto']); } catch (Throwable $e) { http_response_code(400); exit($e->getMessage()); }
            $name = 'consulta_' . preg_replace('/[^a-z0-9]+/i', '_', (string)@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string)($c['titulo'] ?: 'reporte'))) . '_' . date('Ymd') . '.csv';
            header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="' . $name . '"');
            $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
            $safe = fn($v) => is_string($v) && $v !== '' && strpos("=+-@\t\r", $v[0]) !== false ? "'" . $v : $v;   // evita fórmulas en Excel
            fputcsv($o, $r['columnas'], ';'); foreach ($r['filas'] as $f) fputcsv($o, array_map($safe, $f), ';');
            audit('ia', 'Exportó CSV de la consulta #' . $c['id']); exit;

        case 'esquema':
            header('Content-Type: text/plain; charset=utf-8'); echo ia_esquema_texto(); exit;
        }
        $this->salir('Acción no válida');
    }
}

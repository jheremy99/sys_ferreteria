<?php
/**
 * Asistente de reportes con IA · SysFerretería
 * La IA NUNCA toca las tablas reales: solo ve vistas de lectura (v_ia_*). Su SQL se valida, se ejecuta
 * en una transacción de solo lectura, con límite de tiempo y de filas.
 */
const IA_MAX_FILAS = 500;
const IA_PRESETS = [
    'gemini'     => ['nombre' => 'Google Gemini (gratis)', 'url' => 'https://generativelanguage.googleapis.com/v1beta/openai', 'modelo' => 'gemini-3.5-flash-lite', 'clave' => true,  'ayuda' => 'Clave gratis en aistudio.google.com/apikey'],
    'groq'       => ['nombre' => 'Groq (gratis)',          'url' => 'https://api.groq.com/openai/v1',                            'modelo' => 'llama-3.3-70b-versatile', 'clave' => true,  'ayuda' => 'Clave gratis en console.groq.com/keys'],
    'openrouter' => ['nombre' => 'OpenRouter (modelos :free)', 'url' => 'https://openrouter.ai/api/v1',                         'modelo' => 'meta-llama/llama-3.3-70b-instruct:free', 'clave' => true, 'ayuda' => 'Clave gratis en openrouter.ai/keys'],
    'ollama'     => ['nombre' => 'Ollama (local, 100 % gratis y privado)', 'url' => 'http://localhost:11434/v1',                'modelo' => 'qwen2.5-coder:7b', 'clave' => false, 'ayuda' => 'Instala Ollama en tu PC y ejecuta: ollama pull qwen2.5-coder:7b'],
    'otro'       => ['nombre' => 'Otro (compatible con OpenAI)', 'url' => '', 'modelo' => '', 'clave' => true, 'ayuda' => 'Cualquier servicio con API /chat/completions (OpenAI, LM Studio…)'],
];

/* ---------- Vistas de solo lectura (la «capa de inteligencia») ---------- */
function ia_vistas(): array
{
    $dv = "FROM venta_detalle vd JOIN ventas v ON v.id=vd.venta_id LEFT JOIN productos p ON p.id=vd.producto_id LEFT JOIN categorias cat ON cat.id=p.categoria_id LEFT JOIN marcas m ON m.id=p.marca_id LEFT JOIN usuarios u ON u.id=v.usuario_id";
    return [
    'v_ia_ventas' => ["Una fila por venta (ticket de control interno). estado: Emitida o Anulada; las ventas válidas son Emitida. condicion: Contado o Crédito (en Crédito, saldo_pendiente es lo que el cliente aún debe). devuelto = monto devuelto de esa venta.",
      "SELECT v.id AS venta_id, v.fecha, DATE(v.fecha) AS dia, CONCAT(v.serie,'-',LPAD(v.numero,6,'0')) AS ticket, COALESCE(c.nombre,'Cliente general') AS cliente, u.nombres AS vendedor, v.subtotal, v.descuento, v.impuesto, v.total, v.metodo_pago, v.condicion, v.pagado, (CASE WHEN v.condicion='Crédito' AND v.estado='Emitida' THEN v.total-v.pagado ELSE 0 END) AS saldo_pendiente, v.estado, COALESCE((SELECT SUM(d.total) FROM devoluciones d WHERE d.venta_id=v.id),0) AS devuelto FROM ventas v LEFT JOIN clientes c ON c.id=v.cliente_id LEFT JOIN usuarios u ON u.id=v.usuario_id"],
    'v_ia_detalle_ventas' => ["Una fila por producto vendido en cada venta. Úsala para productos/categorías/marcas más vendidos, ventas por vendedor y utilidades. importe = ingreso de la línea; utilidad = importe - cantidad*costo_unitario. Filtra estado_venta='Emitida'.",
      "SELECT vd.venta_id, v.fecha, DATE(v.fecha) AS dia, p.id AS producto_id, p.codigo, COALESCE(p.nombre,'(producto eliminado)') AS producto, COALESCE(cat.nombre,'Sin categoría') AS categoria, COALESCE(m.nombre,'Sin marca') AS marca, vd.cantidad, vd.precio AS precio_unitario, vd.costo AS costo_unitario, vd.descuento, vd.subtotal AS importe, (vd.subtotal - vd.cantidad*vd.costo) AS utilidad, v.estado AS estado_venta, v.metodo_pago, u.nombres AS vendedor $dv"],
    'v_ia_productos' => ["Catálogo de productos con su stock total actual. activo=1 son los productos activos. stock_bajo=1 si stock <= stock_minimo.",
      "SELECT p.id AS producto_id, p.codigo, p.codigo_barras, p.nombre AS producto, COALESCE(cat.nombre,'Sin categoría') AS categoria, COALESCE(m.nombre,'Sin marca') AS marca, un.abreviatura AS unidad, p.ubicacion, p.precio_compra, p.precio_venta, p.precio_mayor, (p.precio_venta-p.precio_compra) AS margen_unitario, p.stock, p.stock_minimo, (p.stock<=p.stock_minimo) AS stock_bajo, (p.stock*p.precio_compra) AS valor_costo, (p.stock*p.precio_venta) AS valor_venta, p.estado AS activo, p.created_at AS creado_en FROM productos p LEFT JOIN categorias cat ON cat.id=p.categoria_id LEFT JOIN marcas m ON m.id=p.marca_id LEFT JOIN unidades un ON un.id=p.unidad_id"],
    'v_ia_stock_almacen' => ["Stock de cada producto en los almacenes secundarios (el almacén Principal es productos.stock menos la suma de estos).",
      "SELECT sa.producto_id, p.nombre AS producto, a.nombre AS almacen, sa.stock FROM stock_almacen sa JOIN productos p ON p.id=sa.producto_id JOIN almacenes a ON a.id=sa.almacen_id"],
    'v_ia_clientes' => ["Clientes con su historial de compras (solo ventas Emitidas). saldo_deuda = crédito pendiente de pago. El cliente genérico de mostrador no aparece aquí.",
      "SELECT c.id AS cliente_id, c.nombre, c.tipo_doc, c.nro_doc AS documento, c.telefono, c.email, c.limite_credito, c.estado AS activo, c.created_at AS creado_en, (SELECT COUNT(*) FROM ventas v WHERE v.cliente_id=c.id AND v.estado='Emitida') AS num_compras, (SELECT COALESCE(SUM(v.total),0) FROM ventas v WHERE v.cliente_id=c.id AND v.estado='Emitida') AS total_comprado, (SELECT MAX(v.fecha) FROM ventas v WHERE v.cliente_id=c.id AND v.estado='Emitida') AS ultima_compra, (SELECT COALESCE(SUM(v.total-v.pagado),0) FROM ventas v WHERE v.cliente_id=c.id AND v.estado='Emitida' AND v.condicion='Crédito') AS saldo_deuda FROM clientes c"],
    'v_ia_proveedores' => ["Proveedores con su historial de compras (solo compras Recibidas). saldo_por_pagar = crédito pendiente de pago al proveedor.",
      "SELECT pr.id AS proveedor_id, pr.razon_social AS proveedor, pr.ruc, pr.contacto, pr.telefono, pr.estado AS activo, (SELECT COUNT(*) FROM compras co WHERE co.proveedor_id=pr.id AND co.estado='Recibida') AS num_compras, (SELECT COALESCE(SUM(co.total),0) FROM compras co WHERE co.proveedor_id=pr.id AND co.estado='Recibida') AS total_comprado, (SELECT MAX(co.fecha) FROM compras co WHERE co.proveedor_id=pr.id AND co.estado='Recibida') AS ultima_compra, (SELECT COALESCE(SUM(co.total-co.pagado),0) FROM compras co WHERE co.proveedor_id=pr.id AND co.estado='Recibida' AND co.condicion='Crédito') AS saldo_por_pagar FROM proveedores pr"],
    'v_ia_compras' => ["Compras a proveedores (cabecera). estado: Recibida o Anulada. condicion: Contado o Crédito.",
      "SELECT co.id AS compra_id, co.fecha, DATE(co.fecha) AS dia, pr.razon_social AS proveedor, co.comprobante, co.subtotal, co.impuesto, co.total, co.condicion, co.pagado, (CASE WHEN co.condicion='Crédito' AND co.estado='Recibida' THEN co.total-co.pagado ELSE 0 END) AS saldo_pendiente, co.estado FROM compras co LEFT JOIN proveedores pr ON pr.id=co.proveedor_id"],
    'v_ia_detalle_compras' => ["Productos comprados a proveedores (detalle de compras).",
      "SELECT dc.compra_id, co.fecha, DATE(co.fecha) AS dia, pr.razon_social AS proveedor, p.nombre AS producto, dc.cantidad, dc.costo AS costo_unitario, dc.subtotal AS importe, co.estado FROM compra_detalle dc JOIN compras co ON co.id=dc.compra_id LEFT JOIN productos p ON p.id=dc.producto_id LEFT JOIN proveedores pr ON pr.id=co.proveedor_id"],
    'v_ia_caja_movimientos' => ["Ingresos y egresos de caja (incluye gastos operativos = tipo Egreso con su categoria). tipo: Ingreso o Egreso.",
      "SELECT cm.id AS movimiento_id, cm.fecha, DATE(cm.fecha) AS dia, cm.tipo, cm.categoria, cm.concepto, cm.monto, u.nombres AS usuario FROM caja_movimientos cm LEFT JOIN usuarios u ON u.id=cm.usuario_id"],
    'v_ia_cajas' => ["Aperturas y cierres de caja por cajero. estado: Abierta o Cerrada. diferencia = monto_final - esperado.",
      "SELECT ca.id AS caja_id, ca.apertura, ca.cierre, u.nombres AS cajero, ca.monto_inicial, ca.esperado, ca.monto_final, (ca.monto_final-ca.esperado) AS diferencia, ca.estado FROM cajas ca LEFT JOIN usuarios u ON u.id=ca.usuario_id"],
    'v_ia_devoluciones' => ["Devoluciones de ventas (notas de crédito).",
      "SELECT d.id AS devolucion_id, d.fecha, DATE(d.fecha) AS dia, d.venta_id, d.total, d.motivo, d.reembolso FROM devoluciones d"],
    'v_ia_kardex' => ["Movimientos de inventario (kardex): entradas, salidas y ajustes.",
      "SELECT k.fecha, p.nombre AS producto, k.tipo, k.concepto, k.cantidad, k.stock_resultante, k.costo FROM kardex k JOIN productos p ON p.id=k.producto_id"],
    'v_ia_pedidos' => ["Pedidos y reservas de clientes con adelanto. estado: Pendiente, Convertido (ya se vendió) o Cancelado. saldo = total - adelanto.",
      "SELECT pe.id AS pedido_id, pe.fecha, pe.fecha_entrega, COALESCE(c.nombre,'Cliente general') AS cliente, pe.total, pe.adelanto, (pe.total-pe.adelanto) AS saldo, pe.estado FROM pedidos pe LEFT JOIN clientes c ON c.id=pe.cliente_id"],
    'v_ia_despachos' => ["Entregas a domicilio / despachos de ventas. estado: Pendiente, En ruta, Entregado o Cancelado.",
      "SELECT de.id AS despacho_id, de.venta_id, de.fecha_prog, de.fecha_entrega, de.contacto, de.direccion, de.repartidor, de.flete, de.estado FROM despachos de"],
    'v_ia_oportunidades' => ["Pipeline comercial del CRM: oportunidades de venta. etapa: prospecto, contactado, propuesta, negociacion (abiertas), ganada o perdida. valor_ponderado = monto*probabilidad/100. cliente es NULL si es un prospecto sin registrar (ver prospecto).",
      "SELECT o.id AS oportunidad_id, o.titulo, COALESCE(c.nombre,o.prospecto,'Sin cliente') AS cliente, u.nombres AS responsable, o.monto, o.etapa, o.probabilidad, (o.monto*o.probabilidad/100) AS valor_ponderado, o.fecha_cierre AS cierre_estimado, o.origen, o.motivo_perdida, o.creado, o.cerrado FROM crm_oportunidades o LEFT JOIN clientes c ON c.id=o.cliente_id LEFT JOIN usuarios u ON u.id=o.vendedor_id"],
    'v_ia_actividades_crm' => ["Seguimientos y actividades del CRM (llamadas, WhatsApp, visitas, tareas, notas). estado: Pendiente o Hecha. Un seguimiento vencido es estado='Pendiente' con fecha_programada < NOW().",
      "SELECT a.id AS actividad_id, a.tipo, a.asunto, COALESCE(c.nombre,'Sin cliente') AS cliente, u.nombres AS responsable, a.fecha_prog AS fecha_programada, a.estado, a.fecha_hecha, a.creado FROM crm_actividades a LEFT JOIN clientes c ON c.id=a.cliente_id LEFT JOIN usuarios u ON u.id=a.asignado_id"],
    'v_ia_pagos' => ["Cobros a clientes y pagos a proveedores posteriores a la venta/compra (abonos de cuentas por cobrar/pagar). tipo identifica si es cobro o pago.",
      "SELECT pg.id AS pago_id, pg.fecha, DATE(pg.fecha) AS dia, pg.tipo, pg.documento_id, pg.monto, pg.metodo FROM pagos pg"],
    ];
}

function ia_instalar(bool $force = false): void
{
    $pdo = Database::pdo();
    $pdo->exec("CREATE TABLE IF NOT EXISTS ia_config (k VARCHAR(40) PRIMARY KEY, v TEXT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS ia_consultas (id INT AUTO_INCREMENT PRIMARY KEY, usuario_id INT NOT NULL, pregunta VARCHAR(500) NOT NULL, titulo VARCHAR(160) NULL, sql_texto TEXT NOT NULL, grafico VARCHAR(255) NULL, favorito TINYINT(1) NOT NULL DEFAULT 0, veces INT NOT NULL DEFAULT 1, creado_en DATETIME DEFAULT CURRENT_TIMESTAMP, ultimo_uso DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX (usuario_id, favorito)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $ok = !$force;
    if ($ok) { try { foreach (array_keys(ia_vistas()) as $v) $pdo->query("SELECT 1 FROM `$v` LIMIT 1")->fetchAll(); } catch (Throwable $e) { $ok = false; } }
    if ($ok) return;
    foreach (ia_vistas() as $v => [, $sql]) $pdo->exec("CREATE OR REPLACE VIEW `$v` AS $sql");
}

function ia_esquema_texto(): string
{
    $t = '';
    foreach (ia_vistas() as $v => [$desc]) {
        $cols = [];
        foreach (Database::pdo()->query("SHOW COLUMNS FROM `$v`")->fetchAll() as $c) $cols[] = $c['Field'] . ' ' . strtolower(preg_replace('/\(.*/', '', $c['Type']));
        $t .= "$v: $desc\n  columnas: " . implode(', ', $cols) . "\n";
    }
    return $t;
}

/* ---------- Configuración y clave cifrada ---------- */
function ia_get(string $k, string $def = ''): string { $v = Database::val('SELECT v FROM ia_config WHERE k=?', [$k]); return $v === null ? $def : (string)$v; }
function ia_set(string $k, string $v): void { Database::run('INSERT INTO ia_config (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)', [$k, $v]); }

function ia_secret(): string
{
    $f = BASE_PATH . '/config/secret.key';
    if (!is_file($f)) @file_put_contents($f, base64_encode(random_bytes(32)));
    return base64_decode((string)@file_get_contents($f)) ?: str_repeat('x', 32);
}
function ia_cifrar(string $s): string
{
    if ($s === '') return '';
    if (!function_exists('openssl_encrypt')) return 'p:' . base64_encode($s);
    $iv = random_bytes(12); $tag = '';
    $c = openssl_encrypt($s, 'aes-256-gcm', ia_secret(), OPENSSL_RAW_DATA, $iv, $tag);
    return 'g:' . base64_encode($iv . $tag . $c);
}
function ia_descifrar(string $s): string
{
    if ($s === '') return '';
    if (str_starts_with($s, 'p:')) return (string)base64_decode(substr($s, 2));
    if (!str_starts_with($s, 'g:') || !function_exists('openssl_decrypt')) return '';
    $b = base64_decode(substr($s, 2)); if (strlen($b) < 29) return '';
    return (string)openssl_decrypt(substr($b, 28), 'aes-256-gcm', ia_secret(), OPENSSL_RAW_DATA, substr($b, 0, 12), substr($b, 12, 16));
}
function ia_cfg(): array
{
    $p = ia_get('proveedor', 'gemini'); if (!isset(IA_PRESETS[$p])) $p = 'gemini';
    return ['proveedor' => $p, 'url' => ia_get('url', IA_PRESETS[$p]['url']), 'modelo' => ia_get('modelo', IA_PRESETS[$p]['modelo']),
            'clave' => ia_descifrar(ia_get('clave', '')), 'resumen' => ia_get('resumen', '1') === '1'];
}

/* ---------- Llamada al modelo (API compatible con OpenAI) ---------- */
function ia_llamar(array $mensajes, int $maxTokens = 900): string
{
    $c = ia_cfg();
    if ($c['url'] === '' || $c['modelo'] === '') throw new RuntimeException('Configura el proveedor de IA (URL y modelo).');
    if (IA_PRESETS[$c['proveedor']]['clave'] && $c['clave'] === '') throw new RuntimeException('Falta la clave (API key) del proveedor de IA. Configúrala con el botón «Configurar IA».');
    $url = rtrim($c['url'], '/') . '/chat/completions';
    if (!preg_match('#^https?://#i', $url)) throw new RuntimeException('La URL del proveedor debe empezar por http:// o https://');
    $payload = json_encode(['model' => $c['modelo'], 'messages' => $mensajes, 'temperature' => 0, 'max_tokens' => $maxTokens], JSON_UNESCAPED_UNICODE);
    $h = ['Content-Type: application/json', 'Accept: application/json']; if ($c['clave'] !== '') $h[] = 'Authorization: Bearer ' . $c['clave'];
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_HTTPHEADER => $h, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS]);
        $res = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
    } else {
        $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => implode("\r\n", $h), 'content' => $payload, 'timeout' => 60, 'ignore_errors' => true]]);
        $res = @file_get_contents($url, false, $ctx); $err = $res === false ? 'sin respuesta' : ''; $code = 0;
        foreach ($http_response_header ?? [] as $l) if (preg_match('#^HTTP/\S+\s+(\d{3})#', $l, $m)) $code = (int)$m[1];
    }
    if ($res === false || $res === null) throw new RuntimeException('No se pudo conectar con el proveedor de IA (' . $err . '). Revisa tu internet y la URL.');
    $j = json_decode((string)$res, true);
    if ($code === 401 || $code === 403) throw new RuntimeException('El proveedor rechazó la clave (API key). Revisa que sea correcta.');
    if ($code === 429) throw new RuntimeException('Se alcanzó el límite del plan gratuito. Espera un minuto e inténtalo de nuevo.');
    if ($code === 404) throw new RuntimeException('Modelo o URL no encontrados (' . $c['modelo'] . '). Google renueva sus modelos: prueba con gemini-3.5-flash-lite o gemini-3.5-flash.');
    if ($code >= 400 || !is_array($j)) { $m = is_array($j) ? ($j['error']['message'] ?? ($j[0]['error']['message'] ?? '')) : ''; throw new RuntimeException('Error del proveedor de IA (' . $code . ')' . ($m ? ': ' . mb_substr($m, 0, 200) : '.')); }
    $txt = $j['choices'][0]['message']['content'] ?? '';
    if (is_array($txt)) $txt = implode('', array_map(fn($p) => $p['text'] ?? '', $txt));
    if (trim((string)$txt) === '') throw new RuntimeException('La IA no devolvió respuesta. Intenta reformular la pregunta.');
    return (string)$txt;
}

function ia_extraer_json(string $t): ?array
{
    $t = trim($t);
    if (preg_match('/```(?:json)?\s*(.*?)```/is', $t, $m)) $t = trim($m[1]);
    $j = json_decode($t, true); if (is_array($j)) return $j;
    $a = strpos($t, '{'); $b = strrpos($t, '}');
    if ($a !== false && $b > $a) { $j = json_decode(substr($t, $a, $b - $a + 1), true); if (is_array($j)) return $j; }
    return null;
}

/* ---------- Validación del SQL (defensa en profundidad) ---------- */
function ia_validar_sql(string $sql): string
{
    $sql = trim($sql); $sql = rtrim($sql, "; \t\r\n");
    if ($sql === '' || strlen($sql) > 4000) throw new InvalidArgumentException('La consulta está vacía o es demasiado larga.');
    // Quita literales de texto para analizar solo la estructura
    $s = preg_replace("/'(?:[^'\\\\]|\\\\.|'')*'/s", ' 0 ', $sql);
    $s = preg_replace('/"(?:[^"\\\\]|\\\\.|"")*"/s', ' 0 ', $s);
    if (strpbrk($s, "'\"") !== false) throw new InvalidArgumentException('Comillas sin cerrar en la consulta.');
    if (strpos($s, ';') !== false) throw new InvalidArgumentException('Solo se permite una consulta.');
    if (preg_match('/--|\/\*|\*\/|#|@/', $s)) throw new InvalidArgumentException('No se permiten comentarios ni variables.');
    $l = strtolower(str_replace('`', ' ', $s));
    if (!preg_match('/^\s*(select|with)\b/', $l)) throw new InvalidArgumentException('Solo se permiten consultas SELECT.');
    $prohib = 'insert|update|delete|drop|alter|create|truncate|grant|revoke|call|execute|prepare|handler|load|outfile|dumpfile|into|lock|unlock|set|rename|use|show|describe|explain|optimize|analyze|sleep|benchmark|load_file|get_lock|release_lock|information_schema|performance_schema|mysql|sys|user|current_user|session_user|system_user|database|schema|version|connection_id|row_count|found_rows|last_insert_id|uuid|procedure|kill|shutdown|flush|reset|purge|install|uninstall|import|binlog|xa|savepoint|commit|rollback|begin|start|recursive';
    if (preg_match('/\b(' . $prohib . ')\b/', $l, $m)) throw new InvalidArgumentException('Palabra no permitida en la consulta: ' . strtoupper($m[1]));
    if (preg_match('/for\s+update|lock\s+in\s+share/', $l)) throw new InvalidArgumentException('Bloqueos no permitidos.');
    // Ninguna tabla real: solo vistas v_ia_*
    static $reales = null;
    if ($reales === null) {
        $reales = [];
        foreach (Database::pdo()->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM) as $r) if (strpos($r[0], 'v_ia_') !== 0) $reales[strtolower($r[0])] = true;
        $reales[strtolower(DB_NAME)] = true;
    }
    if (preg_match_all('/(?<![\w.])(?:(as)\s+)?([a-z_][a-z0-9_]*)\b/', $l, $mm, PREG_SET_ORDER)) {
        foreach ($mm as $t) if (isset($reales[$t[2]]) && $t[1] === '') throw new InvalidArgumentException('Solo puedes consultar las vistas v_ia_* (no la tabla «' . $t[2] . '»). Si es un alias, usa otro nombre.');
    }
    if (preg_match('/\b[a-z_][a-z0-9_]*\s*\.\s*[a-z_][a-z0-9_]*\s*\./', $l)) throw new InvalidArgumentException('No se permiten nombres con base de datos.');
    return $sql;
}

/** Ejecuta en solo lectura con límite de tiempo y de filas. Devuelve columnas, filas, truncado, ms, sql */
function ia_ejecutar(string $sql): array
{
    $sql = ia_validar_sql($sql); $pdo = Database::pdo(); $t0 = microtime(true);
    foreach (["SET SESSION MAX_EXECUTION_TIME=8000", "SET SESSION max_statement_time=8"] as $x) { try { $pdo->exec($x); } catch (Throwable $e) {} }
    $buf = $pdo->getAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY);
    try {
        $pdo->exec('START TRANSACTION READ ONLY');
        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        $st = $pdo->query($sql);
        $n = $st->columnCount(); $cols = $tipos = [];
        for ($i = 0; $i < $n; $i++) { $m = $st->getColumnMeta($i); $cols[] = $m['name'] ?? ('col' . $i); $tipos[] = strtoupper((string)($m['native_type'] ?? '')); }
        $filas = []; $trunc = false;
        while ($r = $st->fetch(PDO::FETCH_NUM)) {
            if (count($filas) >= IA_MAX_FILAS) { $trunc = true; break; }
            foreach ($r as $i => $v) if ($v !== null && is_string($v) && in_array($tipos[$i], ['NEWDECIMAL', 'DECIMAL', 'LONG', 'LONGLONG', 'SHORT', 'TINY', 'INT24', 'FLOAT', 'DOUBLE'], true) && is_numeric($v)) $r[$i] = $v + 0;
            $filas[] = $r;
        }
        $st->closeCursor();
    } catch (PDOException $e) {
        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $buf); try { $pdo->exec('ROLLBACK'); } catch (Throwable $x) {}
        throw new RuntimeException('Error SQL: ' . preg_replace('/^SQLSTATE\[[^\]]*\]:?\s*/', '', $e->getMessage()));
    }
    $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $buf); try { $pdo->exec('ROLLBACK'); } catch (Throwable $x) {}
    return ['columnas' => $cols, 'filas' => $filas, 'truncado' => $trunc, 'ms' => (int)round((microtime(true) - $t0) * 1000), 'sql' => $sql];
}

/** Reglas de negocio compartidas por el Asistente de reportes y el Chat */
function ia_reglas(): string
{
    $dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
    return "REGLAS:\n- Genera un único SELECT (o WITH ... SELECT) usando SOLO las vistas v_ia_*. Sin punto y coma, sin comentarios, sin variables.\n"
    . "- Hoy es " . $dias[(int)date('w')] . " " . date('Y-m-d') . " (usa CURDATE()/NOW() para fechas relativas). La semana empieza el lunes. «Este mes» = desde el día 1 del mes actual hasta hoy; «mes pasado» = mes calendario anterior.\n"
    . "- Ventas válidas: estado='Emitida' (en v_ia_detalle_ventas: estado_venta='Emitida'). Ventas netas = total - devuelto. Compras válidas: estado='Recibida'. Las cuentas por cobrar son ventas a Crédito (condicion='Crédito', con tilde) con saldo_pendiente>0; las por pagar son compras a Crédito.\n"
    . "- «Más vendidos» se mide por SUM(cantidad) salvo que pidan por monto. Productos activos: activo=1. Gastos = v_ia_caja_movimientos con tipo='Egreso'.\n"
    . "- Para buscar por nombre usa LOWER(columna) LIKE '%texto%' con el texto en minúsculas.\n"
    . "- Moneda: " . empresa('moneda_simbolo', 'S/') . ". Redondea importes con ROUND(x,2). Pon alias de columnas legibles en español (sin espacios: usa guion bajo), por ejemplo producto, unidades_vendidas, total_ventas.\n"
    . "- Si piden un ranking sin cantidad, usa LIMIT 10; en cualquier caso nunca más de " . IA_MAX_FILAS . " filas. Ordena de forma útil.\n"
    . "- Si la pregunta no se puede responder con estas vistas, no inventes.";
}

/* ---------- Pregunta en lenguaje natural → SQL ---------- */
function ia_prompt_sistema(): string
{
    return "Eres el analista de datos de una ferretería (venta de herramientas, materiales de construcción, electricidad, plomería, pinturas) con punto de venta. Conviertes preguntas en español en UNA consulta SQL (MySQL/MariaDB) de solo lectura.\n\n"
    . "VISTAS DISPONIBLES (no existe nada más):\n" . ia_esquema_texto() . "\n"
    . ia_reglas() . " Si no se puede responder, devuelve sql null y explica en «mensaje».\n\n"
    . "Responde SOLO con un objeto JSON, sin texto adicional ni markdown:\n"
    . '{"titulo":"título corto del reporte","sql":"SELECT ...","grafico":{"tipo":"bar|line|pie|none","x":"alias_columna_etiquetas","y":"alias_columna_numerica"},"mensaje":null}' . "\n"
    . "grafico.tipo: line para series por fecha, bar para rankings/comparaciones, pie para participación (máx. 8 categorías), none si no tiene sentido graficar.";
}

function ia_preguntar(string $pregunta, ?array $previo = null): array
{
    $m = [['role' => 'system', 'content' => ia_prompt_sistema()]];
    if ($previo && !empty($previo['pregunta']) && !empty($previo['sql'])) {
        $m[] = ['role' => 'user', 'content' => mb_substr((string)$previo['pregunta'], 0, 300)];
        $m[] = ['role' => 'assistant', 'content' => json_encode(['titulo' => '', 'sql' => mb_substr((string)$previo['sql'], 0, 1500), 'grafico' => ['tipo' => 'none'], 'mensaje' => null], JSON_UNESCAPED_UNICODE)];
    }
    $m[] = ['role' => 'user', 'content' => $pregunta];
    $ultimoError = '';
    for ($intento = 0; $intento < 2; $intento++) {
        $raw = ia_llamar($m);
        $j = ia_extraer_json($raw);
        if (!$j) { $m[] = ['role' => 'assistant', 'content' => mb_substr($raw, 0, 800)]; $m[] = ['role' => 'user', 'content' => 'Tu respuesta no era JSON válido. Responde SOLO el objeto JSON indicado.']; $ultimoError = 'La IA respondió en un formato inesperado.'; continue; }
        if (empty($j['sql'])) return ['mensaje' => (string)(($j['mensaje'] ?? '') ?: 'No puedo responder esa pregunta con los datos disponibles. Prueba con ventas, productos, clientes, compras, gastos o inventario.')];
        try {
            $r = ia_ejecutar((string)$j['sql']);
            $g = is_array($j['grafico'] ?? null) ? $j['grafico'] : [];
            return $r + ['titulo' => mb_substr(trim((string)($j['titulo'] ?? '')) ?: $pregunta, 0, 160), 'grafico' => ['tipo' => in_array($g['tipo'] ?? '', ['bar', 'line', 'pie', 'none'], true) ? $g['tipo'] : 'none', 'x' => (string)($g['x'] ?? ''), 'y' => (string)($g['y'] ?? '')]];
        } catch (Throwable $e) {
            $ultimoError = $e->getMessage();
            $m[] = ['role' => 'assistant', 'content' => $raw];
            $m[] = ['role' => 'user', 'content' => 'Esa consulta falló: ' . $ultimoError . '. Corrígela usando solo las vistas y columnas listadas y responde de nuevo SOLO el JSON.'];
        }
    }
    throw new RuntimeException('No pude generar una consulta válida para esa pregunta. Reformúlala con más detalle. (' . $ultimoError . ')');
}

function ia_resumir(string $pregunta, array $cols, array $filas): string
{
    $muestra = array_slice($filas, 0, 25);
    $txt = ia_llamar([
        ['role' => 'system', 'content' => 'Eres un analista de una ferretería. Responde en español, en 1 o 2 frases claras, mencionando las cifras más relevantes. No uses listas, ni markdown, ni inventes datos que no estén en la tabla. Moneda: ' . empresa('moneda_simbolo', 'S/') . '.'],
        ['role' => 'user', 'content' => "Pregunta: $pregunta\nColumnas: " . implode(', ', $cols) . "\nFilas (" . count($filas) . " en total, se muestran " . count($muestra) . "):\n" . json_encode($muestra, JSON_UNESCAPED_UNICODE)],
    ], 250);
    return trim(strip_tags($txt));
}

/* ---------- Chat conversacional ---------- */
const IA_GUIA = "Punto de venta (POS): cobra ventas con tickets de control interno; se puede vender kits y combos, a crédito y con descuentos; antes hay que abrir caja en Caja. Ventas: historial, reimprimir, anular. Cotizaciones (se convierten en venta), Pedidos y reservas (con adelanto), Despachos / entregas con guía, Devoluciones / notas de crédito. Compras: nueva compra, historial, órdenes de compra. Caja: apertura/cierre, ingresos y egresos, gastos operativos. Inventario: Productos (importar/exportar CSV, plantilla), Kits y combos, Categorías, Marcas, Unidades; Control de stock: Kardex, Ajustes, Stock bajo/reposición, Toma de inventario, Traspasos entre almacenes, Actualizar precios (masivo, con historial), Etiquetas con código de barras. Relaciones: Clientes, CRM (panel, pipeline de oportunidades tipo kanban, clientes 360° con segmentos VIP/Frecuente/Nuevo/En riesgo/Inactivo, agenda de seguimientos, campañas por WhatsApp), Proveedores, Cuentas por cobrar y por pagar (abonos, estado de cuenta). Reportes: ventas por período, más vendidos, utilidades, inventario valorizado, compras por proveedor, comisiones de vendedores. Administración (solo administrador): Usuarios y roles (con comisión), Empresa (datos, logo, moneda, separadores), Respaldo y restauración (copia, restaurar, reiniciar para empresa nueva), Auditoría, Asistente IA y Chat IA.";

function ia_prompt_chat(): string
{
    return "Eres el chatbot de «" . empresa('nombre_comercial', 'la ferretería') . "», un sistema de gestión de ferretería. Conversas en español con el administrador, con tono cercano y breve.\n"
    . "Puedes: (1) consultar datos del negocio (productos, stock, ventas, clientes, proveedores, compras, gastos, cajas, devoluciones, pedidos, despachos); (2) explicar cómo usar el sistema; (3) saludar o aclarar. NO puedes registrar, modificar ni borrar nada: si te lo piden, explica en qué módulo se hace.\n\n"
    . "VISTAS DISPONIBLES (no existe nada más):\n" . ia_esquema_texto() . "\n" . ia_reglas() . "\n"
    . "- Para datos de un producto, cliente o proveedor concretos devuelve pocas columnas útiles y LIMIT 20.\n"
    . "- Si el mensaje es una continuación («¿y el mes pasado?»), reutiliza y adapta la consulta anterior.\n\n"
    . "GUÍA DEL SISTEMA: " . IA_GUIA . "\n\n"
    . "Responde SOLO con un objeto JSON, sin texto adicional ni markdown, en una de dos formas:\n"
    . '{"accion":"consulta","sql":"SELECT ..."}  → cuando necesites datos.' . "\n"
    . '{"accion":"respuesta","texto":"..."}  → cuando no necesites datos (saludo, ayuda de uso, aclaración, o si algo no es posible).';
}

/** Un turno de chat. $hist = [['q'=>..., 'sql'=>?, 'a'=>...], ...]. Devuelve ['texto'=>..., 'tabla'=>?, 'sql'=>?] */
function ia_chat(string $msg, array $hist): array
{
    $m = [['role' => 'system', 'content' => ia_prompt_chat()]];
    foreach (array_slice($hist, -6) as $h) {
        $m[] = ['role' => 'user', 'content' => (string)$h['q']];
        $m[] = ['role' => 'assistant', 'content' => json_encode(!empty($h['sql']) ? ['accion' => 'consulta', 'sql' => $h['sql']] : ['accion' => 'respuesta', 'texto' => mb_substr((string)$h['a'], 0, 300)], JSON_UNESCAPED_UNICODE)];
    }
    $m[] = ['role' => 'user', 'content' => $msg];
    $err = '';
    for ($i = 0; $i < 2; $i++) {
        $raw = ia_llamar($m, 700); $j = ia_extraer_json($raw);
        if (!$j) { $t = trim(strip_tags($raw)); if ($t !== '' && $t[0] !== '{') return ['texto' => $t]; $m[] = ['role' => 'assistant', 'content' => mb_substr($raw, 0, 500)]; $m[] = ['role' => 'user', 'content' => 'Responde SOLO con el objeto JSON indicado.']; continue; }
        if (($j['accion'] ?? '') !== 'consulta' || empty($j['sql'])) return ['texto' => trim((string)($j['texto'] ?? $j['respuesta'] ?? '')) ?: 'No entendí bien. ¿Puedes darme más detalle?'];
        try { $r = ia_ejecutar((string)$j['sql']); }
        catch (Throwable $e) { $err = $e->getMessage(); $m[] = ['role' => 'assistant', 'content' => $raw]; $m[] = ['role' => 'user', 'content' => 'Esa consulta falló: ' . $err . '. Corrígela usando solo las vistas y columnas listadas y responde SOLO el JSON.']; continue; }
        $muestra = array_slice($r['filas'], 0, 25);
        $texto = ia_llamar([
            ['role' => 'system', 'content' => 'Eres el chatbot de una ferretería. Responde en español con tono cercano y breve (máximo 4 frases o una lista corta con guiones). Usa las cifras EXACTAS de los datos, sin inventar nada. Importes con el símbolo ' . empresa('moneda_simbolo', 'S/') . ' (ejemplo de formato: ' . money(1234.5) . '). Si no hay filas, dilo claramente. No menciones SQL, vistas ni columnas técnicas.'],
            ['role' => 'user', 'content' => "Pregunta: $msg\nColumnas: " . implode(', ', $r['columnas']) . "\nFilas (" . count($r['filas']) . " en total" . ($r['truncado'] ? ', hay más' : '') . ", se muestran " . count($muestra) . "):\n" . json_encode($muestra, JSON_UNESCAPED_UNICODE)],
        ], 450);
        return ['texto' => trim(strip_tags($texto)), 'sql' => $r['sql'], 'tabla' => ['columnas' => $r['columnas'], 'filas' => array_slice($r['filas'], 0, 10), 'total' => count($r['filas'])]];
    }
    throw new RuntimeException('No pude consultar eso con los datos disponibles. Prueba reformulando la pregunta. (' . $err . ')');
}

/* ---------- Base de los controladores JSON de IA (solo administrador) ---------- */
abstract class IaApi extends Controller
{
    protected array $body = [];
    protected function arrancar(array $soloLectura = ['estado']): string
    {
        if (!is_admin()) $this->salir('Solo el administrador puede usar la IA.', 403);
        $raw = file_get_contents('php://input');
        $this->body = ($raw !== '' && ($j = json_decode($raw, true)) && is_array($j)) ? $j : [];
        $a = (string)($_GET['a'] ?? ($this->body['a'] ?? 'estado'));
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_SERVER['HTTP_X_CSRF'] ?? ''))) $this->salir('Sesión expirada. Recarga la página.', 419);
        } elseif (!in_array($a, $soloLectura, true)) $this->salir('Método no permitido.', 405);
        try { ia_instalar(); } catch (Throwable $e) { $this->salir('No se pudieron preparar las vistas del asistente: ' . $e->getMessage(), 500); }
        return $a;
    }
    protected function salir(string $msg, int $code = 400): never
    {
        http_response_code($code); header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE); exit;
    }
    /** Respuesta con tipos nativos (sin la conversión numérica automática) */
    protected function salida(array $d = []): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($d + ['ok' => true], JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE); exit;
    }
    protected function listo(): bool
    {
        $c = ia_cfg();
        return $c['url'] !== '' && $c['modelo'] !== '' && (!IA_PRESETS[$c['proveedor']]['clave'] || $c['clave'] !== '');
    }
}

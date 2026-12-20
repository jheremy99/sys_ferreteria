<?php
/** Migraciones ligeras e idempotentes: actualizan instalaciones existentes sin perder datos. */
class Migrate
{
    private const TABLAS = [
        "CREATE TABLE IF NOT EXISTS cotizaciones (id INT AUTO_INCREMENT PRIMARY KEY, cliente_id INT NULL, usuario_id INT NULL, fecha DATETIME NOT NULL, validez DATE NULL,
          subtotal DECIMAL(12,2) NOT NULL DEFAULT 0, descuento DECIMAL(12,2) NOT NULL DEFAULT 0, impuesto DECIMAL(12,2) NOT NULL DEFAULT 0, total DECIMAL(12,2) NOT NULL DEFAULT 0,
          estado VARCHAR(12) NOT NULL DEFAULT 'Pendiente', observacion VARCHAR(250) NULL, venta_id INT NULL) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS cotizacion_detalle (id INT AUTO_INCREMENT PRIMARY KEY, cotizacion_id INT NOT NULL, producto_id INT NULL, cantidad DECIMAL(12,2) NOT NULL,
          precio DECIMAL(12,2) NOT NULL, subtotal DECIMAL(12,2) NOT NULL, INDEX (cotizacion_id)) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS ordenes_compra (id INT AUTO_INCREMENT PRIMARY KEY, proveedor_id INT NULL, usuario_id INT NULL, fecha DATETIME NOT NULL, fecha_esperada DATE NULL,
          total DECIMAL(12,2) NOT NULL DEFAULT 0, estado VARCHAR(12) NOT NULL DEFAULT 'Pendiente', observacion VARCHAR(250) NULL, compra_id INT NULL) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS orden_detalle (id INT AUTO_INCREMENT PRIMARY KEY, orden_id INT NOT NULL, producto_id INT NULL, cantidad DECIMAL(12,2) NOT NULL,
          costo DECIMAL(12,2) NOT NULL, subtotal DECIMAL(12,2) NOT NULL, INDEX (orden_id)) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS devoluciones (id INT AUTO_INCREMENT PRIMARY KEY, venta_id INT NOT NULL, usuario_id INT NULL, fecha DATETIME NOT NULL,
          total DECIMAL(12,2) NOT NULL, motivo VARCHAR(150) NULL, reembolso VARCHAR(20) NOT NULL DEFAULT 'Efectivo', reingreso TINYINT(1) NOT NULL DEFAULT 1, INDEX (venta_id)) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS devolucion_detalle (id INT AUTO_INCREMENT PRIMARY KEY, devolucion_id INT NOT NULL, producto_id INT NULL, cantidad DECIMAL(12,2) NOT NULL,
          precio DECIMAL(12,2) NOT NULL, subtotal DECIMAL(12,2) NOT NULL, INDEX (devolucion_id)) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS tomas_inventario (id INT AUTO_INCREMENT PRIMARY KEY, usuario_id INT NULL, fecha DATETIME NOT NULL, estado VARCHAR(10) NOT NULL DEFAULT 'Abierta',
          observacion VARCHAR(150) NULL) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS toma_detalle (id INT AUTO_INCREMENT PRIMARY KEY, toma_id INT NOT NULL, producto_id INT NOT NULL, stock_sistema DECIMAL(12,2) NOT NULL,
          stock_contado DECIMAL(12,2) NULL, INDEX (toma_id)) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS almacenes (id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(80) NOT NULL, direccion VARCHAR(150) NULL, estado TINYINT NOT NULL DEFAULT 1) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS stock_almacen (producto_id INT NOT NULL, almacen_id INT NOT NULL, stock DECIMAL(12,2) NOT NULL DEFAULT 0, PRIMARY KEY (producto_id, almacen_id)) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS traspasos (id INT AUTO_INCREMENT PRIMARY KEY, fecha DATETIME NOT NULL, origen INT NOT NULL DEFAULT 0, destino INT NOT NULL DEFAULT 0, usuario_id INT NULL, observacion VARCHAR(150) NULL) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS precios_historial (id INT AUTO_INCREMENT PRIMARY KEY, producto_id INT NOT NULL, fecha DATETIME NOT NULL, usuario_id INT NULL, compra_ant DECIMAL(12,2) NOT NULL, compra_nue DECIMAL(12,2) NOT NULL,
          venta_ant DECIMAL(12,2) NOT NULL, venta_nue DECIMAL(12,2) NOT NULL, motivo VARCHAR(100) NULL, INDEX (producto_id), INDEX (fecha)) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS despachos (id INT AUTO_INCREMENT PRIMARY KEY, venta_id INT NOT NULL, contacto VARCHAR(100) NULL, telefono VARCHAR(30) NULL, direccion VARCHAR(200) NOT NULL,
          referencia VARCHAR(150) NULL, fecha_prog DATE NULL, repartidor VARCHAR(80) NULL, flete DECIMAL(12,2) NOT NULL DEFAULT 0, estado VARCHAR(12) NOT NULL DEFAULT 'Pendiente',
          fecha_entrega DATETIME NULL, observacion VARCHAR(250) NULL, usuario_id INT NULL, creado DATETIME NOT NULL, INDEX (venta_id), INDEX (estado)) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS pedidos (id INT AUTO_INCREMENT PRIMARY KEY, cliente_id INT NULL, usuario_id INT NULL, fecha DATETIME NOT NULL, fecha_entrega DATE NULL,
          subtotal DECIMAL(12,2) NOT NULL DEFAULT 0, descuento DECIMAL(12,2) NOT NULL DEFAULT 0, impuesto DECIMAL(12,2) NOT NULL DEFAULT 0, total DECIMAL(12,2) NOT NULL DEFAULT 0,
          adelanto DECIMAL(12,2) NOT NULL DEFAULT 0, adelanto_caja TINYINT NOT NULL DEFAULT 0, estado VARCHAR(10) NOT NULL DEFAULT 'Pendiente', venta_id INT NULL, observacion VARCHAR(250) NULL, INDEX (estado)) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS pedido_detalle (id INT AUTO_INCREMENT PRIMARY KEY, pedido_id INT NOT NULL, producto_id INT NULL, cantidad DECIMAL(12,2) NOT NULL, precio DECIMAL(12,2) NOT NULL,
          subtotal DECIMAL(12,2) NOT NULL, INDEX (pedido_id)) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS kits (id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(120) NOT NULL, precio DECIMAL(12,2) NOT NULL, estado TINYINT NOT NULL DEFAULT 1) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS kit_items (id INT AUTO_INCREMENT PRIMARY KEY, kit_id INT NOT NULL, producto_id INT NOT NULL, cantidad DECIMAL(12,2) NOT NULL, INDEX (kit_id)) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS crm_oportunidades (id INT AUTO_INCREMENT PRIMARY KEY, cliente_id INT NULL, prospecto VARCHAR(150) NULL, telefono VARCHAR(30) NULL, titulo VARCHAR(150) NOT NULL,
          monto DECIMAL(12,2) NOT NULL DEFAULT 0, etapa VARCHAR(12) NOT NULL DEFAULT 'prospecto', probabilidad TINYINT NOT NULL DEFAULT 10, fecha_cierre DATE NULL, vendedor_id INT NULL, origen VARCHAR(30) NULL,
          notas VARCHAR(500) NULL, motivo_perdida VARCHAR(150) NULL, orden INT NOT NULL DEFAULT 0, creado DATETIME NOT NULL, cerrado DATETIME NULL, INDEX (etapa), INDEX (cliente_id)) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS crm_actividades (id INT AUTO_INCREMENT PRIMARY KEY, cliente_id INT NULL, oportunidad_id INT NULL, tipo VARCHAR(12) NOT NULL DEFAULT 'Nota', asunto VARCHAR(150) NOT NULL,
          detalle VARCHAR(1000) NULL, fecha_prog DATETIME NULL, estado VARCHAR(10) NOT NULL DEFAULT 'Pendiente', fecha_hecha DATETIME NULL, usuario_id INT NULL, asignado_id INT NULL, creado DATETIME NOT NULL,
          INDEX (cliente_id), INDEX (estado, fecha_prog)) ENGINE=InnoDB",
        "CREATE TABLE IF NOT EXISTS traspaso_detalle (id INT AUTO_INCREMENT PRIMARY KEY, traspaso_id INT NOT NULL, producto_id INT NOT NULL, cantidad DECIMAL(12,2) NOT NULL, INDEX (traspaso_id)) ENGINE=InnoDB",
    ];

    public static function run(): void
    {
        if (($_SESSION['mig'] ?? '') === 'v15') return;
        $pdo = Database::pdo();
        foreach (self::TABLAS as $sql) $pdo->exec($sql);
        $pdo->exec("CREATE TABLE IF NOT EXISTS pagos (
          id INT AUTO_INCREMENT PRIMARY KEY, tipo VARCHAR(8) NOT NULL, documento_id INT NOT NULL,
          monto DECIMAL(12,2) NOT NULL, metodo VARCHAR(20) NOT NULL DEFAULT 'Efectivo', fecha DATETIME NOT NULL,
          usuario_id INT NULL, INDEX (tipo, documento_id)) ENGINE=InnoDB");
        self::col('caja_movimientos', 'categoria', 'VARCHAR(40) NULL');
        self::col('caja_movimientos', 'usuario_id', 'INT NULL');
        self::col('devolucion_detalle', 'costo', 'DECIMAL(12,2) NOT NULL DEFAULT 0');
        self::col('usuarios', 'comision', 'DECIMAL(5,2) NOT NULL DEFAULT 0');
        foreach ([['origen', 'VARCHAR(30) NULL'], ['fecha_nac', 'DATE NULL'], ['vendedor_id', 'INT NULL'], ['etiquetas', 'VARCHAR(150) NULL'], ['notas_crm', 'TEXT NULL']] as [$cc, $dd]) self::col('clientes', $cc, $dd);
        self::col('cajas', 'esperado', 'DECIMAL(12,2) NULL');
        self::col('cajas', 'observacion', 'VARCHAR(250) NULL');
        $pdo->exec("CREATE TABLE IF NOT EXISTS permisos (rol_id INT NOT NULL, modulo VARCHAR(30) NOT NULL, PRIMARY KEY (rol_id, modulo)) ENGINE=InnoDB");
        if (!Database::val('SELECT COUNT(*) FROM permisos')) {
            $cfg = require BASE_PATH . '/app/permisos.php';
            foreach ($cfg['defecto'] as $rol => $mods) {
                $rid = Database::val('SELECT id FROM roles WHERE nombre=?', [$rol]);
                if ($rid) foreach ($mods as $m) Database::run('INSERT IGNORE INTO permisos (rol_id,modulo) VALUES (?,?)', [$rid, $m]);
            }
        }
        foreach ([['productos', 'codigo_barras'], ['productos', 'codigo'], ['caja_movimientos', 'fecha'], ['pagos', 'fecha'], ['auditoria', 'fecha'], ['devoluciones', 'venta_id'], ['stock_almacen', 'almacen_id']] as [$t, $c]) self::indice($t, $c);
        // Control interno: todas las ventas pasan a Ticket (renumeradas en la serie de tickets)
        if (Database::val("SELECT COUNT(*) FROM ventas WHERE tipo_comprobante<>'Ticket'")) {
            $ser = (string)(Database::val('SELECT serie_ticket FROM empresa WHERE id=1') ?: 'T001');
            $pdo->exec("SET @n=(SELECT COALESCE(MAX(numero),0) FROM ventas WHERE serie=" . $pdo->quote($ser) . ")");
            $pdo->exec("UPDATE ventas SET tipo_comprobante='Ticket', serie=" . $pdo->quote($ser) . ", numero=(@n:=@n+1) WHERE tipo_comprobante<>'Ticket' ORDER BY fecha, id");
        }
        try { ia_instalar(true); } catch (Throwable $e) { /* las vistas de IA son opcionales */ }
        $_SESSION['mig'] = 'v15';
    }

    private static function indice(string $t, string $c): void
    {
        try {
            if (Database::val('SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=? AND table_name=? AND column_name=? AND seq_in_index=1', [DB_NAME, $t, $c])) return;
            if (!Database::val('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=? AND table_name=? AND column_name=?', [DB_NAME, $t, $c])) return;
            Database::pdo()->exec("ALTER TABLE `$t` ADD INDEX `ix_{$t}_{$c}` (`$c`)");
        } catch (Throwable $e) { /* el índice es opcional */ }
    }

    private static function col(string $t, string $c, string $def): void
    {
        if (!Database::val('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=? AND table_name=? AND column_name=?', [DB_NAME, $t, $c]))
            Database::pdo()->exec("ALTER TABLE `$t` ADD COLUMN `$c` $def");
    }
}

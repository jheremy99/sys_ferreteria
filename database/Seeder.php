<?php
class Seeder
{
    /** Datos mínimos para operar: roles, administrador, empresa, unidades. */
    public static function base(PDO $pdo): void
    {
        $pdo->exec("INSERT IGNORE INTO roles (id,nombre,descripcion) VALUES
            (1,'Administrador','Acceso total al sistema'),
            (2,'Vendedor','Ventas, clientes y cotizaciones'),
            (3,'Cajero','Ventas y caja'),
            (4,'Almacenero','Inventario y compras')");
        $st = $pdo->prepare("INSERT IGNORE INTO usuarios (id,rol_id,nombres,usuario,email,password) VALUES (1,1,'Administrador','admin','admin@ferreteria.local',?)");
        $st->execute([password_hash('admin123', PASSWORD_DEFAULT)]);
        $pdo->exec("INSERT IGNORE INTO empresa (id,razon_social,nombre_comercial,eslogan,direccion,ciudad,telefono,email,mensaje_ticket)
            VALUES (1,'Ferretería Modelo S.A.C.','Ferretería Modelo','Todo para tu obra en un solo lugar','Av. Los Constructores 123','Lima','(01) 555-0123','ventas@ferreteria.local','¡Gracias por su compra! No se aceptan devoluciones después de 7 días.')");
        $pdo->exec("INSERT IGNORE INTO unidades (id,nombre,abreviatura) VALUES
            (1,'Unidad','und'),(2,'Metro','m'),(3,'Kilogramo','kg'),(4,'Caja','cja'),(5,'Bolsa','bls'),
            (6,'Galón','gl'),(7,'Litro','lt'),(8,'Rollo','rll'),(9,'Par','par'),(10,'Plancha','plc')");
    }

    /** Catálogos y movimientos de ejemplo para ver el dashboard con información. */
    public static function demo(PDO $pdo): void
    {
        mt_srand(2026);
        foreach (['Herramientas manuales','Herramientas eléctricas','Electricidad','Gasfitería','Pinturas','Cemento y construcción','Ferretería general','Seguridad industrial'] as $c)
            $pdo->prepare('INSERT INTO categorias (nombre) VALUES (?)')->execute([$c]);
        foreach (['Truper','Bosch','Stanley','Makita','Pavco','Sika','CPP','Philips','Indeco','3M'] as $m)
            $pdo->prepare('INSERT INTO marcas (nombre) VALUES (?)')->execute([$m]);

        // [codigo, nombre, cat, marca, unidad, costo, venta, stock, min]
        $prods = [
            ['HM-001','Martillo de uña 16 oz',1,3,1,18,29.9,40,8],['HM-002','Alicate universal 8"',1,1,1,14,24.5,35,8],
            ['HM-003','Juego destornilladores x6',1,3,1,22,38,25,6],['HM-004','Llave francesa 12"',1,1,1,26,45,18,5],
            ['HM-005','Cinta métrica 5 m',1,3,1,9,16.5,60,10],['HM-006','Nivel de aluminio 60 cm',1,3,1,19,34,14,4],
            ['HE-001','Taladro percutor 13 mm 650W',2,2,1,185,279,12,3],['HE-002','Amoladora angular 4 1/2"',2,4,1,165,249,9,3],
            ['HE-003','Sierra circular 7 1/4"',2,2,1,290,429,6,2],['HE-004','Rotomartillo SDS Plus',2,2,1,420,639,3,2],
            ['EL-001','Cable THW 14 AWG (rollo 100 m)',3,9,8,95,149,22,5],['EL-002','Interruptor simple',3,8,1,3.5,7.9,120,30],
            ['EL-003','Tomacorriente doble',3,8,1,4.2,9.5,100,30],['EL-004','Foco LED 9W',3,8,1,3.8,8.9,200,40],
            ['EL-005','Tubo conduit PVC 3/4"',3,5,1,2.8,5.5,150,40],
            ['GA-001','Tubo PVC agua 1/2" x 5 m',4,5,1,8.5,15,70,15],['GA-002','Codo PVC 1/2"',4,5,1,0.6,1.5,400,100],
            ['GA-003','Llave de paso 1/2"',4,5,1,9,18,45,10],['GA-004','Cinta teflón',4,3,1,0.8,2.5,300,60],
            ['GA-005','Tanque plástico 1100 L',4,5,1,310,459,4,2],
            ['PI-001','Pintura látex blanco 1 gal',5,7,6,38,62,48,10],['PI-002','Esmalte sintético 1 gal',5,7,6,52,84,30,8],
            ['PI-003','Thinner estándar 1 gal',5,7,6,21,36,26,8],['PI-004','Brocha 3"',5,3,1,5.5,11,80,15],['PI-005','Rodillo con bandeja',5,7,1,12,22,40,10],
            ['CC-001','Cemento Sol 42.5 kg',6,6,5,24.5,31.5,300,60],['CC-002','Fierro corrugado 3/8" x 9 m',6,9,1,21,29,250,50],
            ['CC-003','Ladrillo King Kong 18 huecos',6,9,1,0.95,1.5,2500,500],['CC-004','Adhesivo Sikaflex',6,6,1,28,46,22,6],['CC-005','Arena gruesa (m3)',6,9,2,55,85,40,10],
            ['FG-001','Clavos 3" (kg)',7,9,3,5.2,8.5,120,25],['FG-002','Tornillo drywall 6x1" (cja 100)',7,9,4,6,11.5,90,20],
            ['FG-003','Candado 40 mm',7,1,1,11,19.9,34,8],['FG-004','Bisagra 3"',7,9,9,3.2,6.5,110,25],['FG-005','Disco de corte 4 1/2"',7,4,1,3.8,7.9,5,20],
            ['SI-001','Casco de seguridad',8,10,1,12,22,40,10],['SI-002','Guantes de cuero',8,10,9,6.5,12.9,60,15],
            ['SI-003','Lentes de seguridad',8,10,1,4.5,9.9,70,15],['SI-004','Botas punta de acero',8,10,9,58,98,12,4],['SI-005','Mascarilla N95',8,10,1,2.6,5.5,3,30],
        ];
        $ins = $pdo->prepare('INSERT INTO productos (codigo,nombre,categoria_id,marca_id,unidad_id,precio_compra,precio_venta,precio_mayor,stock,stock_minimo,ubicacion) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
        foreach ($prods as $i => $p) $ins->execute([$p[0],$p[1],$p[2],$p[3],$p[4],$p[5],$p[6],round($p[6]*0.93,2),$p[7],$p[8],'A' . (($i % 6) + 1) . '-' . (($i % 4) + 1)]);

        $cl = $pdo->prepare('INSERT INTO clientes (tipo_doc,nro_doc,nombre,telefono,direccion,limite_credito) VALUES (?,?,?,?,?,?)');
        foreach ([['DNI','45871236','Carlos Mendoza Ríos','987654321','Jr. Unión 450',500],['DNI','41236587','Rosa Quispe Huamán','986123456','Av. Perú 220',300],
            ['RUC','20512345678','Constructora Andina S.A.C.','014567890','Av. Industrial 1020',5000],['RUC','20498765432','Inversiones Delta E.I.R.L.','014432100','Calle Los Pinos 88',3000],
            ['DNI','40125896','Juan Pérez Soto','955111222','Psj. Las Flores 12',200],['DNI','46325871','María Torres Vega','944222333','Av. Grau 765',0],
            ['RUC','20601234567','Maestros & Obras S.R.L.','013334455','Jr. Cusco 330',4000],['DNI','42589631','Luis Ramírez Cruz','933444555','Av. Brasil 1500',250],
            ['DNI','43698521','Ana Gutiérrez Paz','922555666','Calle Real 90',0],['RUC','20556677889','Grupo Constructor Lima','012223344','Av. Arequipa 2200',6000]] as $c) $cl->execute($c);
        $pv = $pdo->prepare('INSERT INTO proveedores (ruc,razon_social,contacto,telefono,email) VALUES (?,?,?,?,?)');
        foreach ([['20100111222','Distribuidora Ferrosur S.A.','Pedro Salas','014441111','ventas@ferrosur.pe'],['20100222333','Cementos y Agregados del Perú','Lucía Vera','014442222','pedidos@cap.pe'],
            ['20100333444','Importaciones Herramax','Diego Cano','014443333','info@herramax.pe'],['20100444555','Eléctrica Industrial Lima','Marta Ruiz','014444444','contacto@eil.pe'],
            ['20100555666','Pinturas y Acabados S.A.','Raúl Díaz','014445555','ventas@pya.pe'],['20100666777','Tubos y Conexiones Pavco','Sofía León','014446666','ventas@tyc.pe']] as $p) $pv->execute($p);

        // Ventas de los últimos 12 meses
        $nProd = count($prods); $nCli = 10;
        $metodos = ['Efectivo','Efectivo','Efectivo','Yape','Yape','Plin','Tarjeta','Tarjeta','Transferencia'];
        $vIns = $pdo->prepare('INSERT INTO ventas (tipo_comprobante,serie,numero,cliente_id,usuario_id,fecha,subtotal,descuento,impuesto,total,metodo_pago,condicion,pagado,estado) VALUES (?,?,?,?,1,?,?,0,?,?,?,?,?,?)');
        $dIns = $pdo->prepare('INSERT INTO venta_detalle (venta_id,producto_id,cantidad,precio,costo,subtotal) VALUES (?,?,?,?,?,?)');
        $pdo->beginTransaction();
        $num = ['Ticket' => 0];
        for ($d = 365; $d >= 0; $d--) {
            $ts = strtotime("-$d days");
            $dow = (int)date('N', $ts);
            $growth = 1 + (365 - $d) / 365 * 0.6;
            $n = (int)round(mt_rand(2, 6) * ($dow >= 6 ? 1.3 : 1) * ($dow == 7 ? 0.5 : 1) * $growth);
            if ($d == 0) $n = max($n, 5);
            for ($k = 0; $k < $n; $k++) {
                $hora = date('Y-m-d', $ts) . sprintf(' %02d:%02d:00', mt_rand(8, 18), mt_rand(0, 59));
                if ($d == 0 && $hora > date('Y-m-d H:i:s')) $hora = date('Y-m-d H:i:s', strtotime('-' . mt_rand(5, 300) . ' minutes'));
                $items = mt_rand(1, 4); $lines = []; $total = 0;
                for ($j = 0; $j < $items; $j++) {
                    $p = $prods[mt_rand(0, $nProd - 1)];
                    $q = $p[6] > 150 ? mt_rand(1, 2) : ($p[6] > 30 ? mt_rand(1, 4) : mt_rand(1, 20));
                    $lines[] = [mt_rand(1, $nProd), $q, $p[6], $p[5]];
                    $lines[count($lines) - 1][0] = array_search($p, $prods) + 1;
                    $total += $q * $p[6];
                }
                $cliente = mt_rand(1, 10) > 4 ? mt_rand(1, $nCli) : null;
                $factura = $cliente && in_array($cliente, [3, 4, 7, 10]);
                $tipo = 'Ticket'; $serie = 'T001'; $num[$tipo]++;
                $credito = $factura && mt_rand(1, 10) > 6 && $d < 40;
                $pagado = $credito ? round($total * mt_rand(0, 5) / 10, 2) : $total;
                $anulada = mt_rand(1, 100) === 1;
                $imp = round($total - $total / 1.18, 2);
                $vIns->execute([$tipo, $serie, $num[$tipo], $cliente, $hora, round($total - $imp, 2), $imp, $total,
                    $metodos[mt_rand(0, count($metodos) - 1)], $credito ? 'Crédito' : 'Contado', $pagado, $anulada ? 'Anulada' : 'Emitida']);
                $vid = (int)$pdo->lastInsertId();
                foreach ($lines as $l) $dIns->execute([$vid, $l[0], $l[1], $l[2], $l[3], round($l[1] * $l[2], 2)]);
            }
        }
        // Compras mensuales
        $cIns = $pdo->prepare('INSERT INTO compras (proveedor_id,usuario_id,comprobante,fecha,subtotal,impuesto,total,condicion,pagado) VALUES (?,1,?,?,?,?,?,?,?)');
        for ($m = 12; $m >= 0; $m--) for ($k = 0; $k < 3; $k++) {
            $f = date('Y-m-', strtotime("-$m months")) . sprintf('%02d 10:00:00', mt_rand(1, 27));
            if ($f > date('Y-m-d H:i:s')) continue;
            $t = mt_rand(4000, 14000); $imp = round($t - $t / 1.18, 2); $cred = mt_rand(1, 10) > 8 && $m < 2;
            $cIns->execute([mt_rand(1, 6), 'F001-' . mt_rand(1000, 9999), $f, $t - $imp, $imp, $t, $cred ? 'Crédito' : 'Contado', $cred ? 0 : $t]);
        }
        $pdo->commit();
    }
}

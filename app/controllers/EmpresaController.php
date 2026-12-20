<?php
class EmpresaController extends Controller
{
    public function index(): void
    {
        $this->adminOnly();
        $monedas = [
            ['PEN','Sol peruano','S/'],['USD','Dólar estadounidense','$'],['EUR','Euro','€'],['MXN','Peso mexicano','$'],['COP','Peso colombiano','$'],
            ['CLP','Peso chileno','$'],['ARS','Peso argentino','$'],['BOB','Boliviano','Bs'],['PYG','Guaraní','₲'],['UYU','Peso uruguayo','$U'],
            ['GTQ','Quetzal','Q'],['HNL','Lempira','L'],['NIO','Córdoba','C$'],['CRC','Colón costarricense','₡'],['DOP','Peso dominicano','RD$'],
            ['VES','Bolívar','Bs.S'],['BRL','Real brasileño','R$'],['PAB','Balboa','B/.'],
        ];
        $zonas = ['America/Lima','America/Bogota','America/Mexico_City','America/Santiago','America/Argentina/Buenos_Aires','America/La_Paz','America/Caracas','America/Guayaquil','America/Montevideo','America/Asuncion','America/Panama','America/Guatemala','America/Tegucigalpa','America/Managua','America/Costa_Rica','America/Santo_Domingo','America/Sao_Paulo','Europe/Madrid','UTC'];
        $this->view('empresa/index', ['pageTitle' => 'Empresa', 'e' => empresa(), 'monedas' => $monedas, 'zonas' => $zonas]);
    }

    public function guardar(): void
    {
        $this->adminOnly(); $this->post();
        $t = fn($k, $max = 150) => mb_substr(trim($_POST[$k] ?? ''), 0, $max);
        $dec = max(0, min(4, (int)($_POST['decimales'] ?? 2)));
        $sepD = in_array($_POST['sep_decimal'] ?? '.', ['.', ','], true) ? $_POST['sep_decimal'] : '.';
        $sepM = in_array($_POST['sep_miles'] ?? ',', [',', '.', ' ', "'", ''], true) ? $_POST['sep_miles'] : ',';
        if ($sepD === $sepM && $dec > 0) { flash('danger', 'El separador decimal y el de miles no pueden ser iguales.'); redirect('empresa/index'); }
        $color = preg_match('/^#[0-9a-fA-F]{6}$/', $_POST['color_tema'] ?? '') ? $_POST['color_tema'] : '#f59e0b';
        $zona = in_array($_POST['zona_horaria'] ?? '', timezone_identifiers_list(), true) ? $_POST['zona_horaria'] : 'America/Lima';
        $fmt = in_array($_POST['formato_fecha'] ?? '', ['d/m/Y', 'm/d/Y', 'Y-m-d', 'd-m-Y'], true) ? $_POST['formato_fecha'] : 'd/m/Y';

        $logo = empresa('logo');
        if (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
            $info = @getimagesize($_FILES['logo']['tmp_name']);
            if (!in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true) || !$info || $_FILES['logo']['size'] > 3 * 1024 * 1024) {
                flash('danger', 'Logo inválido: usa PNG/JPG/WEBP de hasta 3 MB.'); redirect('empresa/index');
            }
            if ($logo && is_file(UPLOAD_DIR . '/' . $logo)) @unlink(UPLOAD_DIR . '/' . $logo);
            $logo = 'logo_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['logo']['tmp_name'], UPLOAD_DIR . '/' . $logo);
        } elseif (!empty($_POST['quitar_logo'])) {
            if ($logo && is_file(UPLOAD_DIR . '/' . $logo)) @unlink(UPLOAD_DIR . '/' . $logo);
            $logo = null;
        }

        Database::run('UPDATE empresa SET ruc=?,razon_social=?,nombre_comercial=?,eslogan=?,direccion=?,ciudad=?,telefono=?,celular=?,email=?,web=?,logo=?,
            moneda_codigo=?,moneda_nombre=?,moneda_simbolo=?,simbolo_posicion=?,decimales=?,sep_decimal=?,sep_miles=?,
            impuesto_nombre=?,impuesto_porcentaje=?,precios_incluyen_impuesto=?,zona_horaria=?,formato_fecha=?,stock_minimo_defecto=?,
            serie_boleta=?,serie_factura=?,serie_ticket=?,mensaje_ticket=?,color_tema=? WHERE id=1', [
            $t('ruc', 20), $t('razon_social'), $t('nombre_comercial'), $t('eslogan'), $t('direccion', 200), $t('ciudad', 80), $t('telefono', 40), $t('celular', 40),
            $t('email', 120), $t('web', 120), $logo,
            $t('moneda_codigo', 5) ?: 'PEN', $t('moneda_nombre', 40) ?: 'Moneda', $t('moneda_simbolo', 8) ?: '$', ($_POST['simbolo_posicion'] ?? '') === 'despues' ? 'despues' : 'antes',
            $dec, $sepD, $sepM,
            $t('impuesto_nombre', 20) ?: 'IGV', max(0, min(100, (float)($_POST['impuesto_porcentaje'] ?? 18))), empty($_POST['precios_incluyen_impuesto']) ? 0 : 1,
            $zona, $fmt, max(0, (int)($_POST['stock_minimo_defecto'] ?? 5)),
            strtoupper($t('serie_boleta', 6)) ?: 'B001', strtoupper($t('serie_factura', 6)) ?: 'F001', strtoupper($t('serie_ticket', 6)) ?: 'T001',
            $t('mensaje_ticket', 250), $color,
        ]);
        audit('empresa', 'Configuración de la empresa actualizada');
        flash('success', 'Configuración guardada correctamente.');
        redirect('empresa/index');
    }
}

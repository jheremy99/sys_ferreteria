<?php
/** Arranque de la IA para el administrador: variables globales + estilos + scripts (burbuja de chat en todas las pantallas) */
$__m = ['simbolo' => (string)empresa('moneda_simbolo', 'S/'), 'pos' => (string)empresa('simbolo_posicion', 'antes'), 'dec' => (int)empresa('decimales', 2), 'sd' => (string)empresa('sep_decimal', '.'), 'sm' => (string)empresa('sep_miles', ',')];
?>
<link href="<?= asset('css/ia.css') ?>" rel="stylesheet">
<script>window.IA = <?= json_encode(['csrf' => csrf_token(), 'base' => BASE_URL, 'moneda' => $__m], JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="<?= asset('js/ia-common.js') ?>"></script>
<script src="<?= asset('js/chat.js') ?>"></script>

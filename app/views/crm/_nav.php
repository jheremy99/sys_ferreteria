<link href="<?= asset('css/crm.css') ?>" rel="stylesheet">
<?php $__t = ['index' => ['Panel', 'bi-speedometer2'], 'pipeline' => ['Pipeline', 'bi-kanban'], 'clientes' => ['Clientes 360°', 'bi-person-lines-fill'], 'agenda' => ['Agenda', 'bi-calendar-check'], 'campanas' => ['Campañas', 'bi-megaphone']]; ?>
<nav class="crm-tabs"><?php foreach ($__t as $k => [$l, $i]): ?><a href="<?= url('crm/' . $k) ?>" class="<?= ($tab ?? '') === $k ? 'on' : '' ?>"><i class="bi <?= $i ?>"></i><?= $l ?></a><?php endforeach; ?></nav>

<?php
class ModuloController extends Controller
{
    public function proximamente(): void
    {
        $r = trim($_GET['r'] ?? '', '/'); $titulo = 'Módulo';
        foreach (require BASE_PATH . '/app/menu.php' as $g) foreach ($g['items'] as $it) {
            if (($it[2] ?? null) === $r) $titulo = $it[0];
            foreach ($it[4] ?? [] as $s) if ($s[1] === $r) $titulo = $s[0];
        }
        $this->view('modulos/proximamente', ['titulo' => $titulo, 'pageTitle' => $titulo]);
    }
}

<?php
class Controller
{
    protected function view(string $view, array $data = [], string $layout = 'main'): void
    {
        extract($data);
        ob_start();
        require BASE_PATH . '/app/views/' . $view . '.php';
        $content = ob_get_clean();
        if ($layout === '') { echo $content; return; }
        require BASE_PATH . '/app/views/layouts/' . $layout . '.php';
    }
    protected function json($data, int $code = 200): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_NUMERIC_CHECK);
        exit;
    }
    protected function post(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); die('Método no permitido'); }
        csrf_check();
    }
    protected function adminOnly(): void
    {
        if (!is_admin()) { flash('danger', 'No tienes permisos para acceder a este módulo.'); redirect('dashboard/index'); }
    }
}

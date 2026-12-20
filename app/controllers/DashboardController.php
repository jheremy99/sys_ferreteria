<?php
require_once BASE_PATH . '/app/models/DashboardModel.php';
class DashboardController extends Controller
{
    public function index(): void
    {
        $k = DashboardModel::kpis();
        $this->view('dashboard/index', [
            'pageTitle' => 'Dashboard', 'k' => $k,
            'charts' => DashboardModel::charts(),
            'ventas' => DashboardModel::ultimasVentas(),
            'criticos' => DashboardModel::stockCritico(),
        ]);
    }
}

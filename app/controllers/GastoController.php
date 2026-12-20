<?php
class GastoController extends Controller
{
    public function index(): void { redirect('caja/movimientos', ['tipo' => 'Egreso']); }
}

<?php
class StockController extends Controller
{
    public function bajo(): void { redirect('producto/index', ['f' => 'bajo']); }
}

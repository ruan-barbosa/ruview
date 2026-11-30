<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Controller.php';

final class HomeController extends Controller
{
    public function index(): void
    {
        $this->render('home/index', [
            'pageTitle' => 'RuView — descubra sua próxima história',
            'activePage' => 'inicio',
        ]);
    }

    public function about(): void
    {
        $this->render('home/about', [
            'pageTitle' => 'Sobre o RuView',
            'activePage' => 'sobre',
        ]);
    }
}

<?php

declare(strict_types=1);

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/Evento.php';
require_once __DIR__ . '/../models/Promocion.php';

class PublicInfoController extends Controller
{
    public function eventos(): void
    {
        $pageTitle = 'Eventos | RB-BAR';
        $events = (new Evento())->proximosActivos();
        $this->view('public/eventos', compact('pageTitle', 'pageScript', 'events'));
    }

    public function promociones(): void
    {
        $pageTitle = 'Promociones | RB-BAR';
        $promotions = (new Promocion())->vigentes();
        $this->view('public/promociones', compact('pageTitle', 'pageScript', 'promotions'));
    }
}

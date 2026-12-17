<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class DesignSystemController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('DesignSystem/Index');
    }

    public function fondasi(): Response
    {
        return Inertia::render('DesignSystem/Fondasi');
    }

    public function komponen(): Response
    {
        return Inertia::render('DesignSystem/Komponen');
    }

    public function pola(): Response
    {
        return Inertia::render('DesignSystem/Pola');
    }
}

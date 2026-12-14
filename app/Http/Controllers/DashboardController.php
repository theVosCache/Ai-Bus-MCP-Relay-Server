<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * The dashboard page; its buses and numbers are the DashboardOverview Livewire component, which polls.
 */
final class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\ArchiveYear;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Dashboard/Index', [
            'archiveSummary' => [
                'totalYears' => ArchiveYear::query()->count(),
                'activeYears' => ArchiveYear::query()->where('is_active', true)->count(),
                'recentYears' => ArchiveYear::query()
                    ->orderByDesc('year')
                    ->orderByDesc('id')
                    ->limit(5)
                    ->get(['id', 'year', 'title', 'is_active']),
            ],
        ]);
    }
}

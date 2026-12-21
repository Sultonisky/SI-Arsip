<?php

namespace App\Http\Controllers;

use App\Models\ArchiveYear;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $canViewInactiveArchives = $user->can('manage_archive_years')
            || $user->can('manage-arsip')
            || $user->can('manage_archive_status');
        $recentYearsQuery = ArchiveYear::query()
            ->orderByDesc('year')
            ->orderByDesc('id');

        if (! $canViewInactiveArchives) {
            $recentYearsQuery->where('is_active', true);
        }

        return Inertia::render('Dashboard/Index', [
            'archiveSummary' => [
                'totalYears' => ArchiveYear::query()
                    ->when(! $canViewInactiveArchives, fn ($query) => $query->where('is_active', true))
                    ->count(),
                'activeYears' => ArchiveYear::query()->where('is_active', true)->count(),
                'recentYears' => $recentYearsQuery
                    ->limit(5)
                    ->get(['id', 'year', 'title', 'is_active']),
            ],
        ]);
    }
}

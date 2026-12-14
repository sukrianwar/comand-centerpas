<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IncidentController extends Controller
{
    /**
     * Halaman daftar laporan insiden dengan filter, search, dan pagination.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Incident::class);

        $query = Incident::with(['user', 'area', 'statusHistory.user', 'photos'])
            ->orderByDesc('reported_at');

        // ── Pencarian (judul, nama pelapor) ─────────────────────────────────
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
            });
        }

        // ── Filter kategori ─────────────────────────────────────────────────
        if ($request->filled('category') && array_key_exists($request->category, Incident::CATEGORIES)) {
            $query->where('category', $request->category);
        }

        // ── Filter prioritas ────────────────────────────────────────────────
        if ($request->filled('priority') && array_key_exists($request->priority, Incident::PRIORITIES)) {
            $query->where('priority', $request->priority);
        }

        // ── Filter tanggal lapor ────────────────────────────────────────────
        if ($request->filled('date')) {
            $query->whereDate('reported_at', $request->date);
        }

        $incidents = $query->paginate(10)->withQueryString();

        return view('incidents.index', compact('incidents'));
    }
}

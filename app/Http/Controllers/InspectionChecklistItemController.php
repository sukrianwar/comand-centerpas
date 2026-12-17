<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInspectionChecklistItemRequest;
use App\Http\Requests\UpdateInspectionChecklistItemRequest;
use App\Models\InspectionChecklistItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InspectionChecklistItemController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', InspectionChecklistItem::class);

        $query = InspectionChecklistItem::query()
            ->withCount('answers')
            ->ordered();

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where('name', 'like', "%{$search}%");
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $items = $query->paginate(15)->withQueryString();

        return view('checklist-items.index', compact('items'));
    }

    public function create(): View
    {
        $this->authorize('create', InspectionChecklistItem::class);

        return view('checklist-items.create');
    }

    public function store(StoreInspectionChecklistItemRequest $request): RedirectResponse
    {
        $this->authorize('create', InspectionChecklistItem::class);

        $data = $request->validated();
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active', true);

        $item = InspectionChecklistItem::create($data);

        return redirect()
            ->route('checklist-items.index')
            ->with('success', "Item checklist \"{$item->name}\" berhasil ditambahkan.");
    }

    public function edit(InspectionChecklistItem $checklistItem): View
    {
        $this->authorize('update', $checklistItem);

        return view('checklist-items.edit', compact('checklistItem'));
    }

    public function update(UpdateInspectionChecklistItemRequest $request, InspectionChecklistItem $checklistItem): RedirectResponse
    {
        $this->authorize('update', $checklistItem);

        $data = $request->validated();
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');

        $checklistItem->update($data);

        return redirect()
            ->route('checklist-items.index')
            ->with('success', "Item checklist \"{$checklistItem->name}\" berhasil diperbarui.");
    }

    public function destroy(InspectionChecklistItem $checklistItem): RedirectResponse
    {
        $this->authorize('delete', $checklistItem);

        $name = $checklistItem->name;
        $checklistItem->delete();

        return redirect()
            ->route('checklist-items.index')
            ->with('success', "Item checklist \"{$name}\" berhasil dihapus. Data pengecekan lama tetap tersimpan.");
    }

    public function toggleStatus(InspectionChecklistItem $checklistItem): RedirectResponse
    {
        $this->authorize('update', $checklistItem);

        $checklistItem->update(['is_active' => ! $checklistItem->is_active]);

        return redirect()
            ->route('checklist-items.index')
            ->with('success', "Item checklist \"{$checklistItem->name}\" ".($checklistItem->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }
}

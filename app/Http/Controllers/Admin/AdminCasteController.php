<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CasteRequest;
use App\Models\Caste;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminCasteController extends Controller
{
    public function index(): View
    {
        return view('admin.castes.index', [
            'castes' => Caste::query()->orderBy('sort_order')->orderBy('name')->paginate(25),
        ]);
    }

    public function store(CasteRequest $request): RedirectResponse
    {
        $data = $request->validated();
        Caste::query()->create([
            'name' => trim((string) $data['name']),
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        return back()->with('status', 'Caste / Community added successfully.');
    }

    public function update(CasteRequest $request, Caste $caste): RedirectResponse
    {
        $data = $request->validated();
        $caste->update([
            'name' => trim((string) $data['name']),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        return back()->with('status', 'Caste / Community updated successfully.');
    }

    public function destroy(Caste $caste): RedirectResponse
    {
        if ($caste->profiles()->exists()) {
            return back()->withErrors(['caste' => 'This Caste / Community is assigned to existing profiles and cannot be deleted. Deactivate it instead.']);
        }

        $caste->delete();

        return back()->with('status', 'Caste / Community deleted successfully.');
    }
}

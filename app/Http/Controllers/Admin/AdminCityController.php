<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CityRequest;
use App\Models\City;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminCityController extends Controller
{
    public function index(): View
    {
        return view('admin.cities.index', [
            'cities' => City::query()->orderBy('sort_order')->orderBy('name')->paginate(25),
        ]);
    }

    public function store(CityRequest $request): RedirectResponse
    {
        $data = $request->validated();
        City::query()->create([
            'name' => trim((string) $data['name']),
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        return back()->with('status', 'City added successfully.');
    }

    public function update(CityRequest $request, City $city): RedirectResponse
    {
        $data = $request->validated();
        $city->update([
            'name' => trim((string) $data['name']),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        return back()->with('status', 'City updated successfully.');
    }

    public function destroy(City $city): RedirectResponse
    {
        if ($city->profiles()->exists()) {
            return back()->withErrors(['city' => 'This city is assigned to existing profiles and cannot be deleted. Deactivate it instead.']);
        }

        $city->delete();

        return back()->with('status', 'City deleted successfully.');
    }
}

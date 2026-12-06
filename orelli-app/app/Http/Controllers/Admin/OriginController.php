<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Origin;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OriginController extends Controller
{
    public function index(): Response
    {
        OrelliDataSeeder::ensureSeeded();

        return Inertia::render('admin/Origins', [
            'origins' => Origin::query()->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Origin::query()->create($this->validateOrigin($request));

        return back()->with('success', 'Coffee origin added successfully!');
    }

    public function update(Request $request, Origin $origin): RedirectResponse
    {
        $origin->update($this->validateOrigin($request));

        return back()->with('success', 'Coffee origin updated!');
    }

    public function destroy(Origin $origin): RedirectResponse
    {
        $origin->delete();

        return back()->with('success', 'Origin deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateOrigin(Request $request): array
    {
        return $request->validate([
            'country' => ['required', 'string', 'max:100'],
            'flag' => ['required', 'string', 'max:20'],
            'region' => ['required', 'string', 'max:150'],
            'elevation' => ['required', 'string', 'max:80'],
            'soil' => ['required', 'string', 'max:200'],
            'character' => ['required', 'string', 'max:1000'],
            'blends_used' => ['required', 'string', 'max:200'],
            'badge' => ['required', 'string', 'max:80'],
            'pin_x' => ['required', 'integer', 'min:0', 'max:1000'],
            'pin_y' => ['required', 'integer', 'min:0', 'max:500'],
            'pin_label' => ['nullable', 'string', 'max:80'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}

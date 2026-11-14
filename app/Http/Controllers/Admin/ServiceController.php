<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Services offered in the booking wizard. No hard delete: deactivate
 * instead, so past appointments keep their service references.
 */
final class ServiceController extends Controller
{
    public function index(): View
    {
        return view('admin.services.index', [
            'services' => Service::query()->ordered()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Service::create($this->validated($request));

        return redirect()->route('admin.services.index')->with('status', 'Leistung angelegt.');
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $service->update($this->validated($request));

        return redirect()->route('admin.services.index')->with('status', "„{$service->name}“ gespeichert.");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        // Accept German decimal comma ("49,90").
        if (is_string($request->input('price_from'))) {
            $price = str_replace(',', '.', trim($request->input('price_from')));
            $request->merge(['price_from' => $price === '' ? null : $price]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:600'],
            'price_from' => ['nullable', 'numeric', 'min:0', 'max:99999.99'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'active' => ['boolean'],
        ], [
            'name.required' => 'Bitte einen Namen angeben.',
            'name.max' => 'Der Name darf höchstens 120 Zeichen lang sein.',
            'duration_minutes.required' => 'Bitte eine Dauer angeben.',
            'duration_minutes.*' => 'Die Dauer muss zwischen 5 und 600 Minuten liegen.',
            'price_from.*' => 'Bitte einen gültigen Preis angeben (z. B. 49,90) oder leer lassen.',
            'sort_order.*' => 'Die Reihenfolge muss eine Zahl zwischen 0 und 65535 sein.',
            'description.max' => 'Die Beschreibung darf höchstens 500 Zeichen lang sein.',
        ]);

        $data['active'] = $request->boolean('active');
        $data['sort_order'] ??= 0;

        return $data;
    }
}

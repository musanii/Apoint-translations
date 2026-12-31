<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SeoPage;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/services/index', [
            'services' => Service::query()->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $service = Service::query()->create($this->validated($request));
        $this->ensureSeoPage($service);

        return back()->with('success', 'Service created.');
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $service->update($this->validated($request, $service));
        $this->ensureSeoPage($service);

        return back()->with('success', 'Service updated.');
    }

    private function ensureSeoPage(Service $service): void
    {
        $seoPage = SeoPage::query()->firstOrCreate(
            ['page_key' => 'service:' . $service->slug],
            [
                'label' => 'Service: ' . $service->name,
                'title' => Str::limit($service->name . ' | Apoint Translations', 70, ''),
                'description' => Str::limit((string) $service->description, 170, ''),
                'is_indexable' => false,
            ],
        );

        if ($seoPage->label !== 'Service: ' . $service->name) {
            $seoPage->update(['label' => 'Service: ' . $service->name]);
        }
    }

    private function validated(Request $request, ?Service $service = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:180', 'alpha_dash', Rule::unique('services', 'slug')->ignore($service?->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'details' => ['nullable', 'string', 'max:12000'],
            'highlights' => ['nullable', 'string', 'max:3000'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        $lines = preg_split('/\r\n|\r|\n/', $validated['highlights'] ?? '') ?: [];
        $validated['highlights'] = array_values(array_filter(
            array_map('trim', $lines),
            static fn (string $item): bool => $item !== '',
        ));

        return $validated;
    }
}

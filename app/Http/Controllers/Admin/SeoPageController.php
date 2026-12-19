<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SeoPage;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SeoPageController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/seo/index', [
            'pages' => SeoPage::query()->orderBy('id')->get(),
        ]);
    }

    public function update(Request $request, SeoPage $seoPage): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:70'],
            'description' => ['nullable', 'string', 'max:170'],
            'canonical_url' => [
                'nullable',
                'url:http,https',
                'max:2048',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (
                        filled($value)
                        && parse_url($value, PHP_URL_HOST) !== parse_url(config('app.url'), PHP_URL_HOST)
                    ) {
                        $fail('The canonical URL must use the configured website domain.');
                    }
                },
            ],
            'og_image' => ['nullable', 'url:http,https', 'max:2048'],
            'is_indexable' => ['required', 'boolean'],
        ]);

        $seoPage->update($validated);

        return back()->with('success', 'SEO settings saved.');
    }
}

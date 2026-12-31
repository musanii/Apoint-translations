<?php

use App\Models\SeoPage;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('renders an active service detail page with its full content', function () {
    $service = Service::query()->create([
        'name' => 'Document Translation',
        'slug' => 'document-translation',
        'description' => 'Translation of personal, academic and business documents.',
        'details' => 'A useful first paragraph.\n\nA second paragraph with more context.',
        'highlights' => ['Personal documents', 'Academic records'],
        'is_active' => true,
        'sort_order' => 1,
    ]);

    SeoPage::query()->create([
        'page_key' => 'service:document-translation',
        'label' => 'Service: Document Translation',
        'is_indexable' => false,
    ]);

    $this->get(route('services.show', ['service' => $service->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('services/show')
            ->where('service.slug', 'document-translation')
            ->where('service.details', 'A useful first paragraph.\n\nA second paragraph with more context.')
            ->where('service.highlights.0', 'Personal documents')
            ->where('seo.is_indexable', false)
        );
});

it('does not expose inactive services publicly', function () {
    $service = Service::query()->create([
        'name' => 'Inactive Service',
        'slug' => 'inactive-service',
        'description' => 'Not currently offered.',
        'is_active' => false,
        'sort_order' => 1,
    ]);

    $this->get(route('services.show', ['service' => $service->slug]))->assertNotFound();
});

it('includes indexable service pages in the XML sitemap only', function () {
    $active = Service::query()->create([
        'name' => 'Document Translation',
        'slug' => 'document-translation',
        'description' => 'Translation of documents.',
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $draft = Service::query()->create([
        'name' => 'Report Writing',
        'slug' => 'report-writing',
        'description' => 'Report writing support.',
        'is_active' => true,
        'sort_order' => 2,
    ]);

    SeoPage::query()->create([
        'page_key' => 'service:' . $active->slug,
        'label' => 'Document Translation',
        'is_indexable' => true,
    ]);

    SeoPage::query()->create([
        'page_key' => 'service:' . $draft->slug,
        'label' => 'Report Writing',
        'is_indexable' => false,
    ]);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee(route('services.show', ['service' => $active->slug]), false)
        ->assertDontSee(route('services.show', ['service' => $draft->slug]), false);
});

it('seeds detailed, service-specific copy for the public catalogue', function () {
    $this->seed(\Database\Seeders\ServiceSeeder::class);

    $services = Service::query()->where('is_active', true)->get();

    expect($services)->toHaveCount(6);

    foreach ($services as $service) {
        expect(filled($service->details))->toBeTrue();
        expect($service->highlights)->not->toBeEmpty();
    }
});

it('creates a noindex SEO record when an administrator adds a service', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->post(route('admin.services.store'), [
        'name' => 'Interpretation Services',
        'slug' => 'interpretation-services',
        'description' => 'Language support for spoken communication.',
        'details' => 'Details for the interpretation service.',
        'highlights' => "Briefing requirements\nLanguage pair and setting",
        'is_active' => true,
        'sort_order' => 7,
    ])->assertRedirect();

    $seoPage = SeoPage::query()
        ->where('page_key', 'service:interpretation-services')
        ->first();

    expect($seoPage)->not->toBeNull()
        ->and($seoPage?->is_indexable)->toBeFalse();
});

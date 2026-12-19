<?php

use App\Models\SeoPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows administrators to update public page SEO settings', function () {\n    config(['app.url' => 'https://apoint.co.ke']);
    $admin = User::factory()->create(['is_admin' => true]);
    $page = SeoPage::query()->create([
        'page_key' => 'home',
        'label' => 'Homepage',
        'title' => 'Old title',
        'description' => 'Old description',
    ]);

    $this->actingAs($admin)->put(route('admin.seo.update', $page), [
        'title' => 'Professional Translation Services in Kenya',
        'description' => 'Accurate translation services from Kenya to the world.',
        'canonical_url' => 'https://apoint.co.ke/',
        'og_image' => 'https://apoint.co.ke/images/social-card.jpg',
        'is_indexable' => true,
    ])->assertRedirect();

    expect($page->fresh()->title)->toBe('Professional Translation Services in Kenya')
        ->and($page->fresh()->is_indexable)->toBeTrue();
});

it('prevents non administrators from managing SEO settings', function () {
    $user = User::factory()->create(['is_admin' => false]);
    $page = SeoPage::query()->create(['page_key' => 'home', 'label' => 'Homepage']);

    $this->actingAs($user)->get(route('admin.seo.index'))->assertForbidden();
});

it('validates SEO title and description lengths', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $page = SeoPage::query()->create(['page_key' => 'home', 'label' => 'Homepage']);

    $this->actingAs($admin)->put(route('admin.seo.update', $page), [
        'title' => str_repeat('a', 71),
        'description' => str_repeat('b', 171),
        'is_indexable' => true,
    ])->assertSessionHasErrors(['title', 'description']);
});

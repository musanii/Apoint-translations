<?php

use App\\Models\\SeoPage;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;

uses(RefreshDatabase::class);

it('publishes an XML sitemap containing the indexable homepage', function () {
    SeoPage::query()->create([
        'page_key' => 'home',
        'label' => 'Homepage',
        'is_indexable' => true,
    ]);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('content-type', 'application/xml; charset=UTF-8')
        ->assertSee(route('home'), false);
});

it('does not include a homepage marked noindex in the sitemap', function () {
    SeoPage::query()->create([
        'page_key' => 'home',
        'label' => 'Homepage',
        'is_indexable' => false,
    ]);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertDontSee('<loc>', false);
});

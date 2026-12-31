<?php

use App\Models\Language;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('provides active languages and published testimonials to the homepage', function () {
    Language::query()->create([
        'name' => 'English',
        'code' => 'en',
        'native_name' => 'English',
        'region' => 'Global',
        'is_active' => true,
        'sort_order' => 1,
    ]);

    Testimonial::query()->create([
        'customer_name' => 'A Verified Customer',
        'company' => 'Example Company',
        'service' => 'Document Translation',
        'quote' => 'The project brief was handled with care.',
        'rating' => 5,
        'is_published' => true,
        'is_featured' => true,
        'sort_order' => 1,
    ]);

    Testimonial::query()->create([
        'customer_name' => 'Unpublished Customer',
        'quote' => 'This should remain private.',
        'is_published' => false,
        'is_featured' => false,
        'sort_order' => 2,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('welcome')
            ->has('languages', 1)
            ->where('languages.0.name', 'English')
            ->has('testimonials', 1)
            ->where('testimonials.0.customer_name', 'A Verified Customer')
        );
});

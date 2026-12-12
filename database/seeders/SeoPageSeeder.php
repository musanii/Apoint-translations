<?php

namespace Database\\Seeders;

use App\\Models\\SeoPage;
use Illuminate\\Database\\Seeder;

class SeoPageSeeder extends Seeder
{
    public function run(): void
    {
        SeoPage::query()->firstOrCreate(
            ['page_key' => 'home'],
            [
                'label' => 'Homepage',
                'title' => 'Professional Translation Services in Kenya',
                'description' => 'Apoint Translations provides professional document, certified, business and legal translation, localization and language services from Kenya to clients worldwide. Request a quote.',
                'is_indexable' => true,
            ],
        );
    }
}

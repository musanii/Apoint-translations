<?php

namespace Database\Seeders;

use App\Models\SeoPage;
use App\Models\Service;
use Illuminate\Database\Seeder;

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

        Service::query()->where('is_active', true)->each(function (Service $service): void {
            SeoPage::query()->firstOrCreate(
                ['page_key' => 'service:' . $service->slug],
                [
                    'label' => 'Service: ' . $service->name,
                    'title' => $service->name . ' | Apoint Translations',
                    'description' => $service->description,
                    'is_indexable' => false,
                ],
            );
        });
    }
}

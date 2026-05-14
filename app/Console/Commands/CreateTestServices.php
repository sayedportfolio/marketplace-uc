<?php

namespace App\Console\Commands;

use App\Models\EService;
use App\Models\Category;
use App\Models\EProvider;
use Illuminate\Console\Command;

class CreateTestServices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'services:create-test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create test services for vendor onboarding';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        // Get or create a test provider
        $provider = EProvider::first();
        
        if (!$provider) {
            $this->error('No provider found. Please create a provider first.');
            return 1;
        }

        // Get or create categories
        $categories = [
            'Web Development' => 'Programming',
            'Mobile Development' => 'Programming',
            'UI/UX Design' => 'Design',
            'Graphic Design' => 'Design',
            'Content Writing' => 'Writing',
            'SEO Optimization' => 'Marketing',
        ];

        $testServices = [
            [
                'name' => 'Web Development',
                'price' => 50,
                'price_unit' => 'hourly',
                'description' => 'Professional web development services',
                'category' => 'Programming',
            ],
            [
                'name' => 'Mobile App Development',
                'price' => 60,
                'price_unit' => 'hourly',
                'description' => 'iOS and Android app development',
                'category' => 'Programming',
            ],
            [
                'name' => 'UI/UX Design',
                'price' => 45,
                'price_unit' => 'hourly',
                'description' => 'User interface and experience design',
                'category' => 'Design',
            ],
            [
                'name' => 'Graphic Design',
                'price' => 40,
                'price_unit' => 'hourly',
                'description' => 'Logo and graphic design services',
                'category' => 'Design',
            ],
            [
                'name' => 'Content Writing',
                'price' => 30,
                'price_unit' => 'hourly',
                'description' => 'Professional content writing',
                'category' => 'Writing',
            ],
            [
                'name' => 'SEO Optimization',
                'price' => 55,
                'price_unit' => 'hourly',
                'description' => 'Search engine optimization services',
                'category' => 'Marketing',
            ],
        ];

        $created = 0;
        foreach ($testServices as $serviceData) {
            // Check if service already exists
            $exists = EService::where('name', $serviceData['name'])->exists();
            
            if (!$exists) {
                EService::create([
                    'name' => $serviceData['name'],
                    'price' => $serviceData['price'],
                    'price_unit' => $serviceData['price_unit'],
                    'description' => $serviceData['description'],
                    'available' => true,
                    'enable_booking' => true,
                    'featured' => false,
                    'e_provider_id' => $provider->id,
                ]);
                $created++;
                $this->info("Created service: {$serviceData['name']}");
            }
        }

        $this->info("Total services created: $created");
        return 0;
    }
}

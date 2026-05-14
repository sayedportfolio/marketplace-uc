<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProviderVerificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all providers
        $providers = DB::table('e_providers')->get();

        foreach ($providers as $provider) {
            // Create a verification record for each provider
            DB::table('provider_verifications')->insert([
                'provider_id' => $provider->id,
                'persona_account_id' => 'acc_' . Str::random(16),
                'persona_inquiry_id' => 'inq_' . Str::random(20),
                'verification_url' => 'https://verify.withpersona.com/inquiries/' . Str::random(32),
                'status' => 'approved',
                'persona_payload' => json_encode([
                    'status' => 'approved',
                    'inquiry_id' => 'inq_' . Str::random(20),
                    'account_id' => 'acc_' . Str::random(16),
                    'verification_date' => now()->toIso8601String(),
                    'risk_level' => 'low',
                    'fields' => [
                        'name' => $provider->name,
                        'email' => 'test@example.com',
                        'phone' => $provider->phone_number,
                        'document_type' => 'passport',
                        'document_number' => 'PASS' . Str::random(8),
                        'country' => 'NZ',
                        'verification_method' => 'document_upload'
                    ]
                ]),
                'submitted_at' => now()->subDays(rand(1, 7)),
                'verified_at' => now()->subDays(rand(0, 3)),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->command->info('Provider verification data seeded successfully!');
    }
}

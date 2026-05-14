<?php

namespace Database\Factories;

use App\Models\ProviderDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Class ProviderDocumentFactory
 * @package Database\Factories
 */
class ProviderDocumentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = ProviderDocument::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $documentTypes = ['government_id_front', 'government_id_back', 'business_registration'];
        $mimeTypes = ['application/pdf', 'image/jpeg', 'image/png'];
        
        return [
            'provider_id' => 1, // Will be overridden in tests
            'document_type' => $this->faker->randomElement($documentTypes),
            'file_path' => 'documents/' . $this->faker->uuid() . '.pdf',
            'status' => 'pending',
            'original_filename' => $this->faker->word() . '.pdf',
            'file_size' => $this->faker->numberBetween(100000, 5000000), // 100KB to 5MB
            'mime_type' => $this->faker->randomElement($mimeTypes),
        ];
    }
}

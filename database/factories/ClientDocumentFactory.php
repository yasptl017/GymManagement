<?php

namespace Database\Factories;

use App\Models\ClientDocument;
use App\Models\Enquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ClientDocument> */
class ClientDocumentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'enquiry_id' => Enquiry::factory(),
            'branch_id' => fn (array $attributes): int => Enquiry::query()->findOrFail($attributes['enquiry_id'])->branch_id,
            'title' => fake()->words(2, true),
            'path' => 'client-documents/'.fake()->uuid().'.pdf',
            'original_name' => 'document.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
        ];
    }
}

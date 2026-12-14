<?php

namespace Database\Factories;

use App\Models\Enquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

class EnquiryFactory extends Factory
{
    protected $model = Enquiry::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '+420 777 123 456',
            'email' => fake()->safeEmail(),
            'event_date' => '2027-06-12',
            'event_type' => 'Svatba',
            'event_place' => 'Olomouc',
            'message' => 'Ozvučení pro 100 hostů.',
        ];
    }
}

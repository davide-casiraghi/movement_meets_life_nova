<?php

namespace Database\Factories;

use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

class PatientFactory extends Factory
{
    protected $model = Patient::class;

    public function definition(): array
    {
        return [
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'birth_date' => $this->faker->dateTimeBetween('-80 years', '-19 years'), // adult also in the tests that travel back by some weeks
            'email' => $this->faker->safeEmail(),
            'sex' => $this->faker->randomElement(['M', 'F']),
            'mobile' => '+39 3'.$this->faker->numerify('## #######'),
            'phone' => '+39 0'.$this->faker->numerify('## #######'), // valid for the tel() field (faker can add extensions like "x123")
            'fiscal_code' => 'RSSMRA80A01H501U',
            'address' => 'Via Roma 10',
            'city' => 'Roma',
            'province' => 'RM',
            'postal_code' => '00100',
            'current_complaint' => 'Lombalgia da tre settimane',
            'medical_history' => 'Appendicectomia nel 2010',
        ];
    }
}

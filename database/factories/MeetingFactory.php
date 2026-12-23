<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Meeting;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Meeting> */
class MeetingFactory extends Factory
{
    protected $model = Meeting::class;

    public function definition(): array
    {
        return [
            'zoom_meeting_id' => $this->faker->unique()->numerify('##########'),
            'host_email' => $this->faker->safeEmail(),
            'topic' => $this->faker->sentence(3),
            'curso' => $this->faker->randomElement(['Engenharia', 'Direito', 'Administração']),
            'professor' => $this->faker->name(),
            'recurring' => true,
            'join_url' => 'https://zoom.us/j/' . $this->faker->numerify('##########'),
            'start_url' => 'https://zoom.us/s/' . $this->faker->numerify('##########'),
            'scheduled_at' => now(),
        ];
    }
}

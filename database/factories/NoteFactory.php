<?php

namespace Database\Factories;

use App\Enums\NoteStatus;
use App\Models\Note;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Note>
 */
class NoteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'content' => fake()->paragraph(),
            'status' => fake()->randomElement(NoteStatus::cases()),
            'tags' => fake()->randomElements(['backend', 'frontend', 'urgente', 'idea', 'bug'], 2),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => NoteStatus::Pending]);
    }

    public function completed(): static
    {
        return $this->state(fn () => ['status' => NoteStatus::Completed]);
    }
}

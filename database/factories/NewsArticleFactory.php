<?php

namespace Database\Factories;

use App\Enums\NewsStatus;
use App\Models\NewsArticle;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NewsArticle>
 */
class NewsArticleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->eo(),
            'status' => NewsStatus::Approved,
            'title' => fake()->sentence(6),
            'summary' => fake()->paragraph(),
            'body' => fake()->paragraphs(3, true),
            'activity_date' => today()->addDays(10),
            'open_volunteer_date' => today()->addDays(5),
            'published_at' => now(),
            'cover_url' => '/images/dashboard-crew/java-jazz.webp',
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => NewsStatus::Draft, 'published_at' => null]);
    }

    public function pendingReview(): static
    {
        return $this->draft()->state(fn (array $attributes): array => ['status' => NewsStatus::PendingReview, 'submitted_at' => now()]);
    }

    public function rejected(): static
    {
        return $this->draft()->state(fn (array $attributes): array => ['status' => NewsStatus::Rejected, 'rejection_reason' => 'Lengkapi informasi pendaftaran volunteer.']);
    }
}

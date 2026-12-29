<?php

namespace Tests\Feature;

use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NewsPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_article_shows_the_four_latest_other_visible_articles(): void
    {
        $article = $this->createNews('Dit bericht', 0);
        $this->createNews('Niet gepubliceerd', 1, ['is_published' => false]);
        $this->createNews('Nog niet zichtbaar', 2, ['visible_from' => now()->addDay()]);

        foreach (range(3, 7) as $daysAgo) {
            $this->createNews("Bericht {$daysAgo}", $daysAgo);
        }

        $this->get(route('news.show', $article->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('News/Show')
                ->where('moreNews', fn ($items) => collect($items)->pluck('title')->all() === [
                    'Bericht 3', 'Bericht 4', 'Bericht 5', 'Bericht 6',
                ]));
    }

    private function createNews(string $title, int $daysAgo, array $attributes = []): News
    {
        return News::create([
            'title' => $title,
            'content' => '<p>Inhoud</p>',
            'description' => 'Omschrijving',
            'is_published' => true,
            'created_at' => now()->subDays($daysAgo),
            'updated_at' => now()->subDays($daysAgo),
            ...$attributes,
        ]);
    }
}

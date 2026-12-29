<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\PageType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SubPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_receives_its_visible_subpages_in_menu_order(): void
    {
        $type = PageType::create(['name' => 'default']);
        $create = fn (string $slug, array $attributes = []) => Page::create([
            'page_type_id' => $type->id,
            'title' => ucfirst($slug),
            'slug' => $slug,
            'is_active' => true,
            ...$attributes,
        ]);

        $parent = $create('gemeentegids');
        $create('diaconie', ['parent_id' => $parent->id, 'sort_order' => 2]);
        $create('kerkenraad', ['parent_id' => $parent->id, 'sort_order' => 1]);
        $create('concept', ['parent_id' => $parent->id, 'is_active' => false]);
        $create('verborgen', ['parent_id' => $parent->id, 'exclude_from_navigation' => true]);

        $this->get('/gemeentegids')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Page')
                ->has('pages', 1)
                ->has('pages.0.children', 2)
                ->where('pages.0.children.0.slug', 'kerkenraad')
                ->where('pages.0.children.1.slug', 'diaconie'));
    }
}

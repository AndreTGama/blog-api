<?php

namespace Tests\Feature\Post;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PostShowBySlugTest extends TestCase
{
    use RefreshDatabase;

    public function test_post_can_be_retrieved_by_slug(): void
    {
        $post = Post::factory()->create([
            'slug' => 'post-de-teste',
            'views' => 10,
        ]);

        $this->getJson(route('posts.show', 'post-de-teste'))
            ->assertOk()
            ->assertJsonPath('data.id', $post->id)
            ->assertJsonPath('data.slug', 'post-de-teste')
            ->assertJsonPath('data.views', 11);

        $this->getJson(route('posts.show', 'post-de-teste'))
            ->assertOk()
            ->assertJsonPath('data.views', 11);

        $this->assertSame(11, $post->fresh()->views);
    }

    public function test_post_can_also_be_retrieved_by_id_for_existing_dashboard_links(): void
    {
        $post = Post::factory()->create();

        $this->getJson(route('posts.show', $post->id))
            ->assertOk()
            ->assertJsonPath('data.id', $post->id);
    }

    public function test_post_view_is_counted_again_after_24_hours_from_the_same_ip(): void
    {
        $post = Post::factory()->create(['views' => 0]);

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1'])
            ->getJson(route('posts.show', $post->slug))
            ->assertJsonPath('data.views', 1);

        $this->travel(25)->hours();

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1'])
            ->getJson(route('posts.show', $post->slug))
            ->assertJsonPath('data.views', 2);
    }

    public function test_post_views_are_counted_separately_for_different_ips(): void
    {
        $post = Post::factory()->create(['views' => 0]);

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1'])
            ->getJson(route('posts.show', $post->slug))
            ->assertJsonPath('data.views', 1);

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.2'])
            ->getJson(route('posts.show', $post->slug))
            ->assertJsonPath('data.views', 2);
    }

    public function test_post_response_lists_published_translations(): void
    {
        $translationGroupId = (string) Str::uuid();
        $post = Post::factory()->create([
            'locale' => 'pt',
            'slug' => 'artigo-em-portugues',
            'translation_group_id' => $translationGroupId,
            'status' => 'published',
        ]);
        Post::factory()->create([
            'locale' => 'en',
            'slug' => 'article-in-english',
            'translation_group_id' => $translationGroupId,
            'status' => 'published',
        ]);
        Post::factory()->create([
            'locale' => 'en',
            'slug' => 'unpublished-translation',
            'translation_group_id' => (string) Str::uuid(),
            'status' => 'draft',
        ]);

        $this->getJson(route('posts.show', $post->slug))
            ->assertOk()
            ->assertJsonPath('data.locale', 'pt')
            ->assertJsonPath('data.translation_group_id', $translationGroupId)
            ->assertJsonPath('data.translations.0.locale', 'en')
            ->assertJsonPath('data.translations.0.slug', 'article-in-english')
            ->assertJsonCount(1, 'data.translations');
    }

    public function test_post_index_can_be_filtered_by_locale(): void
    {
        Post::factory()->create(['locale' => 'pt']);
        $englishPost = Post::factory()->create(['locale' => 'en']);

        $this->getJson(route('posts.index', ['filters' => ['locale' => 'en']]))
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $englishPost->id)
            ->assertJsonPath('data.items.0.locale', 'en')
            ->assertJsonCount(1, 'data.items');
    }

    public function test_post_index_search_matches_title_content_and_category_name(): void
    {
        $titlePost = Post::factory()->create([
            'title' => 'TitleSearchNeedle',
            'status' => 'published',
        ]);
        $contentPost = Post::factory()->create([
            'content' => 'ContentSearchNeedle',
            'status' => 'published',
        ]);
        $categoryPost = Post::factory()->create([
            'title' => 'Unrelated article',
            'status' => 'published',
        ]);
        $category = Category::factory()->create([
            'name' => 'CategorySearchNeedle',
        ]);
        $categoryPost->categories()->attach($category);

        foreach ([
            'TitleSearchNeedle' => $titlePost,
            'ContentSearchNeedle' => $contentPost,
            'CategorySearchNeedle' => $categoryPost,
        ] as $search => $expectedPost) {
            $this->getJson(route('posts.index', [
                'filters' => [
                    'search' => $search,
                    'status' => 'published',
                ],
            ]))
                ->assertOk()
                ->assertJsonCount(1, 'data.items')
                ->assertJsonPath('data.items.0.id', $expectedPost->id);
        }
    }

    public function test_post_index_filters_categories_and_paginates_published_results(): void
    {
        $firstCategory = Category::factory()->create();
        $secondCategory = Category::factory()->create();
        $otherCategory = Category::factory()->create();

        $firstPost = Post::factory()->create(['status' => 'published']);
        $firstPost->categories()->attach($firstCategory);
        $secondPost = Post::factory()->create(['status' => 'published']);
        $secondPost->categories()->attach($secondCategory);
        $otherPost = Post::factory()->create(['status' => 'published']);
        $otherPost->categories()->attach($otherCategory);
        $draftPost = Post::factory()->create(['status' => 'draft']);
        $draftPost->categories()->attach($firstCategory);

        $this->getJson(route('posts.index', [
            'limit' => 1,
            'page' => 2,
            'filters' => [
                'category_ids' => "{$firstCategory->id},{$secondCategory->id}",
                'status' => 'published',
            ],
        ]))
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.pagination.current_page', 2)
            ->assertJsonPath('data.pagination.last_page', 2)
            ->assertJsonPath('data.pagination.total', 2);
    }
}

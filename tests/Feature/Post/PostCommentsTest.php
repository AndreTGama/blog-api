<?php

namespace Tests\Feature\Post;

use App\Models\Comment;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostCommentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_can_comment_on_posts_that_allow_comments(): void
    {
        $post = Post::factory()->create(['allow_comments' => true]);

        $this->postJson(route('posts.comments.store', $post->slug), [
            'email' => 'reader@example.test',
            'content' => 'Thanks for sharing this.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.content', 'Thanks for sharing this.');

        $this->assertDatabaseHas('comments', [
            'post_id' => $post->id,
            'email' => 'reader@example.test',
            'content' => 'Thanks for sharing this.',
        ]);

        $this->getJson(route('posts.comments.index', $post->slug))
            ->assertOk()
            ->assertJsonPath('data.items.0.content', 'Thanks for sharing this.');
    }

    public function test_comments_cannot_be_created_or_listed_when_disabled_by_default(): void
    {
        $post = Post::factory()->create(['allow_comments' => false]);

        $this->postJson(route('posts.comments.store', $post->slug), [
            'email' => 'reader@example.test',
            'content' => 'This should not be saved.',
        ])->assertForbidden();

        $this->getJson(route('posts.comments.index', $post->slug))
            ->assertForbidden();

        $this->assertSame(0, Comment::query()->count());
    }

    public function test_comments_require_an_email_and_reject_links_and_images(): void
    {
        $post = Post::factory()->create(['allow_comments' => true]);
        $url = route('posts.comments.store', $post->slug);

        $this->postJson($url, ['content' => 'A comment without an email.'])
            ->assertUnprocessable();

        foreach ([
            'https://example.com',
            '[read more](https://example.com)',
            '![image](https://example.com/image.png)',
            '<img src="https://example.com/image.png">',
        ] as $content) {
            $this->postJson($url, [
                'email' => 'reader@example.test',
                'content' => $content,
            ])->assertUnprocessable();
        }

        $this->assertSame(0, Comment::query()->count());
    }
}

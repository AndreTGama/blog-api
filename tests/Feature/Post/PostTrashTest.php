<?php

namespace Tests\Feature\Post;

use App\Models\Category;
use App\Models\Post;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostTrashTest extends TestCase
{
    use RefreshDatabase;

    public function test_trash_index_contains_only_soft_deleted_posts_and_requires_an_editor_or_admin(): void
    {
        $adminRole = Role::factory()->create(['name' => 'admin']);
        $editorRole = Role::factory()->create(['name' => 'editor']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $editor = User::factory()->create(['role_id' => $editorRole->id]);
        $trashedPost = Post::factory()->create();
        $trashedPost->delete();
        Post::factory()->create();

        $this->getJson(route('posts.trash'))
            ->assertUnauthorized();

        $this->actingAs($editor)
            ->getJson(route('posts.trash'))
            ->assertOk()
            ->assertJsonCount(1, 'data.items');

        $response = $this->actingAs($admin)
            ->getJson(route('posts.trash'))
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $trashedPost->id);

        $this->assertNotNull(data_get($response->json(), 'data.items.0.deleted_at'));
    }

    public function test_destroy_permanently_removes_only_a_trashed_post(): void
    {
        $adminRole = Role::factory()->create(['name' => 'admin']);
        $editorRole = Role::factory()->create(['name' => 'editor']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $editor = User::factory()->create(['role_id' => $editorRole->id]);
        $activePost = Post::factory()->create();
        $trashedPost = Post::factory()->create();
        $category = Category::factory()->create();
        $trashedPost->categories()->attach($category);
        $trashedPost->delete();

        $this->actingAs($admin)
            ->deleteJson(route('posts.destroy', $activePost->id))
            ->assertStatus(409);

        $this->actingAs($editor)
            ->deleteJson(route('posts.destroy', $trashedPost->id))
            ->assertForbidden();

        $this->actingAs($admin)
            ->deleteJson(route('posts.destroy', $trashedPost->id))
            ->assertOk()
            ->assertJsonPath('message', 'Post permanently destroyed.');

        $this->assertDatabaseMissing('posts', ['id' => $trashedPost->id]);
        $this->assertDatabaseHas('posts', ['id' => $activePost->id, 'deleted_at' => null]);
    }
}

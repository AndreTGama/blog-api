<?php

namespace App\Http\Controllers\Post;

use App\DataTransferObjects\Post\Request\StorePostDTO;
use App\DataTransferObjects\Post\Request\UpdatePostDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Post\IndexPostRequest;
use App\Http\Requests\Post\StorePostRequest;
use App\Http\Requests\Post\UpdatePostRequest;
use App\Http\Resources\Common\PaginatedResource;
use App\Http\Resources\Post\PostResource;
use App\Models\Post;
use App\Responses\ApiResponse;
use App\Services\Post\PostService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PostController extends Controller
{

    /**
     * PostController constructor.
     *
     * @param PostService $postService The service responsible for handling post-related business logic.
     */
    public function __construct(private PostService $postService) {}


    /**
     * Retrieve a paginated list of posts.
     *
     * @param IndexPostRequest $request The request object containing filters and pagination parameters.
     * @return \Illuminate\Http\JsonResponse A JSON response containing the paginated list of posts.
     */
    public function index(IndexPostRequest $request)
    {
        $data = $this->postService->index(dto: $request->toDTO());
        return ApiResponse::success(
            message: 'Posts retrieved successfully.',
            data: new PaginatedResource($data, PostResource::class),
            status: 200
        );
    }

    /**
     * Retrieve a paginated list of soft-deleted posts.
     */
    public function trashed(IndexPostRequest $request)
    {
        $this->authorize('viewTrashed', Post::class);
        $data = $this->postService->index(dto: $request->toDTO(), onlyTrashed: true);

        return ApiResponse::success(
            message: 'Trashed posts retrieved successfully.',
            data: new PaginatedResource($data, PostResource::class),
            status: 200
        );
    }

    /**
     * Store a newly created post in the database.
     *
     * @param StorePostRequest $request The request object containing the details of the post to be created.
     * @return \Illuminate\Http\JsonResponse A JSON response indicating the success of the operation and containing the created post data.
     */
    public function store(StorePostRequest $request)
    {
        $this->authorize('create', Post::class);
        $data = $this->postService->store(dto: StorePostDTO::fromArray($request->validated()));
        return ApiResponse::success(
            message: 'Post created successfully.',
            data: new PostResource($data),
            status: 201
        );
    }

    /**
     * Display the specified post.
     *
     * @param Post $post The post model instance to be displayed.
     * @return \Illuminate\Http\JsonResponse A JSON response containing the details of the specified post.
     */
    public function show(Post $post, Request $request)
    {
        $this->recordPostView($post, $request);

        $data = $this->postService->show(post: $post);
        return ApiResponse::success(
            message: 'Post retrieved successfully.',
            data: new PostResource($data),
            status: 200
        );
    }

    private function recordPostView(Post $post, Request $request): void
    {
        $ip = $request->ip();

        if ($ip === null) {
            return;
        }

        $now = now();
        $cutoff = $now->copy()->subHours(24);
        $visitorHash = hash_hmac('sha256', $ip, (string) config('app.key'));

        DB::transaction(function () use ($post, $visitorHash, $now, $cutoff): void {
            $updated = DB::table('post_viewers')
                ->where('post_id', $post->id)
                ->where('visitor_hash', $visitorHash)
                ->where('last_viewed_at', '<=', $cutoff)
                ->update(['last_viewed_at' => $now]);

            if ($updated > 0) {
                $post->increment('views');
                return;
            }

            $inserted = DB::table('post_viewers')->insertOrIgnore([
                'post_id' => $post->id,
                'visitor_hash' => $visitorHash,
                'last_viewed_at' => $now,
            ]);

            if ($inserted > 0) {
                $post->increment('views');
            }
        });
    }

    /**
     * Update the specified post in the database.
     *
     * @param UpdatePostRequest $request The request object containing the updated details of the post.
     * @param Post $postResource The post model instance to be updated.
     * @return \Illuminate\Http\JsonResponse A JSON response indicating the success of the operation and containing the updated post data.
     */
    public function update(UpdatePostRequest $request, Post $postResource)
    {
        $this->authorize('update', $postResource);
        $data = $this->postService->update(post: $postResource, dto: UpdatePostDTO::fromArray($request->validated()));
        return ApiResponse::success(
            message: 'Post updated successfully.',
            data: new PostResource($data),
            status: 200
        );
    }

    /**
     * Remove the specified post from the database.
     *
     * @param Post $postResource The post model instance to be deleted.
     * @return \Illuminate\Http\JsonResponse A JSON response indicating the success of the operation.
     */
    public function delete(Post $postResource)
    {
        $this->authorize('delete', $postResource);
        $this->postService->delete(post: $postResource);
        return ApiResponse::success(
            message: 'Post deleted successfully.',
            data: null,
            status: 200
        );
    }

    /**
     * Restore a soft-deleted post.
     *
     * @param Post $postResource The post model instance to be restored.
     * @return \Illuminate\Http\JsonResponse A JSON response indicating the success of the operation.
     */
    public function restore(Post $postResource)
    {
        $this->authorize('restore', $postResource);
        $this->postService->restore(post: $postResource);
        return ApiResponse::success(
            message: 'Post restored successfully.',
            data: null,
            status: 200
        );
    }

    /**
     * Permanently destroy a soft-deleted post.
     *
     * @param Post $postResource The soft-deleted post instance to be destroyed.
     * @return \Illuminate\Http\JsonResponse A JSON response indicating the success of the operation.
     */
    public function destroy(Post $postResource)
    {
        abort_unless($postResource->trashed(), 409, 'Only trashed posts can be permanently destroyed.');
        $this->authorize('forceDelete', $postResource);
        $this->postService->destroy(post: $postResource);

        return ApiResponse::success(
            message: 'Post permanently destroyed.',
            data: null,
            status: 200
        );
    }
}

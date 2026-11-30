<?php

namespace App\Http\Controllers\Post;

use App\Http\Controllers\Controller;
use App\Http\Requests\Post\StorePostCommentRequest;
use App\Http\Resources\Common\PaginatedResource;
use App\Http\Resources\Post\CommentResource;
use App\Models\Post;
use App\Responses\ApiResponse;

class CommentController extends Controller
{
    public function index(Post $post)
    {
        if (!$post->allow_comments) {
            return ApiResponse::error(
                message: 'Comments are disabled for this post.',
                exception: null,
                status: 403,
            );
        }

        $comments = $post->comments()->latest()->paginate(20);

        return ApiResponse::success(
            message: 'Comments retrieved successfully.',
            data: new PaginatedResource($comments, CommentResource::class),
        );
    }

    public function store(StorePostCommentRequest $request, Post $post)
    {
        if (!$post->allow_comments) {
            return ApiResponse::error(
                message: 'Comments are disabled for this post.',
                exception: null,
                status: 403,
            );
        }

        $comment = $post->comments()->create($request->validated());

        return ApiResponse::success(
            message: 'Comment created successfully.',
            data: new CommentResource($comment),
            status: 201,
        );
    }
}

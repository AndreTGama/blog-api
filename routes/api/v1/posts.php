<?php

use App\Http\Controllers\Post\PostController;
use App\Http\Controllers\Post\CommentController;
use Illuminate\Support\Facades\Route;

Route::bind('postResource', function ($value) {
    return App\Models\Post::withTrashed()
        ->where('id', $value)
        ->firstOrFail();
});

Route::bind('post', function ($value) {
    return App\Models\Post::withTrashed()
        ->where('slug', $value)
        ->first()
        ?? App\Models\Post::withTrashed()
            ->whereKey($value)
            ->firstOrFail();
});

Route::middleware('auth:sanctum')->prefix('posts')->group(function () {
    Route::get('/', [PostController::class, 'index'])->name('posts.index')->withoutMiddleware('auth:sanctum');
    Route::post('/', [PostController::class, 'store'])->name('posts.store');
    Route::get('/trash', [PostController::class, 'trashed'])->name('posts.trash');
    Route::get('/{post}', [PostController::class, 'show'])
        ->name('posts.show')
        ->withoutMiddleware('auth:sanctum')
        ->middleware('web');
    Route::get('/{post}/comments', [CommentController::class, 'index'])
        ->name('posts.comments.index')
        ->withoutMiddleware('auth:sanctum');
    Route::post('/{post}/comments', [CommentController::class, 'store'])
        ->name('posts.comments.store')
        ->withoutMiddleware('auth:sanctum');
    Route::put('/{postResource}', [PostController::class, 'update'])->name('posts.update');
    Route::delete('/{postResource}', [PostController::class, 'delete'])->name('posts.delete');
    Route::put('/{postResource}/restore', [PostController::class, 'restore'])->name('posts.restore');
    Route::delete('/{postResource}/destroy', [PostController::class, 'destroy'])->name('posts.destroy');
});

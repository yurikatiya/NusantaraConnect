<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AggregationController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\SocialController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok']));

Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

Route::get('/posts', [PostController::class, 'index']);
Route::get('/posts/{id}', [PostController::class, 'show']);
Route::get('/posts/{id}/comments', [PostController::class, 'comments']);
Route::get('/posts/hashtag/{tag}', [PostController::class, 'hashtag']);
Route::post('/posts/{id}/share', [PostController::class, 'share']);
Route::get('/users/{username}', [SocialController::class, 'profile']);
Route::get('/search/realtime', [SocialController::class, 'realtimeSearch']);
Route::get('/search', [SocialController::class, 'search']);

Route::get('/aggregations/trending', [AggregationController::class, 'trending']);
Route::get('/aggregations/feed', [AggregationController::class, 'feed']);
Route::get('/aggregations/top-creators', [AggregationController::class, 'topCreators']);
Route::get('/aggregations/search', [AggregationController::class, 'search']);

Route::middleware('auth.token')->group(function (): void {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/profile', [AuthController::class, 'updateProfile']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::get('/feed', [SocialController::class, 'feed']);
    Route::post('/users/{username}/follow', [SocialController::class, 'follow']);
    Route::delete('/users/{username}/follow', [SocialController::class, 'unfollow']);

    Route::post('/posts', [PostController::class, 'store']);
    Route::delete('/posts/{id}', [PostController::class, 'destroy']);
    Route::post('/posts/{id}/like', [PostController::class, 'like']);
    Route::post('/posts/{id}/repost', [PostController::class, 'repost']);
    Route::delete('/posts/{id}/like', [PostController::class, 'unlike']);
    Route::post('/posts/{id}/comments', [PostController::class, 'addComment']);
    Route::post('/comments/{id}/like', [PostController::class, 'likeComment']);

    Route::get('/notifications', [SocialController::class, 'notifications']);
    Route::patch('/notifications/{id}/read', [SocialController::class, 'markNotificationRead']);
});

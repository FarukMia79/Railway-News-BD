<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\SubCategoryController;
use App\Http\Controllers\Api\DivisionController;
use App\Http\Controllers\Api\NewsController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\PhotoController;
use App\Http\Controllers\Api\VideoController;
use App\Http\Controllers\Api\AdvertisementController;
use App\Http\Controllers\Api\PollController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\SiteController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\ProfileController;


// ===================================================
// public routes (no login needed)
// ===================================================

// admin login (max 10 attempts per minute per IP)
Route::post('/admin/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// website: site settings + theme colors + menu + breaking news
Route::get('/public/site', [SiteController::class, 'site']);
Route::get('/public/home', [SiteController::class, 'home']);
Route::get('/public/sidebar', [SiteController::class, 'sidebar']);
Route::get('/public/news-list', [SiteController::class, 'listing']);
Route::get('/public/news/{slug}', [SiteController::class, 'show']);
Route::post('/public/news/{id}/view', [SiteController::class, 'trackView'])->middleware('throttle:60,1');
Route::post('/public/visit', function (\Illuminate\Http\Request $request) {
    \App\Models\SiteVisit::record($request);
    return response()->noContent();
})->middleware('throttle:60,1');
Route::post('/public/contact', [SiteController::class, 'contact'])->middleware('throttle:5,1');
Route::post('/public/comments', [SiteController::class, 'comment'])->middleware('throttle:10,1');


// ===================================================
// secured api routes (no one can access without token)
// ===================================================
Route::middleware('auth:sanctum')->group(function () {

    // -----------------------------------------------
    // shared routes (for admin, editor, reporter)
    // -----------------------------------------------
    Route::middleware('role:admin,editor,reporter')->group(function () {
        // logged in user info
        Route::get('/user', function (Request $request) {
            return $request->user();
        });

        // dashboard statistics + notification bell
        Route::get('dashboard', [DashboardController::class, 'index']);
        Route::get('dashboard/notifications', [DashboardController::class, 'notifications']);

        // my profile
        Route::get('profile', [ProfileController::class, 'show']);
        Route::post('profile', [ProfileController::class, 'update']);

        // view list (for reporters to see dropdown data when writing news)
        Route::get('category', [CategoryController::class, 'index']);
        Route::get('category/{category}', [CategoryController::class, 'show']);

        Route::get('sub-category', [SubCategoryController::class, 'index']);
        Route::get('sub-category/{subCategory}', [SubCategoryController::class, 'show']);
        Route::get('sub-categories/by-category/{categoryId}', [SubCategoryController::class, 'getByCategory']);

        Route::get('division', [DivisionController::class, 'index']);
        Route::get('division/{division}', [DivisionController::class, 'show']);

        Route::get('tags', [TagController::class, 'index']);

        // news list and news create (reporters can write news)
        Route::get('news', [NewsController::class, 'index']);
        Route::get('news/{news}', [NewsController::class, 'show']);
        Route::post('news/store', [NewsController::class, 'store']);

        // logout for all
        Route::post('/admin/logout', [AuthController::class, 'logout']);
    });


    // -----------------------------------------------
    // content moderation routes (for admin and editor)
    // -----------------------------------------------
    Route::middleware('role:admin,editor')->group(function () {
        // news update and delete (reporters cannot delete or edit news)
        Route::put('news/update/{news}', [NewsController::class, 'update']);
        Route::delete('news/delete/{news}', [NewsController::class, 'destroy']);

        // tag entry and edit
        Route::post('tags/store', [TagController::class, 'store']);
        Route::put('tags/update/{tag}', [TagController::class, 'update']);
        Route::delete('tags/delete/{tag}', [TagController::class, 'destroy']);

        // photo gallery management
        Route::get('gallery/photo', [PhotoController::class, 'index']);
        Route::post('gallery/photo', [PhotoController::class, 'store']);
        Route::post('gallery/photo/{photo}', [PhotoController::class, 'update']);
        Route::delete('gallery/photo/{photo}', [PhotoController::class, 'destroy']);

        // video gallery management
        Route::post('video/store', [VideoController::class, 'store']);
        Route::get('gallery/video', [VideoController::class, 'index']);
        Route::get('gallery/video/{video}', [VideoController::class, 'show']);
        Route::put('gallery/video/update/{video}', [VideoController::class, 'update']);
        Route::delete('gallery/video/delete/{video}', [VideoController::class, 'destroy']);

        // online poll (Polls)
        Route::get('polls', [PollController::class, 'index']);
        Route::get('polls/{poll}', [PollController::class, 'show']);
        Route::post('polls/store', [PollController::class, 'store']);
        Route::post('polls/update/{poll}', [PollController::class, 'update']);
        Route::delete('polls/{poll}', [PollController::class, 'destroy']);

        // comment moderation
        Route::get('comments', [CommentController::class, 'index']);
        Route::get('comments/{comment}', [CommentController::class, 'show']);
        Route::post('comments/bulk', [CommentController::class, 'bulk']);
        Route::put('comments/{comment}/status', [CommentController::class, 'updateStatus']);
        Route::delete('comments/{comment}', [CommentController::class, 'destroy']);

        // contact messages (inbox)
        Route::get('messages', [MessageController::class, 'index']);
        Route::get('messages/{message}', [MessageController::class, 'show']);
        Route::put('messages/{message}/read', [MessageController::class, 'markRead']);
        Route::post('messages/{message}/reply', [MessageController::class, 'reply']);
        Route::delete('messages/{message}', [MessageController::class, 'destroy']);
    });


    // -----------------------------------------------
    // system control routes (only for admin)
    // -----------------------------------------------
    Route::middleware('role:admin')->group(function () {
        // user control (complete CRUD)
        Route::get('users', [UserController::class, 'index']);
        Route::get('users/{user}', [UserController::class, 'show']);
        Route::post('users', [UserController::class, 'store']);
        Route::put('users/{user}', [UserController::class, 'update']);
        Route::delete('users/{user}', [UserController::class, 'destroy']);

        // category create, edit and delete
        Route::post('category', [CategoryController::class, 'store']);
        Route::put('category/update/{category}', [CategoryController::class, 'update']);
        Route::delete('category/{category}', [CategoryController::class, 'destroy']);

        // sub-category create, edit and delete
        Route::post('sub-category', [SubCategoryController::class, 'store']);
        Route::put('sub-category/update/{subCategory}', [SubCategoryController::class, 'update']);
        Route::delete('sub-category/{subCategory}', [SubCategoryController::class, 'destroy']);

        // division create, edit and delete
        Route::post('division', [DivisionController::class, 'store']);
        Route::put('division/update/{division}', [DivisionController::class, 'update']);
        Route::delete('division/{division}', [DivisionController::class, 'destroy']);

        // advertisement or marketing (complete)
        Route::apiResource('advertisements', AdvertisementController::class)->except(['create', 'edit']);

        // site settings, SEO and frontend theme colors
        Route::get('settings', [SettingController::class, 'index']);
        Route::post('settings', [SettingController::class, 'update']);
        Route::post('settings/theme/reset', [SettingController::class, 'resetTheme']);
    });
});

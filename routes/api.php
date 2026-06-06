<?php

use App\Domains\Settings\ManageUsers\Api\Controllers\UserController;
use App\Domains\Vault\ManageVault\Api\Controllers\VaultController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the bootstrap/app.php file and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->name('api.')->group(function () {
    // users
    Route::get('user', [UserController::class, 'user']);
    Route::apiResource('users', UserController::class)->only(['index', 'show']);

    // vaults
    Route::apiResource('vaults', VaultController::class);

    // tags
    Route::get('tags', [\App\Domains\Contact\ManageContact\Api\Controllers\TagController::class, 'index']);
    Route::post('tags', [\App\Domains\Contact\ManageContact\Api\Controllers\TagController::class, 'store']);
    Route::put('tags/{id}', [\App\Domains\Contact\ManageContact\Api\Controllers\TagController::class, 'update']);
    Route::delete('tags/{id}', [\App\Domains\Contact\ManageContact\Api\Controllers\TagController::class, 'destroy']);

    // contacts (tags)
    Route::get('contacts', [\App\Domains\Contact\ManageContact\Api\Controllers\ContactController::class, 'index']);
    Route::post('contacts/{contactId}/tags', [\App\Domains\Contact\ManageContact\Api\Controllers\ContactController::class, 'attachTags']);
    Route::delete('contacts/{contactId}/tags/{tagId}', [\App\Domains\Contact\ManageContact\Api\Controllers\ContactController::class, 'detachTag']);
});



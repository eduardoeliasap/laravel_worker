<?php

use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| POST /api/notifications  → despacha job para fila Redis
*/

Route::post('/notifications', [NotificationController::class, 'dispatch']);

<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'service' => 'Electronic Service Provider API',
        'version' => '1.0.0',
        'status' => 'running',
        'endpoints' => [
            'POST /api/users' => 'Create a new user',
            'GET /api/user' => 'Get authenticated user',
            'GET /api/users/{id}' => 'Get user by ID',
            'PUT /api/users/{id}' => 'Update user',
            'DELETE /api/users/{id}' => 'Delete user',
        ],
    ]);
});

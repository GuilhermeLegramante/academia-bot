<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\WhatsAppWebhookController;


Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/webhook/whatsapp', [WhatsAppWebhookController::class, 'handle']);

Route::post('/demo-chat', [\App\Http\Controllers\DemoChatController::class, 'send']);



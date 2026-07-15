<?php

use Illuminate\Support\Facades\Route;
use WCFLabs\AiLedger\Http\Controllers\ConversationController;
use WCFLabs\AiLedger\Http\Controllers\DashboardController;
use WCFLabs\AiLedger\Http\Controllers\InvocationController;
use WCFLabs\AiLedger\Http\Controllers\MetricsController;
use WCFLabs\AiLedger\Http\Controllers\ToolCallController;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/invocations', [InvocationController::class, 'index'])->name('invocations.index');
Route::get('/invocations/{invocationId}', [InvocationController::class, 'show'])->name('invocations.show');
Route::get('/conversations', [ConversationController::class, 'index'])->name('conversations.index');
Route::get('/conversations/{conversationId}', [ConversationController::class, 'show'])->name('conversations.show');
Route::get('/tool-calls', [ToolCallController::class, 'index'])->name('tool-calls.index');
Route::get('/tool-calls/{toolInvocationId}', [ToolCallController::class, 'show'])->name('tool-calls.show');
Route::get('/metrics', [MetricsController::class, 'index'])->name('metrics');

Route::prefix('api')->name('api.')->group(function () {
    Route::get('/summary', [DashboardController::class, 'summary'])->name('summary');
    Route::get('/chart/{metric}', [DashboardController::class, 'chart'])->name('chart');
    Route::get('/invocations', [InvocationController::class, 'apiIndex'])->name('invocations');
    Route::get('/invocations/{invocationId}', [InvocationController::class, 'apiShow'])->name('invocations.show');
    Route::get('/conversations', [ConversationController::class, 'apiIndex'])->name('conversations');
    Route::get('/conversations/{conversationId}', [ConversationController::class, 'apiShow'])->name('conversations.show');
    Route::get('/tool-calls', [ToolCallController::class, 'apiIndex'])->name('tool-calls');
    Route::get('/tool-calls/{toolInvocationId}', [ToolCallController::class, 'apiShow'])->name('tool-calls.show');
});

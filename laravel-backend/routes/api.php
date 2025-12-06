<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\TicketTypeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ScannerController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ============ PUBLIC ROUTES ============

// Authentication
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Events (Public)
Route::get('/events', [EventController::class, 'index']);
Route::get('/events/{slug}', [EventController::class, 'show'])->name('events.show');
Route::get('/events/{id}/available-dates', [EventController::class, 'availableDates']);
Route::get('/events/{slug}/seo', [EventController::class, 'seoMeta']);

// Ticket Types (Public)
Route::get('/events/{eventId}/ticket-types', [TicketTypeController::class, 'index']);
Route::get('/ticket-types/{id}', [TicketTypeController::class, 'show']);

// QR Code (Public with ticket code)
Route::get('/tickets/{code}/qr', [OrderController::class, 'generateQrCode'])->name('tickets.qr');


// ============ AUTHENTICATED USER ROUTES ============

Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Orders
    Route::post('/checkout', [OrderController::class, 'checkout']);
    Route::get('/my-orders', [OrderController::class, 'myOrders']);
    Route::get('/my-tickets', [OrderController::class, 'myTickets']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);
    Route::post('/orders/{id}/payment-proof', [OrderController::class, 'uploadPaymentProof']);
    Route::get('/tickets/{code}', [OrderController::class, 'getTicketByCode']);
});


// ============ ADMIN ROUTES ============

Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    
    // Events Management
    Route::get('/events', [EventController::class, 'adminIndex']);
    Route::post('/events', [EventController::class, 'store']);
    Route::put('/events/{id}', [EventController::class, 'update']);
    Route::delete('/events/{id}', [EventController::class, 'destroy']);

    // Ticket Types Management
    Route::get('/ticket-types', [TicketTypeController::class, 'adminIndex']);
    Route::post('/ticket-types', [TicketTypeController::class, 'store']);
    Route::post('/ticket-types/bulk', [TicketTypeController::class, 'bulkStore']);
    Route::put('/ticket-types/{id}', [TicketTypeController::class, 'update']);
    Route::delete('/ticket-types/{id}', [TicketTypeController::class, 'destroy']);

    // Orders Management
    Route::get('/orders', [OrderController::class, 'adminIndex']);
    Route::put('/orders/{id}/status', [OrderController::class, 'updateStatus']);

    // Scanner
    Route::post('/scan', [ScannerController::class, 'scan']);
    Route::get('/validate/{code}', [ScannerController::class, 'validate']);
    Route::get('/scan-history', [ScannerController::class, 'history']);
    Route::get('/scan-statistics', [ScannerController::class, 'statistics']);
});

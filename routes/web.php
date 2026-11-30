<?php

use App\Http\Controllers\LeadController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/leads');

Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
Route::get('/leads/{lead}/edit', [LeadController::class, 'edit'])->name('leads.edit');
Route::patch('/leads/{lead}/message', [LeadController::class, 'updateMessage'])->name('leads.message');
Route::patch('/leads/{lead}/status', [LeadController::class, 'updateStatus'])->name('leads.status');
Route::post('/leads/{lead}/send', [LeadController::class, 'send'])->name('leads.send');

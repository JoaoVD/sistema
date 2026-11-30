<?php

use App\Http\Controllers\LeadController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/hoje');
Route::get('/hoje', \App\Http\Controllers\TodayController::class)->name('today');

Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
Route::get('/leads/{lead}/edit', [LeadController::class, 'edit'])->name('leads.edit');
Route::patch('/leads/{lead}/message', [LeadController::class, 'updateMessage'])->name('leads.message');
Route::patch('/leads/{lead}/status', [LeadController::class, 'updateStatus'])->name('leads.status');
Route::post('/leads/{lead}/send', [LeadController::class, 'send'])->name('leads.send');

Route::get('/cities', [\App\Http\Controllers\CityController::class, 'index'])->name('cities.index');
Route::post('/cities', [\App\Http\Controllers\CityController::class, 'store'])->name('cities.store');
Route::patch('/cities/{city}/toggle', [\App\Http\Controllers\CityController::class, 'toggle'])->name('cities.toggle');

Route::post('/leads/{lead}/followup/generate', [\App\Http\Controllers\FollowUpController::class, 'generate'])->name('followup.generate');
Route::patch('/leads/{lead}/followup', [\App\Http\Controllers\FollowUpController::class, 'update'])->name('followup.update');
Route::post('/leads/{lead}/followup/send', [\App\Http\Controllers\FollowUpController::class, 'send'])->name('followup.send');

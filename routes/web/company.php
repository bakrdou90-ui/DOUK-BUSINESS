<?php

use App\Http\Controllers\Company\ActivityLogController;
use App\Http\Controllers\Company\MemberController;
use Illuminate\Support\Facades\Route;

Route::resource('members', MemberController::class)->except('show');
Route::get('/audit', [ActivityLogController::class, 'index'])->name('audit.index');

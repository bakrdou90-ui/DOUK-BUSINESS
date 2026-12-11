<?php

use App\Http\Controllers\HR\EmployeeController;
use App\Http\Controllers\HR\LeaveRequestController;
use App\Http\Controllers\HR\PayrollContributionController;
use App\Http\Controllers\HR\PayslipController;
use Illuminate\Support\Facades\Route;

Route::prefix('hr')->name('hr.')->group(function () {
    Route::get('/employees/export', [EmployeeController::class, 'export'])->name('employees.export');
    Route::resource('employees', EmployeeController::class);

    Route::controller(LeaveRequestController::class)->prefix('leaves')->name('leaves.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::post('/{leave}/approve', 'approve')->name('approve');
        Route::post('/{leave}/reject', 'reject')->name('reject');
        Route::post('/{leave}/cancel', 'cancel')->name('cancel');
    });

    Route::controller(PayslipController::class)->prefix('payroll')->name('payslips.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/export', 'export')->name('export');
        Route::post('/generate', 'generate')->name('generate');
        Route::post('/validate-all', 'validateAll')->name('validate-all');
        Route::get('/{payslip}', 'show')->name('show');
        Route::get('/{payslip}/print', 'print')->name('print');
        Route::get('/{payslip}/edit', 'edit')->name('edit');
        Route::put('/{payslip}', 'update')->name('update');
        Route::post('/{payslip}/validate', 'validatePayslip')->name('validate');
        Route::get('/{payslip}/pay', 'payForm')->name('pay');
        Route::post('/{payslip}/pay', 'pay')->name('pay.store');
        Route::post('/{payslip}/cancel', 'cancel')->name('cancel');
    });

    Route::get('/settings', [PayrollContributionController::class, 'index'])->name('contributions.index');
    Route::put('/settings', [PayrollContributionController::class, 'update'])->name('contributions.update');
});

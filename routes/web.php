<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\InvoiceDownloadController;
use App\Http\Controllers\ProjectContractDownloadController;
use App\Http\Controllers\ExpenseDownloadController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return redirect('/admin');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/invoices/{invoice}/download', InvoiceDownloadController::class)->name('invoices.download');
    Route::get('/projects/{project}/contract-download', ProjectContractDownloadController::class)->name('projects.contract.download');
    Route::get('/expenses/{expense}/download', ExpenseDownloadController::class)->name('expenses.download');
});

require __DIR__.'/auth.php';

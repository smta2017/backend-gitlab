<?php

use App\Http\Controllers\FileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});


Route::get('file/{filename}/{token}', [FileController::class, 'getFile'])->where('filename', '^[^/]+$')->name('getFile');
Route::get('inductionFile/{filename}/{token}', [FileController::class, 'getInductionFile'])->where('filename', '^[^/]+$')->name('getInductionFile');
Route::get('downloadEvidenceFile/{filename}', [FileController::class, 'downloadEvidenceFile'])->name('getEvidenceFile');

Route::get('logo/{entity}', [FileController::class, 'getEntityLogo'])->name('getEntityLogo');

<?php

use Illuminate\Support\Facades\Route;
use App\Livewire\HorarioComponent;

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
    return redirect()->route('horarios');
});

Route::get('/horarios', HorarioComponent::class)->name('horarios');
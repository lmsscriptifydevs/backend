<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\GigController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Controller;
use App\Http\Controllers\StripeController;
use App\Models\Gig;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/
// Route::get('/', [StripeController::class, 'login'])->name('login');



Route::get('/', [AdminController::class, 'index'])->name('dashboard');
Route::get('stripe/success/{id}', [StripeController::class, 'stripe_success'])->name('stripe.success');
Route::get('stripe/cancel', [StripeController::class, 'stripe_cancel'])->name('stripe.cancel');

    Route::group(['middleware' => ['auth']], function () {

    });



///Admin  Dashboard
Route::post('/login', [AdminController::class,  'submit_login'])->name('login');

Route::get('/login', [AdminController::class,  'login'])->name('auth.login');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', [AdminController::class,  'index'])->name('index');
    Route::get('/', [AdminController::class,  'index'])->name('index');
//Datatable Table1
Route::get('table1', [AdminController::class, 'table1'])->name('table1');
//Dashboard Analytics
Route::get('analytics', [AdminController::class, 'analytics'])->name('analytics');
//Call Flags
Route::get('call-flags', [AdminController::class, 'callFlags'])->name('admin.callFlags');


///category routes
Route::post('category', [CategoryController::class,  'category'])->name('category');
Route::get('list-category', [CategoryController::class,  'listCategory'])->name('listCategory');
Route::get('view-category/{id}', [CategoryController::class,  'viewCategory'])->name('viewCategory');
Route::post('update-category', [CategoryController::class,  'updateCategory'])->name('updateCategory');
Route::get('edit-category/{id}', [CategoryController::class,  'editCategory'])->name('editCategory');
Route::delete('delete/{id}', [CategoryController::class,  'deleteCategory'])->name('deleteCategory');



///Sub category routes
Route::post('sub-category', [CategoryController::class,  'subCategory'])->name('subCategory');
Route::get('sub-list-category', [CategoryController::class,  'listSubCategory'])->name('listSubCategory');
Route::post('sub-update-category', [CategoryController::class,  'updateSubCategory'])->name('updateSubCategory');
Route::get('edit-subcategory/{id}', [CategoryController::class,  'editSubCategory'])->name('editSubCategory');
Route::delete('delete/subcategory/{id}', [CategoryController::class,  'deleteSubCategory'])->name('deleteSubCategory');

//gigs
Route::get('list-gig', [GigController::class,  'listgig'])->name('listgig');
Route::Post('/update-status/{id}',[GIgController::class, 'updateStatus'])->name('updateStatus');
// Route::get('edit-gig', [GigController::class,  'editGig'])->name('editGig');
// Route::get('update-gig', [GigController::class,  'updateGig'])->name('updateGig');
Route::get('view-gig/{id}', [GigController::class,  'viewGig'])->name('viewGig');
});




Route::get('/force-image-check', function () {
    Artisan::call('gig:check-images');
    return "Check Complete! Database updated according to live links.";
});


<?php

declare(strict_types=1);

use App\Http\Controllers\Field\FieldCustomerController;
use App\Http\Controllers\Field\FieldOrderController;
use App\Support\Auth\Permissions;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Saha sipariş ekranı
|--------------------------------------------------------------------------
|
| Sahadaki satış personeli panel hesabıyla girer: önce cariyi kaydeder ya da
| seçer, sonra o müşteriye özel resimli listeden siparişi toplar.
|
*/

Route::prefix('saha')
    ->name('field.')
    ->middleware(['auth', 'active', 'can:'.Permissions::FIELD_ORDERS])
    ->group(function (): void {
        Route::get('/', [FieldCustomerController::class, 'index'])->name('index');

        Route::get('cari/yeni', [FieldCustomerController::class, 'create'])->name('customers.create');
        Route::post('cari', [FieldCustomerController::class, 'store'])->name('customers.store');
        Route::get('cari/{customer}/duzenle', [FieldCustomerController::class, 'edit'])->name('customers.edit');
        Route::put('cari/{customer}', [FieldCustomerController::class, 'update'])->name('customers.update');

        Route::get('cari/{customer}/siparis', [FieldOrderController::class, 'create'])->name('orders.create');
        Route::post('cari/{customer}/siparis', [FieldOrderController::class, 'store'])->name('orders.store');
        Route::get('siparis/{order}', [FieldOrderController::class, 'show'])->name('orders.show');
    });

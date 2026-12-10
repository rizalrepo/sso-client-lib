<?php

use Illuminate\Support\Facades\Route;
use Rizalrepo\SsoClient\Http\Controllers\SSOController;

Route::prefix(config('sso.route_prefix', 'sso'))
    ->controller(SSOController::class)
    ->group(function () {
        Route::get('/login', 'getLogin')->name('sso.login');
        Route::get('/callback', 'getCallback')->name('sso.callback');
        Route::get('/connect', 'connectUser')->name('sso.connect');

        Route::middleware('auth')->group(function () {
            Route::get('/logout', 'logout')->name('sso.logout');
            Route::get('/portal', 'portal')->name('sso.portal');
            Route::get('/leave-impersonate', 'leaveImpersonate')->name('sso.leave-impersonate');
            Route::get('/profile', 'editProfile')->name('sso.profile');
            Route::get('/edit-password', 'editPassword')->name('sso.edit-password');
        });
    });

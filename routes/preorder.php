<?php

/*
|--------------------------------------------------------------------------
| preorder Routes
|--------------------------------------------------------------------------
|
| Here is where you can register preorder routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/


Route::group(['middleware' => ['isPreorder',]], function () {

    // Admin Routes
    Route::group(['prefix' => 'admin/preorder', 'middleware' => ['auth', 'admin', 'prevent-back-history']], function () {

     
    });

    // Seller Routes
    Route::group(['prefix' => 'seller/preorder', 'middleware' => ['seller', 'verified', 'user'], 'as' => 'seller.'], function () {

    
    });


    // Common Routes
    Route::group(['prefix' => 'preorder', 'middleware' => ['auth']], function () {});
});

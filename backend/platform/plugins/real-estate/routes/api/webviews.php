<?php

use Illuminate\Support\Facades\Route;

/**
 * Session-backed endpoints opened by the app in a browser / WebView.
 *
 * Registered in the `web` middleware group ON PURPOSE: hosted payment gateways store state
 * in the session and redirect through several hops, all of which need one browser context
 * that HAS a session cookie (see Account\CheckoutController). The invoice PDF stream is a
 * short-lived SIGNED route so it needs no bearer token in the browser.
 */
Route::get('checkout/package/{id}', 'Account\CheckoutController@process')->where('id', '[0-9]+');

Route::get('account/invoices/{id}/pdf', 'Account\InvoiceController@stream')
    ->where('id', '[0-9]+')
    ->name('api.account.invoices.pdf')
    ->middleware('signed');


<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('bitcoin-price', function ($user) {
    return true; // Todos los autenticados pueden escuchar
});

Broadcast::channel('public-bitcoin', function () {
    return true;
});
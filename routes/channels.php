<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::routes(['middleware' => ['web', 'auth']]);


Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    \Log::info('Broadcast check', ['auth_user' => $user->id, 'channel_id' => $id]);
    return (int) $user->id === (int) $id;
});

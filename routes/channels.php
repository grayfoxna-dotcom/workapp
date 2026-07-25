<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('work', function ($user) {
    return $user->is_active && $user->hasPermission('tasks.view');
});

Broadcast::channel('user.{id}', function ($user, $id) {
    return $user->is_active
        && $user->hasPermission('notes.view')
        && (int) $user->id === (int) $id;
});

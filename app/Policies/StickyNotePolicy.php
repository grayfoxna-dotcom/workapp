<?php

namespace App\Policies;

use App\Models\StickyNote;
use App\Models\User;

class StickyNotePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('notes.view');
    }

    public function view(User $user, StickyNote $stickyNote): bool
    {
        return $user->hasPermission('notes.view') && $stickyNote->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('notes.create');
    }

    public function update(User $user, StickyNote $stickyNote): bool
    {
        return $user->hasPermission('notes.update') && $stickyNote->user_id === $user->id;
    }

    public function delete(User $user, StickyNote $stickyNote): bool
    {
        return $user->hasPermission('notes.delete') && $stickyNote->user_id === $user->id;
    }
}

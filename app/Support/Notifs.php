<?php

namespace App\Support;

use App\Models\User;

class Notifs
{
    /** Notifikasi in-app dari tabel notifications. */
    public static function for(User $user): array
    {
        $items = $user->notifications()->latest()->limit(8)->get()->map(fn ($n) => [
            'id' => $n->id,
            'title' => $n->data['title'] ?? '',
            'sub' => $n->data['body'] ?? '',
            'tone' => $n->data['tone'] ?? 'amber',
            'read' => $n->read_at !== null,
        ])->all();

        return ['items' => $items, 'unread' => $user->unreadNotifications()->count()];
    }
}

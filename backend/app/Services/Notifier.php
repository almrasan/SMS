<?php

namespace App\Services;

use App\Models\ClassSection;
use App\Models\User;
use App\Notifications\Alert;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;

/** Sends in-app notifications to active accounts. */
class Notifier
{
    public static function user(User $user, string $title, string $url): void
    {
        self::send(User::whereKey($user->id), $title, $url);
    }

    public static function students(ClassSection $section, string $title, string $url): void
    {
        self::send(User::whereHas('student.subjectEnrolments', fn ($query) => $query
            ->where('class_section_id', $section->id)->where('status', 'registered')), $title, $url);
    }

    /** Everyone with the permission, except the person who caused it. */
    public static function staff(string $permission, User $except, string $title, string $url): void
    {
        self::send(User::permission($permission)->whereKeyNot($except->id), $title, $url);
    }

    private static function send(Builder $users, string $title, string $url): void
    {
        $users->where('is_active', true)
            ->chunkById(200, fn ($chunk) => Notification::send($chunk, new Alert($title, $url)));
    }
}

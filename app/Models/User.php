<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'student_id',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function announcements()
    {
        return $this->hasMany(Announcement::class);
    }

    public function organizedEvents()
    {
        return $this->hasMany(Event::class);
    }

    public function rsvpedEvents()
    {
        return $this->belongsToMany(Event::class, "event_rsvps")
            ->withPivot("status", "rsvp_at")
            ->withTimestamps();
    }

    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }

    // This method overrides the default Laravel trait to use your custom table
    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function chatbotMessages()
    {
        return $this->hasMany(ChatbotMessage::class);
    }

    // --- Role Helper Methods Added Here ---
    public function isAdmin(): bool 
    {
        return $this->role === 'admin';
    }

    public function isFaculty(): bool 
    {
        return $this->role === 'faculty';
    }

    public function isStudent(): bool 
    {
        return $this->role === 'student';
    }

    public function isStaff(): bool 
    {
        return in_array($this->role, ['admin', 'faculty']);
    }
}
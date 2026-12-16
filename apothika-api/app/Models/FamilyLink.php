<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FamilyLink extends Model
{
    use HasFactory;

    /**
     * Solo el vínculo es asignable masivamente; los IDs de usuario y la fecha
     * de conformidad legal se asignan explícitamente en el backend.
     */
    protected $fillable = [
        'relationship',
    ];

    protected function casts(): array
    {
        return [
            'consent_confirmed_at' => 'datetime',
        ];
    }

    public function caretaker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'caretaker_id');
    }

    public function dependent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dependent_id');
    }
}
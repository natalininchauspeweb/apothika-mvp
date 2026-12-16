<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Solo atributos seguros para asignación masiva.
     * 'role', 'points_balance', 'qr_code' y los campos de auditoría legal
     * ('profile_updated_by', 'profile_updated_at', 'profile_update_reason')
     * se asignan explícitamente en el backend.
     */
    protected $fillable = [
        'pharmacy_id',
        'name',
        'email',
        'password',
        'dni',
        'phone',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'profile_updated_at' => 'datetime',
            'keychain_issued_at' => 'datetime',
            'has_physical_keychain' => 'boolean',
            'password' => 'hashed',
            'points_balance' => 'integer',
        ];
    }

    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class);
    }

    public function profileUpdatedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'profile_updated_by');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'patient_id');
    }

    public function redeemedCoupons(): HasMany
    {
        return $this->hasMany(RedeemedCoupon::class, 'patient_id');
    }

    public function familyLinks(): HasMany
    {
        return $this->hasMany(FamilyLink::class, 'caretaker_id');
    }

    /**
     * Relación N:M con trivias completadas por el cliente.
     */
    public function completedTrivias(): BelongsToMany
    {
        return $this->belongsToMany(Trivia::class, 'trivia_user')
            ->withPivot('answered_correctly', 'completed_at');
    }

    /**
     * Helpers de rol para mantener controladores y middlewares legibles.
     */
    public function isPharmacy(): bool
    {
        return $this->role === 'pharmacy';
    }

    public function isPatient(): bool
    {
        return $this->role === 'patient';
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }
}

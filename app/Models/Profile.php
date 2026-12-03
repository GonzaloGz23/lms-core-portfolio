<?php

namespace App\Models;

use Database\Factories\ProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property User $user
 */
class Profile extends Model
{
    /** @use HasFactory<ProfileFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'first_name',
        'last_name',
        'avatar',
        'document_number',
        'mobile_number',
        'address',
        'country',
        'city',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo // esta modelo pertenece a un User (relación inversa)
    {
        return $this->belongsTo(User::class);
    }

    // Nombre completo del usuario

    public function fullName(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }
}

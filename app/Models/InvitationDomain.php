<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\InvitationDomainFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $invitation_id
 * @property string $host
 * @property string $verification_token
 * @property Carbon|null $verified_at
 * @property Carbon|null $last_checked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Invitation $invitation
 *
 * @method static \Database\Factories\InvitationDomainFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
class InvitationDomain extends Model
{
    /** @use HasFactory<InvitationDomainFactory> */
    use HasFactory;

    /** Nama record TXT yang harus dibuat pemilik domain. */
    public const TXT_PREFIX = '_undanganku-verify';

    protected $fillable = [
        'invitation_id',
        'host',
        'verification_token',
        'verified_at',
        'last_checked_at',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'last_checked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Invitation, $this> */
    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    /** Nama lengkap record yang dicari saat verifikasi. */
    public function txtName(): string
    {
        return self::TXT_PREFIX.'.'.$this->host;
    }

    public static function freshToken(): string
    {
        return 'undanganku-verify='.Str::random(32);
    }
}

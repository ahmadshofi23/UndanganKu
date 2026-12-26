<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PersonRole;
use Database\Factories\InvitationPersonFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $invitation_id
 * @property PersonRole $role
 * @property int $sort_order
 * @property string $full_name
 * @property string $nickname
 * @property string|null $title_prefix
 * @property string|null $title_suffix
 * @property string|null $child_order
 * @property string|null $father_name
 * @property string|null $mother_name
 * @property string|null $instagram
 * @property int|null $photo_media_id
 * @property string|null $bio
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Invitation|null $invitation
 * @property-read InvitationMedia|null $photo
 *
 * @method static \Database\Factories\InvitationPersonFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationPerson newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationPerson newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationPerson query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationPerson whereBio($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationPerson whereChildOrder($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationPerson whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationPerson whereFatherName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationPerson whereFullName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationPerson whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationPerson whereInstagram($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationPerson whereInvitationId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationPerson whereMotherName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationPerson whereNickname($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationPerson wherePhotoMediaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationPerson whereRole($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationPerson whereSortOrder($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationPerson whereTitlePrefix($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationPerson whereTitleSuffix($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationPerson whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class InvitationPerson extends Model
{
    /** @use HasFactory<InvitationPersonFactory> */
    use HasFactory;

    protected $table = 'invitation_persons';

    protected $fillable = [
        'invitation_id',
        'role',
        'sort_order',
        'full_name',
        'nickname',
        'title_prefix',
        'title_suffix',
        'child_order',
        'father_name',
        'mother_name',
        'instagram',
        'photo_media_id',
        'bio',
    ];

    protected function casts(): array
    {
        return [
            'role' => PersonRole::class,
        ];
    }

    /** @return BelongsTo<Invitation, $this> */
    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    /** @return BelongsTo<InvitationMedia, $this> */
    public function photo(): BelongsTo
    {
        return $this->belongsTo(InvitationMedia::class, 'photo_media_id');
    }

    /** Nama lengkap dengan gelar depan dan belakang. */
    public function displayName(): string
    {
        return collect([$this->title_prefix, $this->full_name])
            ->filter()
            ->implode(' ')
            .($this->title_suffix !== null ? ', '.$this->title_suffix : '');
    }

    public function hasParents(): bool
    {
        return $this->father_name !== null || $this->mother_name !== null;
    }
}

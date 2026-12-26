<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\InvitationStoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $invitation_id
 * @property string|null $date_label
 * @property string $title
 * @property string|null $body
 * @property int|null $media_id
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read InvitationMedia|null $image
 * @property-read Invitation|null $invitation
 *
 * @method static \Database\Factories\InvitationStoryFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationStory newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationStory newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationStory query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationStory whereBody($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationStory whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationStory whereDateLabel($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationStory whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationStory whereInvitationId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationStory whereMediaId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationStory whereSortOrder($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationStory whereTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InvitationStory whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class InvitationStory extends Model
{
    /** @use HasFactory<InvitationStoryFactory> */
    use HasFactory;

    protected $table = 'invitation_stories';

    protected $fillable = [
        'invitation_id',
        'date_label',
        'title',
        'body',
        'media_id',
        'sort_order',
    ];

    /** @return BelongsTo<Invitation, $this> */
    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    /** @return BelongsTo<InvitationMedia, $this> */
    public function image(): BelongsTo
    {
        return $this->belongsTo(InvitationMedia::class, 'media_id');
    }
}

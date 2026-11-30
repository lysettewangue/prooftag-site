<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Contracts\Publishable as PublishableContract;
use App\Domain\Contracts\Translatable;
use App\Models\Concerns\HasCmsMedia;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;

/**
 * @property string $full_name
 * @property int $sort_order
 */
class TeamMember extends Model implements HasMedia, PublishableContract, Translatable
{
    use HasCmsMedia, HasTranslations, Publishable;

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images')->singleFile();
    }

    protected $fillable = [
        'full_name',
        'sort_order',
        'publication_status',
        'published_at',
        'scheduled_for',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<TeamMemberTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(TeamMemberTranslation::class);
    }
}

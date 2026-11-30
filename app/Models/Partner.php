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
 * @property string $name
 * @property int $sort_order
 * @property string|null $url
 */
class Partner extends Model implements HasMedia, PublishableContract, Translatable
{
    use HasCmsMedia, HasTranslations, Publishable;

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images')->singleFile();
    }

    protected $fillable = [
        'name',
        'sort_order',
        'url',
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
     * @return HasMany<PartnerTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(PartnerTranslation::class);
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Contracts\Publishable as PublishableContract;
use App\Domain\Contracts\Translatable;
use App\Enums\ExpertiseCode;
use App\Models\Concerns\HasCmsMedia;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;

/**
 * @property ExpertiseCode|string $code
 */
class Expertise extends Model implements HasMedia, PublishableContract, Translatable
{
    use HasCmsMedia, HasTranslations, Publishable;

    protected $fillable = [
        'code',
        'sort_order',
        'icon',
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

    protected function code(): Attribute
    {
        return Attribute::make(
            get: static fn (mixed $value): ExpertiseCode|string => ExpertiseCode::tryFrom((string) $value) ?? (string) $value,
            set: static fn (ExpertiseCode|string $value): string => $value instanceof ExpertiseCode ? $value->value : $value,
        );
    }

    public function codeValue(): string
    {
        return $this->code instanceof ExpertiseCode ? $this->code->value : (string) $this->code;
    }

    public function coreCode(): ?ExpertiseCode
    {
        return $this->code instanceof ExpertiseCode
            ? $this->code
            : ExpertiseCode::tryFrom((string) $this->code);
    }

    public function isCoreExpertise(): bool
    {
        return $this->coreCode() !== null;
    }

    /**
     * @return HasMany<ExpertiseTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(ExpertiseTranslation::class);
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_expertise');
    }
}

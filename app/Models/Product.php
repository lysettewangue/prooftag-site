<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Contracts\Publishable as PublishableContract;
use App\Domain\Contracts\Translatable;
use App\Domain\Products\ProductPublishRules;
use App\Enums\ProductCode;
use App\Models\Concerns\HasCmsMedia;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;

/**
 * @property ProductCode|string $code
 * @property string|null $external_url
 */
class Product extends Model implements HasMedia, PublishableContract, Translatable
{
    use HasCmsMedia, HasTranslations, Publishable;

    protected $fillable = [
        'code',
        'public_name',
        'sort_order',
        'slug_fragment',
        'external_url',
        'publication_status',
        'published_at',
        'scheduled_for',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * Preserve the enum used by the five historical products while allowing
     * newly created products to use their own stable internal reference.
     */
    protected function code(): Attribute
    {
        return Attribute::make(
            get: static fn (mixed $value): ProductCode|string => ProductCode::tryFrom((string) $value) ?? (string) $value,
            set: static fn (ProductCode|string $value): string => $value instanceof ProductCode ? $value->value : $value,
        );
    }

    public function codeValue(): string
    {
        return $this->code instanceof ProductCode ? $this->code->value : (string) $this->code;
    }

    public function coreCode(): ?ProductCode
    {
        return $this->code instanceof ProductCode
            ? $this->code
            : ProductCode::tryFrom((string) $this->code);
    }

    public function isCoreProduct(): bool
    {
        return $this->coreCode() !== null;
    }

    /**
     * @return HasMany<ProductTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(ProductTranslation::class);
    }

    /**
     * @return BelongsToMany<Expertise, $this>
     */
    public function expertises(): BelongsToMany
    {
        return $this->belongsToMany(Expertise::class, 'product_expertise');
    }

    /**
     * @return BelongsToMany<Resource, $this>
     */
    public function resources(): BelongsToMany
    {
        return $this->belongsToMany(Resource::class, 'resource_product');
    }

    public function mayEnterPublished(): bool
    {
        return ProductPublishRules::mayEnterPublished($this->codeValue(), $this->external_url);
    }
}

@php
    use App\Enums\EquipmentLifecycle;
    use App\Support\PublicEditorialCopy;
    use App\Support\PublicPath;
    use App\Support\TechnicalInspectionVisual;

    $copy = __('ui.equipment_index');
    $locale = app()->getLocale();
@endphp

<x-layouts.public
    :title="$seo->title"
    :description="$seo->description"
    :canonical="$seo->canonical"
    :hreflang="$seo->hreflang"
    :image="$seo->image"
    :type="$seo->type"
>
    <section class="products-hero" aria-labelledby="equipment-index-title">
        <img class="products-hero__image" src="{{ TechnicalInspectionVisual::equipment() }}" alt="" width="1536" height="1024" fetchpriority="high">
        <div class="products-hero__wash" aria-hidden="true"></div>

        <div class="products-hero__inner">
            <nav class="products-hero__breadcrumb public-reveal" aria-label="{{ $copy['title'] }}">
                <a href="{{ locale_route('home') }}" aria-label="{{ __('ui.brand_home') }}">
                    <x-public.icon name="home" :size="17" stroke-width="2" />
                </a>
                <x-public.icon name="chevron-right" :size="15" stroke-width="2" />
                <a href="{{ $hub_url }}">{{ __('ui.navigation.items.technical_inspection') }}</a>
                <x-public.icon name="chevron-right" :size="15" stroke-width="2" />
                <span aria-current="page">{{ $copy['title'] }}</span>
            </nav>

            <div class="products-hero__copy">
                <h1 id="equipment-index-title" class="public-reveal">{{ $copy['title'] }}</h1>
                <p class="public-reveal public-reveal-delay-1">{{ $copy['lede'] }}</p>
            </div>
        </div>
    </section>

    <section class="products-catalog equipment-catalog" aria-labelledby="equipment-catalog-title">
        <div class="products-catalog__inner">
            <header class="products-catalog__header">
                <div class="products-catalog__headline public-reveal">
                    <p class="products-catalog__eyebrow">
                        <span aria-hidden="true"><x-public.icon name="cpu" :size="20" stroke-width="1.9" /></span>
                        {{ $copy['catalog_eyebrow'] }}
                    </p>
                    <h2 id="equipment-catalog-title">{{ $copy['catalog_title'] }}</h2>
                    <span class="public-title-rule" aria-hidden="true"></span>
                </div>
                <span class="products-catalog__divider" aria-hidden="true"></span>
                <p class="products-catalog__intro public-reveal public-reveal-delay-1">{{ $copy['catalog_body'] }}</p>
            </header>

            @if ($equipment->isEmpty())
                <div class="products-catalog__empty" data-equipment-index-empty>
                    <x-public.empty-state :title="$copy['empty_title']" :action-href="$hub_url" :action-label="$copy['empty_action']">
                        <p>{{ $copy['empty_body'] }}</p>
                    </x-public.empty-state>
                </div>
            @else
                <ul class="products-catalog__grid" data-equipment-index>
                    @foreach ($equipment as $index => $item)
                        @php
                            $translation = $item->translationFor($locale);
                            $itemTitle = $translation?->title ?? $copy['fallback_title'];
                            $href = PublicPath::for($item, $locale);
                            $image = TechnicalInspectionVisual::equipmentImageFor($item);
                            $media = $item->getFirstMedia('images');
                            $imageAlt = ($locale === 'en' ? $media?->altEn() : $media?->altFr()) ?: $itemTitle;
                            $body = is_array($translation?->body) ? ($translation->body['html'] ?? null) : $translation?->body;
                            $description = PublicEditorialCopy::firstParagraphText(is_string($body) ? $body : null) ?? $copy['card_fallback'];
                            $lifecycle = $item->lifecycle === EquipmentLifecycle::Legacy
                                ? $copy['lifecycle_legacy']
                                : $copy['lifecycle_current'];
                        @endphp
                        <li class="public-reveal" style="--product-card-delay: {{ min($index, 4) * 90 }}ms">
                            <article class="products-solution-card equipment-card">
                                <div class="products-solution-card__media">
                                    <img src="{{ $image }}" alt="{{ $imageAlt }}" width="1024" height="683" loading="{{ $index < 3 ? 'eager' : 'lazy' }}">
                                    <span class="equipment-card__status">{{ $lifecycle }}</span>
                                </div>
                                <div class="products-solution-card__body">
                                    <h3><a href="{{ $href }}">{{ $itemTitle }}</a></h3>
                                    <p>{{ $description }}</p>
                                    <a class="products-solution-card__link" href="{{ $href }}">
                                        {{ $copy['card_action'] }}
                                        <x-public.icon name="arrow-right" :size="18" stroke-width="1.9" />
                                    </a>
                                </div>
                            </article>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
</x-layouts.public>

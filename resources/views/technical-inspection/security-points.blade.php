@php
    use App\Support\TechnicalInspectionVisual;

    $copy = __('ui.security_points');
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
    <section class="products-hero" aria-labelledby="security-points-title">
        <img
            class="products-hero__image"
            src="{{ asset('images/content/technical-inspection/control-centre-ecosystem.webp') }}"
            alt=""
            width="1774"
            height="887"
            fetchpriority="high"
        >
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
                <h1 id="security-points-title" class="public-reveal">{{ $copy['title'] }}</h1>
                <p class="public-reveal public-reveal-delay-1">{{ $copy['lede'] }}</p>
            </div>
        </div>
    </section>

    <section class="ti-hub-security" aria-labelledby="security-points-catalog-title">
        <div class="ct-product-section">
            <div class="ti-hub-security__intro">
                <header class="ct-product-section__header public-reveal">
                    <p class="ct-product-section__eyebrow">{{ $copy['catalog_eyebrow'] }}</p>
                    <h2 id="security-points-catalog-title">{{ $copy['catalog_title'] }}</h2>
                    <span class="public-title-rule" aria-hidden="true"></span>
                    <p>{{ $copy['catalog_body'] }}</p>
                </header>
            </div>

            <figure class="ti-hub-security__schema public-reveal">
                <img src="{{ TechnicalInspectionVisual::schema() }}" alt="{{ $copy['schema_alt'] }}" width="1600" height="900" loading="eager">
            </figure>

            @if ($security_points->isEmpty())
                <x-public.empty-state :title="$copy['empty_title']" :action-href="$hub_url" :action-label="$copy['empty_action']" data-security-points-empty>
                    {{ $copy['empty_body'] }}
                </x-public.empty-state>
            @else
                <ol class="ti-hub-points__grid" data-security-points>
                    @foreach ($security_points as $point)
                        @php
                            $translation = $point->translationFor($locale);
                            $pointTitle = $translation?->title ?? $copy['point_fallback'];
                            $icon = TechnicalInspectionVisual::pointIcon((int) $point->sort_order);
                        @endphp
                        <li id="point-{{ $point->sort_order }}" class="ti-hub-point public-reveal" style="--ct-delay: {{ ((int) $point->sort_order % 4) * 45 }}ms">
                            <div class="ti-hub-point__top">
                                <span class="ti-hub-point__icon" aria-hidden="true">
                                    <x-public.icon :name="$icon" :size="21" stroke-width="1.8" />
                                </span>
                                <span class="ti-hub-point__number">{{ str_pad((string) $point->sort_order, 2, '0', STR_PAD_LEFT) }}</span>
                            </div>
                            <h4>{{ $pointTitle }}</h4>
                            @if (filled($translation?->body))
                                <p>{{ $translation->body }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>

                <aside class="ti-hub-role public-reveal">
                    <span aria-hidden="true"><x-public.icon name="info" :size="20" stroke-width="1.9" /></span>
                    <p><strong>{{ $copy['note_title'] }}.</strong> {{ $copy['note_body'] }}</p>
                </aside>
            @endif
        </div>
    </section>
</x-layouts.public>

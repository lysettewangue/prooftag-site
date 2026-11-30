@php
    use App\Enums\Locale;
    use App\Support\PublicEditorialCopy;
    use App\Support\PublicPath;

    $copy = __('ui.equipment');
    $locale = app()->getLocale();
    $indexPath = $locale === Locale::English->value ? 'technical-inspection/equipment' : 'controle-technique/equipements';
    $indexUrl = PublicPath::localized($locale, $indexPath);
    $contactUrl = route($locale.'.contact');
    $heroLede = PublicEditorialCopy::firstParagraphText($body_html) ?? $copy['lede'];
@endphp

<x-layouts.public
    :title="$seo->title"
    :description="$seo->description"
    :canonical="$seo->canonical"
    :hreflang="$seo->hreflang"
    :image="$seo->image"
    :type="$seo->type"
>
    <section class="ct-product-hero" aria-labelledby="equipment-title">
        <div class="ct-product-hero__inner">
            <nav class="ct-product-hero__breadcrumb public-reveal" aria-label="{{ $title }}">
                <a href="{{ locale_route('home') }}" aria-label="{{ __('ui.brand_home') }}">
                    <x-public.icon name="home" :size="16" stroke-width="1.9" />
                </a>
                <x-public.icon name="chevron-right" :size="15" stroke-width="2" />
                <a href="{{ $indexUrl }}">{{ $copy['back'] }}</a>
                <x-public.icon name="chevron-right" :size="15" stroke-width="2" />
                <span aria-current="page">{{ $title }}</span>
            </nav>

            <div class="ct-product-hero__grid">
                <div class="ct-product-hero__content public-reveal">
                    <p class="ct-product-eyebrow">
                        <span aria-hidden="true"><x-public.icon name="cpu" :size="18" stroke-width="1.9" /></span>
                        {{ $copy['hero_eyebrow'] }}
                    </p>
                    <h1 id="equipment-title">{{ $title }}</h1>
                    <p class="ct-product-hero__lede">{{ $heroLede }}</p>
                    <ul class="ct-product-hero__tags" aria-label="{{ $copy['status_label'] }}">
                        <li><x-public.icon name="check" :size="14" stroke-width="2.2" /> {{ $lifecycle_label }}</li>
                    </ul>
                    <div class="ct-product-hero__actions">
                        <a class="ct-product-button ct-product-button--primary" href="{{ $contactUrl }}">
                            {{ $copy['contact_action'] }}
                            <x-public.icon name="arrow-right" :size="18" stroke-width="1.9" />
                        </a>
                        <a class="ct-product-button ct-product-button--secondary" href="{{ $indexUrl }}">{{ $copy['back_action'] }}</a>
                    </div>
                </div>

                <figure class="ct-product-hero__visual public-reveal">
                    <img src="{{ $media_url }}" alt="{{ $media_alt }}" width="1536" height="1024" fetchpriority="high">
                    <figcaption>
                        <span class="ct-product-hero__visual-icon" aria-hidden="true"><x-public.icon name="cpu" :size="22" stroke-width="1.9" /></span>
                        <span><strong>{{ $title }}</strong>{{ $lifecycle_label }}</span>
                    </figcaption>
                </figure>
            </div>
        </div>
    </section>

    <section class="ct-product-overview" aria-labelledby="equipment-overview-title">
        <div class="ct-product-section ct-product-overview__grid">
            <figure class="ct-product-overview__visual public-reveal">
                <img src="{{ $media_url }}" alt="{{ $media_alt }}" width="1536" height="1024" loading="lazy">
                <figcaption>
                    <x-public.icon name="settings" :size="20" stroke-width="1.9" />
                    {{ $copy['image_caption'] }}
                </figcaption>
            </figure>

            <div class="ct-product-overview__content public-reveal">
                <p class="ct-product-section__eyebrow">{{ $copy['overview'] }}</p>
                <h2 id="equipment-overview-title">{{ $copy['overview_title'] }}</h2>
                @if (filled($body_html))
                    <div class="ct-product-overview__editorial">{!! $body_html !!}</div>
                @else
                    <p>{{ $copy['body_empty_body'] }}</p>
                @endif
            </div>
        </div>
    </section>
</x-layouts.public>

@php
    $copy = __('ui.expertise');
    $productsCopy = __('ui.products');
    $locale = app()->getLocale();
    $indexUrl = route($locale.'.expertises.index');
    $contactUrl = route($locale.'.contact');
    $heroLede = $summary ?: $copy['body_empty_body'];
    $heroIcon = $media_icon;
    $heroAlt = \App\Support\ExpertiseVisual::altFor($expertise, $locale);
    $heroTags = collect($highlights)->take(3);
    $productCards = $products->map(function ($product) use ($locale, $productsCopy) {
        $translation = $product->translationFor($locale);

        return [
            'name' => $product->public_name,
            'summary' => \App\Support\PublicEditorialCopy::summary($translation?->summary)
                ?? $productsCopy['catalog_descriptions'][$product->codeValue()]
                ?? $productsCopy['card_fallback'],
            'url' => \App\Support\PublicPath::for($product, $locale),
            'image' => \App\Support\ProductVisual::imageFor($product),
            'alt' => \App\Support\ProductVisual::altFor($product, $locale),
            'contain' => $product->codeValue() === 'DOSER',
        ];
    });
@endphp

<x-layouts.public
    :title="$seo->title"
    :description="$seo->description"
    :canonical="$seo->canonical"
    :hreflang="$seo->hreflang"
    :image="$seo->image"
    :type="$seo->type"
>
    <section class="ct-product-hero" aria-labelledby="custom-expertise-title">
        <div class="ct-product-hero__inner">
            <nav class="ct-product-hero__breadcrumb public-reveal" aria-label="{{ $title }}">
                <a href="{{ route($locale.'.home') }}" aria-label="{{ __('ui.navigation.home') }}">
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
                        <span aria-hidden="true"><x-public.icon :name="$heroIcon" :size="18" stroke-width="1.9" /></span>
                        {{ $copy['generic_hero_eyebrow'] }}
                    </p>
                    <h1 id="custom-expertise-title">{{ $title }}</h1>
                    <p class="ct-product-hero__lede">{{ $heroLede }}</p>

                    @if ($heroTags->isNotEmpty())
                        <ul class="ct-product-hero__tags" aria-label="{{ $copy['highlights_title'] }}">
                            @foreach ($heroTags as $tag)
                                <li><x-public.icon name="check" :size="14" stroke-width="2.2" /> {{ $tag }}</li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="ct-product-hero__actions">
                        <a class="ct-product-button ct-product-button--primary" href="{{ $contactUrl }}">
                            {{ $copy['generic_contact_action'] }}
                        </a>
                        <a class="ct-product-button ct-product-button--secondary" href="#expertise-overview">
                            {{ $copy['overview'] }}
                        </a>
                    </div>
                </div>

                <figure class="ct-product-hero__visual public-reveal">
                    <img src="{{ $media_url }}" alt="{{ $heroAlt }}" width="1536" height="1024" fetchpriority="high">
                    <figcaption>
                        <span class="ct-product-hero__visual-icon" aria-hidden="true"><x-public.icon :name="$heroIcon" :size="22" stroke-width="1.9" /></span>
                        <span><strong>{{ $title }}</strong>{{ $copy['eyebrow'] }}</span>
                    </figcaption>
                </figure>
            </div>
        </div>
    </section>

    <section id="expertise-overview" class="ct-product-overview" aria-labelledby="custom-expertise-overview-title">
        <div class="ct-product-section ct-product-overview__grid">
            <figure class="ct-product-overview__visual public-reveal">
                <img src="{{ $media_url }}" alt="{{ $heroAlt }}" width="1536" height="1024" loading="lazy">
                <figcaption>
                    <x-public.icon :name="$heroIcon" :size="20" stroke-width="1.9" />
                    {{ $title }}
                </figcaption>
            </figure>

            <div class="ct-product-overview__content public-reveal">
                <p class="ct-product-section__eyebrow">{{ $copy['overview'] }}</p>
                <h2 id="custom-expertise-overview-title">{{ $copy['generic_overview_title'] }}</h2>
                @if (filled($body_html))
                    <div class="ct-product-overview__editorial">{!! $body_html !!}</div>
                @else
                    <p>{{ $heroLede }}</p>
                @endif
            </div>
        </div>
    </section>

    @if (count($highlights) > 0)
        <section class="ct-product-capabilities" aria-labelledby="custom-expertise-highlights-title">
            <div class="ct-product-section">
                <header class="ct-product-section__header public-reveal">
                    <p class="ct-product-section__eyebrow">{{ $copy['highlights_title'] }}</p>
                    <h2 id="custom-expertise-highlights-title">{{ $copy['generic_highlights_title'] }}</h2>
                </header>
                <ul class="ct-product-capabilities__grid">
                    @foreach ($highlights as $index => $item)
                        <li class="ct-product-capability public-reveal" style="--ct-delay: {{ $index * 70 }}ms">
                            <span aria-hidden="true"><x-public.icon name="check" :size="27" stroke-width="2" /></span>
                            <h3>{{ $item }}</h3>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($productCards->isNotEmpty())
        <section class="ct-product-related" aria-labelledby="custom-expertise-products-title">
            <div class="ct-product-section">
                <header class="ct-product-section__header public-reveal">
                    <p class="ct-product-section__eyebrow">{{ $copy['related_products'] }}</p>
                    <h2 id="custom-expertise-products-title">{{ $copy['generic_products_title'] }}</h2>
                    <p>{{ $copy['generic_products_body'] }}</p>
                </header>
                <ul class="ct-product-related__grid">
                    @foreach ($productCards as $index => $product)
                        <li class="public-reveal" style="--ct-delay: {{ $index * 70 }}ms">
                            <article class="ct-product-related__card">
                                <a href="{{ $product['url'] }}" aria-label="{{ $product['name'] }}">
                                    <div @class(['ct-product-related__media', 'ct-product-related__media--contain' => $product['contain']])>
                                        <img src="{{ $product['image'] }}" alt="{{ $product['alt'] }}" loading="lazy">
                                    </div>
                                    <div class="ct-product-related__body">
                                        <h3>{{ $product['name'] }}</h3>
                                        <p>{{ $product['summary'] }}</p>
                                        <span>{{ $productsCopy['card_action'] }} <x-public.icon name="arrow-right" :size="16" stroke-width="1.9" /></span>
                                    </div>
                                </a>
                            </article>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($siblings->isNotEmpty())
        <section class="ct-product-related" aria-labelledby="custom-expertise-related-title">
            <div class="ct-product-section">
                <header class="ct-product-section__header public-reveal">
                    <p class="ct-product-section__eyebrow">{{ $copy['other_expertises'] }}</p>
                    <h2 id="custom-expertise-related-title">{{ $copy['generic_other_title'] }}</h2>
                    <p>{{ $copy['other_expertises_body'] }}</p>
                </header>
                <ul class="ct-product-related__grid">
                    @foreach ($siblings as $index => $sibling)
                        @php
                            $href = \App\Support\PublicPath::for($sibling, $locale);
                            $siblingTitle = $sibling->translationFor($locale)?->title
                                ?? $sibling->coreCode()?->titles()[$locale]
                                ?? $sibling->codeValue();
                            $siblingSummary = \App\Support\PublicEditorialCopy::summary($sibling->translationFor($locale)?->summary);
                        @endphp
                        <li class="public-reveal" style="--ct-delay: {{ $index * 70 }}ms">
                            <article class="ct-product-related__card">
                                <a href="{{ $href }}" aria-label="{{ $siblingTitle }}">
                                    <div class="ct-product-related__media">
                                        <img src="{{ \App\Support\ExpertiseVisual::imageFor($sibling) }}" alt="" loading="lazy">
                                    </div>
                                    <div class="ct-product-related__body">
                                        <h3>{{ $siblingTitle }}</h3>
                                        @if ($siblingSummary)<p>{{ $siblingSummary }}</p>@endif
                                        <span>{{ __('ui.expertise_index.card_action') }} <x-public.icon name="arrow-right" :size="16" stroke-width="1.9" /></span>
                                    </div>
                                </a>
                            </article>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif
</x-layouts.public>

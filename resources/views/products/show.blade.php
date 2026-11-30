@php
    $copy = __('ui.product');
    $productsCopy = __('ui.products');
    $locale = app()->getLocale();
    $indexUrl = route($locale.'.products.index');
    $contactUrl = route($locale.'.contact');
    $heroImage = \App\Support\ProductVisual::imageFor($product);
    $heroAlt = \App\Support\ProductVisual::altFor($product, $locale);
    $heroLede = $summary ?: $copy['default_lede'];
    $externalLabel = filled($translation->external_label)
        ? $translation->external_label
        : $copy['external_action'];
    $expertiseCards = $expertises->map(function ($expertise) use ($locale) {
        $translation = $expertise->translationFor($locale);

        return [
            'title' => $translation?->title ?? $expertise->coreCode()?->titles()[$locale] ?? $expertise->codeValue(),
            'summary' => \App\Support\PublicEditorialCopy::summary($translation?->summary),
            'url' => \App\Support\PublicPath::for($expertise, $locale),
        ];
    });
    $heroTags = $expertiseCards->pluck('title')->filter()->take(3);
    $domain = $heroTags->first() ?: $copy['eyebrow'];
@endphp

<x-layouts.public
    :title="$seo->title"
    :description="$seo->description"
    :canonical="$seo->canonical"
    :hreflang="$seo->hreflang"
    :image="$seo->image"
    :type="$seo->type"
>
    <section class="ct-product-hero" aria-labelledby="custom-product-title">
        <div class="ct-product-hero__inner">
            <nav class="ct-product-hero__breadcrumb public-reveal" aria-label="{{ $product->public_name }}">
                <a href="{{ $indexUrl }}" aria-label="{{ $copy['back'] }}">
                    <x-public.icon name="home" :size="16" stroke-width="1.9" />
                </a>
                <x-public.icon name="chevron-right" :size="15" stroke-width="2" />
                <a href="{{ $indexUrl }}">{{ $copy['back'] }}</a>
                <x-public.icon name="chevron-right" :size="15" stroke-width="2" />
                <span aria-current="page">{{ $product->public_name }}</span>
            </nav>

            <div class="ct-product-hero__grid">
                <div class="ct-product-hero__content public-reveal">
                    <p class="ct-product-eyebrow">
                        <span aria-hidden="true"><x-public.icon name="layers" :size="18" stroke-width="1.9" /></span>
                        {{ $copy['generic_hero_eyebrow'] }}
                    </p>
                    <h1 id="custom-product-title">{{ $product->public_name }}</h1>
                    <p class="ct-product-hero__lede">{{ $heroLede }}</p>

                    @if ($heroTags->isNotEmpty())
                        <ul class="ct-product-hero__tags" aria-label="{{ $copy['related_expertises'] }}">
                            @foreach ($heroTags as $tag)
                                <li><x-public.icon name="check" :size="14" stroke-width="2.2" /> {{ $tag }}</li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="ct-product-hero__actions">
                        @if (filled($product->external_url))
                            <a class="ct-product-button ct-product-button--primary" href="{{ $product->external_url }}" target="_blank" rel="noopener noreferrer">
                                {{ $externalLabel }}
                                <x-public.icon name="external-link" :size="18" stroke-width="1.9" />
                            </a>
                        @endif
                        <a class="ct-product-button {{ filled($product->external_url) ? 'ct-product-button--secondary' : 'ct-product-button--primary' }}" href="{{ $contactUrl }}">
                            {{ $copy['generic_contact_action'] }}
                        </a>
                    </div>
                </div>

                <figure class="ct-product-hero__visual public-reveal">
                    <img src="{{ $heroImage }}" alt="{{ $heroAlt }}" width="1536" height="1024" fetchpriority="high">
                    <figcaption>
                        <span class="ct-product-hero__visual-icon" aria-hidden="true"><x-public.icon name="layers" :size="22" stroke-width="1.9" /></span>
                        <span><strong>{{ $product->public_name }}</strong>{{ $domain }}</span>
                    </figcaption>
                </figure>
            </div>
        </div>
    </section>

    <section class="ct-product-overview" aria-labelledby="custom-product-overview-title">
        <div class="ct-product-section ct-product-overview__grid">
            <figure class="ct-product-overview__visual public-reveal">
                <img src="{{ $heroImage }}" alt="{{ $heroAlt }}" width="1536" height="1024" loading="lazy">
                <figcaption>
                    <x-public.icon name="layers" :size="20" stroke-width="1.9" />
                    {{ $copy['generic_image_caption'] }}
                </figcaption>
            </figure>

            <div class="ct-product-overview__content public-reveal">
                <p class="ct-product-section__eyebrow">{{ $copy['overview'] }}</p>
                <h2 id="custom-product-overview-title">{{ $copy['generic_overview_title'] }}</h2>
                @if (filled($body_html))
                    <div class="ct-product-overview__editorial">{!! $body_html !!}</div>
                @else
                    <p>{{ $heroLede }}</p>
                @endif
            </div>
        </div>
    </section>

    @if ($expertiseCards->isNotEmpty())
        <section class="ct-product-capabilities" aria-labelledby="custom-product-expertises-title">
            <div class="ct-product-section">
                <header class="ct-product-section__header public-reveal">
                    <p class="ct-product-section__eyebrow">{{ $copy['related_expertises'] }}</p>
                    <h2 id="custom-product-expertises-title">{{ $copy['generic_expertises_title'] }}</h2>
                    <p>{{ $copy['generic_expertises_body'] }}</p>
                </header>

                <ul class="ct-product-capabilities__grid">
                    @foreach ($expertiseCards as $index => $expertise)
                        <li class="ct-product-capability public-reveal" style="--ct-delay: {{ $index * 70 }}ms">
                            <span aria-hidden="true"><x-public.icon name="shield-check" :size="27" stroke-width="1.8" /></span>
                            <h3>
                                @if ($expertise['url'])
                                    <a href="{{ $expertise['url'] }}">{{ $expertise['title'] }}</a>
                                @else
                                    {{ $expertise['title'] }}
                                @endif
                            </h3>
                            @if ($expertise['summary'])
                                <p>{{ $expertise['summary'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($resources->isNotEmpty())
        <section class="ct-product-generic-resources" aria-labelledby="custom-product-resources-title">
            <div class="ct-product-section">
                <header class="ct-product-section__header public-reveal">
                    <p class="ct-product-section__eyebrow">{{ $copy['related_resources'] }}</p>
                    <h2 id="custom-product-resources-title">{{ $copy['generic_resources_title'] }}</h2>
                </header>

                <ul class="ct-product-generic-resources__grid">
                    @foreach ($resources as $index => $resource)
                        @php
                            $resourceTranslation = $resource->translationFor($locale);
                            $resourceUrl = \App\Support\PublicPath::for($resource, $locale);
                        @endphp
                        <li class="public-reveal" style="--ct-delay: {{ $index * 70 }}ms">
                            <a href="{{ $resourceUrl }}">
                                <span aria-hidden="true"><x-public.icon name="file-text" :size="24" stroke-width="1.8" /></span>
                                <span>
                                    <strong>{{ $resourceTranslation?->title ?? $copy['resource_fallback'] }}</strong>
                                    @if (filled($resourceTranslation?->summary))
                                        <small>{{ $resourceTranslation->summary }}</small>
                                    @endif
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($siblings->isNotEmpty())
        <section class="ct-product-related" aria-labelledby="custom-product-related-title">
            <div class="ct-product-section">
                <header class="ct-product-section__header public-reveal">
                    <p class="ct-product-section__eyebrow">{{ $copy['other_solutions'] }}</p>
                    <h2 id="custom-product-related-title">{{ $copy['other_solutions'] }}</h2>
                    <p>{{ $copy['other_solutions_body'] }}</p>
                </header>

                <ul class="ct-product-related__grid">
                    @foreach ($siblings as $index => $sibling)
                        @php
                            $href = \App\Support\PublicPath::for($sibling, $locale);
                            $description = \App\Support\PublicEditorialCopy::summary($sibling->translationFor($locale)?->summary)
                                ?? $productsCopy['catalog_descriptions'][$sibling->codeValue()]
                                ?? $productsCopy['card_fallback'];
                            $image = \App\Support\ProductVisual::imageFor($sibling);
                            $imageAlt = \App\Support\ProductVisual::altFor($sibling, $locale);
                        @endphp
                        <li class="public-reveal" style="--ct-delay: {{ $index * 70 }}ms">
                            <article class="ct-product-related__card">
                                <a href="{{ $href }}" aria-label="{{ $sibling->public_name }}">
                                    <div @class([
                                        'ct-product-related__media',
                                        'ct-product-related__media--contain' => $sibling->codeValue() === 'DOSER',
                                    ])>
                                        <img src="{{ $image }}" alt="{{ $imageAlt }}" loading="lazy">
                                    </div>
                                    <div class="ct-product-related__body">
                                        <h3>{{ $sibling->public_name }}</h3>
                                        <p>{{ $description }}</p>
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
</x-layouts.public>

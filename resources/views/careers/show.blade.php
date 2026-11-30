@php
    $copy = __('ui.career');
@endphp

<x-layouts.public
    :title="$seo->title"
    :description="$seo->description"
    :canonical="$seo->canonical"
    :hreflang="$seo->hreflang"
    :image="$seo->image"
    :type="$seo->type"
>
    <section class="career-detail-hero" aria-labelledby="career-title">
        <div class="career-detail-hero__inner public-page-start">
            <x-public.breadcrumb :items="$breadcrumbs" />

            <div class="career-detail-hero__layout">
                <div class="career-detail-hero__copy">
                    <p class="career-detail-hero__eyebrow">{{ $copy['eyebrow'] }}</p>
                    <div class="career-detail-hero__badges" data-career-meta>
                        <span>{{ $kind_label }}</span>
                        <span class="{{ $is_closed ? 'is-closed' : 'is-open' }}">
                            {{ $is_closed ? $copy['closed'] : $copy['open'] }}
                        </span>
                    </div>
                    <h1 id="career-title">{{ $title }}</h1>
                    <p class="career-detail-hero__date">
                        <x-public.icon name="calendar-days" :size="19" stroke-width="1.8" />
                        @if ($closes_on)
                            {{ $is_closed ? $copy['closed_on'] : $copy['closes_on'] }} {{ $closes_on }}
                        @else
                            {{ $copy['no_deadline'] }}
                        @endif
                    </p>
                </div>

                <aside class="career-apply-card" aria-labelledby="career-apply-title">
                    <span class="career-apply-card__icon" aria-hidden="true">
                        <x-public.icon name="file-text" :size="25" stroke-width="1.8" />
                    </span>
                    <h2 id="career-apply-title">{{ $copy['application_title'] }}</h2>
                    @if ($is_closed)
                        <p data-career-closed>{{ $copy['closed_message'] }}</p>
                    @else
                        <p>{{ $copy['application_body'] }}</p>
                        @if ($application_url)
                            <x-public.button :href="$application_url" target="_blank" rel="noopener noreferrer">
                                {{ $copy['apply'] }}
                                <span class="sr-only">{{ __('ui.components.external_link') }}</span>
                            </x-public.button>
                        @else
                            <x-public.button :href="$contact_url">{{ $copy['enquire'] }}</x-public.button>
                        @endif
                    @endif
                </aside>
            </div>
        </div>
    </section>

    <section class="career-detail-content" aria-labelledby="career-details-title">
        <div class="career-detail-content__inner">
            <header class="career-detail-content__heading">
                <p>{{ $copy['details_eyebrow'] }}</p>
                <h2 id="career-details-title">{{ $copy['details_title'] }}</h2>
            </header>

            @if (filled($body_html))
                <div class="career-detail-content__body prose-public">
                    {!! $body_html !!}
                </div>
            @else
                <x-public.empty-state
                    :title="$copy['body_empty_title']"
                    data-career-body-empty
                >
                    {{ $copy['body_empty_body'] }}
                </x-public.empty-state>
            @endif

            <a class="career-detail-content__back" href="{{ $breadcrumbs[1]['url'] }}">
                {{ $copy['back_to_openings'] }}
            </a>
        </div>
    </section>
</x-layouts.public>

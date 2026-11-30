@php
    use App\Enums\PageCode;

    $copy = __('ui.about');
    $locale = app()->getLocale();
    $careerCopy = __('ui.career');
    $productsUrl = collect(\App\Support\PublicNavigation::items($locale))->firstWhere('key', 'products')['url']
        ?? \App\Support\PublicPath::localized($locale, $locale === 'en' ? 'products' : 'produits');
    $teamCopy = $copy['pages']['team'];
    $partnersCopy = $copy['pages']['partners'];
    $careersCopy = $copy['pages']['careers'];
    $sectionPages = collect($section_pages ?? [])->put(PageCode::About->value, $page);
    $teamPage = $sectionPages->get(PageCode::Team->value);
    $teamBannerMedia = $teamPage?->getFirstMedia('images');
    $teamBannerUrl = $teamBannerMedia?->getUrl();
    $teamBannerAlt = $teamBannerMedia?->getCustomProperty("alt.{$locale}")
        ?: ($locale === 'en' ? 'PROOFTAG-CATIS team' : 'Équipe PROOFTAG-CATIS');

    if (! filled($teamBannerUrl) && is_file(public_path('images/content/about/team.jpg'))) {
        $teamBannerUrl = asset('images/content/about/team.jpg');
    }

    $sectionTranslation = static fn (PageCode $section): mixed => $sectionPages
        ->get($section->value)
        ?->translationFor($locale);
    $sectionBlocks = static function (PageCode $section) use ($sectionTranslation): \Illuminate\Support\Collection {
        $translation = $sectionTranslation($section);

        return collect(is_array($translation?->blocks) ? $translation->blocks : [])
            ->filter(static fn (mixed $item): bool => is_array($item));
    };
    $sectionTitle = static function (PageCode $section, string $fallback) use ($sectionTranslation, $locale): string {
        $title = $sectionTranslation($section)?->title;
        $defaultTitle = $section->titles()[$locale];

        return filled($title) && trim((string) $title) !== trim($defaultTitle)
            ? (string) $title
            : $fallback;
    };
    $sectionIntro = static function (PageCode $section, string $fallback, string $preferredType) use ($sectionBlocks): string {
        $block = $sectionBlocks($section)->first(
            static fn (array $item): bool => in_array(($item['type'] ?? null), [$preferredType, 'rich_text'], true),
        );
        $intro = is_array($block) ? ($block['intro'] ?? $block['content'] ?? null) : null;

        return filled($intro) ? (string) $intro : $fallback;
    };
    $aboutTitle = $sectionTitle(PageCode::About, $copy['heading']);
    $aboutLede = $sectionIntro(PageCode::About, $copy['lede'], 'rich_text');
    $organisationTitle = $sectionTitle(PageCode::Organisation, $copy['expertise_block']['title']);
    $historyTitle = $sectionTitle(PageCode::History, $copy['history_block']['title']);
    $historyTimeline = $sectionBlocks(PageCode::History)->firstWhere('type', 'timeline');
    $managedHistoryMilestones = collect(is_array($historyTimeline) ? ($historyTimeline['items'] ?? []) : [])
        ->filter(static fn (mixed $item): bool => is_array($item) && filled($item['text'] ?? null))
        ->values()
        ->map(static function (array $item, int $index): array {
            $icons = ['flag', 'settings', 'chart-column', 'rocket'];

            return [
                'icon' => $icons[$index % count($icons)],
                'period' => (string) ($item['year'] ?? ''),
                'text' => (string) $item['text'],
            ];
        });
    $historyUsesManagedContent = $managedHistoryMilestones->count() === 4;
    $historyBody = $historyUsesManagedContent
        ? $sectionIntro(PageCode::History, $copy['history_block']['body'], 'rich_text')
        : $copy['history_block']['body'];
    $historyMilestones = $historyUsesManagedContent
        ? $managedHistoryMilestones
        : collect($copy['history_block']['milestones']);
    $aboutStatistics = $sectionBlocks(PageCode::About)->firstWhere('type', 'statistics');
    $statisticsItems = collect(is_array($aboutStatistics) ? ($aboutStatistics['items'] ?? []) : [])
        ->filter(static fn (mixed $item): bool => is_array($item) && filled($item['label'] ?? null))
        ->values()
        ->map(static function (array $item, int $index): array {
            $icons = ['car-front', 'building-2', 'badge-check', 'users'];

            return [
                ...$item,
                'icon' => $item['icon'] ?? $icons[$index % count($icons)],
            ];
        });
    if ($statisticsItems->isEmpty()) {
        $statisticsItems = collect($copy['stats_block']['items']);
    }
    $teamTitle = $sectionTitle(PageCode::Team, $locale === 'en' ? 'Leadership team.' : 'L’équipe de direction.');
    $teamLede = $sectionIntro(PageCode::Team, $teamCopy['lede'], 'team');
    $partnersTitle = $sectionTitle(PageCode::Partners, $locale === 'en' ? 'Partners.' : 'Partenaires.');
    $partnersLede = $sectionIntro(PageCode::Partners, $partnersCopy['lede'], 'partners');
    $careersTitle = $sectionTitle(PageCode::Careers, $locale === 'en' ? 'Careers.' : 'Carrières.');
    $careersLede = $sectionIntro(PageCode::Careers, $careersCopy['lede'], 'rich_text');
    $hubBlocks = collect($blocks)
        ->reject(static fn (array $block): bool => ($block['type'] ?? '') === 'call_to_action')
        ->values()
        ->all();
@endphp

<x-layouts.public
    :title="$seo->title"
    :description="$seo->description"
    :canonical="$seo->canonical"
    :hreflang="$seo->hreflang"
    :image="$seo->image"
    :type="$seo->type"
>
    {{-- Identité --}}
    <section class="about-hero about-hero--headquarters" aria-labelledby="corporate-page-title">
        <img
            class="about-hero__image"
            src="{{ asset('images/content/about/headquarters-hero.webp') }}"
            alt=""
            width="2172"
            height="724"
            fetchpriority="high"
        >
        <div class="about-hero__wash" aria-hidden="true"></div>

        <div class="about-hero__inner">
            <nav class="about-hero__breadcrumb public-reveal" aria-label="{{ $copy['eyebrow'] }}">
                <a href="{{ locale_route('home') }}" aria-label="{{ __('ui.brand_home') }}">
                    <x-public.icon name="building-2" :size="17" stroke-width="2" />
                </a>
                <x-public.icon name="chevron-right" :size="15" stroke-width="2" />
                <span aria-current="page">{{ $copy['eyebrow'] }}</span>
            </nav>

            <div class="about-hero__copy">
                <h1 id="corporate-page-title" class="public-reveal">{{ $aboutTitle }}</h1>
                <p class="public-reveal public-reveal-delay-1">{{ $aboutLede }}</p>
            </div>
        </div>
    </section>

    {{-- Présentation de l'entreprise --}}
    <section class="about-company" aria-labelledby="about-company-title">
        <div class="about-company__inner">
            <div class="about-company__copy" data-public-reveal>
                <h2 id="about-company-title">{{ $copy['company_title'] }}</h2>
                <p>{{ $copy['company_body_1'] }}</p>
                <p>{{ $copy['company_body_2'] }}</p>
                <a href="{{ $productsUrl }}" class="about-company__action">
                    {{ $copy['company_action'] }}
                    <x-public.icon name="arrow-right" :size="17" stroke-width="2" />
                </a>
            </div>

            <figure class="about-company__media public-media-zoom" data-public-reveal>
                <img
                    src="{{ asset('images/content/about/company-operations-room.webp') }}"
                    alt="{{ $copy['company_image_alt'] }}"
                    width="1674"
                    height="941"
                    loading="lazy"
                >
            </figure>
        </div>
    </section>

    {{-- Mission, vision et valeurs --}}
    <section class="about-purpose" aria-label="{{ $copy['identity_trio']['label'] }}">
        <div class="about-purpose__inner">
            <div class="about-purpose__panel">
                <article class="about-purpose__item public-scroll-reveal public-lift-card" data-public-reveal>
                    <span class="about-purpose__icon" aria-hidden="true">
                        <x-public.icon name="target" :size="41" stroke-width="1.8" />
                    </span>
                    <div>
                        <h2>{{ $copy['identity_trio']['mission_title'] }}</h2>
                        <p>{{ $copy['identity_trio']['mission_body'] }}</p>
                    </div>
                </article>

                <article class="about-purpose__item public-scroll-reveal public-scroll-reveal-delay-1 public-lift-card" data-public-reveal>
                    <span class="about-purpose__icon" aria-hidden="true">
                        <x-public.icon name="eye" :size="43" stroke-width="1.8" />
                    </span>
                    <div>
                        <h2>{{ $copy['identity_trio']['vision_title'] }}</h2>
                        <p>{{ $copy['identity_trio']['vision_body'] }}</p>
                    </div>
                </article>

                <article class="about-purpose__item about-purpose__item--values public-scroll-reveal public-scroll-reveal-delay-2 public-lift-card" data-public-reveal>
                    <span class="about-purpose__icon" aria-hidden="true">
                        <x-public.icon name="gem" :size="42" stroke-width="1.8" />
                    </span>
                    <div>
                        <h2>{{ $copy['identity_trio']['values_title'] }}</h2>
                        <ul>
                            @foreach ($copy['identity_trio']['values'] as $value)
                                <li>
                                    <x-public.icon name="check" :size="18" stroke-width="2.8" />
                                    <span>{{ $value }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </article>
            </div>
        </div>
    </section>

    {{-- Notre expertise --}}
    <section id="organisation" class="about-expertise scroll-mt-28" aria-labelledby="about-expertise-title">
        <div class="about-expertise__inner">
            <div class="about-expertise__copy public-scroll-reveal" data-public-reveal>
                <p class="about-expertise__eyebrow">{{ $copy['expertise_block']['eyebrow'] }}</p>
                <h2 id="about-expertise-title">{{ $organisationTitle }}</h2>

                <ul class="about-expertise__pillars" aria-label="{{ $copy['expertise_block']['eyebrow'] }}">
                    @foreach ($copy['expertise_block']['pillars'] as $index => $pillar)
                        <li class="about-expertise__pillar public-scroll-reveal public-scroll-reveal-delay-{{ min($index + 1, 3) }}" data-public-reveal>
                            <span class="about-expertise__icon" aria-hidden="true">
                                <x-public.icon :name="$pillar['icon']" :size="36" stroke-width="1.8" />
                            </span>
                            <h3>{{ $pillar['title'] }}</h3>
                        </li>
                    @endforeach
                </ul>
            </div>

            <figure class="about-expertise__media public-scroll-reveal public-scroll-reveal-delay-1 public-media-zoom" data-public-reveal>
                <img
                    src="{{ asset('images/content/about/road-ecosystem.webp') }}"
                    alt="{{ $copy['expertise_block']['image_alt'] }}"
                    width="1774"
                    height="887"
                    loading="lazy"
                >
            </figure>
        </div>
    </section>

    {{-- Notre histoire --}}
    <section id="history" class="about-history scroll-mt-28" aria-labelledby="about-history-title">
        <div class="about-history__inner">
            <header class="about-history__intro public-scroll-reveal" data-public-reveal>
                <h2 id="about-history-title">{{ $historyTitle }}</h2>
                <p>{{ $historyBody }}</p>
            </header>

            <ol class="about-history__timeline" aria-label="{{ $copy['history_block']['timeline_label'] }}">
                @foreach ($historyMilestones as $index => $milestone)
                    <li class="about-history__milestone public-scroll-reveal public-scroll-reveal-delay-{{ min($index, 3) }}" data-public-reveal>
                        <span class="about-history__icon" aria-hidden="true">
                            <x-public.icon :name="$milestone['icon']" :size="32" stroke-width="1.85" />
                        </span>
                        <span class="about-history__dot" aria-hidden="true"></span>
                        <div class="about-history__details">
                            <time class="about-history__period">{{ $milestone['period'] }}</time>
                            <p>{{ $milestone['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- PROOFTAG-CATIS en chiffres --}}
    <section class="about-stats" aria-labelledby="about-stats-title">
        <div class="about-stats__inner">
            <header class="about-stats__heading public-scroll-reveal" data-public-reveal>
                <span aria-hidden="true"></span>
                <h2 id="about-stats-title">{{ $copy['stats_block']['title'] }}</h2>
            </header>

            <ul class="about-stats__grid">
                @foreach ($statisticsItems as $index => $stat)
                    <li class="about-stats__item public-scroll-reveal public-scroll-reveal-delay-{{ min($index, 3) }}" data-public-reveal>
                        <span class="about-stats__icon" aria-hidden="true">
                            <x-public.icon :name="$stat['icon']" :size="38" stroke-width="1.8" />
                        </span>
                        <div class="about-stats__content">
                            <strong>
                                @if (($stat['source'] ?? null) === 'active_centres')
                                    {{ number_format($active_centres_count, 0, ',', ' ') }}
                                @else
                                    {{ $stat['value'] ?? '—' }}
                                @endif
                            </strong>
                            <p>{{ $stat['label'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Équipe --}}
    <section id="team" class="about-catalog scroll-mt-28" aria-labelledby="about-team-title">
        <div class="about-catalog__inner">
            <div data-public-reveal class="about-catalog__intro public-scroll-reveal">
                <p class="about-catalog__eyebrow">{{ $teamCopy['eyebrow'] }}</p>
                <h2 id="about-team-title" class="about-catalog__title">
                    {{ $teamTitle }}
                </h2>
                <p class="about-catalog__lede">{{ $teamLede }}</p>
            </div>

            @if ($members->isEmpty())
                <div class="about-catalog__empty" data-about-team-empty>
                    <h3>{{ $copy['team_empty_title'] }}</h3>
                    <p>{{ $copy['team_empty_body'] }}</p>
                </div>
            @else
                @if (filled($teamBannerUrl))
                    <div data-public-reveal class="about-team-banner public-scroll-reveal">
                        <img
                            src="{{ $teamBannerUrl }}"
                            alt="{{ $teamBannerAlt }}"
                            class="aspect-[21/9] w-full object-cover object-center medium:aspect-[2.4/1]"
                            width="1400"
                            height="580"
                            loading="lazy"
                        >
                    </div>
                @endif

                <ul class="about-team-grid" data-about-team data-count="{{ $members->count() }}">
                    @foreach ($members as $index => $member)
                        @php
                            $translation = $member->translationFor($locale);
                            $photo = $member->getFirstMediaUrl('images');
                            $nameParts = preg_split('/\s+/u', trim($member->full_name)) ?: [];
                            $initials = mb_strtoupper(
                                mb_substr((string) ($nameParts[0] ?? '?'), 0, 1)
                                .mb_substr((string) ($nameParts[count($nameParts) - 1] ?? ''), 0, 1)
                            );
                        @endphp
                        <li data-public-reveal class="public-scroll-reveal public-scroll-reveal-delay-{{ min($index + 1, 3) }}">
                            <article class="about-person-card public-lift-card">
                                <div class="about-person-card__media">
                                    @if (filled($photo))
                                        <img
                                            src="{{ $photo }}"
                                            alt="{{ $member->full_name }}"
                                            class="h-full w-full object-cover object-top"
                                            loading="lazy"
                                        >
                                    @else
                                        <div class="about-person-card__initials-wrap">
                                            <span class="about-person-card__initials">
                                                {{ $initials }}
                                            </span>
                                        </div>
                                    @endif
                                </div>
                                <div class="about-person-card__body">
                                    <h3>{{ $member->full_name }}</h3>
                                    @if (filled($translation?->title))
                                        <p class="about-person-card__role">{{ $translation->title }}</p>
                                    @endif
                                    @if (filled($translation?->bio))
                                        <p class="about-person-card__bio">{{ $translation->bio }}</p>
                                    @endif
                                </div>
                            </article>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    {{-- Partenaires --}}
    <section id="partners" class="about-catalog about-catalog--tinted scroll-mt-28" aria-labelledby="about-partners-title">
        <div class="about-catalog__inner">
            <div data-public-reveal class="about-catalog__intro public-scroll-reveal">
                <p class="about-catalog__eyebrow">{{ $partnersCopy['eyebrow'] }}</p>
                <h2 id="about-partners-title" class="about-catalog__title">
                    {{ $partnersTitle }}
                </h2>
                <p class="about-catalog__lede">{{ $partnersLede }}</p>
            </div>

            @if ($partners->isEmpty())
                <div class="about-catalog__empty" data-about-partners-empty>
                    <h3>{{ $copy['partners_empty_title'] }}</h3>
                    <p>{{ $copy['partners_empty_body'] }}</p>
                </div>
            @else
                <ul class="about-partner-list" data-about-partners data-count="{{ $partners->count() }}">
                    @foreach ($partners as $index => $partner)
                        @php
                            $translation = $partner->translationFor($locale);
                            $logo = $partner->getFirstMediaUrl('images');
                            $href = filled($partner->url) ? $partner->url : null;
                        @endphp
                        <li data-public-reveal class="public-scroll-reveal public-scroll-reveal-delay-{{ min($index + 1, 3) }}">
                            <article class="about-partner-card public-lift-card">
                                <div class="about-partner-card__logo">
                                    @if (filled($logo))
                                        <img
                                            src="{{ $logo }}"
                                            alt="{{ $partner->name }}"
                                            class="absolute inset-4 h-[calc(100%-2rem)] w-[calc(100%-2rem)] object-contain"
                                            loading="lazy"
                                        >
                                    @else
                                        <span class="public-icon-well public-icon-well--soft absolute top-1/2 left-1/2 size-16 -translate-x-1/2 -translate-y-1/2 rounded-xl">
                                            <x-public.icon name="building-2" :size="28" stroke-width="1.75" />
                                        </span>
                                    @endif
                                </div>
                                <div class="about-partner-card__body">
                                    <h3>{{ $partner->name }}</h3>
                                    @if (filled($translation?->blurb))
                                        <p>{{ $translation->blurb }}</p>
                                    @endif
                                    @if ($href)
                                        <a href="{{ $href }}" class="about-partner-card__link" rel="noopener noreferrer" target="_blank">
                                            {{ $locale === 'en' ? 'Visit partner website' : 'Visiter le site du partenaire' }}
                                            <x-public.icon name="external-link" :size="16" stroke-width="1.8" />
                                        </a>
                                    @endif
                                </div>
                            </article>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    {{-- Carrières --}}
    <section id="careers" class="about-catalog scroll-mt-28" aria-labelledby="about-careers-title">
        <div class="about-catalog__inner">
            <div data-public-reveal class="about-catalog__intro public-scroll-reveal">
                <p class="about-catalog__eyebrow">{{ $careersCopy['eyebrow'] }}</p>
                <h2 id="about-careers-title" class="about-catalog__title">
                    {{ $careersTitle }}
                </h2>
                <p class="about-catalog__lede">{{ $careersLede }}</p>
            </div>

            <ul class="about-career-pillars">
                @foreach ($careersCopy['pillars'] as $pillar)
                    <li data-public-reveal class="about-career-pillar public-scroll-reveal public-lift-card">
                        <span class="about-career-pillar__icon">
                            <x-public.icon :name="$pillar['icon']" :size="20" stroke-width="1.75" />
                        </span>
                        <h3>{{ $pillar['title'] }}</h3>
                        <p>{{ $pillar['body'] }}</p>
                    </li>
                @endforeach
            </ul>

            @if ($careers->isEmpty())
                <div class="about-catalog__empty" data-careers-empty>
                    <h3>{{ $copy['careers_empty_title'] }}</h3>
                    <p>{{ $copy['careers_empty_body'] }}</p>
                </div>
            @else
                <ul class="about-career-list" data-careers-list data-count="{{ $careers->count() }}">
                    @foreach ($careers as $index => $career)
                        @php
                            $translation = $career->translationFor($locale);
                            $careerTitle = $translation?->title ?: $careerCopy['fallback_title'];
                            $href = \App\Support\PublicPath::for($career, $locale);
                            $kindLabel = $careerCopy['kinds'][$career->kind->value] ?? $career->kind->value;
                            $closed = $career->isClosed();
                            $body = \App\Support\BodyContent::toForm($translation?->body);
                            $summary = filled($body)
                                ? \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $body)) ?? ''), 190)
                                : null;
                        @endphp
                        <li data-career-row data-public-reveal class="public-scroll-reveal public-scroll-reveal-delay-{{ min($index, 3) }}">
                            <article class="about-career-card public-lift-card">
                                <div class="about-career-card__icon" aria-hidden="true">
                                    <x-public.icon :name="$career->kind->value === 'internship' ? 'users' : 'clipboard-check'" :size="26" stroke-width="1.75" />
                                </div>
                                <div class="about-career-card__content">
                                    <div class="about-career-card__badges">
                                        <span class="about-career-card__kind">{{ $kindLabel }}</span>
                                        <span class="about-career-card__status {{ $closed ? 'is-closed' : 'is-open' }}">
                                            {{ $closed ? $careerCopy['closed'] : ($locale === 'en' ? 'Open' : 'Ouverte') }}
                                        </span>
                                    </div>
                                    <h3>
                                        @if ($href)
                                            <a href="{{ $href }}">{{ $careerTitle }}</a>
                                        @else
                                            {{ $careerTitle }}
                                        @endif
                                    </h3>
                                    @if (filled($summary))
                                        <p class="about-career-card__summary">{{ $summary }}</p>
                                    @endif
                                    <div class="about-career-card__footer">
                                        <p class="about-career-card__date">
                                            <x-public.icon name="calendar-days" :size="17" stroke-width="1.8" />
                                            @if ($closed)
                                                {{ $careerCopy['closed'] }}
                                            @elseif ($career->closes_at)
                                                {{ $careerCopy['closes_on'] }} {{ $career->closes_at->translatedFormat('d F Y') }}
                                            @else
                                                {{ $locale === 'en' ? 'Applications open' : 'Candidatures ouvertes' }}
                                            @endif
                                        </p>
                                        @if ($href)
                                            <a href="{{ $href }}" class="about-career-card__link">
                                                {{ $locale === 'en' ? 'View opening' : 'Voir l’offre' }}
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    @if ($code !== PageCode::About)

    {{-- Engagement --}}
    <section class="border-b border-line bg-white py-14 medium:py-16 wide:py-20" aria-labelledby="about-story-title">
        <div class="mx-auto grid max-w-site items-center gap-10 px-gutter-compact medium:px-gutter-medium wide:grid-cols-2 wide:gap-14">
            <div data-public-reveal class="public-scroll-reveal public-media-zoom overflow-hidden rounded-2xl shadow-soft">
                <img
                    src="{{ asset('images/content/about/story.jpg') }}"
                    alt=""
                    class="aspect-[4/3] w-full object-cover"
                    width="1400"
                    height="1050"
                    loading="lazy"
                >
            </div>
            <div data-public-reveal class="public-scroll-reveal public-scroll-reveal-delay-1">
                <p class="text-label font-bold tracking-label text-brand-azure-700 uppercase">{{ $copy['story_eyebrow'] }}</p>
                <h2 id="about-story-title" class="mt-3 text-heading-2-compact font-bold tracking-heading text-ink medium:text-heading-2">
                    {{ $copy['story_title'] }}
                </h2>
                <p class="mt-5 text-body-lg-compact leading-relaxed text-muted medium:text-body-lg">
                    {{ $copy['story_body'] }}
                </p>
                <x-public.link :href="$productsUrl" standalone class="mt-8 inline-flex items-center font-bold">
                    {{ $copy['cta_secondary'] }}
                    <x-public.icon name="arrow-right" :size="16" stroke-width="1.75" class="ml-1" />
                </x-public.link>
            </div>
        </div>
    </section>

    {{-- Valeurs --}}
    <section class="bg-white py-14 medium:py-16 wide:py-20" aria-labelledby="about-values-title">
        <div class="mx-auto max-w-site px-gutter-compact medium:px-gutter-medium">
            <div data-public-reveal class="public-scroll-reveal max-w-3xl">
                <p class="text-label font-bold tracking-label text-brand-azure-700 uppercase">{{ $copy['values_eyebrow'] }}</p>
                <h2 id="about-values-title" class="mt-3 text-heading-2-compact font-bold tracking-heading text-ink medium:text-heading-2">
                    {{ $copy['values_title'] }}
                </h2>
                <p class="mt-4 text-body-lg-compact font-semibold text-brand-azure-700 medium:text-body-lg">
                    {{ $copy['values_lede'] }}
                </p>
            </div>

            <ul class="mt-10 grid gap-5 medium:grid-cols-2 wide:grid-cols-4">
                @foreach ($copy['values'] as $value)
                    <li data-public-reveal class="public-scroll-reveal public-lift-card rounded-2xl border border-line bg-surface-subtle p-6">
                        <span class="public-icon-well public-icon-well--cyan size-12 rounded-xl">
                            <x-public.icon :name="$value['icon']" :size="22" stroke-width="1.75" />
                        </span>
                        <h3 class="mt-5 text-sm font-bold text-ink">{{ $value['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted">{{ $value['body'] }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    @if ($hubBlocks !== [])
        <section class="border-t border-line bg-white py-12 medium:py-14" aria-label="{{ $title }}">
            <div class="mx-auto max-w-3xl px-gutter-compact medium:px-gutter-medium">
                <x-public.content-blocks :blocks="$hubBlocks" :related-products="$related_products" />
            </div>
        </section>
    @endif
    @endif
</x-layouts.public>

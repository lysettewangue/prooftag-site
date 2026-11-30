<?php

declare(strict_types=1);

namespace App\Queries;

use App\Enums\PageCode;
use App\Models\Career;
use App\Models\InspectionCentre;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Product;
use App\Models\TeamMember;
use App\Services\Seo\SeoMeta;
use App\Services\Seo\SeoMetaResolver;
use App\Support\PublicPath;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

final class CorporatePageQuery
{
    /**
     * @var list<PageCode>
     */
    public const ABOUT_SECTION = [
        PageCode::About,
        PageCode::Organisation,
        PageCode::History,
        PageCode::Team,
        PageCode::Partners,
        PageCode::Careers,
    ];

    public function __construct(
        private readonly SeoMetaResolver $seo,
        private readonly TeamCatalog $team,
        private readonly PartnerCatalog $partners,
        private readonly CareerCatalog $careers,
        private readonly ProductCatalog $products,
    ) {}

    /**
     * @return array{
     *     page: Page,
     *     code: PageCode,
     *     title: string,
     *     blocks: list<array<string, mixed>>,
     *     seo: SeoMeta,
     *     breadcrumbs: list<array{label: string, url: string|null}>,
     *     section_links: list<array{label: string, url: string, active: bool}>,
     *     section_pages: SupportCollection<string, Page>,
     *     members: Collection<int, TeamMember>,
     *     partners: Collection<int, Partner>,
     *     careers: Collection<int, Career>,
     *     related_products: Collection<int, Product>,
     *     active_centres_count: int
     * }
     */
    public function forCode(PageCode $code, string $locale): array
    {
        $sectionPages = $this->sectionPages($locale);
        $page = $sectionPages->get($code->value);

        if (! $page instanceof Page) {
            abort(404);
        }

        $translation = $page->translationFor($locale);
        $title = is_object($translation) && filled($translation->title)
            ? (string) $translation->title
            : $code->titles()[$locale];
        /** @var list<array<string, mixed>> $blocks */
        $blocks = is_object($translation) && is_array($translation->blocks)
            ? $translation->blocks
            : [];

        return [
            'page' => $page,
            'code' => $code,
            'title' => $title,
            'blocks' => $blocks,
            'seo' => $this->seo->forModel($page, $locale),
            'breadcrumbs' => $this->breadcrumbs($code, $locale, $title, $sectionPages),
            'section_links' => $this->sectionLinks($locale, $code, $sectionPages),
            'section_pages' => $sectionPages,
            'members' => in_array($code, [PageCode::About, PageCode::Team], true)
                ? $this->team->publishedForLocale($locale)
                : new Collection,
            'partners' => in_array($code, [PageCode::About, PageCode::Partners], true)
                ? $this->partners->publishedForLocale($locale)
                : new Collection,
            'careers' => in_array($code, [PageCode::About, PageCode::Careers], true)
                ? $this->careers->publishedForLocale($locale)
                : new Collection,
            'related_products' => $this->products->publishedForLocale($locale),
            'active_centres_count' => InspectionCentre::query()
                ->publiclyListed()
                ->forLocale($locale)
                ->count(),
        ];
    }

    /**
     * @return list<array{label: string, url: string|null}>
     */
    private function breadcrumbs(
        PageCode $code,
        string $locale,
        string $title,
        SupportCollection $sectionPages,
    ): array
    {
        if ($code === PageCode::About) {
            return [
                ['label' => $title, 'url' => null],
            ];
        }

        $about = $sectionPages->get(PageCode::About->value);
        $aboutTitle = $about?->translationFor($locale)?->title
            ?: PageCode::About->titles()[$locale];
        $aboutUrl = $about instanceof Page
            ? PublicPath::for($about, $locale)
            : PublicPath::localized($locale, PageCode::About->slugs()[$locale]);

        return [
            ['label' => (string) $aboutTitle, 'url' => $aboutUrl],
            ['label' => $title, 'url' => null],
        ];
    }

    /**
     * @return list<array{label: string, url: string, active: bool}>
     */
    private function sectionLinks(
        string $locale,
        PageCode $current,
        SupportCollection $sectionPages,
    ): array
    {
        $links = [];

        foreach (self::ABOUT_SECTION as $code) {
            if ($code === PageCode::About) {
                continue;
            }

            $page = $sectionPages->get($code->value);

            if (! $page instanceof Page) {
                continue;
            }

            $url = PublicPath::for($page, $locale);

            if ($url === null) {
                continue;
            }

            $label = $page->translationFor($locale)?->title ?: $code->titles()[$locale];

            $links[] = [
                'label' => (string) $label,
                'url' => $url,
                'active' => $code === $current,
            ];
        }

        return $links;
    }

    /**
     * @return SupportCollection<string, Page>
     */
    private function sectionPages(string $locale): SupportCollection
    {
        return Page::query()
            ->whereIn('code', array_map(
                static fn (PageCode $code): string => $code->value,
                self::ABOUT_SECTION,
            ))
            ->publiclyVisible(now())
            ->forLocale($locale)
            ->with([
                'translations' => fn ($query) => $query->where('locale', $locale),
                'media',
            ])
            ->get()
            ->keyBy(static fn (Page $page): string => $page->code->value);
    }
}

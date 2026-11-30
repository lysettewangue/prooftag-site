<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\PageCode;
use App\Filament\Resources\Careers\CareerResource;
use App\Filament\Resources\Partners\PartnerResource;
use App\Filament\Resources\SitePages\SitePageResource;
use App\Filament\Resources\TeamMembers\TeamMemberResource;
use App\Filament\Support\TeamBannerAction;
use App\Models\Career;
use App\Models\Page as PageModel;
use App\Models\Partner;
use App\Models\TeamMember;
use App\Support\CmsPublicUrl;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

final class AboutOverview extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedInformationCircle;

    protected static string|\UnitEnum|null $navigationGroup = 'À propos';

    protected static ?string $navigationLabel = 'Vue d’ensemble';

    protected static ?string $title = 'Gestion de la page À propos';

    protected static ?string $slug = 'about-overview';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.about-overview';

    public static function canAccess(): bool
    {
        return SitePageResource::canViewAny();
    }

    public function getSubheading(): string
    {
        return 'Retrouvez ici toutes les sections qui composent la page publique À propos.';
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            TeamBannerAction::make(),
            Action::make('viewAboutPage')
                ->label('Voir la page À propos')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(url('/a-propos'), shouldOpenInNewTab: true),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var Collection<string, PageModel> $pages */
        $pages = PageModel::query()
            ->whereIn('code', [
                PageCode::About->value,
                PageCode::Organisation->value,
                PageCode::History->value,
                PageCode::Team->value,
                PageCode::Partners->value,
                PageCode::Careers->value,
            ])
            ->with('translations')
            ->get()
            ->keyBy(fn (PageModel $page): string => $page->code->value);

        $pageCard = function (PageCode $code, string $label, string $description, string $anchor) use ($pages): array {
            $record = $pages->get($code->value);

            return [
                'label' => $label,
                'description' => $description,
                'status' => $record?->publication_status->value ?? 'missing',
                'status_label' => $record?->publication_status->label() ?? 'Indisponible',
                'manage_url' => $record instanceof PageModel
                    ? SitePageResource::getUrl('edit', ['record' => $record])
                    : SitePageResource::getUrl('index'),
                'site_url' => $record instanceof PageModel
                    ? (CmsPublicUrl::forRecord($record) ?? url('/a-propos#'.$anchor))
                    : null,
            ];
        };

        return [
            'pageCards' => [
                $pageCard(PageCode::About, 'Présentation générale', 'Titre, introduction et référencement de la page.', 'main-content'),
                $pageCard(PageCode::Organisation, 'Organisation', 'Présentation du savoir-faire et de l’organisation.', 'organisation'),
                $pageCard(PageCode::History, 'Historique', 'Introduction et chronologie de l’entreprise.', 'history'),
            ],
            'catalogCards' => [
                [
                    'label' => 'Équipe',
                    'description' => 'Profils et fonctions affichés dans les cartes de l’équipe.',
                    'total' => TeamMember::query()->count(),
                    'published' => TeamMember::query()->publiclyVisible(now())->forLocale('fr')->count(),
                    'manage_url' => TeamMemberResource::getUrl('index'),
                    'site_url' => url('/a-propos#team'),
                ],
                [
                    'label' => 'Partenaires',
                    'description' => 'Logos, présentations et liens des partenaires.',
                    'total' => Partner::query()->count(),
                    'published' => Partner::query()->publiclyVisible(now())->forLocale('fr')->count(),
                    'manage_url' => PartnerResource::getUrl('index'),
                    'site_url' => url('/a-propos#partners'),
                ],
                [
                    'label' => 'Carrières',
                    'description' => 'Offres d’emploi et de stage visibles sur la page.',
                    'total' => Career::query()->count(),
                    'published' => Career::query()->publiclyVisible(now())->forLocale('fr')->count(),
                    'manage_url' => CareerResource::getUrl('index'),
                    'site_url' => url('/a-propos#careers'),
                ],
            ],
        ];
    }
}

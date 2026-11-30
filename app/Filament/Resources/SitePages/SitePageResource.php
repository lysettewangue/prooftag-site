<?php

declare(strict_types=1);

namespace App\Filament\Resources\SitePages;

use App\Enums\Locale;
use App\Enums\PageCode;
use App\Enums\PublicationStatus;
use App\Enums\StaffPermission;
use App\Enums\StaffRole;
use App\Filament\Pages\AboutOverview;
use App\Filament\Pages\ContactOverview;
use App\Filament\Pages\HomeOverview;
use App\Filament\Resources\Careers\CareerResource;
use App\Filament\Resources\Partners\PartnerResource;
use App\Filament\Resources\SitePages\Pages\EditSitePage;
use App\Filament\Resources\SitePages\Pages\ListSitePages;
use App\Filament\Resources\TeamMembers\TeamMemberResource;
use App\Filament\Support\AuthorizesCmsResource;
use App\Filament\Support\ContentBlockBuilder;
use App\Filament\Support\ForbidsCreateAndDelete;
use App\Filament\Support\LocaleTabs;
use App\Models\Page;
use App\Models\User;
use App\Support\CmsPublicUrl;
use App\Support\StaffAccess;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class SitePageResource extends Resource
{
    use AuthorizesCmsResource;
    use ForbidsCreateAndDelete;

    protected static ?string $model = Page::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static string|\UnitEnum|null $navigationGroup = 'Contenu du site';

    protected static ?string $navigationLabel = 'Pages du site';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'pages';

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return false;
        }

        return StaffAccess::canUpdateCommunications($user)
            || StaffAccess::can($user, StaffPermission::Translate)
            || $user->hasRole(StaffRole::ReviewerPublisher->value);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Emplacement sur le site')
                ->description(fn (?Page $record): string => self::scopeDescription($record))
                ->schema([
                    TextInput::make('code')
                        ->disabled()
                        ->label('Page ou section')
                        ->formatStateUsing(function (PageCode|string|null $state): string {
                            $code = $state instanceof PageCode ? $state : PageCode::tryFrom((string) $state);

                            return $code?->titles()['fr'] ?? (string) $state;
                        }),
                    TextInput::make('publication_status')
                        ->disabled()
                        ->label('État de publication')
                        ->formatStateUsing(function (PublicationStatus|string|null $state): string {
                            $status = $state instanceof PublicationStatus
                                ? $state
                                : PublicationStatus::tryFrom((string) $state);

                            return $status?->label() ?? (string) $state;
                        }),
                ]),
            LocaleTabs::make(fn (string $locale): array => [
                TextInput::make("translations.{$locale}.slug")->disabled()->label('Slug'),
                TextInput::make("translations.{$locale}.title")
                    ->required($locale === Locale::French->value)
                    ->label('Titre'),
                Section::make('Bannière principale')
                    ->description('Ces textes apparaissent dans la grande bannière de l’accueil. Le diaporama et le design restent protégés.')
                    ->schema([
                        TextInput::make("translations.{$locale}.home.hero_eyebrow")->label('Sur-titre')->required(),
                        TextInput::make("translations.{$locale}.home.hero_title")->label('Titre principal')->required()->columnSpanFull(),
                        Textarea::make("translations.{$locale}.home.hero_body")->label('Introduction')->required()->rows(3)->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->visible(fn (?Page $record): bool => self::isHome($record)),
                Section::make('Introductions des sections')
                    ->description('Les cartes elles-mêmes viennent automatiquement des modules correspondants.')
                    ->schema([
                        TextInput::make("translations.{$locale}.home.products_title")->label('Titre — Produits')->required(),
                        Textarea::make("translations.{$locale}.home.products_body")->label('Introduction — Produits')->required()->rows(2),
                        TextInput::make("translations.{$locale}.home.expertises_title")->label('Titre — Expertises')->required(),
                        Textarea::make("translations.{$locale}.home.expertises_body")->label('Introduction — Expertises')->required()->rows(2),
                        TextInput::make("translations.{$locale}.home.process_title")->label('Titre — Contrôle technique')->required(),
                        Textarea::make("translations.{$locale}.home.process_body")->label('Introduction — Contrôle technique')->required()->rows(2),
                        TextInput::make("translations.{$locale}.home.centres_title")->label('Titre — Centres')->required(),
                        Textarea::make("translations.{$locale}.home.centres_body")->label('Introduction — Centres')->required()->rows(2),
                        TextInput::make("translations.{$locale}.home.news_title")->label('Titre — Actualités')->required(),
                        Textarea::make("translations.{$locale}.home.news_body")->label('Introduction — Actualités')->required()->rows(2),
                    ])
                    ->columns(2)
                    ->visible(fn (?Page $record): bool => self::isHome($record)),
                Section::make('Textes visibles sur la page Contact')
                    ->description('Les coordonnées, horaires et réseaux sociaux restent gérés dans « Paramètres du site ». Ces champs modifient uniquement les introductions visibles, sans changer la mise en page.')
                    ->schema([
                        Textarea::make("translations.{$locale}.contact.hero_body")
                            ->label('Introduction de la bannière')
                            ->required()
                            ->rows(3)
                            ->columnSpanFull(),
                        Textarea::make("translations.{$locale}.contact.details_body")
                            ->label('Introduction des coordonnées')
                            ->required()
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->visible(fn (?Page $record): bool => self::isContact($record)),
                ContentBlockBuilder::make("translations.{$locale}.blocks")
                    ->hidden(fn (?Page $record): bool => self::isHome($record) || self::isContact($record)),
                TextInput::make("translations.{$locale}.meta_title")->label('Titre SEO'),
                Textarea::make("translations.{$locale}.meta_description")->label('Description SEO'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(fn (Page $record): string => static::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('code')
                    ->badge()
                    ->label('Page')
                    ->formatStateUsing(function (PageCode|string|null $state): string {
                        $code = $state instanceof PageCode ? $state : PageCode::tryFrom((string) $state);

                        return $code?->titles()['fr'] ?? (string) $state;
                    }),
                TextColumn::make('title')
                    ->label('Titre')
                    ->getStateUsing(function (Page $record): string {
                        $translation = $record->translationFor('fr');

                        return is_object($translation) && isset($translation->title)
                            ? (string) $translation->title
                            : '—';
                    }),
                TextColumn::make('scope')
                    ->label('Ce que cette fiche modifie')
                    ->getStateUsing(fn (Page $record): string => self::scopeLabel($record))
                    ->wrap(),
                TextColumn::make('public_destination')
                    ->label('Emplacement public')
                    ->getStateUsing(fn (Page $record): string => CmsPublicUrl::destinationForRecord($record) ?? '—')
                    ->copyable(),
                TextColumn::make('publication_status')
                    ->badge()
                    ->label('Publication')
                    ->formatStateUsing(function (PublicationStatus|string|null $state): string {
                        $status = $state instanceof PublicationStatus
                            ? $state
                            : PublicationStatus::tryFrom((string) $state);

                        return $status?->label() ?? (string) $state;
                    }),
            ])
            ->recordActions([
                EditAction::make()->label('Modifier les textes'),
                Action::make('manageModule')
                    ->label(fn (Page $record): string => self::moduleActionLabel($record))
                    ->icon(Heroicon::OutlinedSquares2x2)
                    ->color('gray')
                    ->url(fn (Page $record): ?string => self::moduleUrl($record))
                    ->visible(fn (Page $record): bool => self::moduleUrl($record) !== null),
                Action::make('viewOnSite')
                    ->label('Voir sur le site')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Page $record): ?string => CmsPublicUrl::forRecord($record), shouldOpenInNewTab: true)
                    ->visible(fn (Page $record): bool => CmsPublicUrl::forRecord($record) !== null),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with('translations')
                ->where('code', '!=', PageCode::TechnicalInspection)
                ->orderBy('id'));
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('code', '!=', PageCode::TechnicalInspection);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSitePages::route('/'),
            'edit' => EditSitePage::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return 'page';
    }

    public static function getPluralModelLabel(): string
    {
        return 'pages';
    }

    private static function isHome(?Page $record): bool
    {
        if (! $record instanceof Page) {
            return false;
        }

        $code = $record->code instanceof PageCode
            ? $record->code
            : PageCode::tryFrom((string) $record->code);

        return $code === PageCode::Home;
    }

    private static function isContact(?Page $record): bool
    {
        return self::codeFor($record) === PageCode::Contact;
    }

    private static function codeFor(?Page $record): ?PageCode
    {
        if (! $record instanceof Page) {
            return null;
        }

        return $record->code instanceof PageCode
            ? $record->code
            : PageCode::tryFrom((string) $record->code);
    }

    private static function scopeDescription(?Page $record): string
    {
        $label = $record instanceof Page ? self::scopeLabel($record) : 'les textes éditoriaux de la page';

        return "Cette fiche contrôle {$label}. La structure, les couleurs et la mise en page publique restent protégées.";
    }

    private static function scopeLabel(Page $record): string
    {
        return match (self::codeFor($record)) {
            PageCode::Home => 'la bannière et les introductions de l’accueil',
            PageCode::About => 'la présentation générale de la page À propos',
            PageCode::Organisation => 'le titre et la présentation de la section Organisation',
            PageCode::History => 'l’introduction et la chronologie de l’entreprise',
            PageCode::Team => 'le titre et l’introduction de la section Équipe',
            PageCode::Partners => 'le titre et l’introduction de la section Partenaires',
            PageCode::Careers => 'le titre et l’introduction de la section Carrières',
            PageCode::Contact => 'les introductions et le référencement de la page Contact',
            PageCode::LegalNotice => 'le contenu des mentions légales',
            PageCode::Privacy => 'le contenu de la politique de confidentialité',
            default => 'les textes et le référencement de cette page',
        };
    }

    private static function moduleUrl(Page $record): ?string
    {
        return match (self::codeFor($record)) {
            PageCode::Home => HomeOverview::getUrl(),
            PageCode::About, PageCode::Organisation, PageCode::History => AboutOverview::getUrl(),
            PageCode::Team => TeamMemberResource::getUrl('index'),
            PageCode::Partners => PartnerResource::getUrl('index'),
            PageCode::Careers => CareerResource::getUrl('index'),
            PageCode::Contact => ContactOverview::getUrl(),
            default => null,
        };
    }

    private static function moduleActionLabel(Page $record): string
    {
        return match (self::codeFor($record)) {
            PageCode::Home => 'Vue d’ensemble de l’accueil',
            PageCode::About, PageCode::Organisation, PageCode::History => 'Vue d’ensemble À propos',
            PageCode::Team => 'Gérer les membres',
            PageCode::Partners => 'Gérer les partenaires',
            PageCode::Careers => 'Gérer les offres',
            PageCode::Contact => 'Voir les messages reçus',
            default => 'Ouvrir le module associé',
        };
    }

}

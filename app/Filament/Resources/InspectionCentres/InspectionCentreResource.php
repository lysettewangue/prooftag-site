<?php

declare(strict_types=1);

namespace App\Filament\Resources\InspectionCentres;

use App\Enums\CentreVerificationStatus;
use App\Enums\Locale;
use App\Filament\Resources\InspectionCentres\Pages\CreateInspectionCentre;
use App\Filament\Resources\InspectionCentres\Pages\EditInspectionCentre;
use App\Filament\Resources\InspectionCentres\Pages\ListInspectionCentres;
use App\Filament\Support\AuthorizesCmsResource;
use App\Filament\Support\LocaleTabs;
use App\Models\InspectionCentre;
use App\Models\Region;
use App\Support\CentreVisual;
use App\Support\CmsPublicUrl;
use App\Support\ContentCache;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

final class InspectionCentreResource extends Resource
{
    use AuthorizesCmsResource;

    protected static ?string $model = InspectionCentre::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|\UnitEnum|null $navigationGroup = 'Centres';

    protected static ?string $navigationLabel = 'Annuaire';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'centres';

    public static function canEdit(Model $record): bool
    {
        return self::can('update', $record)
            || self::can('translate', $record)
            || self::can('verify', $record);
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function canForceDelete(Model $record): bool
    {
        return false;
    }

    public static function canForceDeleteAny(): bool
    {
        return false;
    }

    public static function canRestore(Model $record): bool
    {
        return false;
    }

    public static function canRestoreAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Publication et position')
                ->description('Un nouveau centre reste hors ligne jusqu’à sa vérification. Sa position détermine son ordre dans l’annuaire public.')
                ->schema([
                    TextInput::make('sort_order')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->required()
                        ->default(fn (): int => ((int) InspectionCentre::query()->max('sort_order')) + 1)
                        ->label('Position dans l’annuaire')
                        ->helperText('1 place le centre en premier. La liste peut aussi être réorganisée par glisser-déposer.'),
                    TextInput::make('verification_status')
                        ->disabled()
                        ->visibleOn('edit')
                        ->label('État de publication')
                        ->formatStateUsing(fn (CentreVerificationStatus|string|null $state): string => self::statusLabel($state)),
                    TextInput::make('last_verified_at')
                        ->disabled()
                        ->visibleOn('edit')
                        ->label('Dernière vérification'),
                ])->columns(3),
            Section::make('Identité et localisation')
                ->description('Ces informations alimentent la recherche, la carte et les cartes de l’annuaire.')
                ->schema([
                    Select::make('region_id')
                        ->label('Région')
                        ->options(fn (): array => self::regionOptions())
                        ->required()
                        ->searchable(),
                    TextInput::make('city')->required()->label('Ville ou commune'),
                    TextInput::make('operator_name')
                        ->required()
                        ->label('Exploitant officiel')
                        ->helperText('Nom administratif de l’opérateur. Le nom présenté au public se renseigne dans les onglets de langue.'),
                    TextInput::make('latitude')
                        ->numeric()
                        ->minValue(1.5)
                        ->maxValue(13.2)
                        ->step(0.0000001)
                        ->label('Latitude')
                        ->helperText('Facultatif : si le champ est vide, une coordonnée centrale est proposée automatiquement pour les villes reconnues.'),
                    TextInput::make('longitude')
                        ->numeric()
                        ->minValue(8.3)
                        ->maxValue(16.3)
                        ->step(0.0000001)
                        ->label('Longitude')
                        ->helperText('Pour un repère exact, renseignez les coordonnées GPS précises du centre.'),
                ])->columns(2),
            Section::make('Contact')
                ->description('Ces coordonnées peuvent être affichées dans l’annuaire. Ne publiez que des contacts destinés au public.')
                ->schema([
                    TextInput::make('phone')->tel()->label('Téléphone public'),
                    TextInput::make('email')->email()->label('E-mail public'),
                ])->columns(2),
            Section::make('Image du centre')
                ->description('L’image apparaît dans l’annuaire. Si aucune image n’est fournie, l’illustration générale du contrôle technique est conservée.')
                ->schema([
                    Placeholder::make('current_photo')
                        ->label('Image actuellement affichée')
                        ->visibleOn('edit')
                        ->content(fn (?InspectionCentre $record): HtmlString => self::imagePreview($record)),
                    FileUpload::make('photo')
                        ->label('Nouvelle image')
                        ->image()
                        ->storeFiles(false)
                        ->maxSize(8192)
                        ->maxFiles(1)
                        ->helperText('Format horizontal conseillé. Taille maximale : 8 Mo.'),
                    TextInput::make('photo_alt_fr')
                        ->label('Description de l’image (FR)')
                        ->required(fn (Get $get): bool => filled($get('photo'))),
                    TextInput::make('photo_alt_en')
                        ->label('Description de l’image (EN)')
                        ->required(fn (Get $get): bool => filled($get('photo'))),
                ])->columns(2),
            LocaleTabs::make(fn (string $locale): array => [
                TextInput::make("translations.{$locale}.slug")
                    ->label('Identifiant technique')
                    ->helperText('Généré automatiquement à partir du nom. Il n’ouvre pas une page individuelle.'),
                TextInput::make("translations.{$locale}.name")
                    ->required($locale === Locale::French->value)
                    ->label('Nom affiché au public'),
                TextInput::make("translations.{$locale}.address_line")->label('Adresse publique'),
                Textarea::make("translations.{$locale}.body")
                    ->label('Courte présentation')
                    ->helperText('Une à deux phrases utiles. Ce texte apparaît sur la carte du centre.')
                    ->rows(4)
                    ->columnSpanFull(),
                Textarea::make("translations.{$locale}.internal_notes")
                    ->label('Note interne — jamais publiée')
                    ->helperText('Traçabilité, source d’import ou remarque de vérification. Ce contenu reste exclusivement dans l’administration.')
                    ->rows(3)
                    ->columnSpanFull(),
                TextInput::make("translations.{$locale}.meta_title")->label('Titre SEO'),
                Textarea::make("translations.{$locale}.meta_description")->label('Description SEO')->rows(3),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')
                    ->label('Image')
                    ->getStateUsing(fn (InspectionCentre $record): string => CentreVisual::imageFor($record)),
                TextColumn::make('sort_order')->label('Ordre')->sortable(),
                TextColumn::make('name')
                    ->label('Nom')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('translations', fn (Builder $translations): Builder => $translations
                            ->where('locale', Locale::French->value)
                            ->where('name', 'like', "%{$search}%"));
                    })
                    ->getStateUsing(function (InspectionCentre $record): string {
                        $translation = $record->translationFor('fr');

                        return is_object($translation) && isset($translation->name)
                            ? (string) $translation->name
                            : (string) $record->operator_name;
                    }),
                TextColumn::make('city')->label('Ville')->searchable()->sortable(),
                TextColumn::make('region')
                    ->label('Région')
                    ->getStateUsing(function (InspectionCentre $record): string {
                        $region = $record->region;
                        $translation = $region instanceof Region ? $region->translationFor('fr') : null;

                        return is_object($translation) && isset($translation->name)
                            ? (string) $translation->name
                            : '—';
                    }),
                TextColumn::make('verification_status')
                    ->label('Statut')
                    ->badge()
                    ->formatStateUsing(fn (CentreVerificationStatus|string|null $state): string => self::statusLabel($state))
                    ->color(fn (CentreVerificationStatus|string|null $state): string => match (self::status($state)) {
                        CentreVerificationStatus::Active => 'success',
                        CentreVerificationStatus::TemporarilyUnavailable => 'warning',
                        CentreVerificationStatus::Archived => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('last_verified_at')->label('Vérifié le')->date('d/m/Y')->placeholder('—')->sortable(),
            ])
            ->filters([
                SelectFilter::make('region_id')
                    ->label('Région')
                    ->options(fn (): array => self::regionOptions()),
                SelectFilter::make('verification_status')
                    ->label('Statut')
                    ->options([
                        CentreVerificationStatus::Unverified->value => 'Non vérifié',
                        CentreVerificationStatus::Active->value => 'Actif',
                        CentreVerificationStatus::TemporarilyUnavailable->value => 'Indisponible',
                        CentreVerificationStatus::Archived->value => 'Archivé',
                    ]),
            ])
            ->recordActions([
                EditAction::make()->label('Modifier'),
                Action::make('viewOnSite')
                    ->label('Voir dans l’annuaire')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (InspectionCentre $record): ?string => CmsPublicUrl::forRecord($record), shouldOpenInNewTab: true)
                    ->visible(fn (InspectionCentre $record): bool => CmsPublicUrl::forRecord($record) !== null),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['translations', 'region.translations', 'media']))
            ->reorderable('sort_order')
            ->afterReordering(function (): void {
                ContentCache::flush();
            })
            ->defaultSort('sort_order')
            ->defaultPaginationPageOption(25);
    }

    private static function status(CentreVerificationStatus|string|null $state): ?CentreVerificationStatus
    {
        return $state instanceof CentreVerificationStatus
            ? $state
            : CentreVerificationStatus::tryFrom((string) $state);
    }

    private static function statusLabel(CentreVerificationStatus|string|null $state): string
    {
        return match (self::status($state)) {
            CentreVerificationStatus::Active => 'Publié',
            CentreVerificationStatus::TemporarilyUnavailable => 'Temporairement indisponible',
            CentreVerificationStatus::Archived => 'Archivé',
            default => 'À vérifier',
        };
    }

    private static function imagePreview(?InspectionCentre $record): HtmlString
    {
        if (! $record instanceof InspectionCentre) {
            return new HtmlString('');
        }

        return new HtmlString(sprintf(
            '<div class="editorial-cover-preview"><img src="%s" alt=""><span>%s</span></div>',
            e(CentreVisual::imageFor($record)),
            e($record->getFirstMediaUrl('images') !== '' ? 'Image personnalisée' : 'Illustration par défaut'),
        ));
    }

    /**
     * @return array<int, string>
     */
    public static function regionOptions(): array
    {
        return Region::query()
            ->with('translations')
            ->orderBy('id')
            ->get()
            ->mapWithKeys(function (Region $region): array {
                $translation = $region->translationFor('fr');
                $label = is_object($translation) && isset($translation->name)
                    ? (string) $translation->name
                    : (string) $region->code->value;

                return [$region->id => $label];
            })
            ->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInspectionCentres::route('/'),
            'create' => CreateInspectionCentre::route('/create'),
            'edit' => EditInspectionCentre::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return 'centre';
    }

    public static function getPluralModelLabel(): string
    {
        return 'centres';
    }
}

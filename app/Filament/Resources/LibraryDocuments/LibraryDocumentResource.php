<?php

declare(strict_types=1);

namespace App\Filament\Resources\LibraryDocuments;

use App\Enums\Locale;
use App\Enums\PublicationStatus;
use App\Enums\ResourceRegulatoryStatus;
use App\Filament\Resources\LibraryDocuments\Pages\CreateLibraryDocument;
use App\Filament\Resources\LibraryDocuments\Pages\EditLibraryDocument;
use App\Filament\Resources\LibraryDocuments\Pages\ListLibraryDocuments;
use App\Filament\Support\AuthorizesCmsResource;
use App\Filament\Support\LocaleTabs;
use App\Models\Product;
use App\Models\Resource as CmsResource;
use App\Support\CmsPublicUrl;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class LibraryDocumentResource extends Resource
{
    use AuthorizesCmsResource;

    protected static ?string $model = CmsResource::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|\UnitEnum|null $navigationGroup = 'Ressources';

    protected static ?string $navigationLabel = 'Documents';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'resources';

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function canForceDeleteAny(): bool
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
            Section::make('Présentation du document')
                ->description('Ces informations sont affichées sur la carte publique. Utilisez « Historique » pour un texte ancien toujours consultable ; la corbeille sert uniquement à retirer une fiche de l’administration.')
                ->schema([
                    Select::make('regulatory_status')
                        ->label('Statut réglementaire')
                        ->options([
                            ResourceRegulatoryStatus::Current->value => 'En vigueur',
                            ResourceRegulatoryStatus::Historical->value => 'Historique',
                            ResourceRegulatoryStatus::Archive->value => 'Archive',
                        ])
                        ->required(),
                    TextInput::make('authority')->label('Autorité'),
                    DatePicker::make('issued_on')->label('Date du document'),
                    Toggle::make('relates_to_ct')->label('Lié au contrôle technique')->default(false),
                    TextInput::make('sort_order')
                        ->label('Position dans la liste')
                        ->helperText('1 place le document en premier. Vous pourrez aussi réorganiser la liste par glisser-déposer.')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->required()
                        ->default(fn (): int => ((int) CmsResource::query()->max('sort_order')) + 1),
                    Select::make('product_ids')
                        ->label('Solutions associées')
                        ->multiple()
                        ->options(fn (): array => Product::query()->orderBy('sort_order')->pluck('public_name', 'id')->all()),
                    TextInput::make('publication_status')
                        ->disabled()
                        ->visibleOn('edit')
                        ->label('État de publication')
                        ->formatStateUsing(function (PublicationStatus|string|null $state): string {
                            $status = $state instanceof PublicationStatus
                                ? $state
                                : PublicationStatus::tryFrom((string) $state);

                            return $status?->label() ?? (string) $state;
                        }),
                ])
                ->columns(2),
            Section::make('PDF et source officielle')
                ->description('Le PDF est obligatoire avant publication. Lorsque le document existe sur un site officiel, ajoutez son adresse afin que le visiteur puisse aussi consulter la source.')
                ->schema([
                    Placeholder::make('current_document')
                        ->label('PDF actuellement enregistré')
                        ->visibleOn('edit')
                        ->content(fn (?CmsResource $record): string => $record?->getFirstMedia('documents')?->file_name ?: 'Aucun PDF enregistré'),
                    FileUpload::make('document')
                        ->label('Ajouter ou remplacer le PDF')
                        ->acceptedFileTypes(['application/pdf'])
                        ->storeFiles(false)
                        ->maxFiles(1)
                        ->maxSize(8192)
                        ->helperText('PDF uniquement, 8 Mo maximum. Sur une fiche existante, le nouveau fichier remplace l’ancien.'),
                    TextInput::make('source_url')
                        ->label('Adresse de la source officielle')
                        ->url()
                        ->placeholder('https://www.exemple-officiel.cm/document.pdf'),
                    TextInput::make('source_label_fr')
                        ->label('Texte du lien source (FR)')
                        ->maxLength(255)
                        ->placeholder('Consulter la source officielle'),
                    TextInput::make('source_label_en')
                        ->label('Texte du lien source (EN)')
                        ->maxLength(255)
                        ->placeholder('View the official source'),
                ])
                ->columns(2),
            LocaleTabs::make(fn (string $locale): array => [
                TextInput::make("translations.{$locale}.slug")
                    ->label('Adresse du document')
                    ->helperText('Identifiant utilisé dans le lien de téléchargement.'),
                TextInput::make("translations.{$locale}.title")
                    ->required($locale === Locale::French->value)
                    ->label('Titre public'),
                Textarea::make("translations.{$locale}.summary")
                    ->label('Résumé public')
                    ->helperText('Courte présentation affichée sous le titre de la carte.')
                    ->rows(4),
                TextInput::make("translations.{$locale}.meta_title")->label('Titre SEO'),
                Textarea::make("translations.{$locale}.meta_description")->label('Description SEO')->rows(3),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('sort_order')->label('#')->sortable(),
                TextColumn::make('title')
                    ->label('Titre')
                    ->getStateUsing(function (CmsResource $record): string {
                        $translation = $record->translationFor('fr');

                        return is_object($translation) && isset($translation->title)
                            ? (string) $translation->title
                            : '—';
                    }),
                TextColumn::make('regulatory_status')
                    ->label('Statut')
                    ->badge()
                    ->color(function (ResourceRegulatoryStatus|string|null $state): string {
                        $status = $state instanceof ResourceRegulatoryStatus
                            ? $state
                            : ResourceRegulatoryStatus::tryFrom((string) $state);

                        return match ($status) {
                            ResourceRegulatoryStatus::Current => 'success',
                            ResourceRegulatoryStatus::Historical => 'warning',
                            ResourceRegulatoryStatus::Archive => 'gray',
                            default => 'gray',
                        };
                    })
                    ->formatStateUsing(function (ResourceRegulatoryStatus|string|null $state): string {
                        $status = $state instanceof ResourceRegulatoryStatus
                            ? $state
                            : ResourceRegulatoryStatus::tryFrom((string) $state);

                        return match ($status) {
                            ResourceRegulatoryStatus::Current => 'En vigueur',
                            ResourceRegulatoryStatus::Historical => 'Historique',
                            ResourceRegulatoryStatus::Archive => 'Archive',
                            default => '—',
                        };
                    }),
                IconColumn::make('relates_to_ct')->boolean()->label('CT'),
                TextColumn::make('authority')
                    ->label('Autorité')
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('issued_on')
                    ->label('Date du document')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),
                IconColumn::make('pdf')
                    ->label('PDF')
                    ->boolean()
                    ->getStateUsing(fn (CmsResource $record): bool => $record->getFirstMedia('documents') !== null),
                TextColumn::make('publication_status')
                    ->badge()
                    ->label('Publication')
                    ->color(function (PublicationStatus|string|null $state): string {
                        $status = $state instanceof PublicationStatus
                            ? $state
                            : PublicationStatus::tryFrom((string) $state);

                        return match ($status) {
                            PublicationStatus::Published => 'success',
                            PublicationStatus::UnderReview, PublicationStatus::Scheduled => 'warning',
                            PublicationStatus::Approved => 'info',
                            PublicationStatus::Archived => 'danger',
                            default => 'gray',
                        };
                    })
                    ->formatStateUsing(function (PublicationStatus|string|null $state): string {
                        $status = $state instanceof PublicationStatus
                            ? $state
                            : PublicationStatus::tryFrom((string) $state);

                        return $status?->label() ?? (string) $state;
                    }),
            ])
            ->filters([
                SelectFilter::make('regulatory_status')
                    ->label('Statut réglementaire')
                    ->options([
                        ResourceRegulatoryStatus::Current->value => 'En vigueur',
                        ResourceRegulatoryStatus::Historical->value => 'Historique',
                        ResourceRegulatoryStatus::Archive->value => 'Archive',
                    ]),
                SelectFilter::make('publication_status')
                    ->label('Publication')
                    ->options(collect(PublicationStatus::cases())
                        ->mapWithKeys(fn (PublicationStatus $status): array => [$status->value => $status->label()])
                        ->all()),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Modifier')
                    ->visible(fn (CmsResource $record): bool => ! $record->trashed()),
                Action::make('viewOnSite')
                    ->label('Voir sur le site')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (CmsResource $record): ?string => CmsPublicUrl::forRecord($record), shouldOpenInNewTab: true)
                    ->visible(fn (CmsResource $record): bool => ! $record->trashed() && CmsPublicUrl::forRecord($record) !== null),
                DeleteAction::make()
                    ->label('Supprimer')
                    ->modalHeading('Placer ce document dans la corbeille ?')
                    ->modalDescription('Cette suppression est réversible. Le document ne sera plus visible sur le site.')
                    ->successNotificationTitle('Document placé dans la corbeille.'),
                RestoreAction::make()
                    ->label('Restaurer')
                    ->modalDescription('Le document sera restauré en brouillon et devra être publié de nouveau.')
                    ->successNotificationTitle('Document restauré en brouillon.'),
                ForceDeleteAction::make()
                    ->label('Supprimer définitivement')
                    ->modalHeading('Supprimer définitivement ce document ?')
                    ->modalDescription('Cette action est irréversible et supprimera également le PDF associé.')
                    ->modalSubmitActionLabel('Supprimer définitivement')
                    ->successNotificationTitle('Document supprimé définitivement.'),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['translations', 'media'])
                ->orderBy('sort_order')
                ->orderBy('id'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLibraryDocuments::route('/'),
            'create' => CreateLibraryDocument::route('/create'),
            'edit' => EditLibraryDocument::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return 'document';
    }

    public static function getPluralModelLabel(): string
    {
        return 'documents';
    }
}

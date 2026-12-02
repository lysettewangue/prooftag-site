<?php

declare(strict_types=1);

namespace App\Filament\Resources\Equipment;

use App\Enums\EquipmentLifecycle;
use App\Enums\Locale;
use App\Enums\PublicationStatus;
use App\Filament\Resources\Equipment\Pages\CreateEquipment;
use App\Filament\Resources\Equipment\Pages\EditEquipment;
use App\Filament\Resources\Equipment\Pages\ListEquipment;
use App\Filament\Support\AuthorizesCmsResource;
use App\Filament\Support\LocaleTabs;
use App\Models\Equipment;
use App\Support\CmsPublicUrl;
use App\Support\ContentCache;
use App\Support\TechnicalInspectionVisual;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\RichEditor;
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
use Illuminate\Support\HtmlString;

final class EquipmentResource extends Resource
{
    use AuthorizesCmsResource;

    protected static ?string $model = Equipment::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCpuChip;

    protected static string|\UnitEnum|null $navigationGroup = 'Contrôle technique';

    protected static ?string $navigationLabel = 'Équipements';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'technical-inspection/equipment';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Présentation de l’équipement')
                ->description('Renseignez uniquement les informations utiles au public. Un ancien modèle peut être conservé avec le statut « Historique ».')
                ->schema([
                    Select::make('lifecycle')->label('Cycle de vie')->options([
                        EquipmentLifecycle::Current->value => 'En service',
                        EquipmentLifecycle::Legacy->value => 'Historique',
                    ])->required()->default(EquipmentLifecycle::Current->value),
                    TextInput::make('sort_order')->label('Position dans la liste')
                        ->helperText('1 place l’équipement en premier. La liste peut aussi être réorganisée par glisser-déposer.')
                        ->numeric()->integer()->minValue(1)->required()
                        ->default(fn (): int => ((int) Equipment::query()->max('sort_order')) + 1),
                    TextInput::make('publication_status')->disabled()->visibleOn('edit')->label('État de publication')
                        ->formatStateUsing(fn (PublicationStatus|string|null $state): string => self::statusLabel($state)),
                ])->columns(2),
            Section::make('Image principale')
                ->description('Cette image apparaît sur la carte publique et sur la fiche détaillée. Une nouvelle image remplace automatiquement l’ancienne.')
                ->schema([
                    Placeholder::make('current_photo')->label('Image actuellement affichée')
                        ->visibleOn('edit')->content(fn (?Equipment $record): HtmlString => self::imagePreview($record)),
                    FileUpload::make('photo')->label('Photo')->image()->storeFiles(false)->maxSize(8192)->maxFiles(1)
                        ->helperText('Format horizontal conseillé. Taille maximale : 8 Mo.'),
                    TextInput::make('photo_alt_fr')->label('Description de l’image (FR)')->required(fn (Get $get): bool => filled($get('photo'))),
                    TextInput::make('photo_alt_en')->label('Description de l’image (EN)')->required(fn (Get $get): bool => filled($get('photo'))),
                ])->columns(2),
            LocaleTabs::make(fn (string $locale): array => [
                TextInput::make("translations.{$locale}.slug")->label('Adresse de la page')
                    ->disabled()->visibleOn('edit'),
                TextInput::make("translations.{$locale}.title")
                    ->required($locale === Locale::French->value)->label('Nom de l’équipement'),
                RichEditor::make("translations.{$locale}.body")
                    ->label('Présentation détaillée')
                    ->toolbarButtons([
                        ['bold', 'italic', 'underline', 'link'],
                        ['h2', 'h3'],
                        ['blockquote', 'bulletList', 'orderedList'],
                        ['undo', 'redo'],
                    ])->columnSpanFull(),
                TextInput::make("translations.{$locale}.meta_title")->label('Titre SEO'),
                Textarea::make("translations.{$locale}.meta_description")->label('Description SEO')->rows(3),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')->label('Image')
                    ->getStateUsing(fn (Equipment $record): string => TechnicalInspectionVisual::equipmentImageFor($record)),
                TextColumn::make('sort_order')->label('Ordre')->sortable(),
                TextColumn::make('title')->label('Équipement')->getStateUsing(function (Equipment $record): string {
                    $translation = $record->translationFor('fr');

                    return is_object($translation) && isset($translation->title) ? (string) $translation->title : '—';
                }),
                TextColumn::make('lifecycle')->label('Cycle')->badge()->formatStateUsing(function (EquipmentLifecycle|string|null $state): string {
                    $lifecycle = $state instanceof EquipmentLifecycle ? $state : EquipmentLifecycle::tryFrom((string) $state);

                    return $lifecycle === EquipmentLifecycle::Current ? 'En service' : 'Historique';
                }),
                TextColumn::make('publication_status')->label('Statut')->badge()
                    ->formatStateUsing(fn (PublicationStatus|string|null $state): string => self::statusLabel($state)),
            ])
            ->filters([
                SelectFilter::make('lifecycle')->label('Cycle de vie')->options([
                    EquipmentLifecycle::Current->value => 'En service',
                    EquipmentLifecycle::Legacy->value => 'Historique',
                ]),
                SelectFilter::make('publication_status')->label('Statut')->options(collect(PublicationStatus::cases())
                    ->mapWithKeys(fn (PublicationStatus $status): array => [$status->value => $status->label()])->all()),
            ])
            ->recordActions([
                EditAction::make()->label('Modifier')->visible(fn (Equipment $record): bool => ! $record->trashed()),
                Action::make('viewOnSite')->label('Voir sur le site')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Equipment $record): ?string => CmsPublicUrl::forRecord($record), shouldOpenInNewTab: true)
                    ->visible(fn (Equipment $record): bool => ! $record->trashed() && CmsPublicUrl::forRecord($record) !== null),
                DeleteAction::make()->label('Supprimer')->modalHeading('Placer cet équipement dans la corbeille ?')
                    ->modalDescription('Cette suppression est réversible depuis l’onglet « Corbeille ».')
                    ->successNotificationTitle('Équipement placé dans la corbeille.'),
                RestoreAction::make()->label('Restaurer')
                    ->modalDescription('L’équipement sera restauré en brouillon et devra être publié de nouveau.')
                    ->successNotificationTitle('Équipement restauré en brouillon.'),
                ForceDeleteAction::make()->label('Supprimer définitivement')
                    ->modalHeading('Supprimer définitivement cet équipement ?')
                    ->modalDescription('Cette action est irréversible.')
                    ->modalSubmitActionLabel('Supprimer définitivement'),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['translations', 'media']))
            ->reorderable('sort_order')
            ->afterReordering(function (): void {
                ContentCache::flush();
            })
            ->defaultSort('sort_order')->paginated(false);
    }

    private static function statusLabel(PublicationStatus|string|null $state): string
    {
        $status = $state instanceof PublicationStatus ? $state : PublicationStatus::tryFrom((string) $state);

        return $status?->label() ?? (string) $state;
    }

    private static function imagePreview(?Equipment $record): HtmlString
    {
        if (! $record instanceof Equipment) {
            return new HtmlString('');
        }

        return new HtmlString(sprintf(
            '<div class="editorial-cover-preview"><img src="%s" alt=""><span>%s</span></div>',
            e(TechnicalInspectionVisual::equipmentImageFor($record)),
            e($record->getFirstMediaUrl('images') !== '' ? 'Image personnalisée' : 'Illustration actuelle'),
        ));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEquipment::route('/'),
            'create' => CreateEquipment::route('/create'),
            'edit' => EditEquipment::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return 'équipement';
    }

    public static function getPluralModelLabel(): string
    {
        return 'équipements';
    }
}

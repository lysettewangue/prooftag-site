<?php

declare(strict_types=1);

namespace App\Filament\Resources\Expertises;

use App\Enums\PublicationStatus;
use App\Filament\Resources\Expertises\Pages\CreateExpertise;
use App\Filament\Resources\Expertises\Pages\EditExpertise;
use App\Filament\Resources\Expertises\Pages\ListExpertises;
use App\Filament\Support\AuthorizesCmsResource;
use App\Filament\Support\LocaleTabs;
use App\Models\Expertise;
use App\Models\Product;
use App\Support\CmsPublicUrl;
use App\Support\ContentCache;
use App\Support\ExpertiseVisual;
use App\Support\LucideIcon;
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
use Illuminate\Support\Str;

final class ExpertiseResource extends Resource
{
    use AuthorizesCmsResource;

    protected static ?string $model = Expertise::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|\UnitEnum|null $navigationGroup = 'Expertises';

    protected static ?string $navigationLabel = 'Expertises';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'expertises';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Présentation de l’expertise')
                ->description('Les cinq expertises historiques conservent leurs adresses actuelles. Vous pouvez créer de nouveaux domaines sans modifier leur design.')
                ->schema([
                    TextInput::make('code')->disabled()->visible(fn (?Expertise $record): bool => $record instanceof Expertise)->label('Référence interne'),
                    TextInput::make('sort_order')
                        ->label('Position dans la liste')
                        ->helperText('1 place l’expertise en premier. La liste peut aussi être réorganisée par glisser-déposer.')
                        ->numeric()->integer()->minValue(1)->maxValue(255)->required()
                        ->default(fn (): int => ((int) Expertise::query()->max('sort_order')) + 1),
                    Select::make('icon')
                        ->label('Icône')
                        ->helperText('Icône utilisée sur la page détaillée. La liste contient uniquement des icônes compatibles avec le site.')
                        ->options(fn (): array => collect(LucideIcon::names())
                            ->mapWithKeys(fn (string $name): array => [$name => Str::headline($name)])
                            ->all())
                        ->searchable()
                        ->native(false),
                    Select::make('product_ids')
                        ->label('Solutions associées')
                        ->helperText('Les solutions publiées s’afficheront automatiquement sur la page détaillée de cette expertise.')
                        ->multiple()
                        ->preload()
                        ->options(fn (): array => Product::query()
                            ->orderBy('sort_order')
                            ->pluck('public_name', 'id')
                            ->all()),
                    TextInput::make('publication_status')
                        ->disabled()->visibleOn('edit')->label('État de publication')
                        ->formatStateUsing(fn (PublicationStatus|string|null $state): string => self::statusLabel($state)),
                ])->columns(2),
            Section::make('Image principale')
                ->description('Cette image apparaît sur la carte et dans l’en-tête de la page détaillée. Sans image personnalisée, l’illustration actuelle est conservée.')
                ->schema([
                    Placeholder::make('current_cover')->label('Image actuellement affichée')->content(fn (?Expertise $record): HtmlString => self::imagePreview($record)),
                    FileUpload::make('hero')->label('Nouvelle image')->image()->storeFiles(false)->maxSize(8192)->maxFiles(1)
                        ->helperText('Format horizontal conseillé. Taille maximale : 8 Mo.'),
                    TextInput::make('hero_alt_fr')->label('Description de l’image (FR)')->required(fn (Get $get): bool => filled($get('hero'))),
                    TextInput::make('hero_alt_en')->label('Description de l’image (EN)')->required(fn (Get $get): bool => filled($get('hero'))),
                ])->columns(2),
            LocaleTabs::make(fn (string $locale): array => [
                TextInput::make("translations.{$locale}.slug")->disabled()->visible(fn (?Expertise $record): bool => $record instanceof Expertise)->label('Adresse de la page'),
                TextInput::make("translations.{$locale}.title")->required($locale === 'fr')->label('Titre'),
                Textarea::make("translations.{$locale}.summary")->required($locale === 'fr')->label('Résumé principal')
                    ->helperText('Affiché sur la carte et sous le grand titre de la page.')->rows(3),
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
                ImageColumn::make('image')->label('Image')->getStateUsing(fn (Expertise $record): string => ExpertiseVisual::imageFor($record)),
                TextColumn::make('sort_order')->label('Ordre')->sortable(),
                TextColumn::make('title')->label('Expertise')->getStateUsing(function (Expertise $record): string {
                    $translation = $record->translationFor('fr');

                    return is_object($translation) && isset($translation->title)
                        ? (string) $translation->title
                        : ($record->coreCode()?->titles()['fr'] ?? $record->codeValue());
                }),
                TextColumn::make('publication_status')->label('Statut')->badge()
                    ->formatStateUsing(fn (PublicationStatus|string|null $state): string => self::statusLabel($state)),
                TextColumn::make('products_count')->counts('products')->label('Solutions'),
            ])
            ->filters([
                SelectFilter::make('publication_status')->label('Statut')->options(collect(PublicationStatus::cases())
                    ->mapWithKeys(fn (PublicationStatus $status): array => [$status->value => $status->label()])->all()),
            ])
            ->recordActions([
                EditAction::make()->label('Modifier')->visible(fn (Expertise $record): bool => ! $record->trashed()),
                Action::make('viewOnSite')->label('Voir sur le site')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Expertise $record): ?string => CmsPublicUrl::forRecord($record), shouldOpenInNewTab: true)
                    ->visible(fn (Expertise $record): bool => ! $record->trashed() && CmsPublicUrl::forRecord($record) !== null),
                DeleteAction::make()->label('Supprimer')->modalHeading('Placer cette expertise dans la corbeille ?')
                    ->modalDescription('Cette suppression est réversible depuis l’onglet « Corbeille ».')
                    ->successNotificationTitle('Expertise placée dans la corbeille.'),
                RestoreAction::make()->label('Restaurer')
                    ->modalDescription('L’expertise sera restaurée en brouillon et devra être publiée de nouveau.')
                    ->successNotificationTitle('Expertise restaurée en brouillon.'),
                ForceDeleteAction::make()->label('Supprimer définitivement')
                    ->modalHeading('Supprimer définitivement cette expertise ?')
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

    private static function imagePreview(?Expertise $record): HtmlString
    {
        if (! $record instanceof Expertise) {
            return new HtmlString('');
        }

        return new HtmlString(sprintf(
            '<div class="editorial-cover-preview"><img src="%s" alt=""><span>%s</span></div>',
            e(ExpertiseVisual::imageFor($record)),
            e($record->getFirstMediaUrl('images') !== '' ? 'Image personnalisée' : 'Illustration actuelle'),
        ));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExpertises::route('/'),
            'create' => CreateExpertise::route('/create'),
            'edit' => EditExpertise::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return 'expertise';
    }

    public static function getPluralModelLabel(): string
    {
        return 'expertises';
    }
}

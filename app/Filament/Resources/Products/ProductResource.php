<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products;

use App\Enums\ProductCode;
use App\Enums\PublicationStatus;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Support\AuthorizesCmsResource;
use App\Filament\Support\LocaleTabs;
use App\Models\Expertise;
use App\Models\Product;
use App\Support\CmsPublicUrl;
use App\Support\ContentCache;
use App\Support\ProductVisual;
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

final class ProductResource extends Resource
{
    use AuthorizesCmsResource;

    protected static ?string $model = Product::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static string|\UnitEnum|null $navigationGroup = 'Solutions';

    protected static ?string $navigationLabel = 'Produits';

    protected static ?int $navigationSort = 20;

    protected static ?string $slug = 'products';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Présentation de la solution')
                ->description('Créez une fiche complète. Pour les cinq solutions historiques, le nom et l’adresse restent protégés afin de conserver les liens existants.')
                ->schema([
                    TextInput::make('code')
                        ->disabled()
                        ->visible(fn (?Product $record): bool => $record instanceof Product)
                        ->label('Référence interne'),
                    TextInput::make('public_name')
                        ->required()
                        ->disabled(fn (?Product $record): bool => $record?->isCoreProduct() ?? false)
                        ->label('Nom affiché sur le site'),
                    TextInput::make('slug_fragment')
                        ->disabled()
                        ->visible(fn (?Product $record): bool => $record instanceof Product)
                        ->label('Adresse sur le site'),
                    TextInput::make('sort_order')
                        ->label('Position dans la liste')
                        ->helperText('1 place le produit en premier. Vous pouvez aussi réorganiser les produits par glisser-déposer dans la liste.')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->maxValue(255)
                        ->required()
                        ->default(fn (): int => ((int) Product::query()->max('sort_order')) + 1),
                    TextInput::make('external_url')
                        ->label('Adresse externe (facultative)')
                        ->helperText('Lien ouvert par le bouton principal, par exemple vers une plateforme ou une démonstration.')
                        ->url()
                        ->maxLength(2048)
                        ->visible(fn (?Product $record): bool => $record === null
                            || ! $record->isCoreProduct()
                            || $record->coreCode() === ProductCode::CtVerif),
                    Select::make('expertise_ids')
                        ->label('Expertises associées')
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->options(fn (): array => Expertise::query()->with('translations')->orderBy('sort_order')->get()
                            ->mapWithKeys(function (Expertise $expertise): array {
                                $translation = $expertise->translationFor('fr');
                                $title = is_object($translation) && isset($translation->title)
                                    ? (string) $translation->title
                                    : $expertise->codeValue();

                                return [$expertise->id => $title];
                            })
                            ->all()),
                    TextInput::make('publication_status')
                        ->disabled()
                        ->label('État de publication')
                        ->formatStateUsing(function (PublicationStatus|string|null $state): string {
                            $status = $state instanceof PublicationStatus
                                ? $state
                                : PublicationStatus::tryFrom((string) $state);

                            return $status?->label() ?? (string) $state;
                        }),
                ])
                ->columns(2),
            Section::make('Image principale')
                ->description('Une image personnalisée remplace l’illustration actuelle sur la carte et dans l’en-tête de la page. Sans image, le visuel officiel reste utilisé.')
                ->schema([
                    Placeholder::make('current_cover')
                        ->label('Image actuellement affichée')
                        ->content(fn (?Product $record): HtmlString => self::imagePreview($record)),
                    FileUpload::make('hero')
                        ->label('Nouvelle image')
                        ->image()
                        ->storeFiles(false)
                        ->maxSize(8192)
                        ->maxFiles(1)
                        ->helperText('La nouvelle image remplace l’ancienne. Taille maximale : 8 Mo.'),
                    TextInput::make('hero_alt_fr')
                        ->label('Description de l’image (FR)')
                        ->required(fn (Get $get): bool => filled($get('hero'))),
                    TextInput::make('hero_alt_en')
                        ->label('Description de l’image (EN)')
                        ->required(fn (Get $get): bool => filled($get('hero'))),
                ])
                ->columns(2),
            LocaleTabs::make(fn (string $locale): array => [
                TextInput::make("translations.{$locale}.slug")
                    ->disabled()
                    ->visible(fn (?Product $record): bool => $record instanceof Product)
                    ->label('Adresse de la page'),
                Textarea::make("translations.{$locale}.summary")
                    ->required($locale === 'fr')
                    ->label('Résumé principal')
                    ->helperText('Affiché sur la carte de la solution et sous le grand titre de sa page.')
                    ->rows(3),
                RichEditor::make("translations.{$locale}.body")
                    ->label('Présentation détaillée')
                    ->helperText('Lorsqu’elle est renseignée, cette présentation remplace les paragraphes d’introduction actuels sans modifier la structure graphique de la page.')
                    ->toolbarButtons([
                        ['bold', 'italic', 'underline', 'link'],
                        ['h2', 'h3'],
                        ['blockquote', 'bulletList', 'orderedList'],
                        ['undo', 'redo'],
                    ])
                    ->columnSpanFull(),
                TextInput::make("translations.{$locale}.external_label")
                    ->label('Texte du bouton externe')
                    ->visible(fn (?Product $record): bool => $record === null
                        || ! $record->isCoreProduct()
                        || $record->coreCode() === ProductCode::CtVerif),
                TextInput::make("translations.{$locale}.meta_title")
                    ->label('Titre SEO'),
                Textarea::make("translations.{$locale}.meta_description")
                    ->label('Description SEO')
                    ->rows(3),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')
                    ->label('Image')
                    ->getStateUsing(fn (Product $record): string => ProductVisual::imageFor($record)),
                TextColumn::make('sort_order')
                    ->label('Ordre')
                    ->sortable(),
                TextColumn::make('public_name')
                    ->label('Solution')
                    ->searchable(),
                TextColumn::make('publication_status')
                    ->label('Statut')
                    ->badge()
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
                SelectFilter::make('publication_status')
                    ->label('Statut')
                    ->options(collect(PublicationStatus::cases())
                        ->mapWithKeys(fn (PublicationStatus $status): array => [$status->value => $status->label()])
                        ->all()),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Modifier')
                    ->visible(fn (Product $record): bool => ! $record->trashed()),
                Action::make('viewOnSite')
                    ->label('Voir sur le site')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Product $record): ?string => CmsPublicUrl::forRecord($record), shouldOpenInNewTab: true)
                    ->visible(fn (Product $record): bool => ! $record->trashed() && CmsPublicUrl::forRecord($record) !== null),
                DeleteAction::make()
                    ->label('Supprimer')
                    ->modalHeading('Placer ce produit dans la corbeille ?')
                    ->modalDescription('Cette suppression est réversible depuis l’onglet « Corbeille ».')
                    ->successNotificationTitle('Produit placé dans la corbeille.'),
                RestoreAction::make()
                    ->label('Restaurer')
                    ->modalDescription('Le produit sera restauré en brouillon et devra être publié de nouveau.')
                    ->successNotificationTitle('Produit restauré en brouillon.'),
                ForceDeleteAction::make()
                    ->label('Supprimer définitivement')
                    ->modalHeading('Supprimer définitivement ce produit ?')
                    ->modalDescription('Cette action est irréversible. La fiche, ses textes et son image seront supprimés.')
                    ->modalSubmitActionLabel('Supprimer définitivement')
                    ->successNotificationTitle('Produit supprimé définitivement.'),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['translations', 'media']))
            ->reorderable('sort_order')
            ->afterReordering(function (): void {
                ContentCache::flush();
            })
            ->defaultSort('sort_order')
            ->paginated(false);
    }

    private static function imagePreview(?Product $record): HtmlString
    {
        if (! $record instanceof Product) {
            return new HtmlString('');
        }

        $custom = $record->getFirstMediaUrl('images') !== '';
        $label = $custom ? 'Image personnalisée' : 'Illustration officielle actuelle';

        return new HtmlString(sprintf(
            '<div class="editorial-cover-preview"><img src="%s" alt=""><span>%s</span></div>',
            e(ProductVisual::imageFor($record)),
            e($label),
        ));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return 'produit';
    }

    public static function getPluralModelLabel(): string
    {
        return 'produits';
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\Posts;

use App\Enums\Locale;
use App\Enums\PostKind;
use App\Enums\PublicationStatus;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Support\AuthorizesCmsResource;
use App\Filament\Support\LocaleTabs;
use App\Models\Category;
use App\Models\Expertise;
use App\Models\Post;
use App\Models\Product;
use App\Support\CmsPublicUrl;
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

final class PostResource extends Resource
{
    use AuthorizesCmsResource;

    protected static ?string $model = Post::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|\UnitEnum|null $navigationGroup = 'Actualités & Articles';

    protected static ?string $navigationLabel = 'Actualités et articles';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'posts';

    public static function canDeleteAny(): bool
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
            Section::make('Paramètres de la publication')
                ->description('Choisissez le type de contenu et, si nécessaire, reliez-le aux rubriques du site. Une publication en brouillon reste invisible au public.')
                ->schema([
                    Select::make('kind')
                        ->label('Type')
                        ->options([
                            PostKind::News->value => 'Actualité',
                            PostKind::Article->value => 'Article',
                        ])
                        ->required(),
                    Select::make('category_ids')
                        ->label('Catégories')
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->options(fn (): array => Category::query()->with('translations')->orderBy('sort_order')->get()
                            ->mapWithKeys(function (Category $category): array {
                                $translation = $category->translationFor('fr');
                                $name = is_object($translation) && isset($translation->name)
                                    ? (string) $translation->name
                                    : '#'.$category->id;

                                return [$category->id => $name];
                            })
                            ->all()),
                    Select::make('product_ids')
                        ->label('Produits associés')
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->options(fn (): array => Product::query()->orderBy('sort_order')->pluck('public_name', 'id')->all()),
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
            Section::make('Image de couverture')
                ->description('Ajoutez une image adaptée à la publication. Sans image personnalisée, la couverture officielle par défaut sera utilisée automatiquement.')
                ->schema([
                    Placeholder::make('current_cover')
                        ->label('Couverture actuelle')
                        ->content(fn (?Post $record): HtmlString => self::coverPreview($record))
                        ->visibleOn('edit'),
                    FileUpload::make('hero')
                        ->label('Nouvelle image de couverture')
                        ->image()
                        ->storeFiles(false)
                        ->maxSize(8192)
                        ->maxFiles(1)
                        ->helperText('Formats image acceptés, 8 Mo maximum. Sur une publication existante, la nouvelle image remplace l’ancienne.'),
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
                    ->label('Adresse de la publication')
                    ->helperText('Facultatif : une adresse est générée automatiquement à partir du titre.'),
                TextInput::make("translations.{$locale}.title")
                    ->required($locale === Locale::French->value)
                    ->label('Titre de la publication'),
                Textarea::make("translations.{$locale}.summary")
                    ->label('Résumé')
                    ->helperText('Ce texte apparaît sur la carte de la publication et sous le titre de l’article.')
                    ->rows(3),
                RichEditor::make("translations.{$locale}.body")
                    ->label('Contenu complet')
                    ->toolbarButtons([
                        ['bold', 'italic', 'underline', 'link'],
                        ['h2', 'h3'],
                        ['blockquote', 'bulletList', 'orderedList', 'table'],
                        ['undo', 'redo'],
                    ])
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
                ImageColumn::make('cover')
                    ->label('Image')
                    ->getStateUsing(fn (Post $record): string => $record->getFirstMediaUrl('images') ?: asset('images/content/news/default-cover.svg')),
                TextColumn::make('kind')
                    ->label('Type')
                    ->badge()
                    ->color(function (PostKind|string|null $state): string {
                        $kind = $state instanceof PostKind ? $state : PostKind::tryFrom((string) $state);

                        return $kind === PostKind::Article ? 'info' : 'primary';
                    })
                    ->formatStateUsing(function (PostKind|string|null $state): string {
                        $kind = $state instanceof PostKind ? $state : PostKind::tryFrom((string) $state);

                        return $kind === PostKind::Article ? 'Article' : 'Actualité';
                    }),
                TextColumn::make('title')
                    ->label('Titre')
                    ->getStateUsing(function (Post $record): string {
                        $translation = $record->translationFor('fr');

                        return is_object($translation) && isset($translation->title)
                            ? (string) $translation->title
                            : '—';
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('translations', function (Builder $translations) use ($search): void {
                            $translations->where('title', 'like', '%'.$search.'%');
                        });
                    }),
                TextColumn::make('categories')
                    ->label('Catégories')
                    ->getStateUsing(fn (Post $record): string => $record->categories
                        ->map(fn (Category $category): ?string => $category->translationFor('fr')?->name)
                        ->filter()
                        ->implode(', ') ?: '—')
                    ->limit(38),
                TextColumn::make('published_at')
                    ->label('Publication')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('publication_status')
                    ->badge()
                    ->label('Statut')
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
                SelectFilter::make('kind')
                    ->label('Type')
                    ->options([
                        PostKind::News->value => 'Actualité',
                        PostKind::Article->value => 'Article',
                    ]),
                SelectFilter::make('publication_status')
                    ->label('Statut')
                    ->options(collect(PublicationStatus::cases())
                        ->mapWithKeys(fn (PublicationStatus $status): array => [$status->value => $status->label()])
                        ->all()),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Modifier')
                    ->visible(fn (Post $record): bool => ! $record->trashed()),
                Action::make('viewOnSite')
                    ->label('Voir sur le site')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Post $record): ?string => CmsPublicUrl::forRecord($record), shouldOpenInNewTab: true)
                    ->visible(fn (Post $record): bool => ! $record->trashed() && CmsPublicUrl::forRecord($record) !== null),
                DeleteAction::make()
                    ->label('Supprimer')
                    ->modalHeading('Placer cette publication dans la corbeille ?')
                    ->modalDescription('La publication pourra être restaurée depuis l’onglet « Corbeille ».')
                    ->successNotificationTitle('Publication placée dans la corbeille.'),
                RestoreAction::make()
                    ->label('Restaurer')
                    ->modalDescription('La publication sera restaurée en brouillon et ne sera pas visible sur le site avant une nouvelle publication.')
                    ->successNotificationTitle('Publication restaurée en brouillon.'),
                ForceDeleteAction::make()
                    ->label('Supprimer définitivement')
                    ->modalHeading('Supprimer définitivement cette publication ?')
                    ->modalDescription('Cette action est irréversible. Le contenu, ses traductions et son image seront définitivement supprimés.')
                    ->modalSubmitActionLabel('Supprimer définitivement')
                    ->successNotificationTitle('Publication supprimée définitivement.'),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['translations', 'media', 'categories.translations'])
                ->latest('id'));
    }

    private static function coverPreview(?Post $record): HtmlString
    {
        $customCover = $record?->getFirstMediaUrl('images');
        $url = $customCover ?: asset('images/content/news/default-cover.svg');
        $label = $customCover ? 'Image personnalisée' : 'Image de couverture par défaut';

        return new HtmlString(sprintf(
            '<div class="editorial-cover-preview"><img src="%s" alt=""><span>%s</span></div>',
            e($url),
            e($label),
        ));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosts::route('/'),
            'create' => CreatePost::route('/create'),
            'edit' => EditPost::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return 'actualité ou article';
    }

    public static function getPluralModelLabel(): string
    {
        return 'actualités et articles';
    }
}

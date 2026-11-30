<?php

declare(strict_types=1);

namespace App\Filament\Resources\Categories;

use App\Enums\Locale;
use App\Enums\PublicationStatus;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Support\AuthorizesCmsResource;
use App\Filament\Support\LocaleTabs;
use App\Models\Category;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class CategoryResource extends Resource
{
    use AuthorizesCmsResource;

    protected static ?string $model = Category::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|\UnitEnum|null $navigationGroup = 'Actualités & Articles';

    protected static ?string $navigationLabel = 'Catégories (classement)';

    protected static ?int $navigationSort = 20;

    protected static ?string $slug = 'categories';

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
            Section::make('Catégorie de classement')
                ->description('Attention : une catégorie ne crée aucune actualité sur le site. Elle sert uniquement à classer les actualités et articles créés dans le menu « Actualités et articles ».')
                ->schema([
                    TextInput::make('sort_order')->numeric()->default(0)->label('Ordre'),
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
            LocaleTabs::make(fn (string $locale): array => [
                TextInput::make("translations.{$locale}.slug")
                    ->label('Adresse de la catégorie')
                    ->helperText('Facultatif : une adresse est générée automatiquement à partir du nom.'),
                TextInput::make("translations.{$locale}.name")
                    ->required($locale === Locale::French->value)
                    ->label('Nom'),
                TextInput::make("translations.{$locale}.meta_title")->label('Titre SEO'),
                Textarea::make("translations.{$locale}.meta_description")->label('Description SEO')->rows(3),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sort_order')->label('#')->sortable(),
                TextColumn::make('name')
                    ->label('Nom')
                    ->getStateUsing(function (Category $record): string {
                        $translation = $record->translationFor('fr');

                        return is_object($translation) && isset($translation->name)
                            ? (string) $translation->name
                            : '—';
                    }),
                TextColumn::make('posts_count')
                    ->label('Publications liées')
                    ->counts('posts')
                    ->sortable(),
                TextColumn::make('publication_status')
                    ->badge()
                    ->label('Statut')
                    ->formatStateUsing(function (PublicationStatus|string|null $state): string {
                        $status = $state instanceof PublicationStatus
                            ? $state
                            : PublicationStatus::tryFrom((string) $state);

                        return $status?->label() ?? (string) $state;
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Modifier')
                    ->visible(fn (Category $record): bool => ! $record->trashed()),
                Action::make('viewOnSite')
                    ->label('Voir sur le site')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Category $record): string => url('/actualites').'?category='.$record->id, shouldOpenInNewTab: true)
                    ->visible(fn (Category $record): bool => ! $record->trashed() && $record->isPubliclyVisibleIn('fr', now())),
                DeleteAction::make()
                    ->label('Supprimer')
                    ->modalHeading('Placer cette catégorie dans la corbeille ?')
                    ->modalDescription('La catégorie pourra être restaurée depuis l’onglet « Corbeille ». Les publications associées ne seront pas supprimées.')
                    ->successNotificationTitle('Catégorie placée dans la corbeille.'),
                RestoreAction::make()
                    ->label('Restaurer')
                    ->modalDescription('La catégorie sera restaurée en brouillon et restera invisible sur le site avant une nouvelle publication.')
                    ->successNotificationTitle('Catégorie restaurée en brouillon.'),
                ForceDeleteAction::make()
                    ->label('Supprimer définitivement')
                    ->modalHeading('Supprimer définitivement cette catégorie ?')
                    ->modalDescription('Cette action est irréversible. Les publications associées seront conservées, mais ne seront plus classées dans cette catégorie.')
                    ->modalSubmitActionLabel('Supprimer définitivement')
                    ->successNotificationTitle('Catégorie supprimée définitivement.'),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with('translations')
                ->orderBy('sort_order')
                ->orderBy('id'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit' => EditCategory::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return 'catégorie de classement';
    }

    public static function getPluralModelLabel(): string
    {
        return 'catégories de classement';
    }
}

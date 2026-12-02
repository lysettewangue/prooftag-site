<?php

declare(strict_types=1);

namespace App\Filament\Resources\MediaLibrary;

use App\Filament\Resources\MediaLibrary\Pages\EditMediaLibraryItem;
use App\Filament\Resources\MediaLibrary\Pages\ListMediaLibrary;
use App\Filament\Support\AuthorizesCmsResource;
use App\Models\Equipment;
use App\Models\InspectionCentre;
use App\Models\Media;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Post;
use App\Models\Product;
use App\Models\TeamMember;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class MediaLibraryResource extends Resource
{
    use AuthorizesCmsResource;

    protected static ?string $model = Media::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|\UnitEnum|null $navigationGroup = 'Ressources';

    protected static ?string $navigationLabel = 'Médiathèque';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'media';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->can('delete', $record);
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
            Section::make('Emplacement du fichier')
                ->description('La médiathèque contrôle les fichiers existants. Le remplacement se fait depuis la fiche du contenu indiqué ci-dessous.')
                ->schema([
                    Placeholder::make('owner_summary')
                        ->label('Utilisé dans')
                        ->content(fn (?Media $record): string => $record ? $record->ownerTypeLabel().' #'.$record->model_id : '—'),
                    Placeholder::make('file_summary')
                        ->label('Fichier')
                        ->content(fn (?Media $record): string => $record ? $record->file_name.' · '.$record->collectionLabel().' · '.$record->formattedFileSize() : '—'),
                ])
                ->columns(2),
            Section::make('Accessibilité et provenance')
                ->description('Ces informations permettent d’identifier la source du fichier et de rendre les images compréhensibles aux lecteurs d’écran.')
                ->schema([
                    TextInput::make('rights')
                        ->maxLength(255)
                        ->label('Droits / provenance')
                        ->helperText('Exemple : PROOFTAG-CATIS, Ministère des Transports ou nom du photographe.'),
                    TextInput::make('alt_fr')
                        ->maxLength(255)
                        ->label('Description de l’image (FR)')
                        ->helperText('Décrivez brièvement ce que montre l’image. Laissez vide pour un PDF.'),
                    TextInput::make('alt_en')
                        ->maxLength(255)
                        ->label('Description de l’image (EN)'),
                    TextInput::make('source_url')->url()->label('Adresse de la source officielle'),
                    TextInput::make('source_label_fr')->maxLength(255)->label('Texte du lien source (FR)'),
                    TextInput::make('source_label_en')->maxLength(255)->label('Texte du lien source (EN)'),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('preview')
                    ->label('Aperçu')
                    ->square()
                    ->getStateUsing(fn (Media $record): ?string => $record->isImage() ? $record->getUrl() : null),
                TextColumn::make('file_name')
                    ->label('Fichier')
                    ->description(fn (Media $record): string => $record->formattedFileSize())
                    ->searchable()
                    ->wrap(),
                TextColumn::make('collection_name')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (Media $record): string => $record->collectionLabel()),
                TextColumn::make('owner')
                    ->label('Utilisé dans')
                    ->getStateUsing(fn (Media $record): string => $record->ownerTypeLabel().' #'.$record->model_id),
                TextColumn::make('rights')
                    ->label('Droits')
                    ->getStateUsing(fn (Media $record): string => $record->rights() !== '' ? $record->rights() : 'Non renseigné')
                    ->color(fn (Media $record): string => $record->rights() !== '' ? 'gray' : 'danger'),
                IconColumn::make('metadata')
                    ->label('Informations complètes')
                    ->boolean()
                    ->getStateUsing(fn (Media $record): bool => $record->hasRequiredMetadata()),
            ])
            ->filters([
                SelectFilter::make('collection_name')
                    ->label('Type de fichier')
                    ->options([
                        'images' => 'Images',
                        'documents' => 'Documents PDF',
                    ]),
                SelectFilter::make('model_type')
                    ->label('Contenu propriétaire')
                    ->options([
                        Post::class => 'Actualités et articles',
                        Product::class => 'Produits',
                        TeamMember::class => 'Équipe',
                        Partner::class => 'Partenaires',
                        Equipment::class => 'Équipements',
                        InspectionCentre::class => 'Centres de contrôle',
                        \App\Models\Resource::class => 'Documents',
                        Page::class => 'Pages du site',
                    ]),
            ])
            ->recordActions([
                EditAction::make()->label('Modifier'),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->latest('id'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMediaLibrary::route('/'),
            'edit' => EditMediaLibraryItem::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return 'média';
    }

    public static function getPluralModelLabel(): string
    {
        return 'médias';
    }
}

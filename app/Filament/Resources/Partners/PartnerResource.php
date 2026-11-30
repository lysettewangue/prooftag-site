<?php

declare(strict_types=1);

namespace App\Filament\Resources\Partners;

use App\Enums\PublicationStatus;
use App\Filament\Resources\Partners\Pages\CreatePartner;
use App\Filament\Resources\Partners\Pages\EditPartner;
use App\Filament\Resources\Partners\Pages\ListPartners;
use App\Filament\Support\AuthorizesCmsResource;
use App\Filament\Support\LocaleTabs;
use App\Models\Partner;
use App\Support\CmsPublicUrl;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class PartnerResource extends Resource
{
    use AuthorizesCmsResource;

    protected static ?string $model = Partner::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|\UnitEnum|null $navigationGroup = 'À propos';

    protected static ?string $navigationLabel = 'Partenaires';

    protected static ?int $navigationSort = 20;

    protected static ?string $slug = 'partners';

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
            Section::make('Identité')
                ->description('Les partenaires publiés apparaissent dans la section « Partenaires » de la page À propos, selon l’ordre défini ici.')
                ->schema([
                    TextInput::make('name')->required()->label('Nom'),
                    TextInput::make('sort_order')->numeric()->default(0)->label('Ordre'),
                    TextInput::make('url')->url()->maxLength(255)->label('Site'),
                    TextInput::make('publication_status')
                        ->disabled()
                        ->visibleOn('edit')
                        ->label('Publication')
                        ->formatStateUsing(function (PublicationStatus|string|null $state): string {
                            $status = $state instanceof PublicationStatus
                                ? $state
                                : PublicationStatus::tryFrom((string) $state);

                            return $status?->label() ?? (string) $state;
                        }),
                ]),
            Section::make('Logo')
                ->description('Le logo est enregistré avec le partenaire et apparaît automatiquement sur le site dès sa publication.')
                ->schema([
                    FileUpload::make('logo')
                        ->label('Logo du partenaire')
                        ->image()
                        ->storeFiles(false)
                        ->maxSize(8192)
                        ->maxFiles(1)
                        ->helperText('Formats image acceptés, 8 Mo maximum. Sur une fiche existante, le nouveau logo remplace automatiquement l’actuel.'),
                    TextInput::make('logo_alt_fr')
                        ->label('Description du logo (FR)')
                        ->required(fn (Get $get): bool => filled($get('logo'))),
                    TextInput::make('logo_alt_en')
                        ->label('Description du logo (EN)')
                        ->required(fn (Get $get): bool => filled($get('logo'))),
                ]),
            LocaleTabs::make(fn (string $locale): array => [
                TextInput::make("translations.{$locale}.slug")->label('Slug'),
                Textarea::make("translations.{$locale}.blurb")->label('Présentation')->rows(4),
                TextInput::make("translations.{$locale}.meta_title"),
                Textarea::make("translations.{$locale}.meta_description"),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('logo')
                    ->label('Logo')
                    ->getStateUsing(fn (Partner $record): ?string => $record->getFirstMediaUrl('images') ?: null),
                TextColumn::make('sort_order')->label('#')->sortable(),
                TextColumn::make('name')->label('Nom')->searchable()->sortable(),
                TextColumn::make('url')
                    ->label('Site')
                    ->placeholder('—')
                    ->limit(40),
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
                EditAction::make()
                    ->label('Modifier')
                    ->visible(fn (Partner $record): bool => ! $record->trashed()),
                Action::make('viewOnSite')
                    ->label('Voir sur le site')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Partner $record): ?string => CmsPublicUrl::forRecord($record), shouldOpenInNewTab: true)
                    ->visible(fn (Partner $record): bool => ! $record->trashed() && CmsPublicUrl::forRecord($record) !== null),
                DeleteAction::make()
                    ->label('Supprimer')
                    ->modalHeading('Placer ce partenaire dans la corbeille ?')
                    ->modalDescription('Cette suppression est réversible depuis l’onglet « Corbeille ».')
                    ->successNotificationTitle('Partenaire placé dans la corbeille.'),
                RestoreAction::make()
                    ->label('Restaurer')
                    ->modalDescription('Le partenaire sera restauré en brouillon et ne sera pas visible sur le site avant une nouvelle publication.')
                    ->successNotificationTitle('Partenaire restauré en brouillon.'),
                ForceDeleteAction::make()
                    ->label('Supprimer définitivement')
                    ->modalHeading('Supprimer définitivement ce partenaire ?')
                    ->modalDescription('Cette action est irréversible. La fiche, ses traductions et son logo seront définitivement supprimés.')
                    ->modalSubmitActionLabel('Supprimer définitivement')
                    ->successNotificationTitle('Partenaire supprimé définitivement.'),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['translations', 'media'])
                ->orderBy('sort_order')
                ->orderBy('name'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPartners::route('/'),
            'create' => CreatePartner::route('/create'),
            'edit' => EditPartner::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return 'partenaire';
    }

    public static function getPluralModelLabel(): string
    {
        return 'partenaires';
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\TeamMembers;

use App\Enums\Locale;
use App\Enums\PublicationStatus;
use App\Filament\Resources\TeamMembers\Pages\CreateTeamMember;
use App\Filament\Resources\TeamMembers\Pages\EditTeamMember;
use App\Filament\Resources\TeamMembers\Pages\ListTeamMembers;
use App\Filament\Support\AuthorizesCmsResource;
use App\Filament\Support\LocaleTabs;
use App\Models\TeamMember;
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

final class TeamMemberResource extends Resource
{
    use AuthorizesCmsResource;

    protected static ?string $model = TeamMember::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|\UnitEnum|null $navigationGroup = 'À propos';

    protected static ?string $navigationLabel = 'Équipe';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'team-members';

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
                ->description('Les membres publiés apparaissent dans la section « Équipe » de la page À propos, selon l’ordre défini ici.')
                ->schema([
                    TextInput::make('full_name')->required()->label('Nom'),
                    TextInput::make('sort_order')->numeric()->default(0)->label('Ordre'),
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
            Section::make('Photo')
                ->description('La photo est enregistrée avec le membre et apparaît automatiquement sur le site dès sa publication.')
                ->schema([
                    FileUpload::make('photo')
                        ->label('Portrait du membre')
                        ->image()
                        ->storeFiles(false)
                        ->maxSize(8192)
                        ->maxFiles(1)
                        ->helperText('Formats image acceptés, 8 Mo maximum. Sur une fiche existante, la nouvelle photo remplace automatiquement l’actuelle.'),
                    TextInput::make('photo_alt_fr')
                        ->label('Description de la photo (FR)')
                        ->required(fn (Get $get): bool => filled($get('photo'))),
                    TextInput::make('photo_alt_en')
                        ->label('Description de la photo (EN)')
                        ->required(fn (Get $get): bool => filled($get('photo'))),
                ]),
            LocaleTabs::make(fn (string $locale): array => [
                TextInput::make("translations.{$locale}.slug")->label('Slug'),
                TextInput::make("translations.{$locale}.title")
                    ->required($locale === Locale::French->value)
                    ->label('Fonction'),
                Textarea::make("translations.{$locale}.bio")->label('Biographie')->rows(5),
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
                ImageColumn::make('photo')
                    ->label('Photo')
                    ->circular()
                    ->getStateUsing(fn (TeamMember $record): ?string => $record->getFirstMediaUrl('images') ?: null),
                TextColumn::make('sort_order')->label('#')->sortable(),
                TextColumn::make('full_name')->label('Nom')->searchable()->sortable(),
                TextColumn::make('title')
                    ->label('Fonction')
                    ->getStateUsing(function (TeamMember $record): string {
                        $translation = $record->translationFor('fr');

                        return is_object($translation) && isset($translation->title)
                            ? (string) $translation->title
                            : '—';
                    }),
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
                    ->visible(fn (TeamMember $record): bool => ! $record->trashed()),
                Action::make('viewOnSite')
                    ->label('Voir sur le site')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (TeamMember $record): ?string => CmsPublicUrl::forRecord($record), shouldOpenInNewTab: true)
                    ->visible(fn (TeamMember $record): bool => ! $record->trashed() && CmsPublicUrl::forRecord($record) !== null),
                DeleteAction::make()
                    ->label('Supprimer')
                    ->modalHeading('Placer ce membre dans la corbeille ?')
                    ->modalDescription('Cette suppression est réversible depuis l’onglet « Corbeille ».')
                    ->successNotificationTitle('Membre placé dans la corbeille.'),
                RestoreAction::make()
                    ->label('Restaurer')
                    ->modalDescription('Le membre sera restauré en brouillon et ne sera pas visible sur le site avant une nouvelle publication.')
                    ->successNotificationTitle('Membre restauré en brouillon.'),
                ForceDeleteAction::make()
                    ->label('Supprimer définitivement')
                    ->modalHeading('Supprimer définitivement ce membre ?')
                    ->modalDescription('Cette action est irréversible. La fiche, ses traductions et sa photo seront définitivement supprimées.')
                    ->modalSubmitActionLabel('Supprimer définitivement')
                    ->successNotificationTitle('Membre supprimé définitivement.'),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['translations', 'media'])
                ->orderBy('sort_order')
                ->orderBy('full_name'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTeamMembers::route('/'),
            'create' => CreateTeamMember::route('/create'),
            'edit' => EditTeamMember::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return 'membre';
    }

    public static function getPluralModelLabel(): string
    {
        return 'membres';
    }
}

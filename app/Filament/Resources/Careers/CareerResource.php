<?php

declare(strict_types=1);

namespace App\Filament\Resources\Careers;

use App\Enums\CareerKind;
use App\Enums\Locale;
use App\Enums\PublicationStatus;
use App\Filament\Resources\Careers\Pages\CreateCareer;
use App\Filament\Resources\Careers\Pages\EditCareer;
use App\Filament\Resources\Careers\Pages\ListCareers;
use App\Filament\Support\AuthorizesCmsResource;
use App\Filament\Support\LocaleTabs;
use App\Models\Career;
use App\Support\CmsPublicUrl;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class CareerResource extends Resource
{
    use AuthorizesCmsResource;

    protected static ?string $model = Career::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static string|\UnitEnum|null $navigationGroup = 'À propos';

    protected static ?string $navigationLabel = 'Carrières';

    protected static ?int $navigationSort = 30;

    protected static ?string $slug = 'careers';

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
            Section::make('Paramètres de l’offre')
                ->description('Définissez le type d’opportunité, la date limite et le parcours de candidature. Une offre publiée apparaît automatiquement sur la page À propos.')
                ->schema([
                    Select::make('kind')
                        ->label('Type')
                        ->options([
                            CareerKind::Job->value => 'Emploi',
                            CareerKind::Internship->value => 'Stage',
                        ])
                        ->required(),
                    DateTimePicker::make('closes_at')
                        ->label('Date limite de candidature')
                        ->helperText('Laissez vide si aucune date limite n’est définie.'),
                    TextInput::make('application_url')
                        ->url()
                        ->maxLength(255)
                        ->label('Lien de candidature')
                        ->helperText('Sans lien externe, le bouton de candidature dirigera vers la page Contact.'),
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
            LocaleTabs::make(fn (string $locale): array => [
                TextInput::make("translations.{$locale}.slug")
                    ->label('Adresse de la page')
                    ->helperText('Facultatif : une adresse est générée automatiquement à partir du titre.'),
                TextInput::make("translations.{$locale}.title")
                    ->required($locale === Locale::French->value)
                    ->label('Intitulé de l’offre'),
                Textarea::make("translations.{$locale}.body")
                    ->label('Présentation de l’offre')
                    ->required($locale === Locale::French->value)
                    ->helperText('Présentez les missions, le profil recherché et les modalités utiles aux candidats.')
                    ->rows(10),
                TextInput::make("translations.{$locale}.meta_title")->label('Titre SEO'),
                Textarea::make("translations.{$locale}.meta_description")->label('Description SEO')->rows(3),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kind')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(function (CareerKind|string|null $state): string {
                        $kind = $state instanceof CareerKind ? $state : CareerKind::tryFrom((string) $state);

                        return $kind === CareerKind::Internship ? 'Stage' : 'Emploi';
                    }),
                TextColumn::make('title')
                    ->label('Titre')
                    ->getStateUsing(function (Career $record): string {
                        $translation = $record->translationFor('fr');

                        return is_object($translation) && isset($translation->title)
                            ? (string) $translation->title
                            : '—';
                    }),
                TextColumn::make('closes_at')->dateTime()->label('Clôture')->placeholder('—'),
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
                    ->visible(fn (Career $record): bool => ! $record->trashed()),
                Action::make('viewOnSite')
                    ->label('Voir sur le site')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Career $record): ?string => CmsPublicUrl::forRecord($record), shouldOpenInNewTab: true)
                    ->visible(fn (Career $record): bool => ! $record->trashed() && CmsPublicUrl::forRecord($record) !== null),
                DeleteAction::make()
                    ->label('Supprimer')
                    ->modalHeading('Placer cette offre dans la corbeille ?')
                    ->modalDescription('Cette suppression est réversible depuis l’onglet « Corbeille ».')
                    ->successNotificationTitle('Offre placée dans la corbeille.'),
                RestoreAction::make()
                    ->label('Restaurer')
                    ->modalDescription('L’offre sera restaurée en brouillon et ne sera pas visible sur le site avant une nouvelle publication.')
                    ->successNotificationTitle('Offre restaurée en brouillon.'),
                ForceDeleteAction::make()
                    ->label('Supprimer définitivement')
                    ->modalHeading('Supprimer définitivement cette offre ?')
                    ->modalDescription('Cette action est irréversible. La fiche et toutes ses traductions seront définitivement supprimées.')
                    ->modalSubmitActionLabel('Supprimer définitivement')
                    ->successNotificationTitle('Offre supprimée définitivement.'),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with('translations')
                ->latest('id'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCareers::route('/'),
            'create' => CreateCareer::route('/create'),
            'edit' => EditCareer::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return 'offre';
    }

    public static function getPluralModelLabel(): string
    {
        return 'offres';
    }
}

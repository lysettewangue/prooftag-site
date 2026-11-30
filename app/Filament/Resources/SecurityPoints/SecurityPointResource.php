<?php

declare(strict_types=1);

namespace App\Filament\Resources\SecurityPoints;

use App\Enums\PublicationStatus;
use App\Filament\Resources\SecurityPoints\Pages\EditSecurityPoint;
use App\Filament\Resources\SecurityPoints\Pages\ListSecurityPoints;
use App\Filament\Support\AuthorizesCmsResource;
use App\Filament\Support\ForbidsCreateAndDelete;
use App\Filament\Support\LocaleTabs;
use App\Models\SecurityPoint;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class SecurityPointResource extends Resource
{
    use AuthorizesCmsResource;
    use ForbidsCreateAndDelete;

    protected static ?string $model = SecurityPoint::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static string|\UnitEnum|null $navigationGroup = 'Contrôle technique';

    protected static ?string $navigationLabel = '12 points';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'technical-inspection/security-points';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Point du processus')
                ->description('Le numéro détermine la position du point sur la page publique. Les douze points constituent un ensemble fixe.')
                ->schema([
                    TextInput::make('sort_order')->disabled()->label('Position'),
                    TextInput::make('publication_status')->disabled()->label('État de publication')
                        ->formatStateUsing(fn (PublicationStatus|string|null $state): string => self::statusLabel($state)),
                ])->columns(2),
            LocaleTabs::make(fn (string $locale): array => [
                TextInput::make("translations.{$locale}.title")->required($locale === 'fr')->label('Titre du point'),
                Textarea::make("translations.{$locale}.body")->label('Explication')->rows(6)
                    ->helperText('Présentez clairement le rôle de ce point dans le processus de contrôle technique.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sort_order')->label('#')->sortable(),
                TextColumn::make('title')
                    ->label('Titre')
                    ->getStateUsing(function (SecurityPoint $record): string {
                        $translation = $record->translationFor('fr');

                        return is_object($translation) && isset($translation->title)
                            ? (string) $translation->title
                            : (string) $record->sort_order;
                    }),
                TextColumn::make('publication_status')->label('Statut')->badge()
                    ->formatStateUsing(fn (PublicationStatus|string|null $state): string => self::statusLabel($state)),
            ])
            ->recordActions([
                EditAction::make()->label('Modifier'),
                Action::make('viewOnSite')->label('Voir sur le site')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (SecurityPoint $record): string => url('/controle-technique/points-de-securisation#point-'.$record->sort_order), shouldOpenInNewTab: true)
                    ->visible(fn (SecurityPoint $record): bool => $record->isPubliclyVisibleIn('fr', now())),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('translations'))
            ->defaultSort('sort_order')
            ->paginated(false)
            ->reorderable('sort_order');
    }

    private static function statusLabel(PublicationStatus|string|null $state): string
    {
        $status = $state instanceof PublicationStatus ? $state : PublicationStatus::tryFrom((string) $state);

        return $status?->label() ?? (string) $state;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSecurityPoints::route('/'),
            'edit' => EditSecurityPoint::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return 'point de sécurisation';
    }

    public static function getPluralModelLabel(): string
    {
        return 'points de sécurisation';
    }
}

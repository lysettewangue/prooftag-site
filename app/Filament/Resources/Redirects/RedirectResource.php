<?php

declare(strict_types=1);

namespace App\Filament\Resources\Redirects;

use App\Filament\Resources\Redirects\Pages\CreateRedirect;
use App\Filament\Resources\Redirects\Pages\EditRedirect;
use App\Filament\Resources\Redirects\Pages\ListRedirects;
use App\Models\Redirect;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema as DatabaseSchema;

final class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|\UnitEnum|null $navigationGroup = 'Configuration du site';

    protected static ?string $navigationLabel = 'Redirections';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'redirects';

    public static function canDelete(Model $record): bool
    {
        return false;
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

    public static function form(Schema $schema): Schema
    {
        /** @var list<string> $hosts */
        $hosts = config('cms.allowed_redirect_hosts', []);

        return $schema->components([
            Section::make('Adresse à rediriger')
                ->description('Indiquez l’ancienne adresse qui ne doit plus aboutir à une page introuvable. Le chemin commence toujours par « / ».')
                ->schema([
                    Select::make('from_host')
                        ->label('Ancien domaine')
                        ->options(collect($hosts)->mapWithKeys(fn (string $host): array => [
                            $host => self::hostLabel($host),
                        ])->all())
                        ->default('www.prooftagcatis.com')
                        ->native(false)
                        ->required(),
                    TextInput::make('from_path')
                        ->label('Ancien chemin')
                        ->placeholder('/ancienne-page')
                        ->helperText('Cette règle couvre aussi les sous-chemins. Exemple : /ancienne-page couvre /ancienne-page/document.')
                        ->required()
                        ->startsWith('/')
                        ->maxLength(2048),
                ])->columns(2),

            Section::make('Nouvelle destination')
                ->description('La destination reste sur le site officiel. Utilisez uniquement le chemin de la page, sans nom de domaine.')
                ->schema([
                    TextInput::make('to_path')
                        ->label('Nouveau chemin')
                        ->placeholder('/a-propos')
                        ->helperText('Exemple : /a-propos ou /actualites/mon-article')
                        ->required()
                        ->startsWith('/')
                        ->maxLength(2048),
                    Select::make('status_code')
                        ->label('Type de redirection')
                        ->options([
                            301 => 'Permanente (301) — choix recommandé',
                            302 => 'Temporaire (302)',
                        ])
                        ->default(301)
                        ->native(false)
                        ->required(),
                    Toggle::make('is_active')
                        ->label('Redirection active')
                        ->helperText('Désactivez temporairement la règle au lieu de la supprimer.')
                        ->default(true),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('from_host')->label('Ancien domaine')->formatStateUsing(fn (string $state): string => self::hostLabel($state))->searchable(),
                TextColumn::make('from_path')->label('Ancien chemin')->searchable()->copyable(),
                TextColumn::make('to_path')->label('Destination')->searchable()->copyable(),
                TextColumn::make('status_code')->label('Type')->badge()
                    ->formatStateUsing(fn (int|string $state): string => (int) $state === 301 ? 'Permanente' : 'Temporaire')
                    ->color(fn (int|string $state): string => (int) $state === 301 ? 'success' : 'warning'),
                IconColumn::make('is_active')->boolean()->label('Active'),
            ])
            ->filters([
                SelectFilter::make('is_active')->label('État')->options([
                    1 => 'Actives',
                    0 => 'Désactivées',
                ]),
                SelectFilter::make('status_code')->label('Type')->options([
                    301 => 'Permanentes (301)',
                    302 => 'Temporaires (302)',
                ]),
            ])
            ->recordActions([
                EditAction::make()->label('Modifier'),
                Action::make('viewTarget')
                    ->label('Ouvrir la destination')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (Redirect $record): string => url($record->to_path), shouldOpenInNewTab: true),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->latest('id'))
            ->defaultPaginationPageOption(25);
    }

    public static function getNavigationBadge(): ?string
    {
        if (! DatabaseSchema::hasTable('redirects')) {
            return null;
        }

        $count = Redirect::query()->where('is_active', true)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'primary';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRedirects::route('/'),
            'create' => CreateRedirect::route('/create'),
            'edit' => EditRedirect::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return 'redirection';
    }

    public static function getPluralModelLabel(): string
    {
        return 'redirections';
    }

    private static function hostLabel(string $host): string
    {
        return match ($host) {
            'www.prooftagcatis.com' => 'Site principal — www.prooftagcatis.com',
            'prooftagcatis.com' => 'Ancien domaine sans www — prooftagcatis.com',
            'site.prooftagcatis.com' => 'Ancien site — site.prooftagcatis.com',
            'net.prooftagcatis.com' => 'Ancien portail — net.prooftagcatis.com',
            default => $host,
        };
    }
}

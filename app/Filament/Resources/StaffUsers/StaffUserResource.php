<?php

declare(strict_types=1);

namespace App\Filament\Resources\StaffUsers;

use App\Enums\StaffRole;
use App\Filament\Resources\StaffUsers\Pages\CreateStaffUser;
use App\Filament\Resources\StaffUsers\Pages\EditStaffUser;
use App\Filament\Resources\StaffUsers\Pages\ListStaffUsers;
use App\Models\User;
use App\Support\StaffUsers;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class StaffUserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|\UnitEnum|null $navigationGroup = 'Administration';

    protected static ?string $navigationLabel = 'Utilisateurs';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'users';

    public static function canDelete(Model $record): bool
    {
        $actor = auth()->user();

        if (! $actor instanceof User || ! $record instanceof User) {
            return false;
        }

        if ($actor->is($record) || StaffUsers::isLastSuperAdmin($record)) {
            return false;
        }

        return $actor->can('delete', $record);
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
        return $schema->components([
            Section::make('Compte')
                ->description('Renseignez l’identité de la personne et choisissez le rôle correspondant à ses responsabilités.')
                ->schema([
                    TextInput::make('name')->required()->maxLength(255)->label('Nom'),
                    TextInput::make('email')
                        ->email()
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(255)
                        ->label('E-mail'),
                    TextInput::make('password')
                        ->password()
                        ->revealable()
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->minLength(8)
                        ->autocomplete('new-password')
                        ->helperText(fn (string $operation): string => $operation === 'create'
                            ? 'Au moins 8 caractères.'
                            : 'Laissez vide pour conserver le mot de passe actuel.')
                        ->label('Mot de passe'),
                    Select::make('role')
                        ->label('Rôle')
                        ->options(self::roleOptions())
                        ->helperText('Le rôle détermine automatiquement les rubriques et les actions autorisées.')
                        ->native(false)
                        ->required(),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        $superAdminCount = null;

        return $table
            ->columns([
                TextColumn::make('name')->label('Nom')->searchable(),
                TextColumn::make('email')->label('E-mail')->searchable(),
                TextColumn::make('role')
                    ->label('Rôle')
                    ->badge()
                    ->color('info')
                    ->getStateUsing(function (User $record): string {
                        $code = $record->getRoleNames()->first();
                        $role = is_string($code) ? StaffRole::tryFrom($code) : null;

                        return $role instanceof StaffRole ? StaffUsers::label($role) : '—';
                    }),
                TextColumn::make('protection')
                    ->label('Protection')
                    ->badge()
                    ->color('warning')
                    ->getStateUsing(function (User $record) use (&$superAdminCount): ?string {
                        $actor = auth()->user();

                        if ($actor instanceof User && $actor->is($record)) {
                            return 'Votre compte';
                        }

                        if (! $record->hasRole(StaffRole::SuperAdmin->value)) {
                            return null;
                        }

                        $superAdminCount ??= StaffUsers::superAdminCount();

                        return $superAdminCount === 1 ? 'Compte essentiel' : null;
                    })
                    ->placeholder('—'),
                TextColumn::make('updated_at')
                    ->label('Dernière modification')
                    ->dateTime('d/m/Y à H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('staff_role')
                    ->label('Rôle')
                    ->options(self::roleOptions())
                    ->query(function (Builder $query, array $data): Builder {
                        $role = $data['value'] ?? null;

                        return $query->when(
                            is_string($role) && $role !== '',
                            fn (Builder $query): Builder => $query->whereHas(
                                'roles',
                                fn (Builder $query): Builder => $query->where('name', $role),
                            ),
                        );
                    }),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with('roles')
                ->latest('id'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStaffUsers::route('/'),
            'create' => CreateStaffUser::route('/create'),
            'edit' => EditStaffUser::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return 'utilisateur';
    }

    public static function getPluralModelLabel(): string
    {
        return 'utilisateurs';
    }

    /**
     * @return array<string, string>
     */
    private static function roleOptions(): array
    {
        $actor = auth()->user();
        $includeSuper = $actor instanceof User && $actor->hasRole(StaffRole::SuperAdmin->value);
        $options = [];

        foreach (StaffRole::cases() as $role) {
            if ($role === StaffRole::SuperAdmin && ! $includeSuper) {
                continue;
            }

            $options[$role->value] = StaffUsers::label($role);
        }

        return $options;
    }
}

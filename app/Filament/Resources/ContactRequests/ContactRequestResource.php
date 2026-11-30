<?php

declare(strict_types=1);

namespace App\Filament\Resources\ContactRequests;

use App\Enums\ContactRequestStatus;
use App\Filament\Resources\ContactRequests\Pages\EditContactRequest;
use App\Filament\Resources\ContactRequests\Pages\ListContactRequests;
use App\Filament\Support\AuthorizesCmsResource;
use App\Models\ContactRequest;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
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

final class ContactRequestResource extends Resource
{
    use AuthorizesCmsResource;

    protected static ?string $model = ContactRequest::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static string|\UnitEnum|null $navigationGroup = 'Contact';

    protected static ?string $navigationLabel = 'Messages reçus';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'contact-requests';

    public static function getNavigationBadge(): ?string
    {
        $count = ContactRequest::query()->where('status', ContactRequestStatus::New)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    public static function canCreate(): bool
    {
        return false;
    }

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
        return $schema->components([
            Section::make('Suivi de la demande')
                ->description('Le statut indique où en est le traitement. Utilisez les actions en haut de la page pour le faire évoluer.')
                ->schema([
                    TextInput::make('status')
                        ->disabled()
                        ->label('Statut actuel')
                        ->formatStateUsing(fn (ContactRequestStatus|string|null $state): string => self::statusLabel($state)),
                    TextInput::make('created_at')
                        ->disabled()
                        ->label('Reçue le')
                        ->formatStateUsing(fn ($state): string => $state instanceof \DateTimeInterface ? $state->format('d/m/Y à H:i') : (string) $state),
                    TextInput::make('locale')
                        ->disabled()
                        ->label('Langue du formulaire')
                        ->formatStateUsing(fn (?string $state): string => $state === 'en' ? 'Anglais' : 'Français'),
                ])->columns(3),
            Section::make('Coordonnées du demandeur')
                ->description('Utilisez les boutons « Répondre par e-mail » ou « Appeler » en haut de la page.')
                ->schema([
                    TextInput::make('name')->disabled()->label('Nom'),
                    TextInput::make('organization')->disabled()->label('Organisation / Entreprise'),
                    TextInput::make('email')->disabled()->label('E-mail'),
                    TextInput::make('phone')->disabled()->label('Téléphone'),
                ])->columns(2),
            Section::make('Message')
                ->schema([
                    TextInput::make('subject')->disabled()->label('Objet'),
                    Textarea::make('message')->disabled()->rows(10)->label('Contenu du message')->columnSpanFull(),
                ]),
            Section::make('Informations techniques')
                ->description('Informations réservées au diagnostic et à la lutte contre les abus. Elles ne sont jamais affichées sur le site public.')
                ->schema([
                    TextInput::make('ip')->disabled()->label('Adresse IP'),
                    TextInput::make('user_agent')->disabled()->label('Navigateur / appareil'),
                    TextInput::make('notified_at')
                        ->disabled()
                        ->label('Notification envoyée le')
                        ->formatStateUsing(fn ($state): string => $state instanceof \DateTimeInterface ? $state->format('d/m/Y à H:i') : ($state ? (string) $state : 'Non envoyée')),
                ])
                ->columns(2)
                ->collapsible()
                ->collapsed(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->dateTime('d/m/Y H:i')->label('Reçue')->sortable(),
                TextColumn::make('name')->label('Nom')->searchable(),
                TextColumn::make('organization')->label('Organisation')->toggleable(),
                TextColumn::make('email')
                    ->label('E-mail')
                    ->searchable()
                    ->copyable()
                    ->url(fn (ContactRequest $record): string => 'mailto:'.$record->email),
                TextColumn::make('subject')->label('Objet')->limit(55)->wrap(),
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->formatStateUsing(fn (ContactRequestStatus|string|null $state): string => self::statusLabel($state))
                    ->color(fn (ContactRequestStatus|string|null $state): string => self::statusColor($state)),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        ContactRequestStatus::New->value => 'Nouveau',
                        ContactRequestStatus::InProgress->value => 'En cours',
                        ContactRequestStatus::Responded->value => 'Répondu',
                        ContactRequestStatus::Closed->value => 'Clos',
                        ContactRequestStatus::Spam->value => 'Spam',
                    ]),
            ])
            ->recordActions([
                EditAction::make()->label('Ouvrir'),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->latest('id'));
    }

    public static function statusLabel(ContactRequestStatus|string|null $state): string
    {
        return match (self::status($state)) {
            ContactRequestStatus::New => 'Nouveau',
            ContactRequestStatus::InProgress => 'En cours',
            ContactRequestStatus::Responded => 'Répondu',
            ContactRequestStatus::Closed => 'Clos',
            ContactRequestStatus::Spam => 'Spam',
            default => '—',
        };
    }

    public static function statusColor(ContactRequestStatus|string|null $state): string
    {
        return match (self::status($state)) {
            ContactRequestStatus::New => 'danger',
            ContactRequestStatus::InProgress => 'primary',
            ContactRequestStatus::Responded => 'success',
            ContactRequestStatus::Closed => 'gray',
            ContactRequestStatus::Spam => 'warning',
            default => 'gray',
        };
    }

    private static function status(ContactRequestStatus|string|null $state): ?ContactRequestStatus
    {
        return $state instanceof ContactRequestStatus
            ? $state
            : ContactRequestStatus::tryFrom((string) $state);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContactRequests::route('/'),
            'edit' => EditContactRequest::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return 'demande';
    }

    public static function getPluralModelLabel(): string
    {
        return 'demandes';
    }
}

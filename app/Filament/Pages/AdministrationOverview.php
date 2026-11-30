<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\StaffRole;
use App\Filament\Resources\ActivityLog\ActivityLogResource;
use App\Filament\Resources\StaffUsers\StaffUserResource;
use App\Models\Activity;
use App\Models\Role;
use App\Models\User;
use App\Support\StaffAccess;
use App\Support\StaffUsers;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

final class AdministrationOverview extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|\UnitEnum|null $navigationGroup = 'Administration';

    protected static ?string $navigationLabel = 'Vue d’ensemble';

    protected static ?string $title = 'Utilisateurs et accès';

    protected static ?string $slug = 'administration-overview';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.administration-overview';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && StaffAccess::isAdmin($user);
    }

    public function getSubheading(): string
    {
        return 'Gérez les comptes, comprenez les responsabilités de chaque rôle et consultez les actions sensibles.';
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('createUser')
                ->label('Ajouter un utilisateur')
                ->icon(Heroicon::OutlinedUserPlus)
                ->url(StaffUserResource::getUrl('create')),
        ];
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $roleCounts = Role::query()
            ->whereIn('name', StaffRole::codes())
            ->withCount('users')
            ->get()
            ->keyBy('name');

        $roles = array_map(static function (StaffRole $role) use ($roleCounts): array {
            $record = $roleCounts->get($role->value);

            return [
                'label' => StaffUsers::label($role),
                'description' => StaffUsers::description($role),
                'capabilities' => StaffUsers::capabilities($role),
                'users' => (int) ($record?->users_count ?? 0),
            ];
        }, StaffRole::cases());

        return [
            'summaryCards' => [
                [
                    'label' => 'Utilisateurs',
                    'description' => 'Comptes autorisés à se connecter à l’administration.',
                    'count' => User::query()->count(),
                    'count_label' => 'compte(s)',
                    'url' => StaffUserResource::getUrl('index'),
                    'action' => 'Gérer les utilisateurs',
                ],
                [
                    'label' => 'Rôles fixes',
                    'description' => 'Responsabilités prévues pour protéger le site et simplifier les affectations.',
                    'count' => count(StaffRole::cases()),
                    'count_label' => 'rôles',
                    'url' => '#administration-roles',
                    'action' => 'Comprendre les rôles',
                ],
                [
                    'label' => 'Journal de sécurité',
                    'description' => 'Historique en lecture seule des connexions et modifications de comptes.',
                    'count' => Activity::query()->count(),
                    'count_label' => 'événement(s)',
                    'url' => ActivityLogResource::getUrl('index'),
                    'action' => 'Consulter le journal',
                ],
            ],
            'roles' => $roles,
        ];
    }
}

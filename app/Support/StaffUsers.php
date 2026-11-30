<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\StaffRole;
use App\Models\User;

final class StaffUsers
{
    public static function superAdminCount(): int
    {
        return User::query()->role(StaffRole::SuperAdmin->value)->count();
    }

    public static function isLastSuperAdmin(User $user): bool
    {
        return $user->hasRole(StaffRole::SuperAdmin->value)
            && self::superAdminCount() === 1;
    }

    public static function canAssign(User $actor, StaffRole $role): bool
    {
        if (! StaffAccess::isAdmin($actor)) {
            return false;
        }

        if ($role === StaffRole::SuperAdmin && ! $actor->hasRole(StaffRole::SuperAdmin->value)) {
            return false;
        }

        return true;
    }

    public static function label(StaffRole $role): string
    {
        return match ($role) {
            StaffRole::SuperAdmin => 'Super administrateur',
            StaffRole::Admin => 'Administrateur',
            StaffRole::ContentManager => 'Responsable contenu',
            StaffRole::TechnicalEditor => 'Rédacteur technique',
            StaffRole::CommunicationsEditor => 'Rédacteur communication',
            StaffRole::Translator => 'Traducteur',
            StaffRole::ReviewerPublisher => 'Relecteur / Publieur',
            StaffRole::SupportAgent => 'Agent support',
        };
    }

    public static function description(StaffRole $role): string
    {
        return match ($role) {
            StaffRole::SuperAdmin => 'Accès complet, y compris les comptes administrateurs et les réglages sensibles.',
            StaffRole::Admin => 'Administration quotidienne du site et des utilisateurs, hors gestion des super administrateurs.',
            StaffRole::ContentManager => 'Coordination et mise à jour de l’ensemble des contenus éditoriaux.',
            StaffRole::TechnicalEditor => 'Gestion des contenus techniques, des centres, des équipements et des solutions.',
            StaffRole::CommunicationsEditor => 'Gestion des actualités, des pages institutionnelles et des communications.',
            StaffRole::Translator => 'Adaptation des contenus français et anglais, sans pouvoir de publication.',
            StaffRole::ReviewerPublisher => 'Relecture, validation et mise en ligne des contenus prêts à publier.',
            StaffRole::SupportAgent => 'Consultation et traitement des messages reçus depuis le formulaire de contact.',
        };
    }

    /**
     * @return list<string>
     */
    public static function capabilities(StaffRole $role): array
    {
        return match ($role) {
            StaffRole::SuperAdmin => ['Tous les modules', 'Utilisateurs et rôles', 'Configuration sensible'],
            StaffRole::Admin => ['Tous les contenus', 'Utilisateurs', 'Configuration du site'],
            StaffRole::ContentManager => ['Contenus techniques', 'Contenus institutionnels', 'Traductions'],
            StaffRole::TechnicalEditor => ['Contrôle technique', 'Centres et équipements', 'Solutions'],
            StaffRole::CommunicationsEditor => ['Actualités et articles', 'À propos', 'Messages de contact'],
            StaffRole::Translator => ['Version française', 'Version anglaise'],
            StaffRole::ReviewerPublisher => ['Relecture', 'Validation', 'Publication'],
            StaffRole::SupportAgent => ['Boîte de réception', 'Suivi des demandes'],
        };
    }
}

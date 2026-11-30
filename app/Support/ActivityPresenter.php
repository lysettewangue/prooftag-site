<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Activity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

final class ActivityPresenter
{
    /** @return array<string, string> */
    public static function eventOptions(): array
    {
        return [
            'login' => 'Connexion réussie',
            'logout' => 'Déconnexion',
            'login_failed' => 'Échec de connexion',
            'created' => 'Création',
            'updated' => 'Modification',
            'deleted' => 'Suppression',
            'restored' => 'Restauration',
            'published' => 'Publication',
            'verified' => 'Vérification',
            'role_attached' => 'Rôle attribué',
            'role_detached' => 'Rôle retiré',
            'permission_attached' => 'Autorisation attribuée',
            'permission_detached' => 'Autorisation retirée',
        ];
    }

    public static function eventLabel(?string $event): string
    {
        if ($event === null || $event === '') {
            return 'Action enregistrée';
        }

        return self::eventOptions()[$event] ?? ucfirst(str_replace('_', ' ', $event));
    }

    public static function eventColor(?string $event): string
    {
        return match ($event) {
            'login', 'created', 'published', 'verified', 'restored', 'role_attached', 'permission_attached' => 'success',
            'login_failed', 'deleted', 'role_detached', 'permission_detached' => 'danger',
            'updated' => 'warning',
            'logout' => 'gray',
            default => 'info',
        };
    }

    public static function logLabel(?string $logName): string
    {
        return match ($logName) {
            'auth' => 'Connexions',
            'staff' => 'Administration',
            default => 'Système',
        };
    }

    public static function actor(Activity $activity): string
    {
        $causer = $activity->causer;

        if (! $causer instanceof Model) {
            return $activity->event === 'login_failed' ? 'Utilisateur non identifié' : 'Action automatique';
        }

        $name = trim((string) ($causer->getAttribute('name') ?? ''));
        $email = trim((string) ($causer->getAttribute('email') ?? ''));

        if ($name !== '' && $email !== '') {
            return $name.' ('.$email.')';
        }

        return $name !== '' ? $name : ($email !== '' ? $email : 'Utilisateur #'.$causer->getKey());
    }

    public static function subject(Activity $activity): string
    {
        if ($activity->subject_type === null) {
            return self::logLabel($activity->log_name);
        }

        $label = self::subjectTypeLabel($activity->subject_type);

        return $activity->subject_id !== null ? $label.' #'.$activity->subject_id : $label;
    }

    public static function summary(Activity $activity): string
    {
        $subject = self::subject($activity);

        return match ($activity->event) {
            'login' => 'Connexion réussie à l’administration.',
            'logout' => 'Déconnexion de l’administration.',
            'login_failed' => 'Une tentative de connexion a échoué.',
            'created' => $subject.' a été créé.',
            'updated' => $subject.' a été modifié.',
            'deleted' => $subject.' a été supprimé.',
            'restored' => $subject.' a été restauré.',
            'published' => $subject.' a été publié.',
            'verified' => $subject.' a été vérifié.',
            'role_attached' => 'Un rôle a été attribué à '.$subject.'.',
            'role_detached' => 'Un rôle a été retiré de '.$subject.'.',
            'permission_attached' => 'Une autorisation a été attribuée à '.$subject.'.',
            'permission_detached' => 'Une autorisation a été retirée de '.$subject.'.',
            default => $activity->description !== '' ? $activity->description : 'Action enregistrée.',
        };
    }

    public static function details(Activity $activity): string
    {
        $properties = $activity->properties instanceof Collection
            ? $activity->properties
            : collect($activity->properties);
        $details = [];

        $ip = trim((string) $properties->get('ip', ''));

        if ($ip !== '') {
            $details[] = 'Adresse IP : '.$ip;
        }

        $attributes = $properties->get('attributes');

        if (is_array($attributes) && $attributes !== []) {
            $fields = array_values(array_filter(
                array_keys($attributes),
                static fn (string $field): bool => ! in_array($field, ['password', 'remember_token'], true),
            ));

            if ($fields !== []) {
                $details[] = 'Champs concernés : '.implode(', ', array_map(self::fieldLabel(...), $fields));
            }
        }

        if ($properties->has('payload')) {
            $details[] = 'Les droits du compte ont été actualisés.';
        }

        return $details !== [] ? implode(' • ', $details) : 'Aucun détail supplémentaire.';
    }

    private static function fieldLabel(string $field): string
    {
        return match ($field) {
            'name' => 'nom',
            'email' => 'e-mail',
            'publication_status' => 'statut de publication',
            'published_at' => 'date de publication',
            'sort_order' => 'position',
            default => str_replace('_', ' ', $field),
        };
    }

    private static function subjectTypeLabel(string $type): string
    {
        return match (class_basename($type)) {
            'User' => 'Utilisateur',
            'Role' => 'Rôle',
            'Page' => 'Page du site',
            'Post' => 'Publication',
            'Category' => 'Catégorie',
            'Product' => 'Produit',
            'Expertise' => 'Expertise',
            'Resource' => 'Ressource',
            'TeamMember' => 'Membre de l’équipe',
            'Partner' => 'Partenaire',
            'Career' => 'Offre de carrière',
            'InspectionCentre' => 'Centre de contrôle',
            'Equipment' => 'Équipement',
            'SecurityPoint' => 'Point de sécurisation',
            'ContactRequest' => 'Message de contact',
            'Redirect' => 'Redirection',
            'Media' => 'Média',
            'SiteSetting' => 'Paramètres du site',
            default => class_basename($type),
        };
    }
}

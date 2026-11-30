<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Media\MediaRules;
use Illuminate\Support\Arr;
use Spatie\MediaLibrary\MediaCollections\Models\Media as BaseMedia;

class Media extends BaseMedia
{
    public function ownerTypeLabel(): string
    {
        return match (class_basename((string) $this->model_type)) {
            'Career' => 'Offre de carrière',
            'Equipment' => 'Équipement',
            'Expertise' => 'Expertise',
            'InspectionCentre' => 'Centre de contrôle',
            'Page' => 'Page du site',
            'Partner' => 'Partenaire',
            'Post' => 'Actualité ou article',
            'Product' => 'Produit',
            'Resource' => 'Document',
            'SiteSetting' => 'Paramètres du site',
            'TeamMember' => 'Membre de l’équipe',
            default => class_basename((string) $this->model_type) ?: 'Contenu',
        };
    }

    public function collectionLabel(): string
    {
        return match ((string) $this->collection_name) {
            'documents' => 'Document PDF',
            'images' => 'Image',
            default => (string) $this->collection_name,
        };
    }

    public function formattedFileSize(): string
    {
        $bytes = max(0, (int) $this->size);

        if ($bytes < 1024) {
            return $bytes.' o';
        }

        if ($bytes < 1024 * 1024) {
            return number_format($bytes / 1024, 1, ',', ' ').' Ko';
        }

        return number_format($bytes / (1024 * 1024), 1, ',', ' ').' Mo';
    }

    public function hasRequiredMetadata(): bool
    {
        return $this->rights() !== '' && (! $this->isImage() || $this->altFr() !== '');
    }

    public function altFr(): string
    {
        return (string) ($this->getCustomProperty('alt.fr') ?? $this->custom_properties['alt.fr'] ?? '');
    }

    public function altEn(): string
    {
        return (string) ($this->getCustomProperty('alt.en') ?? $this->custom_properties['alt.en'] ?? '');
    }

    public function rights(): string
    {
        return (string) $this->getCustomProperty('rights', '');
    }

    public function isImage(): bool
    {
        return MediaRules::isImage((string) $this->mime_type);
    }

    public function writeCmsProperty(string $key, string $value): void
    {
        $properties = $this->custom_properties;
        Arr::set($properties, $key, $value);

        if (str_contains($key, '.')) {
            unset($properties[$key]);
        }

        $this->custom_properties = $properties;
    }
}

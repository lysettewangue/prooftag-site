<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\LibraryDocuments\LibraryDocumentResource;
use App\Filament\Resources\MediaLibrary\MediaLibraryResource;
use App\Models\Media;
use App\Models\Resource as CmsResource;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

final class ResourcesOverview extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedFolderOpen;

    protected static string|\UnitEnum|null $navigationGroup = 'Ressources';

    protected static ?string $navigationLabel = 'Vue d’ensemble';

    protected static ?string $title = 'Gestion des ressources';

    protected static ?string $slug = 'resources-overview';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.resources-overview';

    public static function canAccess(): bool
    {
        return LibraryDocumentResource::canViewAny() || MediaLibraryResource::canViewAny();
    }

    public function getSubheading(): string
    {
        return 'Publiez les documents officiels du site et contrôlez les fichiers utilisés dans les différents contenus.';
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('newDocument')
                ->label('Ajouter un document')
                ->icon(Heroicon::OutlinedPlus)
                ->url(LibraryDocumentResource::getUrl('create')),
            Action::make('viewResourcesPage')
                ->label('Voir la page publique')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(url('/ressources'), shouldOpenInNewTab: true),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $totalDocuments = CmsResource::query()->count();
        $publishedDocuments = CmsResource::query()
            ->publiclyVisible(now())
            ->forLocale('fr')
            ->count();
        $documentsWithPdf = CmsResource::query()
            ->whereHas('media', fn ($query) => $query->where('collection_name', 'documents'))
            ->count();
        $documentsWithoutPdf = CmsResource::query()
            ->whereDoesntHave('media', fn ($query) => $query->where('collection_name', 'documents'))
            ->count();
        $mediaCount = Media::query()->count();
        $imageCount = Media::query()->where('mime_type', 'like', 'image/%')->count();
        $pdfCount = Media::query()->where('mime_type', 'application/pdf')->count();

        return [
            'cards' => [
                [
                    'label' => 'Documents',
                    'description' => 'Titres, résumés, statuts réglementaires, sources officielles et fichiers PDF affichés sur la page Ressources.',
                    'total' => $totalDocuments,
                    'published' => $publishedDocuments,
                    'secondary' => "{$documentsWithPdf} PDF joint(s)",
                    'warning' => $documentsWithoutPdf > 0 ? "{$documentsWithoutPdf} document(s) sans PDF" : null,
                    'manage_url' => LibraryDocumentResource::getUrl('index'),
                    'create_url' => LibraryDocumentResource::getUrl('create'),
                    'site_url' => url('/ressources'),
                ],
                [
                    'label' => 'Médiathèque',
                    'description' => 'Inventaire technique des fichiers déjà rattachés aux différentes rubriques du site.',
                    'total' => $mediaCount,
                    'published' => null,
                    'secondary' => "{$imageCount} image(s) · {$pdfCount} PDF",
                    'warning' => null,
                    'manage_url' => MediaLibraryResource::getUrl('index'),
                    'create_url' => null,
                    'site_url' => null,
                ],
            ],
            'workflow' => [
                ['number' => '1', 'title' => 'Créer la fiche', 'body' => 'Renseignez le titre public, le résumé, le statut réglementaire et la source.'],
                ['number' => '2', 'title' => 'Joindre le PDF', 'body' => 'Le fichier est obligatoire avant toute publication.'],
                ['number' => '3', 'title' => 'Publier', 'body' => 'Utilisez l’action de publication lorsque les informations ont été vérifiées.'],
                ['number' => '4', 'title' => 'Contrôler le rendu', 'body' => 'Le bouton « Voir sur le site » ouvre directement le document public.'],
            ],
        ];
    }
}

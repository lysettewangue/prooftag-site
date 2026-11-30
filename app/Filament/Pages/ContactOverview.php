<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\ContactRequestStatus;
use App\Filament\Resources\ContactRequests\ContactRequestResource;
use App\Models\ContactRequest;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

final class ContactOverview extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|\UnitEnum|null $navigationGroup = 'Contact';

    protected static ?string $navigationLabel = 'Vue d’ensemble';

    protected static ?string $title = 'Gestion des demandes de contact';

    protected static ?string $slug = 'contact-overview';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.contact-overview';

    public static function canAccess(): bool
    {
        return ContactRequestResource::canViewAny();
    }

    public function getSubheading(): string
    {
        return 'Consultez les messages envoyés depuis le site et suivez leur traitement jusqu’à leur clôture.';
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('openInbox')
                ->label('Ouvrir les messages')
                ->icon(Heroicon::OutlinedInbox)
                ->url(ContactRequestResource::getUrl('index')),
            Action::make('viewContactPage')
                ->label('Voir la page Contact')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(url('/contact'), shouldOpenInNewTab: true),
        ];
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $counts = ContactRequest::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $count = static fn (ContactRequestStatus $status): int => (int) ($counts[$status->value] ?? 0);

        return [
            'total' => ContactRequest::query()->count(),
            'cards' => [
                [
                    'label' => 'Nouveaux messages',
                    'description' => 'Demandes reçues qui n’ont pas encore été prises en charge.',
                    'count' => $count(ContactRequestStatus::New),
                    'status' => 'new',
                    'url' => ContactRequestResource::getUrl('index', ['activeTab' => 'new']),
                ],
                [
                    'label' => 'En cours',
                    'description' => 'Messages actuellement traités par l’équipe.',
                    'count' => $count(ContactRequestStatus::InProgress),
                    'status' => 'in_progress',
                    'url' => ContactRequestResource::getUrl('index', ['activeTab' => 'in_progress']),
                ],
                [
                    'label' => 'Répondus',
                    'description' => 'Demandes pour lesquelles une réponse a été envoyée.',
                    'count' => $count(ContactRequestStatus::Responded),
                    'status' => 'responded',
                    'url' => ContactRequestResource::getUrl('index', ['activeTab' => 'responded']),
                ],
                [
                    'label' => 'Clos',
                    'description' => 'Échanges terminés et conservés dans l’historique.',
                    'count' => $count(ContactRequestStatus::Closed),
                    'status' => 'closed',
                    'url' => ContactRequestResource::getUrl('index', ['activeTab' => 'closed']),
                ],
            ],
        ];
    }
}

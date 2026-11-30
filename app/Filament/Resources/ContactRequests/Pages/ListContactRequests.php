<?php

declare(strict_types=1);

namespace App\Filament\Resources\ContactRequests\Pages;

use App\Enums\ContactRequestStatus;
use App\Filament\Resources\ContactRequests\ContactRequestResource;
use App\Models\ContactRequest;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

final class ListContactRequests extends ListRecords
{
    protected static string $resource = ContactRequestResource::class;

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        return [
            'new' => $this->statusTab('Nouveaux', ContactRequestStatus::New, Heroicon::OutlinedBellAlert),
            'in_progress' => $this->statusTab('En cours', ContactRequestStatus::InProgress, Heroicon::OutlinedClock),
            'responded' => $this->statusTab('Répondus', ContactRequestStatus::Responded, Heroicon::OutlinedCheckCircle),
            'closed' => $this->statusTab('Clos', ContactRequestStatus::Closed, Heroicon::OutlinedArchiveBox),
            'spam' => $this->statusTab('Spam', ContactRequestStatus::Spam, Heroicon::OutlinedExclamationTriangle),
            'all' => Tab::make('Tous')
                ->icon(Heroicon::OutlinedInbox)
                ->badge(ContactRequest::query()->count()),
        ];
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewContactPage')
                ->label('Voir le formulaire public')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(url('/contact'), shouldOpenInNewTab: true),
        ];
    }

    private function statusTab(string $label, ContactRequestStatus $status, Heroicon $icon): Tab
    {
        $count = ContactRequest::query()->where('status', $status)->count();

        return Tab::make($label)
            ->icon($icon)
            ->badge($count)
            ->badgeColor($status === ContactRequestStatus::New && $count > 0 ? 'danger' : 'gray')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', $status));
    }
}

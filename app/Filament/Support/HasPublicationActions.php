<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Actions\Publication\TransitionPublication;
use App\Domain\Exceptions\DomainRuleViolation;
use App\Enums\PublicationStatus;
use App\Models\User;
use App\Support\CmsPublicUrl;
use DateTimeImmutable;
use DateTimeInterface;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;

trait HasPublicationActions
{
    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return $this->publicationActions();
    }

    /**
     * @return array<int, Action>
     */
    protected function publicationActions(): array
    {
        $actions = [
            $this->transitionAction('returnToDraft', 'Remettre en brouillon', PublicationStatus::Draft, 'update'),
            $this->transitionAction('submit', 'Soumettre à relecture', PublicationStatus::UnderReview, 'update'),
            $this->transitionAction('approve', 'Approuver', PublicationStatus::Approved, 'update'),
            $this->transitionAction('publish', 'Publier', PublicationStatus::Published, 'publish'),
            Action::make('schedule')
                ->label('Programmer')
                ->visible(fn (): bool => $this->canTransition(PublicationStatus::Scheduled, 'publish'))
                ->form([
                    DateTimePicker::make('scheduled_for')
                        ->label('Date de publication')
                        ->required()
                        ->after('now'),
                ])
                ->action(function (array $data): void {
                    $this->savePendingFormChanges();

                    $when = $data['scheduled_for'] ?? null;
                    $this->runTransition(PublicationStatus::Scheduled, is_string($when) ? new DateTimeImmutable($when) : null);
                }),
            $this->transitionAction('archive', 'Archiver', PublicationStatus::Archived, 'publish')
                ->color('danger')
                ->requiresConfirmation(),
        ];

        array_unshift(
            $actions,
            Action::make('viewOnSite')
                ->label('Voir sur le site')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (): ?string => CmsPublicUrl::forRecord($this->getRecord()), shouldOpenInNewTab: true)
                ->visible(fn (): bool => CmsPublicUrl::forRecord($this->getRecord()) !== null),
        );

        return $actions;
    }

    protected function transitionAction(string $name, string $label, PublicationStatus $to, string $ability): Action
    {
        return Action::make($name)
            ->label($label)
            ->visible(fn (): bool => $this->canTransition($to, $ability))
            ->action(function () use ($to): void {
                $this->savePendingFormChanges();
                $this->runTransition($to);
            });
    }

    /**
     * Publication actions live in the page header, outside the edit form. Persist
     * the current form state first so an uploaded image or edited copy is never
     * left in Livewire's temporary storage when an editor clicks "Publier".
     */
    protected function savePendingFormChanges(): void
    {
        if (method_exists($this, 'save')) {
            $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
        }
    }

    protected function canTransition(PublicationStatus $to, string $ability): bool
    {
        $record = $this->getRecord();
        $user = auth()->user();

        if (! $user instanceof User) {
            return false;
        }

        if (! method_exists($record, 'canTransitionTo') || ! $record->canTransitionTo($to)) {
            return false;
        }

        if ($to === PublicationStatus::Approved) {
            return $user->can('update', $record) || $user->can('publish', $record);
        }

        return $user->can($ability, $record);
    }

    protected function runTransition(PublicationStatus $to, ?DateTimeInterface $when = null): void
    {
        $record = $this->getRecord();
        $user = auth()->user();

        if (! $user instanceof User) {
            return;
        }

        try {
            (new TransitionPublication)->handle($record, $to, $user, $when);
            Notification::make()->success()->title('Statut mis à jour.')->send();
        } catch (DomainRuleViolation $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            throw new Halt;
        } catch (AuthorizationException $exception) {
            Notification::make()->danger()->title('Action non autorisée.')->send();

            throw new Halt;
        }

        $this->refreshFormData(['publication_status', 'published_at', 'scheduled_for']);
    }
}

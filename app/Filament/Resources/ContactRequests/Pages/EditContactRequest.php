<?php

declare(strict_types=1);

namespace App\Filament\Resources\ContactRequests\Pages;

use App\Actions\Contact\UpdateContactRequestStatus;
use App\Domain\Exceptions\DomainRuleViolation;
use App\Enums\ContactRequestStatus;
use App\Filament\Resources\ContactRequests\ContactRequestResource;
use App\Models\ContactRequest;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Js;

final class EditContactRequest extends EditRecord
{
    protected static string $resource = ContactRequestResource::class;

    public function getTitle(): string
    {
        $record = $this->getRecord();

        return $record instanceof ContactRequest
            ? 'Message de '.$record->name
            : 'Demande de contact';
    }

    public function getSubheading(): ?string
    {
        $record = $this->getRecord();

        if (! $record instanceof ContactRequest) {
            return null;
        }

        return 'Reçu le '.$record->created_at?->format('d/m/Y à H:i').' · '.ContactRequestResource::statusLabel($record->status);
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        $record = $this->getRecord();

        if (! $record instanceof ContactRequest) {
            return [];
        }

        $actions = [
            Action::make('copyEmail')
                ->label('Copier l’e-mail')
                ->icon(Heroicon::OutlinedClipboardDocument)
                ->alpineClickHandler($this->clipboardHandler(
                    (string) $record->email,
                    'Adresse e-mail copiée.',
                )),
            Action::make('copyPhone')
                ->label('Copier le téléphone')
                ->icon(Heroicon::OutlinedClipboardDocument)
                ->color('gray')
                ->visible(fn (): bool => filled($record->phone))
                ->alpineClickHandler($this->clipboardHandler(
                    (string) $record->phone,
                    'Numéro de téléphone copié.',
                )),
        ];

        foreach ($record->status->allowedTransitions() as $to) {
            $actions[] = Action::make($to->value)
                ->label(ContactRequestResource::statusLabel($to))
                ->color(ContactRequestResource::statusColor($to))
                ->requiresConfirmation()
                ->action(function () use ($to): void {
                    $this->runTransition($to);
                });
        }

        return $actions;
    }

    /**
     * @return array<int, Action>
     */
    protected function getFormActions(): array
    {
        return [
            $this->getCancelFormAction()->label('Retour aux messages'),
        ];
    }

    private function runTransition(ContactRequestStatus $to): void
    {
        $record = $this->getRecord();
        $user = auth()->user();

        if (! $record instanceof ContactRequest || ! $user instanceof User) {
            return;
        }

        try {
            (new UpdateContactRequestStatus)->handle($record, $user, $to);
            Notification::make()->success()->title('Statut mis à jour.')->send();
        } catch (DomainRuleViolation $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            throw new Halt;
        } catch (AuthorizationException $exception) {
            Notification::make()->danger()->title('Action non autorisée.')->send();

            throw new Halt;
        }

        $this->refreshFormData(['status']);
    }

    private function clipboardHandler(string $value, string $confirmation): string
    {
        $valueJs = Js::from($value);
        $confirmationJs = Js::from($confirmation);

        return '(() => {
            const value = '.$valueJs.';
            const notify = () => $tooltip('.$confirmationJs.', { theme: $store.theme });
            const fallback = () => {
                const input = document.createElement("textarea");
                input.value = value;
                input.style.position = "fixed";
                input.style.opacity = "0";
                document.body.appendChild(input);
                input.select();
                document.execCommand("copy");
                input.remove();
                notify();
            };

            if (window.navigator.clipboard?.writeText) {
                window.navigator.clipboard.writeText(value).then(notify).catch(fallback);
            } else {
                fallback();
            }
        })()';
    }

}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\MediaLibrary\Pages;

use App\Actions\Media\SafeDeleteMedia;
use App\Actions\Media\TranslateMedia;
use App\Actions\Media\UpdateMedia;
use App\Domain\Exceptions\DomainRuleViolation;
use App\Filament\Resources\MediaLibrary\MediaLibraryResource;
use App\Models\Media;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class EditMediaLibraryItem extends EditRecord
{
    protected static string $resource = MediaLibraryResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('download')
                ->label('Télécharger')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->action(function (): StreamedResponse {
                    $record = $this->getRecord();

                    if (! $record instanceof Media) {
                        throw new Halt;
                    }

                    return $record->toResponse(request());
                }),
            DeleteAction::make()
                ->label('Supprimer le fichier')
                ->modalHeading('Supprimer ce fichier ?')
                ->modalDescription('La suppression est refusée si ce fichier est encore nécessaire à un contenu public.')
                ->using(function (Model $record): void {
                    $user = auth()->user();

                    if (! $user instanceof User || ! $record instanceof Media) {
                        throw new Halt;
                    }

                    try {
                        (new SafeDeleteMedia)->handle($record, $user);
                    } catch (DomainRuleViolation $exception) {
                        Notification::make()->danger()->title($exception->getMessage())->send();

                        throw new Halt;
                    } catch (AuthorizationException $exception) {
                        Notification::make()->danger()->title('Action non autorisée.')->send();

                        throw new Halt;
                    }
                }),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof Media) {
            throw new Halt;
        }

        $user = auth()->user();

        if (! $user instanceof User) {
            throw new Halt;
        }

        try {
            if ($user->can('update', $record)) {
                (new UpdateMedia)->handle($record, $user, [
                    'alt.fr' => is_string($data['alt_fr'] ?? null) ? $data['alt_fr'] : '',
                    'rights' => is_string($data['rights'] ?? null) ? $data['rights'] : '',
                    'source_url' => is_string($data['source_url'] ?? null) ? $data['source_url'] : '',
                    'source_label.fr' => is_string($data['source_label_fr'] ?? null) ? $data['source_label_fr'] : '',
                    'source_label.en' => is_string($data['source_label_en'] ?? null) ? $data['source_label_en'] : '',
                ]);
            }

            if ($user->can('translate', $record)) {
                (new TranslateMedia)->handle($record, $user, [
                    'alt.en' => is_string($data['alt_en'] ?? null) ? $data['alt_en'] : '',
                ]);
            }
        } catch (DomainRuleViolation $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            throw new Halt;
        } catch (AuthorizationException $exception) {
            Notification::make()->danger()->title('Action non autorisée.')->send();

            throw new Halt;
        }

        return $record->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();

        if ($record instanceof Media) {
            $data['alt_fr'] = $record->altFr();
            $data['alt_en'] = $record->altEn();
            $data['rights'] = $record->rights();
            $data['source_url'] = (string) $record->getCustomProperty('source_url', '');
            $data['source_label_fr'] = (string) $record->getCustomProperty('source_label.fr', '');
            $data['source_label_en'] = (string) $record->getCustomProperty('source_label.en', '');
        }

        return $data;
    }
}

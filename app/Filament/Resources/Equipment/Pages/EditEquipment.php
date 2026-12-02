<?php

declare(strict_types=1);

namespace App\Filament\Resources\Equipment\Pages;

use App\Actions\Inspection\TranslateEquipment;
use App\Actions\Inspection\UpdateEquipment;
use App\Actions\Media\AttachMedia;
use App\Actions\Media\TranslateMedia;
use App\Actions\Media\UpdateMedia;
use App\Domain\Exceptions\DomainRuleViolation;
use App\Enums\Locale;
use App\Filament\Resources\Equipment\EquipmentResource;
use App\Filament\Support\HasPublicationActions;
use App\Filament\Support\SavesViaDomainActions;
use App\Models\Equipment;
use App\Models\User;
use App\Support\BodyContent;
use App\Support\ContentCache;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;

final class EditEquipment extends EditRecord
{
    use HasPublicationActions;
    use SavesViaDomainActions {
        handleRecordUpdate as handleDomainRecordUpdate;
    }

    protected static string $resource = EquipmentResource::class;

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            ...$this->publicationActions(),
            DeleteAction::make()->label('Supprimer')
                ->modalHeading('Placer cet équipement dans la corbeille ?')
                ->modalDescription('Il pourra être restauré depuis l’onglet « Corbeille ».')
                ->successNotificationTitle('Équipement placé dans la corbeille.'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof Equipment) {
            throw new Halt;
        }

        $photo = $data['photo'] ?? null;
        $altFr = is_string($data['photo_alt_fr'] ?? null) ? $data['photo_alt_fr'] : '';
        $altEn = is_string($data['photo_alt_en'] ?? null) ? $data['photo_alt_en'] : '';
        unset($data['photo'], $data['photo_alt_fr'], $data['photo_alt_en']);

        $english = $data['translations'][Locale::English->value] ?? null;

        if (
            is_array($english)
            && blank($english['title'] ?? null)
        ) {
            unset($data['translations'][Locale::English->value]);
        }

        $record = $this->handleDomainRecordUpdate($record, $data);

        if (! $record instanceof Equipment) {
            throw new Halt;
        }

        $actor = $this->actor();

        try {
            $file = is_array($photo) ? (array_values($photo)[0] ?? null) : $photo;

            if ($file instanceof UploadedFile && $actor->can('update', $record)) {
                $previousMedia = $record->getMedia('images');
                $newMedia = (new AttachMedia)->handle($record, $actor, $file, 'images', [
                    'alt.fr' => $altFr,
                    'alt.en' => $altEn,
                    'rights' => 'PROOFTAG-CATIS',
                ]);
                $previousMedia->reject(fn ($media): bool => $media->is($newMedia))->each->delete();
                ContentCache::flush();
            } else {
                $media = $record->getFirstMedia('images');

                if ($media !== null && $actor->can('update', $media) && $altFr !== $media->altFr()) {
                    (new UpdateMedia)->handle($media, $actor, [
                        'alt.fr' => $altFr,
                        'rights' => $media->rights(),
                    ]);
                }

                if ($media !== null && $actor->can('translate', $media) && $altEn !== $media->altEn()) {
                    (new TranslateMedia)->handle($media, $actor, ['alt.en' => $altEn]);
                }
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

    /** @param array<string, mixed> $data @return array<string, mixed> */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data = $this->hydrateTranslations($data);
        $record = $this->getRecord();

        if ($record instanceof Equipment) {
            $media = $record->getFirstMedia('images');

            if ($media !== null) {
                $data['photo_alt_fr'] = $media->altFr();
                $data['photo_alt_en'] = $media->altEn();
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function parentPayload(array $data): array
    {
        return Arr::only($data, ['lifecycle', 'sort_order']);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    protected function translationPayload(string $locale, array $row): array
    {
        return array_merge(Arr::only($row, ['slug', 'title', 'meta_title', 'meta_description', 'canonical_path']), [
            'locale' => $locale,
            'body' => BodyContent::fromForm($row['body'] ?? null),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function translationFormState(string $locale, object $translation): array
    {
        $state = $translation->toArray();
        $state['locale'] = $locale;
        $state['body'] = BodyContent::toForm($state['body'] ?? null);

        return $state;
    }

    protected function performUpdate(Model $record, User $actor, array $payload): void
    {
        if (! $record instanceof Equipment) {
            throw new Halt;
        }

        (new UpdateEquipment)->handle($record, $actor, $payload);
    }

    protected function performTranslate(Model $record, User $actor, array $payload): void
    {
        if (! $record instanceof Equipment) {
            throw new Halt;
        }

        (new TranslateEquipment)->handle($record, $actor, $payload);
    }
}

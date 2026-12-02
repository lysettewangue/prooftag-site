<?php

declare(strict_types=1);

namespace App\Filament\Resources\LibraryDocuments\Pages;

use App\Actions\Media\AttachMedia;
use App\Actions\Media\UpdateMedia;
use App\Actions\Resources\TranslateResource;
use App\Actions\Resources\UpdateResource;
use App\Domain\Exceptions\DomainRuleViolation;
use App\Enums\Locale;
use App\Filament\Resources\LibraryDocuments\LibraryDocumentResource;
use App\Filament\Support\HasPublicationActions;
use App\Filament\Support\SavesViaDomainActions;
use App\Models\Media;
use App\Models\Resource as CmsResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;

final class EditLibraryDocument extends EditRecord
{
    use HasPublicationActions;
    use SavesViaDomainActions;

    protected static string $resource = LibraryDocumentResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            ...$this->publicationActions(),
            DeleteAction::make()
                ->label('Supprimer')
                ->modalHeading('Placer ce document dans la corbeille ?')
                ->modalDescription('Cette suppression est réversible depuis l’onglet « Corbeille ».')
                ->successNotificationTitle('Document placé dans la corbeille.'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof CmsResource) {
            throw new Halt;
        }

        $document = $data['document'] ?? null;
        $sourceUrl = is_string($data['source_url'] ?? null) ? $data['source_url'] : '';
        $sourceLabelFr = is_string($data['source_label_fr'] ?? null) ? $data['source_label_fr'] : '';
        $sourceLabelEn = is_string($data['source_label_en'] ?? null) ? $data['source_label_en'] : '';
        unset($data['document']);

        $actor = $this->actor();

        try {
            if ($actor->can('update', $record)) {
                $this->performUpdate($record, $actor, $this->parentPayload($data));

                $row = $data['translations'][Locale::French->value] ?? null;

                if (is_array($row)) {
                    $this->performTranslate($record, $actor, $this->translationPayload(Locale::French->value, $row));
                }
            }

            if ($actor->can('translate', $record)) {
                $row = $data['translations'][Locale::English->value] ?? null;

                if (is_array($row)) {
                    $this->performTranslate($record, $actor, $this->translationPayload(Locale::English->value, $row));
                }
            }

            $file = is_array($document) ? (array_values($document)[0] ?? null) : $document;

            if ($file instanceof UploadedFile) {
                (new AttachMedia)->handle($record, $actor, $file, 'documents', [
                    'rights' => 'PROOFTAG-CATIS',
                    'source_url' => $sourceUrl,
                    'source_label' => [
                        Locale::French->value => $sourceLabelFr,
                        Locale::English->value => $sourceLabelEn,
                    ],
                ]);
            } else {
                $currentDocument = $record->getFirstMedia('documents');

                if ($currentDocument instanceof Media) {
                    (new UpdateMedia)->handle($currentDocument, $actor, [
                        'source_url' => $sourceUrl,
                        'source_label.fr' => $sourceLabelFr,
                        'source_label.en' => $sourceLabelEn,
                    ]);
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

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data = $this->hydrateTranslations($data);
        $record = $this->getRecord();

        if ($record instanceof CmsResource) {
            $data['product_ids'] = $record->products()->pluck('products.id')->all();
            $document = $record->getFirstMedia('documents');

            if ($document instanceof Media) {
                $data['source_url'] = (string) $document->getCustomProperty('source_url', '');
                $data['source_label_fr'] = (string) $document->getCustomProperty('source_label.fr', '');
                $data['source_label_en'] = (string) $document->getCustomProperty('source_label.en', '');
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
        return Arr::only($data, ['regulatory_status', 'authority', 'issued_on', 'relates_to_ct', 'sort_order', 'product_ids']);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    protected function translationPayload(string $locale, array $row): array
    {
        return array_merge(Arr::only($row, ['slug', 'title', 'summary', 'meta_title', 'meta_description', 'canonical_path']), [
            'locale' => $locale,
        ]);
    }

    protected function performUpdate(Model $record, User $actor, array $payload): void
    {
        if (! $record instanceof CmsResource) {
            throw new Halt;
        }

        (new UpdateResource)->handle($record, $actor, $payload);
    }

    protected function performTranslate(Model $record, User $actor, array $payload): void
    {
        if (! $record instanceof CmsResource) {
            throw new Halt;
        }

        (new TranslateResource)->handle($record, $actor, $payload);
    }
}

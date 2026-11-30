<?php

declare(strict_types=1);

namespace App\Filament\Resources\SiteSettings\Pages;

use App\Actions\Corporate\TranslateSiteSettings;
use App\Actions\Corporate\UpdateSiteSettings;
use App\Actions\Media\AttachMedia;
use App\Actions\Media\TranslateMedia;
use App\Actions\Media\UpdateMedia;
use App\Domain\Exceptions\DomainRuleViolation;
use App\Filament\Resources\SiteSettings\SiteSettingResource;
use App\Filament\Support\SavesViaDomainActions;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\ContentCache;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;

final class EditSiteSetting extends EditRecord
{
    use SavesViaDomainActions {
        handleRecordUpdate as handleDomainRecordUpdate;
    }

    protected static string $resource = SiteSettingResource::class;

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewHome')->label('Voir l’accueil')->icon(Heroicon::OutlinedHome)->color('gray')
                ->url(url('/'), shouldOpenInNewTab: true),
            Action::make('viewContact')->label('Voir la page Contact')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->url(url('/contact'), shouldOpenInNewTab: true),
        ];
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    protected function parentPayload(array $data): array
    {
        return Arr::only($data, [
            'legal_name', 'brand', 'building', 'city', 'country', 'postal_box',
            'telephone', 'email', 'canonical_url',
            'social_linkedin', 'social_facebook', 'social_x', 'social_youtube', 'social_instagram',
            'geo_latitude', 'geo_longitude',
        ]);
    }

    /** @param array<string, mixed> $row @return array<string, mixed> */
    protected function translationPayload(string $locale, array $row): array
    {
        return array_merge(Arr::only($row, [
            'tagline', 'opening_hours', 'meta_title', 'meta_description', 'canonical_path',
        ]), ['locale' => $locale]);
    }

    protected function performUpdate(Model $record, User $actor, array $payload): void
    {
        if (! $record instanceof SiteSetting) {
            throw new Halt;
        }

        (new UpdateSiteSettings)->handle($record, $actor, $payload);
    }

    protected function performTranslate(Model $record, User $actor, array $payload): void
    {
        if (! $record instanceof SiteSetting) {
            throw new Halt;
        }

        (new TranslateSiteSettings)->handle($record, $actor, $payload);
    }

    /** @param array<string, mixed> $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $logo = $data['logo'] ?? null;
        $altFr = trim((string) ($data['logo_alt_fr'] ?? ''));
        $altEn = trim((string) ($data['logo_alt_en'] ?? ''));
        unset($data['logo'], $data['logo_alt_fr'], $data['logo_alt_en']);

        $record = $this->handleDomainRecordUpdate($record, $data);

        if (! $record instanceof SiteSetting) {
            throw new Halt;
        }

        $actor = $this->actor();
        $file = is_array($logo) ? (array_values($logo)[0] ?? null) : $logo;

        try {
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
                    (new UpdateMedia)->handle($media, $actor, ['alt.fr' => $altFr, 'rights' => $media->rights()]);
                }

                if ($media !== null && $actor->can('translate', $media) && $altEn !== $media->altEn()) {
                    (new TranslateMedia)->handle($media, $actor, ['alt.en' => $altEn]);
                }
            }
        } catch (DomainRuleViolation $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();
            throw new Halt;
        } catch (AuthorizationException) {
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

        if ($record instanceof SiteSetting) {
            $media = $record->getFirstMedia('images');

            if ($media !== null) {
                $data['logo_alt_fr'] = $media->altFr();
                $data['logo_alt_en'] = $media->altEn();
            }
        }

        return $data;
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\Expertises\Pages;

use App\Actions\Expertise\CreateExpertise as CreateExpertiseAction;
use App\Actions\Expertise\TranslateExpertise;
use App\Actions\Expertise\UpdateExpertise;
use App\Actions\Media\AttachMedia;
use App\Domain\Exceptions\DomainRuleViolation;
use App\Enums\Locale;
use App\Filament\Resources\Expertises\ExpertiseResource;
use App\Models\Expertise;
use App\Models\User;
use App\Support\BodyContent;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

final class CreateExpertise extends CreateRecord
{
    protected static string $resource = ExpertiseResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            throw new Halt;
        }

        try {
            return DB::transaction(function () use ($user, $data): Expertise {
                $french = $data['translations'][Locale::French->value] ?? null;

                if (! is_array($french) || ! filled($french['title'] ?? null) || ! filled($french['summary'] ?? null)) {
                    throw new DomainRuleViolation('Le titre et le résumé français sont obligatoires.');
                }

                $expertise = (new CreateExpertiseAction)->handle($user, [
                    'title' => $french['title'],
                    'icon' => $data['icon'] ?? null,
                ]);

                (new TranslateExpertise)->handle($expertise, $user, $this->translationPayload(Locale::French->value, $french));

                $english = $data['translations'][Locale::English->value] ?? null;
                if (is_array($english) && filled($english['title'] ?? null)) {
                    (new TranslateExpertise)->handle($expertise, $user, $this->translationPayload(Locale::English->value, $english));
                }

                (new UpdateExpertise)->handle($expertise, $user, Arr::only($data, ['icon', 'sort_order', 'product_ids']));

                $hero = $data['hero'] ?? null;
                $file = is_array($hero) ? (array_values($hero)[0] ?? null) : $hero;

                if ($file instanceof UploadedFile) {
                    (new AttachMedia)->handle($expertise, $user, $file, 'images', [
                        'alt.fr' => (string) ($data['hero_alt_fr'] ?? ''),
                        'alt.en' => (string) ($data['hero_alt_en'] ?? ''),
                        'rights' => 'PROOFTAG-CATIS',
                    ]);
                }

                return $expertise;
            });
        } catch (DomainRuleViolation $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();
            throw new Halt;
        } catch (AuthorizationException) {
            Notification::make()->danger()->title('Action non autorisée.')->send();
            throw new Halt;
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function translationPayload(string $locale, array $row): array
    {
        return array_merge(Arr::only($row, ['title', 'summary', 'meta_title', 'meta_description', 'canonical_path']), [
            'locale' => $locale,
            'body' => BodyContent::fromForm($row['body'] ?? null),
        ]);
    }

    protected function getRedirectUrl(): string
    {
        $record = $this->getRecord();

        return $record instanceof Expertise
            ? ExpertiseResource::getUrl('edit', ['record' => $record])
            : ExpertiseResource::getUrl('index');
    }
}

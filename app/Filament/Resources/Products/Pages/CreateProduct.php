<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\Pages;

use App\Actions\Media\AttachMedia;
use App\Actions\Products\CreateProduct as CreateProductAction;
use App\Actions\Products\TranslateProduct;
use App\Actions\Products\UpdateProduct;
use App\Domain\Exceptions\DomainRuleViolation;
use App\Enums\Locale;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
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

final class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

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
            $product = DB::transaction(function () use ($user, $data): Product {
                $created = (new CreateProductAction)->handle(
                    $user,
                    Arr::only($data, ['public_name', 'external_url']),
                );

                $french = $data['translations'][Locale::French->value] ?? null;

                if (! is_array($french) || ! filled($french['summary'] ?? null)) {
                    throw new DomainRuleViolation('Le résumé français est obligatoire.');
                }

                (new TranslateProduct)->handle(
                    $created,
                    $user,
                    $this->translationPayload(Locale::French->value, $french),
                );

                if ($user->can('translate', $created)) {
                    $english = $data['translations'][Locale::English->value] ?? null;

                    if (is_array($english) && filled($english['summary'] ?? null)) {
                        (new TranslateProduct)->handle(
                            $created,
                            $user,
                            $this->translationPayload(Locale::English->value, $english),
                        );
                    }
                }

                (new UpdateProduct)->handle($created, $user, Arr::only($data, ['public_name', 'sort_order', 'external_url', 'expertise_ids']));

                $hero = $data['hero'] ?? null;
                $file = is_array($hero) ? (array_values($hero)[0] ?? null) : $hero;

                if ($file instanceof UploadedFile) {
                    (new AttachMedia)->handle($created, $user, $file, 'images', [
                        'alt.fr' => (string) ($data['hero_alt_fr'] ?? ''),
                        'alt.en' => (string) ($data['hero_alt_en'] ?? ''),
                        'rights' => 'PROOFTAG-CATIS',
                    ]);
                }

                return $created;
            });
        } catch (DomainRuleViolation $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            throw new Halt;
        } catch (AuthorizationException $exception) {
            Notification::make()->danger()->title('Action non autorisée.')->send();

            throw new Halt;
        }

        return $product;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function translationPayload(string $locale, array $row): array
    {
        return array_merge(
            Arr::only($row, ['summary', 'external_label', 'meta_title', 'meta_description', 'canonical_path']),
            [
                'locale' => $locale,
                'body' => BodyContent::fromForm($row['body'] ?? null),
            ],
        );
    }

    protected function getRedirectUrl(): string
    {
        $record = $this->getRecord();

        if (! $record instanceof Product) {
            return ProductResource::getUrl('index');
        }

        return ProductResource::getUrl('edit', ['record' => $record]);
    }
}

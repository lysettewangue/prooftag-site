<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Actions\Media\AttachMedia;
use App\Domain\Exceptions\DomainRuleViolation;
use App\Enums\PageCode;
use App\Models\Page;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;

final class TeamBannerAction
{
    public static function make(): Action
    {
        return Action::make('teamBanner')
            ->label('Photo générale de l’équipe')
            ->icon(Heroicon::OutlinedPhoto)
            ->color('gray')
            ->modalHeading('Photo générale de l’équipe')
            ->modalDescription('Remplacez ici la grande image affichée au-dessus des membres. L’image actuelle reste en place tant que la nouvelle photo n’est pas enregistrée.')
            ->form([
                FileUpload::make('team_photo')
                    ->label('Nouvelle photo générale')
                    ->image()
                    ->storeFiles(false)
                    ->maxSize(8192)
                    ->maxFiles(1)
                    ->required(),
                TextInput::make('team_photo_alt_fr')
                    ->label('Description de la photo (FR)')
                    ->default('Équipe PROOFTAG-CATIS')
                    ->required(),
                TextInput::make('team_photo_alt_en')
                    ->label('Description de la photo (EN)')
                    ->default('PROOFTAG-CATIS team')
                    ->required(),
            ])
            ->modalSubmitActionLabel('Enregistrer la photo')
            ->action(function (array $data): void {
                $actor = auth()->user();
                $page = Page::query()->where('code', PageCode::Team->value)->firstOrFail();
                $photo = $data['team_photo'] ?? null;
                $file = is_array($photo) ? (array_values($photo)[0] ?? null) : $photo;

                if (! $actor instanceof User || ! $actor->can('update', $page)) {
                    Notification::make()->danger()->title('Action non autorisée.')->send();

                    throw new Halt;
                }

                if (! $file instanceof UploadedFile) {
                    Notification::make()->danger()->title('Veuillez sélectionner une image valide.')->send();

                    throw new Halt;
                }

                try {
                    $previousMedia = $page->getMedia('images');

                    $newMedia = (new AttachMedia)->handle($page, $actor, $file, 'images', [
                        'alt.fr' => (string) $data['team_photo_alt_fr'],
                        'alt.en' => (string) $data['team_photo_alt_en'],
                        'rights' => 'PROOFTAG-CATIS',
                    ]);

                    $previousMedia
                        ->reject(fn ($media): bool => $media->is($newMedia))
                        ->each->delete();

                    Notification::make()
                        ->success()
                        ->title('Photo générale mise à jour.')
                        ->body('La nouvelle image est maintenant affichée dans la section Équipe.')
                        ->send();
                } catch (DomainRuleViolation $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();

                    throw new Halt;
                } catch (AuthorizationException) {
                    Notification::make()->danger()->title('Action non autorisée.')->send();

                    throw new Halt;
                }
            });
    }
}

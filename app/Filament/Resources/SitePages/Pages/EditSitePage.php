<?php

declare(strict_types=1);

namespace App\Filament\Resources\SitePages\Pages;

use App\Actions\Corporate\TranslatePage;
use App\Actions\Corporate\UpdatePage;
use App\Domain\Content\ContentBlocks;
use App\Domain\Exceptions\DomainRuleViolation;
use App\Enums\Locale;
use App\Enums\PageCode;
use App\Filament\Pages\AboutOverview;
use App\Filament\Pages\ContactOverview;
use App\Filament\Pages\HomeOverview;
use App\Filament\Resources\Careers\CareerResource;
use App\Filament\Resources\Partners\PartnerResource;
use App\Filament\Resources\SitePages\SitePageResource;
use App\Filament\Resources\SiteSettings\SiteSettingResource;
use App\Filament\Resources\TeamMembers\TeamMemberResource;
use App\Filament\Support\HasPublicationActions;
use App\Filament\Support\SavesViaDomainActions;
use App\Models\Page;
use App\Models\User;
use App\Support\HomeEditorialContent;
use App\Support\ContactEditorialContent;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

final class EditSitePage extends EditRecord
{
    use HasPublicationActions;
    use SavesViaDomainActions;

    protected static string $resource = SitePageResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        $actions = $this->publicationActions();
        $record = $this->getRecord();
        $code = $record instanceof Page
            ? ($record->code instanceof PageCode ? $record->code : PageCode::tryFrom((string) $record->code))
            : null;

        if (in_array($code, [
            PageCode::About,
            PageCode::Organisation,
            PageCode::History,
            PageCode::Team,
            PageCode::Partners,
            PageCode::Careers,
        ], true)) {
            array_unshift(
                $actions,
                Action::make('aboutOverview')
                    ->label('Vue d’ensemble À propos')
                    ->icon(Heroicon::OutlinedSquares2x2)
                    ->color('primary')
                    ->url(AboutOverview::getUrl()),
            );
        }

        if ($code === PageCode::Home) {
            array_unshift(
                $actions,
                Action::make('homeOverview')
                    ->label('Gérer toute la page d’accueil')
                    ->icon(Heroicon::OutlinedSquares2x2)
                    ->color('primary')
                    ->url(HomeOverview::getUrl()),
            );
        }

        $moduleAction = match ($code) {
            PageCode::Team => Action::make('manageTeam')->label('Gérer les membres')->icon(Heroicon::OutlinedUserGroup)
                ->url(TeamMemberResource::getUrl('index')),
            PageCode::Partners => Action::make('managePartners')->label('Gérer les partenaires')->icon(Heroicon::OutlinedBuildingOffice2)
                ->url(PartnerResource::getUrl('index')),
            PageCode::Careers => Action::make('manageCareers')->label('Gérer les offres')->icon(Heroicon::OutlinedBriefcase)
                ->url(CareerResource::getUrl('index')),
            default => null,
        };

        if ($moduleAction instanceof Action) {
            array_unshift($actions, $moduleAction);
        }

        if ($code === PageCode::Contact) {
            array_unshift(
                $actions,
                Action::make('contactSettings')->label('Coordonnées et horaires')->icon(Heroicon::OutlinedCog6Tooth)
                    ->url(SiteSettingResource::getUrl('edit', ['record' => 1])),
                Action::make('contactMessages')->label('Messages reçus')->icon(Heroicon::OutlinedInbox)
                    ->url(ContactOverview::getUrl()),
            );
        }

        return $actions;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof Page) {
            throw new Halt;
        }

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
    protected function parentPayload(array $data): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    protected function translationPayload(string $locale, array $row): array
    {
        $record = $this->getRecord();
        $code = $record instanceof Page
            ? ($record->code instanceof PageCode ? $record->code : PageCode::tryFrom((string) $record->code))
            : null;
        $blocks = $row['blocks'] ?? [];

        if ($code === PageCode::Home) {
            $existingBlocks = $record->translationFor($locale)?->blocks;
            $blocks = HomeEditorialContent::toBlocks(
                is_array($row['home'] ?? null) ? $row['home'] : [],
                $existingBlocks,
            );
        }

        if ($code === PageCode::Contact) {
            $existingBlocks = $record->translationFor($locale)?->blocks;
            $blocks = ContactEditorialContent::toBlocks(
                is_array($row['contact'] ?? null) ? $row['contact'] : [],
                $existingBlocks,
            );
        }

        return array_merge(Arr::only($row, ['title', 'meta_title', 'meta_description', 'canonical_path']), [
            'locale' => $locale,
            'blocks' => ContentBlocks::normalize($blocks),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function translationFormState(string $locale, object $translation): array
    {
        $state = $translation->toArray();
        $state['locale'] = $locale;
        $state['blocks'] = ContentBlocks::toForm($state['blocks'] ?? []);

        $record = $this->getRecord();
        $code = $record instanceof Page
            ? ($record->code instanceof PageCode ? $record->code : PageCode::tryFrom((string) $record->code))
            : null;

        if ($code === PageCode::Home) {
            $state['home'] = HomeEditorialContent::forPage($record, $locale);
        }

        if ($code === PageCode::Contact) {
            $state['contact'] = ContactEditorialContent::forPage($record, $locale);
        }

        return $state;
    }

    protected function performUpdate(Model $record, User $actor, array $payload): void
    {
        if (! $record instanceof Page) {
            throw new Halt;
        }

        (new UpdatePage)->handle($record, $actor, $payload);
    }

    protected function performTranslate(Model $record, User $actor, array $payload): void
    {
        if (! $record instanceof Page) {
            throw new Halt;
        }

        (new TranslatePage)->handle($record, $actor, $payload);
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\ContactRequests\ContactRequestResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\SiteSettings\SiteSettingResource;
use App\Filament\Widgets\LatestContactRequests;
use App\Filament\Widgets\OperationsOverview;
use App\Filament\Widgets\RecentActivity;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;
use Filament\Widgets\WidgetConfiguration;

final class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Pilotage du site';

    protected static ?string $navigationLabel = 'Vue d’ensemble';

    public function getSubheading(): string
    {
        $name = auth()->user()?->name;

        return filled($name)
            ? "Bonjour {$name}. Voici les informations utiles et les actions à traiter."
            : 'Voici les informations utiles et les actions à traiter.';
    }

    /**
     * @return array<class-string<Widget>|WidgetConfiguration>
     */
    public function getWidgets(): array
    {
        return [
            OperationsOverview::class,
            LatestContactRequests::class,
            RecentActivity::class,
        ];
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewSite')
                ->label('Voir le site public')
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->color('gray')
                ->url(url('/'), shouldOpenInNewTab: true),
            Action::make('createPost')
                ->label('Nouvelle publication')
                ->icon(Heroicon::OutlinedPlus)
                ->url(PostResource::getUrl('create'))
                ->visible(fn (): bool => PostResource::canCreate()),
            Action::make('contactRequests')
                ->label('Messages reçus')
                ->icon(Heroicon::OutlinedInbox)
                ->color('gray')
                ->url(ContactRequestResource::getUrl('index'))
                ->visible(fn (): bool => ContactRequestResource::canViewAny()),
            Action::make('siteSettings')
                ->label('Paramètres du site')
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('gray')
                ->url(SiteSettingResource::getUrl('index'))
                ->visible(fn (): bool => SiteSettingResource::canViewAny()),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\SiteSettings;

use App\Filament\Resources\SiteSettings\Pages\EditSiteSetting;
use App\Filament\Resources\SiteSettings\Pages\ListSiteSettings;
use App\Filament\Support\AuthorizesCmsResource;
use App\Filament\Support\ForbidsCreateAndDelete;
use App\Filament\Support\LocaleTabs;
use App\Models\SiteSetting;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

final class SiteSettingResource extends Resource
{
    use AuthorizesCmsResource;
    use ForbidsCreateAndDelete;

    protected static ?string $model = SiteSetting::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|\UnitEnum|null $navigationGroup = 'Configuration du site';

    protected static ?string $navigationLabel = 'Paramètres du site';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'settings';

    public static function getNavigationUrl(): string
    {
        return self::getUrl('edit', ['record' => 1]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identité de l’entreprise')
                ->description('Ces informations alimentent automatiquement l’en-tête, le pied de page et la page Contact. Les modifier ici évite toute intervention dans le code.')
                ->schema([
                    TextInput::make('legal_name')->label('Raison sociale')->required()->maxLength(255),
                    TextInput::make('brand')->label('Nom de marque')->required()->maxLength(255),
                    TextInput::make('canonical_url')->label('Adresse officielle du site')->url()->required()->maxLength(255)
                        ->helperText('Exemple : https://www.prooftagcatis.com'),
                ])->columns(2),

            Section::make('Coordonnées publiques')
                ->description('Affichées sur la page Contact et dans le pied de page du site.')
                ->schema([
                    TextInput::make('building')->label('Adresse / immeuble')->required()->maxLength(255)->columnSpanFull(),
                    TextInput::make('city')->label('Ville')->required()->maxLength(120),
                    TextInput::make('country')->label('Pays')->required()->maxLength(120),
                    TextInput::make('postal_box')->label('Boîte postale')->required()->maxLength(120),
                    TextInput::make('telephone')->label('Téléphone')->tel()->required()->maxLength(50),
                    TextInput::make('email')->label('Adresse e-mail')->email()->required()->maxLength(255),
                ])->columns(2),

            Section::make('Logo principal du site')
                ->description('Le logo personnalisé est utilisé dans l’en-tête public. La variante blanche du pied de page reste inchangée afin de conserver un contraste correct sur fond bleu.')
                ->schema([
                    Placeholder::make('current_logo')
                        ->label('Logo actuellement affiché')
                        ->content(fn (?SiteSetting $record): HtmlString => self::logoPreview($record)),
                    FileUpload::make('logo')->label('Remplacer le logo')->image()->storeFiles(false)->maxSize(8192)->maxFiles(1)
                        ->helperText('PNG ou WebP conseillé, fond transparent, 8 Mo maximum.'),
                    TextInput::make('logo_alt_fr')->label('Description du logo (FR)')
                        ->required(fn (Get $get, ?SiteSetting $record): bool => filled($get('logo')) || $record?->getFirstMedia('images') !== null)
                        ->maxLength(255),
                    TextInput::make('logo_alt_en')->label('Description du logo (EN)')
                        ->required(fn (Get $get, ?SiteSetting $record): bool => filled($get('logo')) || $record?->getFirstMedia('images') !== null)
                        ->maxLength(255),
                ])->columns(2),

            Section::make('Réseaux sociaux')
                ->description('Renseignez l’adresse complète du profil officiel. Les réseaux configurés apparaissent automatiquement sur la page Contact et dans le pied de page.')
                ->schema([
                    TextInput::make('social_linkedin')->label('LinkedIn')->url()->maxLength(255),
                    TextInput::make('social_facebook')->label('Facebook')->url()->maxLength(255),
                    TextInput::make('social_x')->label('X')->url()->maxLength(255),
                    TextInput::make('social_youtube')->label('YouTube')->url()->maxLength(255),
                    TextInput::make('social_instagram')->label('Instagram')->url()->maxLength(255),
                ])->columns(2),

            Section::make('Localisation sur la carte')
                ->description('Coordonnées facultatives du siège. Elles sont conservées pour les futures cartes dynamiques du site.')
                ->schema([
                    TextInput::make('geo_latitude')->label('Latitude')->numeric()->minValue(-90)->maxValue(90),
                    TextInput::make('geo_longitude')->label('Longitude')->numeric()->minValue(-180)->maxValue(180),
                ])->columns(2)->collapsed(),

            LocaleTabs::make(fn (string $locale): array => [
                TextInput::make("translations.{$locale}.tagline")->label('Signature institutionnelle')->maxLength(255)
                    ->helperText('Courte phrase affichée dans le pied de page.'),
                TextInput::make("translations.{$locale}.opening_hours")->label('Horaires d’ouverture')->required($locale === 'fr')->maxLength(255)
                    ->helperText('Affichés sous le numéro de téléphone sur la page Contact.'),
                TextInput::make("translations.{$locale}.meta_title")->label('Titre SEO')->maxLength(255),
                Textarea::make("translations.{$locale}.meta_description")->label('Description SEO')->rows(3)->maxLength(500),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('legal_name')->label('Entreprise'),
            TextColumn::make('email')->label('E-mail'),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSiteSettings::route('/'),
            'edit' => EditSiteSetting::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return 'paramètres du site';
    }

    private static function logoPreview(?SiteSetting $record): HtmlString
    {
        $customUrl = $record?->getFirstMediaUrl('images') ?: '';
        $url = $customUrl !== '' ? $customUrl : asset('images/brand/logo.png');
        $label = $customUrl !== '' ? 'Logo personnalisé' : 'Logo d’origine du site';

        return new HtmlString(sprintf(
            '<div class="editorial-cover-preview"><img src="%s" alt=""><span>%s</span></div>',
            e($url),
            e($label),
        ));
    }
}

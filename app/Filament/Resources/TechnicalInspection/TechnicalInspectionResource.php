<?php

declare(strict_types=1);

namespace App\Filament\Resources\TechnicalInspection;

use App\Enums\PageCode;
use App\Enums\PublicationStatus;
use App\Enums\StaffPermission;
use App\Enums\StaffRole;
use App\Filament\Resources\TechnicalInspection\Pages\EditTechnicalInspection;
use App\Filament\Resources\TechnicalInspection\Pages\ListTechnicalInspections;
use App\Filament\Support\AuthorizesCmsResource;
use App\Filament\Support\ForbidsCreateAndDelete;
use App\Filament\Support\LocaleTabs;
use App\Models\Page;
use App\Models\User;
use App\Support\StaffAccess;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class TechnicalInspectionResource extends Resource
{
    use AuthorizesCmsResource;
    use ForbidsCreateAndDelete;

    protected static ?string $model = Page::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|\UnitEnum|null $navigationGroup = 'Contrôle technique';

    protected static ?string $navigationLabel = 'Vue d’ensemble';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'technical-inspection/overview';

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return false;
        }

        return StaffAccess::canUpdateTechnical($user)
            || StaffAccess::can($user, StaffPermission::Translate)
            || $user->hasRole(StaffRole::ReviewerPublisher->value);
    }

    public static function getNavigationUrl(): string
    {
        return self::getUrl('edit', ['record' => self::hub()]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Emplacement et publication')
                ->description('Cette fiche pilote la présentation générale de la page publique « Contrôle technique ».')
                ->schema([
                    TextInput::make('code')->label('Emplacement')->disabled()
                        ->formatStateUsing(fn (): string => 'Page Contrôle technique'),
                    TextInput::make('publication_status')->label('État de publication')->disabled()
                        ->formatStateUsing(function (PublicationStatus|string|null $state): string {
                            $status = $state instanceof PublicationStatus ? $state : PublicationStatus::tryFrom((string) $state);

                            return $status?->label() ?? (string) $state;
                        }),
                ])->columns(2),
            LocaleTabs::make(fn (string $locale): array => [
                TextInput::make("translations.{$locale}.slug")->disabled()->label('Adresse de la page'),
                TextInput::make("translations.{$locale}.title")->required($locale === 'fr')->label('Titre principal'),
                RichEditor::make("translations.{$locale}.overview")
                    ->label('Texte d’introduction')
                    ->helperText('Le premier paragraphe est affiché dans le bandeau principal de la page publique.')
                    ->toolbarButtons([
                        ['bold', 'italic', 'underline', 'link'],
                        ['bulletList', 'orderedList'],
                        ['undo', 'redo'],
                    ])->columnSpanFull(),
                TextInput::make("translations.{$locale}.meta_title")->label('Titre SEO'),
                Textarea::make("translations.{$locale}.meta_description")->label('Description SEO')->rows(3),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->badge(),
                TextColumn::make('publication_status')->badge(),
            ])
            ->paginated(false);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('code', PageCode::TechnicalInspection);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTechnicalInspections::route('/'),
            'edit' => EditTechnicalInspection::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return 'contrôle technique';
    }

    public static function getPluralModelLabel(): string
    {
        return 'contrôle technique';
    }

    public static function hub(): Page
    {
        return Page::query()->where('code', PageCode::TechnicalInspection)->firstOrFail();
    }
}

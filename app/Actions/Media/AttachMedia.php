<?php

declare(strict_types=1);

namespace App\Actions\Media;

use App\Domain\Exceptions\DomainRuleViolation;
use App\Domain\Media\MediaRules;
use App\Enums\Locale;
use App\Models\Media;
use App\Models\User;
use App\Support\StaffAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Spatie\MediaLibrary\HasMedia;

final class AttachMedia
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public function handle(HasMedia&Model $owner, User $actor, UploadedFile $file, string $collection, array $properties = []): Media
    {
        if (! StaffAccess::isStaff($actor)) {
            throw new DomainRuleViolation('Only staff may attach media.');
        }

        $mime = (string) $file->getMimeType();

        if (! MediaRules::isAllowed($mime)) {
            throw new DomainRuleViolation("MIME type {$mime} is not allowed.");
        }

        if ($file->getSize() > MediaRules::maxBytes()) {
            throw new DomainRuleViolation('File exceeds the 8 MB limit.');
        }

        $altFr = '';
        $altEn = '';

        if (MediaRules::isImage($mime)) {
            $altFr = (string) ($properties['alt'][Locale::French->value] ?? $properties['alt.fr'] ?? '');
            $altEn = (string) ($properties['alt'][Locale::English->value] ?? $properties['alt.en'] ?? '');

            if ($altFr === '' || $altEn === '') {
                throw new DomainRuleViolation('Images require alt.fr and alt.en.');
            }
        }

        $sourceUrl = trim((string) ($properties['source_url'] ?? ''));

        if ($sourceUrl !== '' && filter_var($sourceUrl, FILTER_VALIDATE_URL) === false) {
            throw new DomainRuleViolation('The official source URL is invalid.');
        }

        $sourceLabel = is_array($properties['source_label'] ?? null)
            ? $properties['source_label']
            : [];
        $sourceLabelFr = trim((string) ($sourceLabel[Locale::French->value] ?? ''));
        $sourceLabelEn = trim((string) ($sourceLabel[Locale::English->value] ?? ''));

        if (strlen($sourceLabelFr) > 255 || strlen($sourceLabelEn) > 255) {
            throw new DomainRuleViolation('Official source labels must be 255 characters or fewer.');
        }

        $custom = [
            'alt' => [
                Locale::French->value => $altFr,
                Locale::English->value => $altEn,
            ],
            'rights' => (string) ($properties['rights'] ?? ''),
            'source_url' => $sourceUrl,
            'source_label' => [
                Locale::French->value => $sourceLabelFr,
                Locale::English->value => $sourceLabelEn,
            ],
        ];

        $media = $owner
            ->addMedia($file)
            ->withCustomProperties($custom)
            ->toMediaCollection($collection);

        if (! $media instanceof Media) {
            throw new DomainRuleViolation('Attached media must use the CMS media model.');
        }

        return $media;
    }
}

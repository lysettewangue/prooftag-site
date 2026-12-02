<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ContactReceived;
use App\Mail\ContactReceivedMail;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class SendContactReceivedMail
{
    public function handle(ContactReceived $event): void
    {
        $request = $event->contactRequest;

        if (! $request->dispatchesInboundMail()) {
            return;
        }

        $settings = SiteSetting::query()->find(1);
        $configuredAddress = $settings instanceof SiteSetting ? trim((string) $settings->email) : '';
        $fallbackAddress = (string) config('mail.contact_to', 'info@prooftagcatis.com');
        $to = filter_var($configuredAddress, FILTER_VALIDATE_EMAIL) !== false
            ? $configuredAddress
            : $fallbackAddress;

        try {
            Mail::send(new ContactReceivedMail($request, $to));
        } catch (Throwable $exception) {
            report($exception);

            return;
        }

        $request->forceFill(['notified_at' => now()])->save();
    }
}

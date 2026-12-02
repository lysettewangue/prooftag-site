<x-mail::message>
# Nouveau message reçu depuis le site

**Nom :** {{ $contactRequest->name }}<br>
@if ($contactRequest->organization)
**Organisation:** {{ $contactRequest->organization }}<br>
@endif
**E-mail :** {{ $contactRequest->email }}<br>
**Langue du formulaire :** {{ strtoupper($contactRequest->locale) }}<br>
@if ($contactRequest->phone)
**Téléphone :** {{ $contactRequest->phone }}
@endif

## Message

{{ $contactRequest->message }}

<x-mail::subcopy>
Répondez directement à cet e-mail : la réponse sera adressée à {{ $contactRequest->email }}.
</x-mail::subcopy>
</x-mail::message>

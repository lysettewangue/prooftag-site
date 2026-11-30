@include('expertises._professional-detail', [
    'page' => __('ui.expertise.document_security'),
    'heroImage' => $expertise->getFirstMediaUrl('images') ?: asset('images/content/expertise/document-security.webp'),
    'heroIcon' => 'file-lock-2',
    'heroBadge' => __('ui.expertise.document_security.hero_badge'),
])

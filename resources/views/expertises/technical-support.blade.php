@include('expertises._professional-detail', [
    'page' => __('ui.expertise.technical_support'),
    'heroImage' => $expertise->getFirstMediaUrl('images') ?: asset('images/content/expertise/technical-support.webp'),
    'heroIcon' => 'headset',
    'heroBadge' => __('ui.expertise.technical_support.hero_badge'),
])

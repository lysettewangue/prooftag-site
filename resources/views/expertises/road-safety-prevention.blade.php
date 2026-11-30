@include('expertises._professional-detail', [
    'page' => __('ui.expertise.road_safety_prevention'),
    'heroImage' => $expertise->getFirstMediaUrl('images') ?: asset('images/content/expertise/road-safety-prevention.webp'),
    'heroIcon' => 'route',
    'heroBadge' => __('ui.expertise.road_safety_prevention.hero_badge'),
])

@include('expertises._professional-detail', [
    'page' => __('ui.expertise.research_development'),
    'heroImage' => $expertise->getFirstMediaUrl('images') ?: asset('images/content/expertise/research-development.webp'),
    'heroIcon' => 'microscope',
    'heroBadge' => 'R&D',
])

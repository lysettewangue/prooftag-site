@include('expertises._professional-detail', [
    'page' => __('ui.expertise.data_analysis_reporting'),
    'heroImage' => $expertise->getFirstMediaUrl('images') ?: asset('images/content/expertise/data-analysis-reporting.jpg'),
    'heroIcon' => 'database',
    'heroBadge' => __('ui.expertise.data_analysis_reporting.hero_badge'),
])

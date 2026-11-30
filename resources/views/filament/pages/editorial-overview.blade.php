<x-filament-panels::page>
    <div class="about-admin-overview">
        <section class="about-admin-panel" aria-labelledby="editorial-admin-title">
            <header class="about-admin-panel__heading">
                <div>
                    <p class="about-admin-panel__eyebrow">Contenu éditorial</p>
                    <h2 id="editorial-admin-title">Actualités, articles et catégories</h2>
                </div>
                <p>Chaque publication validée alimente automatiquement la page Actualités & Articles et sa page de lecture.</p>
            </header>

            <div class="about-admin-grid about-admin-grid--editorial">
                @foreach ($cards as $card)
                    <article class="about-admin-card about-admin-card--catalog">
                        <div class="about-admin-card__count" aria-label="{{ $card['published'] }} publiés sur {{ $card['total'] }}">
                            <strong>{{ $card['published'] }}</strong>
                            <span>publié{{ $card['published'] > 1 ? 's' : '' }} sur {{ $card['total'] }}</span>
                        </div>
                        <h3>{{ $card['label'] }}</h3>
                        <p>{{ $card['description'] }}</p>
                        <div class="about-admin-card__actions">
                            <a class="about-admin-action about-admin-action--primary" href="{{ $card['manage_url'] }}">Gérer</a>
                            <a class="about-admin-action" href="{{ $card['create_url'] }}">{{ $card['create_label'] }}</a>
                            <a class="about-admin-action" href="{{ $card['site_url'] }}" target="_blank" rel="noopener">Voir sur le site</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <aside class="about-admin-note">
            <strong>Principe de publication</strong>
            <p>Une publication apparaît sur le site uniquement lorsqu’elle est publiée et possède un titre français. Une image personnalisée est conservée ; sinon, la couverture officielle par défaut est utilisée.</p>
        </aside>
    </div>
</x-filament-panels::page>

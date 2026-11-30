<x-filament-panels::page>
    <div class="about-admin-overview">
        <section class="about-admin-panel" aria-labelledby="about-admin-pages-title">
            <header class="about-admin-panel__heading">
                <div>
                    <p class="about-admin-panel__eyebrow">Structure de la page</p>
                    <h2 id="about-admin-pages-title">Présentation et contenu institutionnel</h2>
                </div>
                <p>Ces sections définissent les textes et les repères principaux de la page À propos.</p>
            </header>

            <div class="about-admin-grid">
                @foreach ($pageCards as $card)
                    <article class="about-admin-card">
                        <div class="about-admin-card__topline">
                            <span class="about-admin-card__status" data-status="{{ $card['status'] }}">
                                {{ $card['status_label'] }}
                            </span>
                        </div>
                        <h3>{{ $card['label'] }}</h3>
                        <p>{{ $card['description'] }}</p>
                        <div class="about-admin-card__actions">
                            <a class="about-admin-action about-admin-action--primary" href="{{ $card['manage_url'] }}">Gérer</a>
                            @if ($card['site_url'])
                                <a class="about-admin-action" href="{{ $card['site_url'] }}" target="_blank" rel="noopener">Voir sur le site</a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="about-admin-panel" aria-labelledby="about-admin-catalogs-title">
            <header class="about-admin-panel__heading">
                <div>
                    <p class="about-admin-panel__eyebrow">Contenus publiés</p>
                    <h2 id="about-admin-catalogs-title">Équipe, partenaires et carrières</h2>
                </div>
                <p>Chaque fiche publiée alimente automatiquement les cartes correspondantes sur le site.</p>
            </header>

            <div class="about-admin-grid">
                @foreach ($catalogCards as $card)
                    <article class="about-admin-card about-admin-card--catalog">
                        <div class="about-admin-card__count" aria-label="{{ $card['published'] }} publiés sur {{ $card['total'] }}">
                            <strong>{{ $card['published'] }}</strong>
                            <span>publié{{ $card['published'] > 1 ? 's' : '' }} sur {{ $card['total'] }}</span>
                        </div>
                        <h3>{{ $card['label'] }}</h3>
                        <p>{{ $card['description'] }}</p>
                        <div class="about-admin-card__actions">
                            <a class="about-admin-action about-admin-action--primary" href="{{ $card['manage_url'] }}">Gérer</a>
                            <a class="about-admin-action" href="{{ $card['site_url'] }}" target="_blank" rel="noopener">Voir sur le site</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <aside class="about-admin-note">
            <strong>Principe de publication</strong>
            <p>Un contenu apparaît sur le site uniquement lorsqu’il est publié et possède une version française. Les brouillons et archives restent conservés dans l’administration.</p>
        </aside>
    </div>
</x-filament-panels::page>

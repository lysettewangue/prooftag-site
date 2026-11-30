<x-filament-panels::page>
    <div class="about-admin-overview">
        <section class="about-admin-panel" aria-labelledby="home-admin-editorial-title">
            <header class="about-admin-panel__heading">
                <div>
                    <p class="about-admin-panel__eyebrow">Présentation de l’accueil</p>
                    <h2 id="home-admin-editorial-title">Titres et introductions</h2>
                </div>
                <p>Modifiez les textes visibles sans toucher à la structure, aux couleurs ou à la mise en page du site.</p>
            </header>

            <div class="about-admin-grid">
                <article class="about-admin-card">
                    <div class="about-admin-card__topline">
                        <span class="about-admin-card__status" data-status="published">Structure protégée</span>
                    </div>
                    <h3>Contenus éditoriaux</h3>
                    <p>Accroche principale et introductions des sections Produits, Expertises, Contrôle technique, Centres et Actualités.</p>
                    <div class="about-admin-card__actions">
                        <a class="about-admin-action about-admin-action--primary" href="{{ $editorialUrl }}">Modifier</a>
                        <a class="about-admin-action" href="{{ url('/') }}" target="_blank" rel="noopener">Voir sur le site</a>
                    </div>
                </article>
            </div>
        </section>

        <section class="about-admin-panel" aria-labelledby="home-admin-content-title">
            <header class="about-admin-panel__heading">
                <div>
                    <p class="about-admin-panel__eyebrow">Contenus automatiques</p>
                    <h2 id="home-admin-content-title">Sections alimentées par les autres modules</h2>
                </div>
                <p>Une fiche publiée dans son module apparaît sur l’accueil selon l’ordre prévu pour cette section.</p>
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
                            <a class="about-admin-action" href="{{ $card['site_url'] }}" target="_blank" rel="noopener">Voir sur le site</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <aside class="about-admin-note">
            <strong>Fonctionnement</strong>
            <p>L’accueil ne duplique pas les produits, expertises, étapes, centres ou publications. Il affiche directement les contenus publiés dans leurs modules respectifs.</p>
        </aside>
    </div>
</x-filament-panels::page>

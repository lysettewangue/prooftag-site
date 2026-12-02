<x-filament-panels::page>
    <div class="about-admin-overview">
        <section class="about-admin-panel" aria-labelledby="centres-admin-title">
            <header class="about-admin-panel__heading">
                <div>
                    <p class="about-admin-panel__eyebrow">Annuaire national</p>
                    <h2 id="centres-admin-title">Centres de contrôle technique</h2>
                </div>
                <p>Chaque centre est administré depuis une seule fiche : identité, localisation, contact, image, ordre et état de vérification.</p>
            </header>

            <div class="about-admin-grid about-admin-grid--editorial">
                @foreach ($cards as $card)
                    <article class="about-admin-card about-admin-card--catalog">
                        <div class="about-admin-card__count">
                            <strong>{{ $card['value'] }}</strong>
                            <span>{{ $card['value_label'] }}</span>
                        </div>
                        <h3>{{ $card['label'] }}</h3>
                        <p>{{ $card['description'] }}</p>
                        <div class="about-admin-card__actions">
                            <a class="about-admin-action about-admin-action--primary" href="{{ $card['manage_url'] }}">Gérer</a>
                            @if ($card['create_url'])
                                <a class="about-admin-action" href="{{ $card['create_url'] }}">Ajouter</a>
                            @endif
                            <a class="about-admin-action" href="{{ $card['site_url'] }}" target="_blank" rel="noopener">Voir sur le site</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <aside class="about-admin-note">
            <strong>Principe de publication</strong>
            <p>Un nouveau centre reste hors ligne tant qu’il n’est pas vérifié. Cette protection évite de publier une adresse ou des coordonnées incomplètes sur la carte publique.</p>
        </aside>
    </div>
</x-filament-panels::page>

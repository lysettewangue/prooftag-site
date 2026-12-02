<x-filament-panels::page>
    <div class="about-admin-overview">
        <section class="about-admin-panel" aria-labelledby="solutions-admin-title">
            <header class="about-admin-panel__heading">
                <div>
                    <p class="about-admin-panel__eyebrow">Catalogue public</p>
                    <h2 id="solutions-admin-title">Solutions et produits</h2>
                </div>
                <p>Une solution publiée apparaît automatiquement sur le site avec son image, son résumé et sa page détaillée.</p>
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
            <strong>Fonctionnement</strong>
            <p>Les solutions sont affichées selon leur position. Une image personnalisée remplace uniquement le visuel de la solution concernée ; sans image, le visuel officiel existant est conservé.</p>
        </aside>
    </div>
</x-filament-panels::page>

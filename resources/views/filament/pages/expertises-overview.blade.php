<x-filament-panels::page>
    <div class="about-admin-overview">
        <section class="about-admin-panel" aria-labelledby="expertises-admin-title">
            <header class="about-admin-panel__heading">
                <div>
                    <p class="about-admin-panel__eyebrow">Domaines de compétence</p>
                    <h2 id="expertises-admin-title">Expertises et solutions associées</h2>
                </div>
                <p>Une expertise publiée possède sa carte dans le catalogue, sa page détaillée et, lorsqu’elles sont sélectionnées, ses solutions associées.</p>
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
            <p>Les cinq expertises historiques conservent leurs adresses et leur présentation professionnelle. Une nouvelle expertise utilise automatiquement le même design général. Son titre, son résumé, son contenu, son image et ses solutions associées proviennent de sa fiche d’administration.</p>
        </aside>
    </div>
</x-filament-panels::page>

<x-filament-panels::page>
    <div class="about-admin-overview">
        <section class="about-admin-panel" aria-labelledby="resources-admin-title">
            <header class="about-admin-panel__heading">
                <div>
                    <p class="about-admin-panel__eyebrow">Bibliothèque publique</p>
                    <h2 id="resources-admin-title">Documents officiels</h2>
                </div>
                <p>Seules les fiches publiées, traduites en français et accompagnées d’un PDF apparaissent sur la page Ressources.</p>
            </header>

            <div class="about-admin-grid about-admin-grid--editorial">
                @foreach ($cards as $card)
                    <article class="about-admin-card about-admin-card--catalog">
                        <div class="about-admin-card__count">
                            <strong>{{ $card['published'] ?? $card['total'] }}</strong>
                            <span>
                                @if ($card['published'] !== null)
                                    publié{{ $card['published'] > 1 ? 's' : '' }} sur {{ $card['total'] }}
                                @else
                                    fichier{{ $card['total'] > 1 ? 's' : '' }} enregistré{{ $card['total'] > 1 ? 's' : '' }}
                                @endif
                            </span>
                        </div>
                        <h3>{{ $card['label'] }}</h3>
                        <p>{{ $card['description'] }}</p>
                        <p><strong>{{ $card['secondary'] }}</strong></p>
                        @if ($card['warning'])
                            <p class="about-admin-card__warning">{{ $card['warning'] }}</p>
                        @endif
                        <div class="about-admin-card__actions">
                            <a class="about-admin-action about-admin-action--primary" href="{{ $card['manage_url'] }}">Gérer</a>
                            @if ($card['create_url'])
                                <a class="about-admin-action" href="{{ $card['create_url'] }}">Ajouter</a>
                            @endif
                            @if ($card['site_url'])
                                <a class="about-admin-action" href="{{ $card['site_url'] }}" target="_blank" rel="noopener">Voir sur le site</a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="about-admin-panel" aria-labelledby="resources-workflow-title">
            <header class="about-admin-panel__heading">
                <div>
                    <p class="about-admin-panel__eyebrow">Méthode de publication</p>
                    <h2 id="resources-workflow-title">Du brouillon au site public</h2>
                </div>
                <p>Ce parcours évite qu’un document incomplet ou non vérifié soit présenté aux visiteurs.</p>
            </header>

            <div class="about-admin-grid">
                @foreach ($workflow as $step)
                    <article class="about-admin-card">
                        <div class="about-admin-card__count" aria-hidden="true">
                            <strong>{{ $step['number'] }}</strong>
                            <span>Étape</span>
                        </div>
                        <h3>{{ $step['title'] }}</h3>
                        <p>{{ $step['body'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <aside class="about-admin-note">
            <strong>Documents et médiathèque ne jouent pas le même rôle</strong>
            <p><strong>Documents</strong> administre la page publique Ressources. <strong>Médiathèque</strong> sert uniquement à contrôler les fichiers déjà attachés aux contenus du site ; on n’y crée donc pas de contenu autonome.</p>
        </aside>
    </div>
</x-filament-panels::page>

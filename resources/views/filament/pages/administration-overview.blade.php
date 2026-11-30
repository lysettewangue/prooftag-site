<x-filament-panels::page>
    <div class="about-admin-overview">
        <section class="about-admin-panel" aria-labelledby="administration-tools-title">
            <header class="about-admin-panel__heading">
                <div>
                    <p class="about-admin-panel__eyebrow">Administration sécurisée</p>
                    <h2 id="administration-tools-title">Comptes, rôles et traçabilité</h2>
                </div>
                <p>Chaque personne dispose d’un seul rôle. Ses droits dépendent automatiquement de ce rôle.</p>
            </header>

            <div class="about-admin-grid">
                @foreach ($summaryCards as $card)
                    <article class="about-admin-card about-admin-card--catalog">
                        <div class="about-admin-card__count">
                            <strong>{{ $card['count'] }}</strong>
                            <span>{{ $card['count_label'] }}</span>
                        </div>
                        <h3>{{ $card['label'] }}</h3>
                        <p>{{ $card['description'] }}</p>
                        <div class="about-admin-card__actions">
                            <a class="about-admin-action about-admin-action--primary" href="{{ $card['url'] }}">{{ $card['action'] }}</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="about-admin-panel" id="administration-roles" aria-labelledby="administration-roles-title">
            <header class="about-admin-panel__heading">
                <div>
                    <p class="about-admin-panel__eyebrow">Répartition des responsabilités</p>
                    <h2 id="administration-roles-title">Les huit rôles disponibles</h2>
                </div>
                <p>Les rôles sont fixes pour éviter une perte de droits ou une ouverture accidentelle du site.</p>
            </header>

            <div class="administration-role-grid">
                @foreach ($roles as $role)
                    <article class="administration-role-card">
                        <div class="administration-role-card__heading">
                            <h3>{{ $role['label'] }}</h3>
                            <span>{{ $role['users'] }} compte{{ $role['users'] > 1 ? 's' : '' }}</span>
                        </div>
                        <p>{{ $role['description'] }}</p>
                        <ul aria-label="Principaux accès">
                            @foreach ($role['capabilities'] as $capability)
                                <li>{{ $capability }}</li>
                            @endforeach
                        </ul>
                    </article>
                @endforeach
            </div>
        </section>

        <aside class="about-admin-note">
            <strong>Protection des accès</strong>
            <p>Le dernier super administrateur ne peut être ni rétrogradé ni supprimé. Un administrateur ne peut pas modifier un super administrateur, et personne ne peut supprimer son propre compte.</p>
        </aside>
    </div>
</x-filament-panels::page>

<x-filament-panels::page>
    <div class="about-admin-overview">
        <section class="about-admin-panel" aria-labelledby="contact-admin-title">
            <header class="about-admin-panel__heading">
                <div>
                    <p class="about-admin-panel__eyebrow">Boîte de réception</p>
                    <h2 id="contact-admin-title">{{ $total }} demande{{ $total > 1 ? 's' : '' }} enregistrée{{ $total > 1 ? 's' : '' }}</h2>
                </div>
                <p>Chaque message envoyé depuis le formulaire public est conservé ici et peut être suivi sans modifier le site.</p>
            </header>

            <div class="about-admin-grid about-admin-grid--editorial">
                @foreach ($cards as $card)
                    <article class="about-admin-card about-admin-card--catalog">
                        <div class="about-admin-card__count">
                            <strong>{{ $card['count'] }}</strong>
                            <span>{{ $card['label'] }}</span>
                        </div>
                        <h3>{{ $card['label'] }}</h3>
                        <p>{{ $card['description'] }}</p>
                        <div class="about-admin-card__actions">
                            <a class="about-admin-action about-admin-action--primary" href="{{ $card['url'] }}">Consulter</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <aside class="about-admin-note">
            <strong>Cycle de traitement</strong>
            <p>Nouveau → En cours → Répondu → Clos. Un message fermé ou classé comme spam peut être rouvert si nécessaire. Les données techniques restent dans une section secondaire réservée à l’administration.</p>
        </aside>
    </div>
</x-filament-panels::page>

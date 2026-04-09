<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="home-page">
    <section class="hero-section">
        <div class="hero-text">
            <span class="hero-badge">🍽️ Commande en ligne — CROUS Versailles</span>
            <h1>Commande ton repas sans faire la queue</h1>
            <p>
                Consulte le menu du jour, compose un repas à 6 points,
                paie via Izly et récupère ton plateau plus rapidement au restaurant universitaire.
            </p>
            <div class="hero-buttons">
                <a href="index.php?page=menu" class="primary-btn">Voir le menu du jour →</a>
                <a href="#" class="secondary-btn">Mes commandes</a>
            </div>
        </div>
        <div class="hero-panel">
            <div class="mini-card">
                <h3>⚡ Rapide</h3>
                <p>Choisis ton repas avant d'arriver au CROUS, récupère sans attendre.</p>
            </div>
            <div class="mini-card">
                <h3>🎯 Simple</h3>
                <p>Un panier clair avec le total des points en temps réel.</p>
            </div>
            <div class="mini-card">
                <h3>♻️ Utile</h3>
                <p>Moins de gaspillage et une meilleure organisation côté cuisine.</p>
            </div>
        </div>
    </section>

    <section class="features-section">
        <div class="feature-card">
            <span class="feature-icon">🗓️</span>
            <h3>Menu du jour</h3>
            <p>Affichage clair des entrées, plats, desserts et suppléments disponibles chaque jour.</p>
        </div>
        <div class="feature-card">
            <span class="feature-icon">💳</span>
            <h3>Paiement Izly</h3>
            <p>Validation rapide du repas avec paiement sécurisé via ton compte étudiant Izly.</p>
        </div>
        <div class="feature-card">
            <span class="feature-icon">🏃</span>
            <h3>Retrait rapide</h3>
            <p>Moins de file d'attente, une meilleure expérience pour tous les étudiants.</p>
        </div>
    </section>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>

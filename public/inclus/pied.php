

<?php
// Déterminer le rôle de l'utilisateur connecté
$role = $compte['role'] ?? 'connexion';

$slogans = [
    'Demandeur' => 'Des espaces adaptés à vos ambitions, une organisation simplifiée.',
    'Gestionnaire' => 'Une gestion efficace pour des espaces toujours disponibles.',
    'Administrateur' => 'Pilotez, organisez et optimisez votre environnement de travail.',
    'connexion' => 'Un espace bien choisi, une journée bien organisée.'
];

$slogan = $slogans[$role] ?? $slogans['connexion'];
?>

</main>

<footer class="footer-app">
    <div class="footer-contenu">
        <h2>WorkSpace+</h2>
        <p><?= htmlspecialchars($slogan, ENT_QUOTES, 'UTF-8') ?></p>
        <div class="footer-separateur"></div>
        <small>© 2026 WorkSpace+ — Tous droits réservés.</small>
    </div>
</footer>

</body>
</html>


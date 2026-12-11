
<nav>
    <ul>
        <li><a href="index.php">Accueil</a></li>
        <li><a href="page_connexion.php">Connexion</a></li>
        <li><a href="espace_client.php">Espace client</a></li>
        <li>
            <button class="btn-theme" id="themeToggle">
                🌙 Mode nuit
            </button>
        </li>

        <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true): ?>
            <li><a href="admin.php">Administrateur</a></li>
            <li><a href="ajout_evenement.php">Ajouter un événement</a></li>
            <li><a href="deconnexion.php">Déconnexion Admin</a></li>
        <?php elseif (isset($_SESSION['id'])): ?>
            <li><a href="deconnexion.php">Déconnexion</a></li>
        <?php endif; ?>
    </ul>
</nav>
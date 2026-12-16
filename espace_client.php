<?php
include_once "../../script/bdd.php";

// Accès réservé aux utilisateurs connectés
$id_client = (int) ($_SESSION['id'] ?? $_SESSION['id_utilisateur'] ?? 0);
if ($id_client <= 0) {
    if (!empty($_POST['id_evenement'])) {
        $_SESSION['evenement_en_attente'] = (int) $_POST['id_evenement'];
    }
    /*header("Location: page_connexion.php");
    exit;*/
}

// Annulation d'une inscription faite par le client
if (($_POST['action'] ?? '') === 'supprimer' && !empty($_POST['id_evenement'])) {
    $id_evt = (int) $_POST['id_evenement'];
    $stmt = mysqli_prepare($mysqli, "DELETE FROM sinscire WHERE id = ? AND id_evenement = ?");
    mysqli_stmt_bind_param($stmt, "ii", $id_client, $id_evt);
    mysqli_stmt_execute($stmt);
    header("Location: espace_client.php");
    exit;
}

// Inscription (POST depuis index.php ou reprise après connexion)
$id_evenement = null;
if (!empty($_POST['id_evenement'])) {
    $id_evenement = (int) $_POST['id_evenement'];
} elseif (!empty($_SESSION['evenement_en_attente'])) {
    $id_evenement = (int) $_SESSION['evenement_en_attente'];
    unset($_SESSION['evenement_en_attente']);
}

if ($id_evenement) {
    // On vérifie d'abord que l'inscription n'existe pas déjà
    $stmt = mysqli_prepare($mysqli, "SELECT 1 FROM sinscire WHERE id = ? AND id_evenement = ?");
    mysqli_stmt_bind_param($stmt, "ii", $id_client, $id_evenement);
    mysqli_stmt_execute($stmt);
    $deja = mysqli_fetch_all(mysqli_stmt_get_result($stmt));

    if (empty($deja)) {
        $stmt = mysqli_prepare($mysqli, "INSERT INTO sinscire (id, id_evenement) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "ii", $id_client, $id_evenement);
        if (!mysqli_stmt_execute($stmt)) {
            die("Erreur INSERT : " . mysqli_stmt_error($stmt));
        }
    }
    // Évite le renvoi du formulaire au rafraîchissement
    header("Location: espace_client.php");
    exit;
}

// Liste des inscriptions du client
$sql = "SELECT e.id_evenement, e.even_jeux_video, e.date_heure_even
        FROM sinscire s
        JOIN Evenement e ON e.id_evenement = s.id_evenement
        WHERE s.id = ?
        ORDER BY e.date_heure_even ASC";
$stmt = mysqli_prepare($mysqli, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_client);
mysqli_stmt_execute($stmt);
$reservations = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

include_once "../../element/header.php";
?>
<link rel="stylesheet" href="../../css/espace_client.css">

<body class="espace-client-page">
<div class="page-wrapper">

    <header class="espace-header">
        <span class="badge-tournoi">Tournois Jeux Vidéo</span>
        <h1>Espace client</h1>
        <p class="sous-titre">Retrouvez et gérez vos inscriptions aux tournois.</p>
    </header>

    <div class="nav-container">
        <?php include_once "../../element/nav.php"; ?>
    </div>

    <section class="section-reservations" id="historique-reservations">
        <div class="section-entete">
            <h2>Mes inscriptions</h2>
            <span class="compteur-inscriptions">
                <?= count($reservations) ?> inscription<?= count($reservations) > 1 ? 's' : '' ?>
            </span>
        </div>

        <?php if (!empty($reservations)): ?>
            <div class="liste-reservations">
                <?php foreach ($reservations as $res): ?>
                    <article class="carte-reservation">
                        <div class="infos-reservation">
                            <span class="tag-jeu">Tournoi</span>
                            <h3 class="titre-evenement"><?= htmlspecialchars($res["even_jeux_video"]) ?></h3>
                            <p class="date-evenement">
                                <span class="label-meta">Date :</span>
                                <?= htmlspecialchars($res["date_heure_even"]) ?>
                            </p>
                        </div>

                        <form class="actions-reservation" method="POST" action="espace_client.php"
                              onsubmit="return confirm('Annuler cette inscription ?');">
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="id_evenement" value="<?= (int) $res['id_evenement'] ?>">
                            <button type="submit" class="btn-annuler">Annuler l'inscription</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="etat-vide">
                <p>Vous n'avez aucune inscription enregistrée.</p>
            </div>
        <?php endif; ?>
    </section>

</div>
</body>
</html>
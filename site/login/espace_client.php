<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once "../../script/bdd.php";

// Si l'utilisateur vient de cliquer sur "S'inscrire" avant d'être connecté, on garde l'événement en mémoire
if (!empty($_POST['id_evenement'])) {
    $_SESSION['evenement_en_attente'] = (int) $_POST['id_evenement'];
}

// 1. Récupération de l'ID via la session ou via le cookie tokenJWT
$id_client = (int) ($_SESSION['id'] ?? $_SESSION['id_utilisateur'] ?? 0);

if ($id_client <= 0 && !empty($_COOKIE['tokenJWT'])) {
    $parts = explode('.', $_COOKIE['tokenJWT']);
    if (count($parts) === 3) {
        $payload_b64 = strtr($parts[1], '-_', '+/');
        $remainder = strlen($payload_b64) % 4;
        if ($remainder) {
            $payload_b64 .= str_repeat('=', 4 - $remainder);
        }
        $payload = json_decode(base64_decode($payload_b64), true);
        $mail_token = $payload['mail'] ?? $payload['email'] ?? null;

        if ($mail_token) {
            $stmt = mysqli_prepare($mysqli, "SELECT id FROM utilisateurs WHERE adress_mail = ?");
            mysqli_stmt_bind_param($stmt, "s", $mail_token);
            mysqli_stmt_execute($stmt);
            $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            if ($user) {
                $id_client = (int) $user['id'];
                $_SESSION['id'] = $id_client;
            }
        }
    }
}

// 2. Redirection si aucun utilisateur valide n'est trouvé
if ($id_client <= 0) {
    header("Location: page_connexion.php");
    exit;
}

// 3. Annulation d'une inscription faite par le client
if (($_POST['action'] ?? '') === 'supprimer' && !empty($_POST['id_evenement'])) {
    $id_evt = (int) $_POST['id_evenement'];
    $stmt = mysqli_prepare($mysqli, "DELETE FROM sinscire WHERE id = ? AND id_evenement = ?");
    mysqli_stmt_bind_param($stmt, "ii", $id_client, $id_evt);
    mysqli_stmt_execute($stmt);
    header("Location: espace_client.php");
    exit;
}

// 4. Inscription (POST depuis index.php ou reprise après connexion)
$id_evenement = null;
if (!empty($_POST['id_evenement'])) {
    $id_evenement = (int) $_POST['id_evenement'];
} elseif (!empty($_SESSION['evenement_en_attente'])) {
    $id_evenement = (int) $_SESSION['evenement_en_attente'];
    unset($_SESSION['evenement_en_attente']);
}

if ($id_evenement) {
    // S'assure que l'utilisateur existe dans la table spectacteur (clé étrangère obligatoire)
    $stmt = mysqli_prepare($mysqli, "INSERT IGNORE INTO spectacteur (id, inscription, nb_place) VALUES (?, 'Oui', 1)");
    mysqli_stmt_bind_param($stmt, "i", $id_client);
    mysqli_stmt_execute($stmt);

    // On vérifie d'abord que l'inscription n'existe pas déjà
    $stmt = mysqli_prepare($mysqli, "SELECT 1 FROM sinscire WHERE id = ? AND id_evenement = ?");
    mysqli_stmt_bind_param($stmt, "ii", $id_client, $id_evenement);
    mysqli_stmt_execute($stmt);
    $res_verif = mysqli_stmt_get_result($stmt);
    $deja = $res_verif ? mysqli_fetch_all($res_verif) : [];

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

// 5. Liste des inscriptions acceptées par le client
$sql = "SELECT evenement.id_evenement, evenement.even_jeux_video, evenement.date_heure_even
        FROM sinscire
        JOIN evenement ON evenement.id_evenement = sinscire.id_evenement
        WHERE sinscire.id = ?
        ORDER BY evenement.date_heure_even ASC";
$stmt = mysqli_prepare($mysqli, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_client);
mysqli_stmt_execute($stmt);
$res_liste = mysqli_stmt_get_result($stmt);
$reservations = $res_liste ? mysqli_fetch_all($res_liste, MYSQLI_ASSOC) : [];

include_once "../../element/header.php";
?>
<body>
    <h1>Client</h1>
    <?php include_once "../../element/nav.php"; ?>
    <br>

    <section id="historique-reservations">
        <h2>Mes inscriptions</h2>
        <?php if (!empty($reservations)): ?>
            <?php foreach ($reservations as $res): ?>
                <div class="carte-reservation">
                    <strong>Événement :</strong> <?= htmlspecialchars($res["even_jeux_video"]) ?><br>
                    <strong>Date :</strong> <?= htmlspecialchars($res["date_heure_even"]) ?><br>
                    <form method="POST" action="espace_client.php"
                          onsubmit="return confirm('Annuler cette inscription ?');">
                        <input type="hidden" name="action" value="supprimer">
                        <input type="hidden" name="id_evenement" value="<?= (int) $res['id_evenement'] ?>">
                        <button type="submit">Annuler l'inscription</button>
                    </form>
                </div><hr>
            <?php endforeach; ?>
        <?php else: ?>
            <p>Vous n'avez aucune inscription enregistrée.</p>
        <?php endif; ?>
    </section>
</body>
</html>
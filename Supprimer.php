<?php
declare(strict_types=1);

require_once __DIR__ . '/connexion.php';
require_once __DIR__ . '/security.php';
app_require_login();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    if (!app_verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $message = 'Your form expired. Please try again.';
    } else {
        try {
            $statement = $cnloccar->prepare(
                'DELETE FROM PERSONNE WHERE CIN_PERSONNE = ?'
            );
            $statement->bind_param('s', $_SESSION['cin']);
            $statement->execute();
            $deleted = $statement->affected_rows;
            $statement->close();

            if ($deleted === 1) {
                $_SESSION = [];
                session_destroy();
                header('Location: index.php?account_deleted=1', true, 303);
                exit;
            }

            $message = 'The profile could not be deleted.';
        } catch (Throwable $exception) {
            error_log('Account deletion failed: ' . $exception->getMessage());
            $message = 'The profile could not be deleted right now.';
        }
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="loccar_style.css" type="text/css">
    <title>Supprimer le compte</title>
</head>
<body>
<main class="formulaire" style="width:min(92%, 560px); margin:10% auto;">
    <h1>Supprimer le compte</h1>
    <p>Cette action supprimera définitivement votre profil.</p>
    <?php if ($message !== ''): ?>
        <p role="alert"><?= app_escape($message) ?></p>
    <?php endif; ?>
    <form method="post" action="Supprimer.php">
        <input type="hidden" name="csrf_token" value="<?= app_escape(app_csrf_token()) ?>">
        <button type="submit" name="confirm_delete" value="1">Confirmer la suppression</button>
        <a href="accuiel.php">Annuler</a>
    </form>
</main>
</body>
</html>

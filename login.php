<?php
declare(strict_types=1);

require_once __DIR__ . '/connexion.php';
require_once __DIR__ . '/security.php';

app_start_session();

if (!empty($_SESSION['cin'])) {
    header('Location: accuiel.php', true, 302);
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btlogin'])) {
    if (!app_verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $message = 'Your form expired. Please try again.';
    } else {
        $cin = trim((string) ($_POST['txtlogin'] ?? ''));
        $password = (string) ($_POST['txtpw'] ?? '');

        if ($cin === '' || $password === '' || strlen($cin) > 20 || strlen($password) > 4096) {
            $message = 'CIN or password is incorrect.';
        } else {
            try {
                $statement = $cnloccar->prepare(
                    'SELECT CIN_PERSONNE, PRENOM_PERSONNE, PASSWORD_PERSONNE
                     FROM PERSONNE
                     WHERE CIN_PERSONNE = ?
                     LIMIT 1'
                );
                $statement->bind_param('s', $cin);
                $statement->execute();
                $user = $statement->get_result()->fetch_assoc();
                $statement->close();

                $passwordIsValid = false;
                if (is_array($user)) {
                    $storedPassword = (string) $user['PASSWORD_PERSONNE'];
                    $passwordIsValid = password_verify($password, $storedPassword);

                    // One-time compatibility migration: existing accounts created by
                    // the old application stored plaintext passwords. A successful
                    // legacy login immediately replaces that value with a password hash.
                    if (!$passwordIsValid && $storedPassword !== '') {
                        $passwordInfo = password_get_info($storedPassword);
                        if (($passwordInfo['algo'] ?? null) === null
                            && hash_equals($storedPassword, $password)) {
                            $newHash = password_hash($password, PASSWORD_DEFAULT);
                            if ($newHash !== false) {
                                $upgrade = $cnloccar->prepare(
                                    'UPDATE PERSONNE SET PASSWORD_PERSONNE = ? WHERE CIN_PERSONNE = ?'
                                );
                                $upgrade->bind_param('ss', $newHash, $user['CIN_PERSONNE']);
                                $upgrade->execute();
                                $upgrade->close();
                                $passwordIsValid = true;
                            }
                        }
                    }
                }

                if ($passwordIsValid && is_array($user)) {
                    session_regenerate_id(true);
                    $_SESSION['cin'] = (string) $user['CIN_PERSONNE'];
                    $_SESSION['monLogin'] = (string) $user['PRENOM_PERSONNE'];
                    unset($_SESSION['csrf_token']);
                    app_csrf_token();

                    header('Location: accuiel.php', true, 302);
                    exit;
                }

                $message = 'CIN or password is incorrect.';
            } catch (Throwable $exception) {
                error_log('Login request failed: ' . $exception->getMessage());
                $message = 'Unable to sign in right now. Please try again later.';
            }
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
    <title>Connexion</title>
</head>
<body>
<div id="conteur">
    <div style="width: min(92%, 480px); margin: 10% auto;">
        <form action="login.php" method="post" class="formulaire" autocomplete="on">
            <h1>Connexion</h1>
            <input type="hidden" name="csrf_token" value="<?= app_escape(app_csrf_token()) ?>">
            <label for="txtlogin">CIN</label>
            <input id="txtlogin" type="text" name="txtlogin" maxlength="20" autocomplete="username" required>
            <label for="txtpw">Mot de passe</label>
            <input id="txtpw" type="password" name="txtpw" autocomplete="current-password" required>
            <button type="submit" name="btlogin" value="1">Se connecter</button>
            <?php if ($message !== ''): ?>
                <p role="alert"><?= app_escape($message) ?></p>
            <?php endif; ?>
            <p><a href="oublie.php">Mot de passe oublié ?</a></p>
            <p><a href="creation.php">Créer un nouveau compte</a></p>
        </form>
    </div>
</div>
</body>
</html>

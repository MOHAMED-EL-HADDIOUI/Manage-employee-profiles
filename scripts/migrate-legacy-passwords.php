<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../connexion.php';

$cnloccar->begin_transaction();

try {
    $select = $cnloccar->prepare(
        'SELECT CIN_PERSONNE, PASSWORD_PERSONNE FROM PERSONNE'
    );
    $select->execute();
    $result = $select->get_result();

    $update = $cnloccar->prepare(
        'UPDATE PERSONNE SET PASSWORD_PERSONNE = ? WHERE CIN_PERSONNE = ?'
    );

    $migrated = 0;
    while ($row = $result->fetch_assoc()) {
        $stored = (string) $row['PASSWORD_PERSONNE'];
        $info = password_get_info($stored);

        if (($info['algo'] ?? null) !== null || $stored === '') {
            continue;
        }

        $hash = password_hash($stored, PASSWORD_DEFAULT);
        if ($hash === false) {
            throw new RuntimeException('Password hashing failed.');
        }

        $cin = (string) $row['CIN_PERSONNE'];
        $update->bind_param('ss', $hash, $cin);
        $update->execute();
        $migrated++;
    }

    $select->close();
    $update->close();
    $cnloccar->commit();

    fwrite(STDOUT, sprintf("Migrated %d legacy password(s).\n", $migrated));
} catch (Throwable $exception) {
    $cnloccar->rollback();
    fwrite(STDERR, "Password migration failed; transaction rolled back. Check server logs.\n");
    error_log('Password migration failed: ' . $exception->getMessage());
    exit(1);
}

<?php
global $pdo;
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include __DIR__ . '/../database/db_connect.php';

// Prüfen, ob Admin eingeloggt ist
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== 1) {
    die("Zugriff verweigert!");
}

// Benutzer erstellen
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    $name = $_POST['name'];
    $vorname = $_POST['vorname'];
    $role = (int)$_POST['role'];
    $mail = $_POST['mail'];
    $pw = password_hash($_POST['pw'], PASSWORD_DEFAULT);

    $stmtCheck = $pdo->prepare("SELECT id FROM user WHERE mail = ?");
    $stmtCheck->execute([$mail]);

    if ($stmtCheck->rowCount() > 0) {
        $message = "Fehler: Ein Benutzer mit dieser E-Mail existiert bereits.";
        $msgType = "error"; // CSS Klasse für rote Farbe
    } else {
        // 2. Erstellen
        $stmt = $pdo->prepare("INSERT INTO user (name, vorname, role, mail, pw) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$name, $vorname, $role, $mail, $pw])) {
            $message = "Benutzer erfolgreich erstellt!";
            $msgType = "success";
        } else {
            $message = "Datenbankfehler.";
        }
    }

}

// Benutzer löschen
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $userId = (int)$_POST['user_id'];

    if ($userId === $_SESSION['user_id']) {
        $message = "Du kannst deinen eigenen Admin-Account nicht löschen!";
    } else {
        $stmt = $pdo->prepare("DELETE FROM user WHERE id = ?");
        $stmt->execute([$userId]);
        $message = "Benutzer erfolgreich gelöscht!";
    }
}

// Alle Benutzer abrufen
$stmt = $pdo->query("SELECT id, name, vorname, role, mail FROM user ORDER BY role ASC");
$users = $stmt->fetchAll();
//passwort zurucksetzen
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {


    if ($_SESSION['role'] != 1) {
        die('Keine Berechtigung');
    }

    $userId = (int)$_POST['user_id'];
    $newPassword = $_POST['new_password'];

    if (strlen($newPassword) < 3) {
        $message = "Passwort muss mindestens 3 Zeichen lang sein.";
    } else {


        $pw = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE user SET pw = ? WHERE id = ?");
        $stmt->execute([$pw, $userId]);

        $message = "Passwort wurde erfolgreich zurückgesetzt.";
    }
}

?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="src/styles/Admin.css">
    <?php include __DIR__ . '/../includes/config.php'; ?>
    <?php include __DIR__ . '/../includes/head.php'; ?>
    <title>Admin Benutzerverwaltung</title>
</head>
<body>

<?php include __DIR__ . '/../components/header.php'; ?>

<main>
    <h1>Admin Benutzerverwaltung</h1>

    <?php if (!empty($message)): ?>
        <div class="admin-message success">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <h2>Neuen Benutzer erstellen</h2>
    <form method="post"  class="admin-form">
        <input type="text" name="name" placeholder="Name" required>
        <input type="text" name="vorname" placeholder="Vorname" required>
        <input type="email" name="mail" placeholder="E-Mail" required>
        <input type="password" name="pw" placeholder="Passwort" required>
        <select name="role" required>
            <option value="1">Admin</option>
            <option value="2">Lehrer</option>
            <option value="3">Student</option>
        </select>
        <button type="submit" name="create_user">Benutzer erstellen</button>
    </form>


    <h2>Bestehende Benutzer</h2>
    <table class="admin-table">
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Vorname</th>
            <th>Rolle</th>
            <th>E-Mail</th>
            <th>Aktion</th>
        </tr>
        <?php foreach($users as $row): ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= htmlspecialchars($row['vorname']) ?></td>
                <td>
                    <?php
                    if ($row['role'] == 1) echo 'Admin';
                    elseif ($row['role'] == 2) echo 'Lehrer';
                    else echo 'Schüler';
                    ?>
                </td>
                <td><?= htmlspecialchars($row['mail']) ?></td>
                <td>
                    <?php if ($row['id'] !== $_SESSION['user_id']): ?>
                        <button
                                type="button"
                                class="delete-btn"
                                onclick="showDeleteConfirm(
                                <?= $row['id'] ?>,
                                        '<?= htmlspecialchars($row['vorname'].' '.$row['name']) ?>'
                                        )">
                            Löschen
                        </button>

                    <?php else: ?>


                    <?php endif; ?>
                    <button
                            type="button"
                            onclick="showResetPassword(
                            <?= $row['id'] ?>,
                                    '<?= htmlspecialchars($row['vorname'].' '.$row['name']) ?>'
                                    )">
                        Passwort zurücksetzen
                    </button>

                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    <a href="/logout">Logout</a>

    <!-- Mini Delete Modal -->
    <div id="delBox" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.4);">
        <div style="background:#fff; padding:15px; width:300px; margin:20% auto;">
            <p id="delText"></p>

            <form method="post">
                <input type="hidden" name="user_id" id="delUser">
                <button name="delete_user">Ja, löschen</button>
                <button type="button" onclick="hideDel()">Abbrechen</button>
            </form>
        </div>
    </div>
    <!-- passwort zurucksetzen -->
    <div id="pwModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.4);">
        <div style="background:#fff; padding:20px; width:320px; margin:20% auto;">
            <h3>Passwort zurücksetzen</h3>
            <p id="pwUserText"></p>

            <form method="post">
                <input type="hidden" name="user_id" id="pwUserId">

                <input
                        type="password"
                        name="new_password"
                        placeholder="Neues Passwort"
                        required
                >

                <br><br>

                <button type="submit" name="reset_password">Passwort speichern</button>
                <button type="button" onclick="hidePwModal()">Abbrechen</button>
            </form>
        </div>
    </div>

</main>
<script src="src/script/admin.js"></script>

</body>
</html>

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

global $pdo;
// Pfad anpassen: eine Ebene nach oben
require __DIR__ . "/../database/db_connect.php";


if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $mail = trim($_POST["mail"]);
    $pw = $_POST["pw"];

    // Benutzer abrufen
    $stmt = $pdo->prepare("SELECT * FROM user WHERE mail = ?");
    $stmt->execute([$mail]);
    $user = $stmt->fetch();
    if ($user) {

        // FALL 1: Passwort ist gehasht → normal prüfen
        if (password_verify($pw, $user['pw'])) {



        }
        elseif ($pw === $user['pw']) {


            $newHash = password_hash($pw, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE user SET pw = ? WHERE id = ?");
            $stmt->execute([$newHash, $user['id']]);


        } else {
            $error = "E-Mail oder Passwort falsch";
        }
        if (!isset($error)) {

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["name"] = $user["name"];
            $_SESSION["vorname"] = $user["vorname"];
            $_SESSION["role"] = $user["role"];

            // Admin oder Lehrer = Rolle 1 oder 2
            if ($_SESSION["role"] == 1) {
                header("Location: /admin");
                exit;
            }
            if ($_SESSION["role"] == 2) {
                header("Location: /dashboard_lehrer");
                exit;
            }

// Schüler = Rolle 3
            if ($_SESSION["role"] == 3) {
                header("Location: /dashboard_schueler");
                exit;
            }

            exit;
        }

        $error = "E-Mail oder Passwort falsch.";
    }
}
?>


<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="src/styles/loginStyle.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?php include __DIR__ . '/../includes/config.php'; ?>
    <?php include __DIR__ . '/../includes/head.php'; ?>
<body>
<!--Header-->

<?php require __DIR__ . '/../components/header.php'; ?>
<main>
    <div class="container1">
        <div class="Border">
            <div class="text-container">
                <i class="fa-regular fa-circle-user fa-2xl" style="color: #273959;"></i>
                <br><br>
                <h3 style="font-size: 30px">Login</h3>
                <p>Melde dich mit deinem Account an</p>


            </div>

            <div class="login-container">
                <div class="L-box">
                    <div class="Form1">

                        <?php if (!empty($error)): ?>
                            <div class="login-error">
                                <i class="fa-solid fa-circle-exclamation"></i>
                                <?= htmlspecialchars($error) ?>
                            </div>
                        <?php endif; ?>

                        <form  method="post">
                            <div class="input-box">
                                <label for="email">E-Mail</label>
                                <input type="email" name="mail" placeholder="E-Mail" required>
                                <i class="fa-regular fa-envelope"></i>
                            </div>

                            <div class="input-box password-box">
                                <label for="password">Passwort</label>
                                <input type="password" name="pw" id="password" placeholder="Passwort" required>
                                <i class="fa-solid fa-lock lock-icon"></i>

                                <!-- Augen-Icon -->
                                <i
                                        class="fa-solid fa-eye toggle-password"
                                        onclick="togglePassword()"
                                        title="Passwort anzeigen"
                                ></i>

                            </div>

                            <div class="remember-forget">
                                <label> <input type="checkbox" > Remember me</label>
                                <a href="#">Passwort vergessen?</a>
                            </div>
                            <div>
                                <button type="submit" class="btn">Anmelden</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </div>
        <br>
        <div class="back"> <a href="/">Zurück zur Startseite</a></div>

    </div>


</main>

<script>
    function togglePassword() {
        const pw = document.getElementById("password");
        const eye = document.querySelector(".toggle-password");

        if (pw.type === "password") {
            pw.type = "text";
            eye.classList.remove("fa-eye");
            eye.classList.add("fa-eye-slash");
        } else {
            pw.type = "password";
            eye.classList.remove("fa-eye-slash");
            eye.classList.add("fa-eye");
        }
    }
</script>
</body>
</html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrieren</title>
    <link rel="stylesheet" href="/src/styles/Registrierentyle.css">
    <?php include __DIR__ . '/../includes/config.php'; ?>
    <?php include __DIR__ . '/../includes/head.php'; ?>
</head>
<body>
<!--Header-->

<?php include __DIR__ . '/../components/header.php'; ?>

<!--container-->
<div class="container">

    <div class="text-container">

        <i class="fa-solid fa-circle-user fa-2xl"></i>
        <br><br>
        <h3>Willkommen zurück</h3>
        <p>Melde dich an oder erstelle ein neues Konto</p>

    </div>

    <div class="register-container">

        <div class="register-link">
            <a href="/login">Anmelden</a>

            <a href="#">Registrieren</a>

        </div>

        <div class="R-box">

            <div class="text-register">
                <h3>Neues Konto erstellen</h3>
                <p>Für Schüler und Eltern</p>
            </div>


            <div>

                <form action="#" method="post">


                    <div class="input-box">
                        <label for="name">Name</label>

                        <input id="name" name="name" type="text" placeholder="Max Mustermann" required>
                    </div>

                    <div class="input-box">
                        <label for="email">E-Mail</label>

                        <input id="email" name="email" type="email" placeholder="schueler@beispiel.de" required>
                    </div>

                    <div class="input-box">

                        <label for="password1">Passwort</label>
                        <input id="password1" name="password1" type="password" placeholder="Passwort" required>
                    </div>

                    <div class="input-box">

                        <label for="password2">Passwort bestätigen</label>
                        <input id="password2" name="password2" type="password" placeholder="Passwort" required>
                    </div>


                    <div>
                        <button type="submit" class="btn">Konto erstellen</button>

                    </div>

                </form>

            </div>

        </div>
        <br>
        <div class="back"> <a href="#">Zurück zur Startseite</a></div>
    </div>

</div>


<!--Footer-->
<?php include __DIR__ . '/../components/footer.php'; ?>

</body>
</html>
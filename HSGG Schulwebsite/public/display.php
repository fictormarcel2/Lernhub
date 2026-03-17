<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Startseite</title>
    <?php include __DIR__ . '/../includes/config.php'; ?>
    <?php include __DIR__ . '/../includes/head.php'; ?>
</head>
<body>

    <?php include __DIR__ . '/../components/header.php'; ?>

<main>
    <section>
        <div class="text-header">
            <h1>Ich bin eine h1</h1>
            <p>Ich bin ein p</p>
             <p>Wir sind nicht in der Section "text-center"</p>
        </div>
    </section>
    <section class="text-center">
        <h1>Meine section</h1>
        <p>hat die klasse text-center</p>
        <p>Sections sorgen ebenfalls für einheitlichen Abstand zwischen Abschnitten</p>
        <div class="text-header">
            <h2>Ich bin eine h2</h2>
        <p>Ich bin ein p</p>
        </div>
        <div class="text-header">
            <h3>Ich bin eine h3</h3>
            <p>Die Klasee "text-header" sorgt für einheitlichen Abstand nach diesen kleinen text-headern</p>
        </div>
    </section>
    <section class="text-center">
        <a class="blue-button">Ich bin kein echter button</a>
    </section>
</main>

    <?php include __DIR__ . '/../components/footer.php'; ?>
</body>
</html>

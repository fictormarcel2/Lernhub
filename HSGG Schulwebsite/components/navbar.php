<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Pfad zur Datenbankverbindung
include __DIR__ . '/../database/db_connect.php';

// Falls du deine Helper-Funktionen (url(), asset()) nutzen willst,
// solltest du sie hier einbinden. Aber wir nutzen unten jetzt harte Pfade.
// include_once __DIR__ . '/../includes/functions.php';

$searchWord = $_GET["q"] ?? '';
$results = [];

$active_class = !empty($searchWord) ? 'active' : '';

if (!empty($searchWord)) {
    $searchTerm = '%' . $searchWord . '%';
    // SQL bleibt gleich...
    $searchQuery = "
            SELECT
                'Fach' AS Typ,
                f.id,
                f.name AS Name,
                f.beschreibung AS Beschreibung,
                u.vorname AS Angelegt_von_Vorname,
                u.name AS Angelegt_von_Nachname,
                f.id AS fach_id
            FROM faecher f
            JOIN user u ON f.angelegt_von = u.id
            WHERE
                LOWER(f.name) LIKE LOWER(?) OR
                LOWER(f.beschreibung) LIKE LOWER(?) OR
                LOWER(u.name) LIKE LOWER(?) OR
                LOWER(u.vorname) LIKE LOWER(?)

            UNION ALL

            SELECT
                'Thema' AS Typ,
                t.id,
                t.name AS Name,
                t.beschreibung AS Beschreibung,
                u.vorname AS Angelegt_von_Vorname,
                u.name AS Angelegt_von_Nachname,
                t.fach_id
            FROM themen t
            JOIN user u ON t.angelegt_von = u.id
            WHERE
                LOWER(t.name) LIKE LOWER(?) OR
                LOWER(t.beschreibung) LIKE LOWER(?) OR
                LOWER(u.name) LIKE LOWER(?) OR
                LOWER(u.vorname) LIKE LOWER(?)
        ";

    try {
        $stmt = $pdo->prepare($searchQuery);
        $params = array_fill(0, 8, $searchTerm);
        $stmt->execute($params);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        error_log("Search Query Error: " . $e->getMessage());
    }
}

function highlightKeyword(string $text, string $keyword): string
{
    $pattern = '/(' . preg_quote($keyword, '/') . ')/i';
    return preg_replace($pattern, '<span class="highlight">$1</span>', htmlspecialchars($text));
}

?>
<nav>
    <div class="search-wrapper <?= $active_class ?>">
        <form action="" method="GET" class="search-form">
            <label class="search-label">
                <svg class="search-icon" id="mobileSearchIcon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" name="q" placeholder="suchen ..." class="search-input <?= $active_class ?>" id="mobileSearchInput" value="<?= htmlspecialchars($searchWord) ?>">
            </label>
        </form>

        <?php if (!empty($searchWord)): ?>
            <div class="search-results-dropdown">
                <?php if (count($results) > 0): ?>
                    <p class="search-status">
                        *<?= count($results) ?>* Ergebnisse für "<?= htmlspecialchars($searchWord) ?>" gefunden:
                    </p>
                    <ul>
                        <?php foreach ($results as $item):

                            // --- ÄNDERUNG HIER ---
                            if ($item['Typ'] === 'Fach') {
                                // Link zur Fachübersicht (/faecher)
                                // Wir nutzen den Anker #fach-ID, damit der Browser direkt hinspringt
                                $link = '/faecher?highlight_id='. $item['id'] . '#fach-' . $item['id'];
                            } else {
                                // Link zur Aufgaben-Seite (/fach/ID)
                                // Wir haben hier nur die ID, nicht den Namen des Fachs im SQL-Result.
                                // Das ist aber okay, der Router versteht /fach/5 genauso gut wie /faecher/Mathe.
                                $link = '/fach/' . $item['fach_id'] . '?highlight_id=' . $item['id'] . '#topic-' . $item['id'];
                            }
                            ?>
                            <li>
                                <a href="<?= $link ?>">
                                    <span class="result-type">[<?= htmlspecialchars($item['Typ']) ?>]</span>
                                    <?= highlightKeyword($item['Name'], $searchWord) ?>
                                </a>
                                <small>von <?= highlightKeyword($item['Angelegt_von_Vorname'] . ' ' . $item['Angelegt_von_Nachname'], $searchWord) ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="search-status">
                        Keine Ergebnisse für *<?= htmlspecialchars($searchWord) ?>* gefunden.
                    </p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        const searchIcon = document.getElementById('mobileSearchIcon');
        const searchInput = document.getElementById('mobileSearchInput');
        const searchWrapper = document.querySelector('.search-wrapper');

        searchIcon.addEventListener('click', (e) => {
            if (window.innerWidth <= 768) {
                e.stopPropagation();
                searchInput.classList.toggle('active');
                searchWrapper.classList.toggle('active');
                if (searchInput.classList.contains('active')) {
                    searchInput.focus();
                }
            }
        });

        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 768 && !searchWrapper.contains(e.target)) {
                searchInput.classList.remove('active');
                searchWrapper.classList.remove('active');
            }
        });

        window.addEventListener('load', () => {
            if (searchWrapper.classList.contains('active') && window.innerWidth > 768) {
                searchInput.focus();
            }
        });
    </script>

    <button class="menu-toggle" id="menuToggle">☰</button>

    <div class="nav-links" id="navLinks">
        <a href="/">Startseite</a>
        <a href="/faecher">Übungen</a>

        <?php if (isset($_SESSION["user_id"])): ?>

            <?php if ($_SESSION["role"] == 1): ?>
                <a href="/admin" class="blue-button reverse">Dashboard</a>

            <?php elseif ($_SESSION["role"] == 2): ?>
                <a href="/dashboard" class="blue-button reverse">Dashboard</a>

            <?php elseif ($_SESSION["role"] == 3): ?>
                <a href="/dashboard" class="blue-button reverse">Dashboard</a>
            <?php endif; ?>

        <?php else: ?>
            <a href="/login" class="blue-button reverse">Login</a>
        <?php endif; ?>

    </div>
</nav>

<script>
    const menuToggle = document.getElementById('menuToggle');
    const navLinks = document.getElementById('navLinks');
    const bodyContent = document.querySelector('main');

    menuToggle.addEventListener('click', () => {
        navLinks.classList.toggle('active');

        if(navLinks.classList.contains('active')) {
            const navHeight = navLinks.scrollHeight;
            bodyContent.style.marginTop = navHeight + 'px';
        } else {
            bodyContent.style.marginTop = null;
        }
    });
</script>
<?php
/** @var array $fach */
/** @var string $target_link */
/** @var bool $is_teacher */
/** @var bool $is_favorited */
/** @var PDO $pdo */

// 1. Highlighting Logik
// Wir prüfen die URL auf ?highlight_id=...
$current_highlight_id = isset($_GET['highlight_id']) ? (int)$_GET['highlight_id'] : 0;
// Wenn die ID übereinstimmt, setzen wir die Klasse
$highlight_class = ($current_highlight_id === (int)$fach['id']) ? 'is-highlighted' : '';

// 2. Statistik-Logik
$total = 0;
$completed = 0;
$percent = 0;

if (isset($_SESSION['user_id']) && !$is_teacher) {
    $user_id = $_SESSION['user_id'];

    $stmt_total = $pdo->prepare("SELECT COUNT(*) FROM themen WHERE fach_id = ?");
    $stmt_total->execute([$fach['id']]);
    $total = (int)$stmt_total->fetchColumn();

    $stmt_done = $pdo->prepare("
        SELECT COUNT(*) FROM themen_geloest 
        WHERE user_id = ? AND themen_id IN (SELECT id FROM themen WHERE fach_id = ?)
    ");
    $stmt_done->execute([$user_id, $fach['id']]);
    $completed = (int)$stmt_done->fetchColumn();

    $percent = $total > 0 ? round(($completed / $total) * 100) : 0;
}

$is_student = (isset($_SESSION['role']) && $_SESSION['role'] == 3);
$fach_id = htmlspecialchars($fach['id']);
$safe_target_link = htmlspecialchars($target_link);

$click_action = "";
if ($is_student) {
    $click_action = "return trackAndNavigate({$fach_id}, '{$safe_target_link}')";
} else {
    $click_action = "window.location.href='{$safe_target_link}'; return false;";
}
?>

<div class="card news-card <?= $highlight_class ?>" id="fach-<?= $fach['id'] ?>">

    <div class="faechercard" style="position: relative;">

        <div class="image-wrapper">
            <a href="javascript:void(0)" onclick="<?= $click_action ?>" style="display: block;">
                <img src="<?php echo htmlspecialchars($fach['bildpfad']); ?>" alt="Icon für Fach: <?= htmlspecialchars($fach['name']) ?>" class="card-icon">
            </a>
        </div>

        <div class="action-buttons" style="position: absolute; top: 10px; right: 10px; display: flex; gap: 8px; z-index: 10;">
            <?php if(isset($_SESSION['user_id'])): ?>

                <a href="/fach_favorisieren?fach_id=<?= $fach['id'] ?>"
                   class="card-action-btn <?= $is_favorited ? 'active' : '' ?>"
                   title="<?= $is_favorited ? 'Aus Favoriten entfernen' : 'Favorisieren' ?>">
                    <i class="<?= $is_favorited ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                </a>
            <?php endif; ?>

            <?php if($is_teacher): ?>

                <a href="/fach_bearbeiten?fach_id=<?= $fach['id'] ?>"
                   class="card-action-btn"
                   title="Bearbeiten">
                    <i class="fa-solid fa-pen"></i>
                </a>
            <?php endif; ?>
        </div>

        <div class="card-content">
            <div>
                <h2>
                    <a href="javascript:void(0)" onclick="<?= $click_action ?>" style="text-decoration: none; color: inherit;">
                        <?php echo htmlspecialchars($fach['name']); ?>
                    </a>
                </h2>
                <p><?php echo htmlspecialchars($fach['beschreibung']); ?></p>
            </div>

            <?php if(isset($_SESSION['user_id']) && !$is_teacher): ?>
                <div class="progress">
                    <div class="progress-info">
                        <p><?= $total ?> Themen verfügbar</p>
                        <p class="accent"><?= $completed ?>/<?= $total ?> erledigt</p>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?= $percent ?>%;"></div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="card-footer">
                <a href="javascript:void(0)" onclick="<?= $click_action ?>" class="arrow-link">Themen ansehen
                    <svg class="arrow" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M5 12h14M13 5l7 7-7 7" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a>
            </div>
        </div>
    </div>

</div>
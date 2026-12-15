<?php
/**
 * includes/footer.php
 * Closes the .app-main wrapper opened by navbar.php (only if navbar.php
 * actually ran on this page — public pages like index.php use their
 * own footer markup instead of this one).
 */
$extraJs = $extraJs ?? [];
if (!empty($GLOBALS['appShellOpen'])) {
    echo '</div>'; // .app-main
}
?>
<div id="toast-stack" class="toast-stack" aria-live="polite"></div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<?php foreach ($extraJs as $js): ?>
<script src="<?= BASE_URL ?>/assets/js/<?= e($js) ?>.js"></script>
<?php endforeach; ?>
</body>
</html>

<?php
/**
 * includes/header.php
 * ---------------------------------------------------------------------
 * Opens <html>/<head> and the flash-message area. Every page sets
 * $pageTitle (and optionally $extraCss = ['auth'|'dashboard']) before
 * requiring this file.
 * ---------------------------------------------------------------------
 */
$pageTitle = $pageTitle ?? 'RouteMate';
$extraCss = $extraCss ?? [];
$bodyClass = $bodyClass ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> · RouteMate</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<?php foreach ($extraCss as $css): ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/<?= e($css) ?>.css">
<?php endforeach; ?>
</head>
<body class="<?= e($bodyClass) ?>">
<?php $flashes = get_flashes(); ?>

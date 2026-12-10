<?php

require_once __DIR__ . '/helpers.php';

$pageTitle = $pageTitle ?? (!empty($title) ? $title . ' · AgriEco' : 'AgriEco');
$metaDescription = $metaDescription ?? 'AgriEco - Du champ au client, sans intermédiaire.';
$bodyClass = $bodyClass ?? 'front-office';

/* Cache-busting: the version changes whenever style.css is modified. */
$stylesheetPath = dirname(__DIR__, 2) . '/assets/css/style.css';
$stylesheetVersion = is_file($stylesheetPath) ? (string) filemtime($stylesheetPath) : '1';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($metaDescription) ?>">
    <meta name="theme-color" content="#1F3A2B">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Domine:wght@400;500;600;700&amp;family=Nunito+Sans:wght@300;400;600;700;800&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= e($stylesheetVersion) ?>">
</head>
<body id="top" class="<?= e($bodyClass) ?>">

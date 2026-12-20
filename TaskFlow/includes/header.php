<?php
/**
 * includes/header.php
 * Opens the HTML document. Set these variables BEFORE including it:
 *   $pageTitle (string)   $bodyClass (string)   $extraCss (array of file names)
 * The sidebar and top bar are added in Phase 3/6.
 */
$pageTitle = $pageTitle ?? APP_NAME;
$bodyClass = $bodyClass ?? '';
$extraCss  = $extraCss ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="base-url" content="<?= e(BASE_URL) ?>">
    <script>
      (function () {
        try {
          const savedTheme = localStorage.getItem('taskflow-theme');
          document.documentElement.dataset.theme = savedTheme === 'light' ? 'light' : 'dark';
        } catch (error) { document.documentElement.dataset.theme = 'dark'; }
      })();
    </script>
    <?= csrf_meta() ?>

    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css?v=3')) ?>">
<?php if (!empty($useLayout)): ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/dashboard.css?v=3')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/responsive.css?v=3')) ?>">
<?php endif; ?>
<?php foreach ($extraCss as $cssFile): ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/' . $cssFile . '?v=3')) ?>">
<?php endforeach; ?>
</head>
<body class="<?= e($bodyClass) ?>">
<?php if (empty($useLayout)): ?>
    <button type="button" class="icon-btn theme-toggle auth-theme-toggle" id="themeToggle" onclick="toggleTaskFlowTheme()" aria-label="Switch to light mode" title="Switch to light mode"><span class="theme-toggle-icon" aria-hidden="true">☀</span></button>
<?php endif; ?>
<?php if (!empty($useLayout)): require __DIR__ . '/sidebar.php'; endif; ?>

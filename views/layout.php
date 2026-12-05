<?php

use SilverStripe\Core\Manifest\ModuleResourceLoader;

$iconBase = ModuleResourceLoader::resourceURL(
    'skynettechnologies/silverstripe-allinoneaccessibility:client/dist/images/icons'
);

$iconBase = rtrim($iconBase, '/') . '/';

error_log('[AIOA] Icon base URL: ' . $iconBase);
// error_log('[AIOA] iconBase = ' . $iconBase);
// error_log('[AIOA] icon URL = ' . $iconBase . 'aioa-icon-type-1.svg');
$bootData = [
    'domain'       => $page['domain'] ?? '',
    'name'         => $page['name'] ?? '',
    'email'        => $page['email'] ?? '',
    'iconBase'     => $iconBase,
    'defaultColor' => AIOA_DEFAULT_COLOR,
    'routeUrl'     => $page['routeUrl'] ?? '',
    'dashboardUrl' => 'route.php?action=openDashboard',
    'securityID'   => $page['securityID'] ?? '',
    'apiUpdateUrl' => AIOA_API_BASE . 'widget-setting-update-platform',
    'geoApiUrl'    => AIOA_GEO_API,
];
$styles = [
    'tokens.css',
    'base.css',
    'components.css',
    'banners.css',
    'settings.css',
    'tabs.css',
    'paid.css',
    'score.css',
    'responsive.css',
];

$scripts = [
    'core.js',
    'ui.js',
    'theme.js',
    'tabs.js',
    'plan.js',
    'paid-features.js',
    'score.js',
    'settings-form.js',
    'save.js',
    'dashboard.js',
    'app.js',
];

?>

<div class="aioa-page"
     <?php if (!empty($page['theme'])): ?>
         data-theme="<?php echo htmlspecialchars($page['theme'], ENT_QUOTES, 'UTF-8'); ?>"
     <?php endif; ?>>

    <!-- CSS -->
    <?php foreach ($styles as $style): ?>
        <link rel="stylesheet"
              href="<?php echo htmlspecialchars($asset('css/' . $style), ENT_QUOTES, 'UTF-8'); ?>">
    <?php endforeach; ?>

    <!-- Theme initialization -->
    <script src="<?php echo htmlspecialchars($asset('javascript/theme-init.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>

    <?php require __DIR__ . '/partials/header.php'; ?>

    <main>
        <?php require __DIR__ . '/partials/status.php'; ?>

        <div id="settings_block" hidden>
            <?php require __DIR__ . '/partials/upgrade-banner.php'; ?>
            <?php require __DIR__ . '/partials/paid-banner.php'; ?>
            <?php require __DIR__ . '/partials/site-strip.php'; ?>
            <?php require __DIR__ . '/partials/settings-form.php'; ?>
        </div>
    </main> 
</div>

<div class="aioa-toasts" id="toasts" aria-live="polite"></div>

<script id="aioa-boot" type="application/json"><?php
    echo json_encode(
        $bootData,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES
    );
?></script>

<!-- JavaScript -->
<?php foreach ($scripts as $script): ?>
    <script src="<?php echo htmlspecialchars($asset('javascript/' . $script), ENT_QUOTES, 'UTF-8'); ?>" defer></script>
<?php endforeach; ?>

<?php

namespace Skynettechnologies\SilverstripeAllinoneaccessibility\Admin;

use SilverStripe\Admin\LeftAndMain;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Security\Security;
use SilverStripe\Security\SecurityToken;
use SilverStripe\Core\Manifest\ModuleResourceLoader;
use SilverStripe\Control\Director;

class AllInOneAccessibilityAdmin extends LeftAndMain
{
    private static $menu_title = 'All in One Accessibility';

    private static $url_segment = 'allinoneaccessibility';

    private static $menu_icon_class = 'font-icon-accessibility';

    private static $allowed_actions = [
        'route',
    ];

    /**
     * Render All in One Accessibility settings page.
     */
    public function getEditForm($id = null, $fields = null)
    {
        $pluginRoot = dirname(__DIR__, 2);

        require_once $pluginRoot . '/app/config.php';
        require_once $pluginRoot . '/app/helpers.php';

        $member = Security::getCurrentUser();

        $websitename = $_SERVER['HTTP_HOST'] ?? '';

        $query = $_GET;

        $query['url'] = $query['url'] ?? $websitename;

        $query['username'] = $query['username']
            ?? ($member ? $member->getName() : $websitename);

        $query['email'] = $query['email']
            ?? ($member ? $member->Email : '');

        $request = aioa_request($query);

        /**
         * Resolve plugin assets through SilverStripe's module resource loader.
         */
        $asset = function ($path) {
            $resourcePath =
                'skynettechnologies/silverstripe-allinoneaccessibility:client/dist/'
                . ltrim($path, '/');

            return ModuleResourceLoader::singleton()->resolveURL(
                $resourcePath
            );
        };

        $page = [
            'domain' => $request['url'] ?? $websitename,
            'name' => $request['username'] ?? '',
            'email' => $request['email'] ?? '',
            'theme' => 'light',
            'routeUrl' => Director::absoluteURL($this->Link('route')),
            'securityID' => SecurityToken::inst()->getValue(),
        ];

        $layoutFile = $pluginRoot . '/views/layout.php';

        if (!file_exists($layoutFile)) {
            $html = '<div class="alert alert-danger">
                All in One Accessibility layout file not found.
            </div>';
        } else {
            ob_start();

            try {
                require $layoutFile;

                $html = ob_get_clean();

            } catch (\Throwable $e) {
                ob_end_clean();

                error_log(
                    '[AIOA] Admin rendering error: ' . $e->getMessage()
                );

                error_log('[AIOA] File: ' . $e->getFile());

                error_log('[AIOA] Line: ' . $e->getLine());

                throw $e;
            }
        }

        $formFields = FieldList::create(
            LiteralField::create('CustomUI', $html)
        );

        return Form::create(
            $this,
            'EditForm',
            $formFields,
            FieldList::create()
        );
    }

    /**
     * Handle AJAX requests and Dashboard redirects.
     *
     * GET:
     *   route?action=openDashboard&url=example.com
     *
     * POST:
     *   route?action=fetchWidgetSettings
     *   route?action=registerDomain
     *   route?action=fetchScanDetails
     */
    public function route()
    {
        $response = $this->getResponse();

        $request = $this->getRequest();

        $requestMethod = strtoupper(
            $_SERVER['REQUEST_METHOD'] ?? 'GET'
        );

        $action = $request->getVar('action') ?? 'default';

        $pluginRoot = dirname(__DIR__, 2);

        require_once $pluginRoot . '/app/config.php';

        require_once $pluginRoot . '/app/SkynetWidget.php';

        /**
         * ---------------------------------------------------------------
         * Dashboard redirect (GET only)
         * ---------------------------------------------------------------
         *
         * Fetch the dashboard sign-in URL only when the Dashboard button
         * is clicked. Never expose the sign-in URL to frontend JavaScript.
         */
        if ($action === 'openDashboard' && $requestMethod === 'GET') {

            try {
                $result = \SkynetWidget::dashboardRedirect(
                    $request->getVars()
                );

                $response->addHeader(
                    'Cache-Control',
                    'no-store'
                );

                $response->addHeader(
                    'Referrer-Policy',
                    'no-referrer'
                );

                if (!empty($result['location'])) {

                    $response->setStatusCode(302);

                    $response->addHeader(
                        'Location',
                        $result['location']
                    );

                    return $response;
                }

                $response->setStatusCode(
                    $result['status'] ?? 400
                );

                $response->addHeader(
                    'Content-Type',
                    'text/html; charset=utf-8'
                );

                $response->setBody(
                    $this->dashboardErrorPage(
                        $result['error'] ?? 'Unable to open the dashboard.'
                    )
                );

                return $response;

            } catch (\Throwable $e) {

                error_log(
                    '[AIOA] Dashboard redirect error: ' . $e->getMessage()
                );

                $response->setStatusCode(500);

                $response->addHeader(
                    'Content-Type',
                    'text/html; charset=utf-8'
                );

                $response->setBody(
                    $this->dashboardErrorPage(
                        'Unable to open the dashboard. Please try again.'
                    )
                );

                return $response;
            }
        }

        /**
         * ---------------------------------------------------------------
         * All other actions: POST requests only
         * ---------------------------------------------------------------
         */
        if ($requestMethod !== 'POST') {

            $response->setStatusCode(405);

            $response->addHeader(
                'Content-Type',
                'application/json; charset=utf-8'
            );

            $response->addHeader(
                'Allow',
                'POST, GET'
            );

            $response->setBody(
                json_encode([
                    'error' => 'Method Not Allowed.',
                ])
            );

            return $response;
        }

        $response->addHeader(
            'Content-Type',
            'application/json; charset=utf-8'
        );

        $response->addHeader(
            'Cache-Control',
            'no-store'
        );

        $postData = $request->postVars();

        /**
         * ---------------------------------------------------------------
         * AJAX action handling
         * ---------------------------------------------------------------
         */
        try {

            switch ($action) {

                /**
                 * Load widget settings.
                 * Never registers a new domain.
                 */
                case 'fetchWidgetSettings':

                    $result = \SkynetWidget::fetchWidgetSettings(
                        $postData
                    );

                    break;

                /**
                 * Register the free widget for a new domain.
                 */
                case 'registerDomain':

                    $result = \SkynetWidget::registerDomain(
                        $postData
                    );

                    break;

                /**
                 * Accessibility Score tab.
                 */
                case 'fetchScanDetails':

                    $result = \SkynetWidget::getScanDetails(
                        $postData
                    );

                    break;

                /**
                 * Old action removed.
                 * Dashboard now uses GET openDashboard.
                 */
                case 'getDashboardLink':

                    $result = [
                        'error' => 'This page is out of date. Reload it (Ctrl+F5, or Cmd+Shift+R on a Mac), then click Dashboard again.',
                    ];

                    break;

                default:

                    $response->setStatusCode(400);

                    $result = [
                        'error' => 'Unknown action.',
                    ];

                    break;
            }

            /**
             * SkynetWidget methods return JSON strings.
             * Preserve those responses without encoding them twice.
             */
            $response->setBody(
                is_string($result)
                    ? $result
                    : json_encode($result)
            );

        } catch (\Throwable $e) {

            error_log(
                '[AIOA] AJAX route error: ' . $e->getMessage()
            );

            error_log(
                '[AIOA] File: ' . $e->getFile()
            );

            error_log(
                '[AIOA] Line: ' . $e->getLine()
            );

            $response->setStatusCode(500);

            $response->setBody(
                json_encode([
                    'error' => 'Unable to process the request.',
                    'message' => $e->getMessage(),
                ])
            );
        }

        return $response;
    }

    /**
     * Dashboard error page when no sign-in URL is available.
     */
    private function dashboardErrorPage(string $message): string
    {
        $text = htmlspecialchars(
            $message,
            ENT_QUOTES,
            'UTF-8'
        );

        return <<<HTML
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Could not open the dashboard</title>

<style>
    body {
        margin: 0;
        padding: 16px;
        min-height: 90vh;
        display: grid;
        place-items: center;
        font-family: system-ui, sans-serif;
        color: #1f1d2b;
        background: #fff;
    }

    main {
        max-width: 32rem;
        text-align: center;
    }

    h1 {
        font-size: 1.25rem;
        color: #420083;
    }

    @media (prefers-color-scheme: dark) {
        body {
            color: #ece9f5;
            background: #16141f;
        }

        h1 {
            color: #c9b5ff;
        }
    }
</style>
</head>

<body>
<main>
    <h1>Could not open the dashboard</h1>

    <p>{$text}</p>

    <p>
        Close this tab and click <strong>Dashboard</strong>
        on the settings page again.
    </p>
</main>
</body>
</html>
HTML;
    }
}

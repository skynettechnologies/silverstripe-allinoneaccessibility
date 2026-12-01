<?php

namespace Skynettechnologies\SilverstripeAllinoneaccessibility\Admin;

use SilverStripe\Admin\LeftAndMain;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Security\Security;
use SilverStripe\Security\SecurityToken;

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

        // $asset = function ($path) {
        //     $resourcePath =
        //         'skynettechnologies/silverstripe-allinoneaccessibility:client/dist/'
        //         . ltrim($path, '/');

        //     return \SilverStripe\Core\Manifest\ModuleResourceLoader::resourceURL(
        //         $resourcePath
        //     );
        // };
        $asset = function ($path) {
            $resourcePath =
                'skynettechnologies/silverstripe-allinoneaccessibility:client/dist/'
                . ltrim($path, '/');

            return \SilverStripe\Core\Manifest\ModuleResourceLoader::resourceURL(
                $resourcePath
            );
        };

        $page = [
            'domain' => $request['url'] ?? $websitename,
            'name' => $request['username'] ?? '',
            'email' => $request['email'] ?? '',
            'theme' => 'light',
            'routeUrl' => $this->Link('route'),
            'securityID' => SecurityToken::inst()->getValue(),
        ];

        $layoutFile = $pluginRoot . '/views/layout.php';

        if (!file_exists($layoutFile)) {
            $html = '<div class="alert alert-danger">
                All in One Accessibility layout file not found.
            </div>';
        } else { 
            ob_start();
            require $layoutFile;
            $html = ob_get_clean();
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
     * Handle AJAX requests from the All in One Accessibility settings page.
     */
    public function route()
    {
        $response = $this->getResponse();

        $response->addHeader(
            'Content-Type',
            'application/json; charset=utf-8'
        );

        // Accept POST requests only.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $response->setStatusCode(405);
            $response->setBody(json_encode([
                'error' => 'Method Not Allowed.',
            ]));

            return $response;
        }

        $pluginRoot = dirname(__DIR__, 2);

        require_once $pluginRoot . '/app/config.php';
        require_once $pluginRoot . '/app/SkynetWidget.php';

        $action = $this->getRequest()->getVar('action');
        $postData = $_POST;

        try {
            switch ($action) {
                case 'fetchWidgetSettings':
                    $result = \SkynetWidget::fetchWidgetSettings($postData);
                    break;

                case 'registerDomain':
                    $result = \SkynetWidget::registerDomain($postData);
                    break;

                case 'getDashboardLink':
                    $result = \SkynetWidget::getDashboardLink($postData);
                    break;

                case 'fetchScanDetails':
                    $result = \SkynetWidget::getScanDetails($postData);
                    break;

                default:
                    $response->setStatusCode(400);
                    $response->setBody(json_encode([
                        'error' => 'Unknown action.',
                    ]));

                    return $response;
            }

            // SkynetWidget methods already return JSON strings.
            $response->setBody(
                is_string($result) ? $result : json_encode($result)
            );

        } catch (\Throwable $e) {
            $response->setStatusCode(500);
            $response->setBody(json_encode([
                'error' => 'Unable to process the request.',
                'message' => $e->getMessage(),
            ]));
        }

        return $response;
    }
}
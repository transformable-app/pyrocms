<?php namespace Threetwentynine\FoundationTheme;

use Anomaly\Streams\Platform\Addon\AddonServiceProvider;

/**
 * Class FoundationThemeServiceProvider
 *
 * @link          http://3twenty9.com/
 * @author        3twenty9 Design, LLC. <support@3twenty9.com>
 * @author        Nick Stanko <nick@3twenty9.com>
 * @package       Threetwentynine\FoundationTheme
 */
class FoundationThemeServiceProvider extends AddonServiceProvider
{

    /**
     * The view overrides.
     *
     * @var array
     */
    protected $overrides = [
        'streams::errors/404' => 'theme::errors/404',
        'streams::errors/500' => 'theme::errors/500',
        'streams::errors/503' => 'theme::errors/503',
    ];

}

<?php

/**
 * @package     Vendor\Module\KinoplanReleases
 *
 * @copyright   Copyright (C) 2026 ks. All rights reserved.
 * @license     GNU General Public License version 2 or later;
 */

namespace Joomla\Module\KinoplanReleases\Site\Dispatcher;

defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;
use Joomla\Module\KinoplanReleases\Site\Helper\kinoplanreleasesHelper;

/**
 * Dispatcher class for mod_kinoplanreleases
 *
 * @since  1.0.0
 */
class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    /**
     * Returns the layout data
     *
     * @return  array
     *
     * @since   1.0.0
     */
    protected function getLayoutData(): array
    {
        $data = parent::getLayoutData();

        $helperName = 'KinoplanReleasesHelper';
        $data['list'] = $this->getHelperFactory()->getHelper($helperName)->getMovies($data['params'], $this->getApplication());

        return $data;
    }
}

<?php declare(strict_types=1);
/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
*/

/**
 * Xoopspoll install functions.php
 *
 * @copyright:: {@link https://xoops.org/ XOOPS Project}
 * @license  ::   {@link https://www.gnu.org/licenses/gpl-2.0.html GNU GPL 2.0 or later}
 * @since    ::     1.40
 * @author   ::    zyspec <zyspec@yahoo.com>
 */
function xoops_module_pre_install_xoopspoll(\XoopsModule $module): bool
{
    $minimum = (string) $module->getInfo('min_xoops');
    if (!preg_match('/\b\d+\.\d+\.\d+/', XOOPS_VERSION, $version) || version_compare($version[0], $minimum, '<')) {
        $module->setErrors(sprintf('XoopsPoll requires XOOPS %s or later (%s installed).', $minimum, XOOPS_VERSION));
        return false;
    }

    return true;
}

/**
 * @param \XoopsModule $module
 * @return bool
 */
function xoops_module_install_xoopspoll(\XoopsModule $module): bool
{
    $retVal = true;

    return $retVal;
}

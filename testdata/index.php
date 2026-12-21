<?php declare(strict_types=1);

/**
 * You may not change or alter any portion of this comment or credits
 * of supporting developers from this source code or any supporting source code
 * which is considered copyrighted (c) material of the original comment or credit authors.
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 *
 * @copyright       XOOPS Project (https://xoops.org)
 * @license         GNU GPL 2 (https://www.gnu.org/licenses/old-licenses/gpl-2.0.html)
 * @since           2.5.9
 * @author          Michael Beck (aka Mamba)
 */

use Xmf\Request;
use Xoops\ModuleTools\Common\TestdataSample;
use Xoops\ModuleTools\Internal\PackageLanguage;
use Xoops\ModuleTools\Internal\SampleDataStore;
use Xoops\ModuleTools\Internal\SampleSetForm;
use XoopsModules\Xoopspoll\ClubSample;
use XoopsModules\Xoopspoll\Helper;

require dirname(__DIR__, 3) . '/include/cp_header.php';
require dirname(__DIR__) . '/preloads/autoloader.php';

$helper = Helper::getInstance();
$sample = new TestdataSample($helper);
$op = Request::getCmd('op', '');
$module = $helper->getModule();
$mid = (int) $module->getVar('mid');
if (empty($GLOBALS['xoopsUserIsAdmin']) || !$GLOBALS['xoopsUser']->isAdmin($mid)) {
    redirect_header($helper->url('admin/index.php'), 3, _NOPERM);
    return;
}

if ($op === 'clear') {
    if (Request::getMethod() === 'POST' && Request::getInt('ok', 0, 'POST') === 1) {
        if (Request::getString('XOOPS_TOKEN_REQUEST', '', 'POST') === '') {
            redirect_header($helper->url('admin/index.php'), 3, _NOPERM);
            return;
        }
        $sample->clearData();
    } else {
        xoops_cp_header();
        xoops_confirm(['op' => 'clear', 'ok' => 1], 'index.php', CO_XOOPSPOLL_CLEAR_SAMPLEDATA_CONFIRM, CO_XOOPSPOLL_CONFIRM);
        xoops_cp_footer();
    }
    return;
}
if ($op !== 'datasets') {
    redirect_header($helper->url('admin/index.php'), 1, '');
    return;
}

// Only shipped club sets use relative dates. ModuleTools restores exports verbatim.
$id = $_POST['dataset'] ?? '';
if (Request::getMethod() === 'POST' && ($_POST['task'] ?? '') === 'import'
    && isset($_POST['confirm']) && in_array($id, ['english', 'arabic'], true)) {
    try {
        $store = new SampleDataStore($GLOBALS['xoopsDB'], $mid, $module->getInfo('tables'));
        $result = $store->withModuleLock(static function () use ($store, $module, $id): array {
            $form = new SampleSetForm('xoopspoll', $GLOBALS['xoopsSecurity']);
            $catalog = SampleDataStore::catalog(__DIR__);
            $form->confirm($catalog, $id, 'import', (string) $module->getVar('version'), $_POST);
            return ClubSample::load($store, __DIR__, $id);
        });
        $message = CO_XOOPSPOLL_LOAD_SAMPLEDATA_SUCCESS;
        if ($result['untransacted']) {
            $message .= ' ' . sprintf(PackageLanguage::label('', 'SAMPLEDATA_NO_TRANSACTION'), SampleDataStore::engineList($result['untransacted']));
        }
        if ($result['unverifiedForeignKeys']) {
            $message .= ' ' . sprintf(PackageLanguage::label('', 'SAMPLEDATA_FOREIGN_KEYS_UNVERIFIED'), implode(', ', $result['unverifiedForeignKeys']));
        }
        redirect_header($helper->url('admin/index.php'), 5, htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        return;
    } catch (Throwable $error) {
        $html = '<p role="alert">' . htmlspecialchars($error->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
    }
} else {
    $html = $sample->dataSets();
}
xoops_cp_header();
echo $html;
xoops_cp_footer();

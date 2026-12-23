<?php declare(strict_types=1);
/*
 * You may not change or alter any portion of this comment or credits
 * of supporting developers from this source code or any supporting source code
 * which is considered copyrighted (c) material of the original comment or credit authors.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

if (PHP_SAPI !== 'cli') {
    exit;
}

define('XOOPS_VERSION', $argv[1] ?? 'XOOPS 2.7.4.2');
define('EXPECT_INSTALL', ($argv[2] ?? '') === 'accept');
define('XOOPS_URL', 'https://example.org');

// The manifest asks the core for available editors.
function xoops_load(string $class): void
{
}

class XoopsEditorHandler
{
    public static function getInstance(): self
    {
        return new self();
    }

    public function getList(): array
    {
        return [];
    }
}

$root = dirname(__DIR__);
$constantsBeforeLanguage = get_defined_constants(true)['user'];
require $root . '/language/english/modinfo.php';
$labels = array_diff_key(get_defined_constants(true)['user'], $constantsBeforeLanguage);
require $root . '/xoops_version.php';
foreach ($modversion['config'] as $setting) {
    foreach (['title', 'description'] as $field) {
        $label = $setting[$field] ?? null;
        if (!is_string($label) || !preg_match('/^_[A-Z][A-Z0-9_]*$/D', $label) || !is_string($labels[$label] ?? null)
            || $labels[$label] === $label || trim($labels[$label]) === '') {
            throw new RuntimeException("Invalid preference {$field} for {$setting['name']}.");
        }
    }
}
if ($modversion['min_xoops'] !== '2.7.5') {
    throw new RuntimeException('Expected a minimum of XOOPS 2.7.5.');
}

// XMF keeps at most eight characters of a prerelease suffix and ignores build metadata.
[$version] = explode('+', $modversion['version'], 2);
$versionParts = explode('-', $version, 2);
$schemaVersion = str_replace('.', '_', $versionParts[0]);
if (isset($versionParts[1])) {
    $schemaVersion .= '_' . substr($versionParts[1], 0, 8);
}
$schema = $root . '/sql/xoopspoll_' . $schemaVersion . '_migrate.yml';
if (!is_file($schema) || glob($root . '/sql/*_migrate.yml') !== [$schema]) {
    throw new RuntimeException('Expected only ' . basename($schema) . ' in sql/.');
}

require $root . '/' . $modversion['onInstall'];

class XoopsModule
{
    public string $error = '';

    public function getInfo(string $key): string
    {
        if ($key !== 'min_xoops') {
            throw new RuntimeException('Unexpected module lookup before refusal.');
        }
        return $GLOBALS['modversion'][$key];
    }

    public function setErrors(string $message): void
    {
        $this->error = $message;
    }
}

$module = new XoopsModule();
$result = xoops_module_pre_install_xoopspoll($module);
if (EXPECT_INSTALL) {
    if ($result !== true || $module->error !== '') {
        throw new RuntimeException('A supported release was refused.');
    }
} elseif ($result !== false || !str_contains($module->error, '2.7.5') || !str_contains($module->error, XOOPS_VERSION)) {
    throw new RuntimeException('Expected a clean refusal with the required and installed versions.');
}
echo XOOPS_VERSION . " install check passed.\n";

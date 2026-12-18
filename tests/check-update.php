<?php declare(strict_types=1);

// A refresh of the current schema must never run the pre-1.40 DDL.
if (PHP_SAPI !== 'cli') {
    exit(1);
}
define('XOOPS_ROOT_PATH', dirname(__DIR__, 3));
require ($argv[1] ?? XOOPS_ROOT_PATH) . '/xoops_lib/vendor/autoload.php';
require dirname(__DIR__) . '/preloads/autoloader.php';
require dirname(__DIR__) . '/include/onupdate.php';

function xoops_getenv($name): string
{
    return '';
}
function xoops_loadLanguage(...$args): void
{
}
function xoops_getHandler(string $name): object
{
    return new class {
        public function getByDirname(string $dirname): XoopsModule
        {
            return new XoopsModule();
        }
    };
}
class XoopsModule
{
    public function getVar(string $key): string
    {
        return 'xoopspoll';
    }
}
class XoopsDatabaseFactory
{
    public static function getDatabaseConnection(): XoopsDatabase
    {
        return new XoopsDatabase();
    }
}
class XoopsDatabase
{
    public function prefix($table): string
    {
        return $table;
    }
    public function queryF($sql): bool
    {
        return $this->query($sql);
    }
    public function query($sql): bool
    {
        if (!str_starts_with($sql, 'SHOW TABLES LIKE ')) {
            throw new RuntimeException("Unexpected schema operation on refresh: $sql");
        }
        return str_contains($sql, "'xoopspoll_");
    }
    public function getRowsNum($result): int
    {
        return (int) $result;
    }
}
foreach (['2.1.0', '2.1.0-RC1', 210, '1.40', 140] as $version) {
    if (!xoops_module_update_xoopspoll(new XoopsModule(), $version)) {
        throw new RuntimeException("Update failed for $version");
    }
    echo "PASS refresh from $version\n";
}

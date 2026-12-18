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

namespace XoopsModules\Xoopspoll;

use DateTimeImmutable;
use RuntimeException;
use Xmf\Yaml;
use Xoops\Helpers\Utility\Filesystem;
use Xoops\ModuleTools\Internal\SampleDataStore;
use Xoops\ModuleTools\Internal\SampleSets;

final class ClubSample
{
    public static function timestamp(string $offset, DateTimeImmutable $today): int
    {
        if (!preg_match('/^([+-][1-9]\d{0,3})d ([01]\d|2[0-3]):([0-5]\d)\z/', $offset, $parts)) {
            throw new RuntimeException('Invalid poll sample date.');
        }
        return $today->modify($parts[1] . ' days')->setTime((int) $parts[2], (int) $parts[3])->getTimestamp();
    }

    /** Resolve the entire set against one local midnight while the module lock is held. */
    public static function load(SampleDataStore $store, string $root, string $language): array
    {
        if (!in_array($language, ['english', 'arabic'], true)) {
            throw new RuntimeException('Unknown poll sample.');
        }
        $today = new DateTimeImmutable('today');
        $directory = XOOPS_VAR_PATH . '/data/xoopspoll-' . bin2hex(random_bytes(12));
        if (!mkdir($directory, 0700, true)) {
            throw new RuntimeException('Cannot stage the poll sample.');
        }
        try {
            $columns = ['xoopspoll_desc' => ['start_time', 'end_time'], 'xoopspoll_log' => ['time']];
            foreach (SampleSets::fixtureFiles($root . '/' . $language) as $table => $file) {
                $target = $directory . '/' . basename($file);
                if (!isset($columns[$table])) {
                    if (!copy($file, $target)) {
                        throw new RuntimeException('Cannot stage a poll table.');
                    }
                    continue;
                }
                $rows = Yaml::readWrapped($file);
                if (!$rows || !is_array($rows)) {
                    throw new RuntimeException('Missing dated poll records.');
                }
                foreach ($rows as $i => $row) {
                    foreach ($columns[$table] as $field) {
                        $rows[$i][$field] = self::timestamp($row[$field], $today);
                    }
                }
                $yaml = Yaml::dump($rows);
                if (!is_string($yaml) || file_put_contents($target, $yaml) !== strlen($yaml)) {
                    throw new RuntimeException('Cannot write a dated poll table.');
                }
            }
            return $store->loadLocked($directory, xoops_getHandler('groupperm'));
        } finally {
            Filesystem::deleteDirectory($directory);
        }
    }
}

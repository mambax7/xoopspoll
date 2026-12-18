<?php declare(strict_types=1);

use Xmf\Yaml;
use XoopsModules\Xoopspoll\ClubSample;

if (PHP_SAPI !== 'cli' || (int) ini_get('zend.assertions') !== 1) {
    exit(1);
}
require dirname(__DIR__, 3) . '/xoops_lib/vendor/autoload.php';
require dirname(__DIR__) . '/class/ClubSample.php';

foreach (['english', 'arabic', 'classic'] as $language) {
    $dir = dirname(__DIR__) . '/testdata/' . $language;
    $manifest = json_decode(file_get_contents("$dir/manifest.json"), true, 512, JSON_THROW_ON_ERROR);
    foreach ($manifest['checksums'] as $file => $hash) {
        assert(hash_file('sha256', "$dir/$file") === $hash);
    }
    $polls = array_column(Yaml::readWrapped("$dir/xoopspoll_desc.yml"), null, 'poll_id');
    $options = array_column(Yaml::readWrapped("$dir/xoopspoll_option.yml"), null, 'option_id');
    $votes = Yaml::readWrapped("$dir/xoopspoll_log.yml");
    assert([count($polls), count($options), count($votes)] === ($language === 'classic' ? [2, 8, 2] : [4, 14, 50]));
    foreach ($votes as $vote) {
        assert((int) $vote['user_id'] === 0);
        assert((int) $options[$vote['option_id']]['poll_id'] === (int) $vote['poll_id']);
    }
    if ($language !== 'classic') {
        $counts = array_count_values(array_column($votes, 'option_id'));
        foreach ($options as $id => $option) {
            assert(($counts[$id] ?? 0) === $option['option_count']);
        }
        foreach (['2026-03-09', '2027-01-01'] as $day) {
            $today = new DateTimeImmutable($day, new DateTimeZone('America/New_York'));
            foreach ($polls as $id => $poll) {
                assert($poll['user_id'] === 0 && strlen($poll['description']) <= 255);
                assert(ClubSample::timestamp($poll['start_time'], $today) < $today->getTimestamp());
                assert((ClubSample::timestamp($poll['end_time'], $today) > $today->getTimestamp()) === ($id > 2));
            }
            assert(ClubSample::timestamp('-5d 09:20', $today) === $today->modify('-5 days')->setTime(9, 20)->getTimestamp());
        }
    }
    echo "PASS $language\n";
}

<?php declare(strict_types=1);

// Call checkBallots($conn, $htdocs) in a new, empty MariaDB database only.
namespace XoopsModules\Xoopspoll {
    class Helper
    {
        public static array $handlers = [];

        public static function getInstance(): self
        {
            return new self();
        }

        public function getHandler(string $name): object
        {
            return self::$handlers[$name];
        }
    }

    class Utility
    {
        public static function getVoteCookie(): array
        {
            return [];
        }
    }
}

namespace {
    use XoopsModules\Xoopspoll\{Helper, LogHandler, OptionHandler, PollHandler};

    if (PHP_SAPI !== 'cli') {
        exit;
    }
    function xoops_loadLanguage(...$args): void
    {
    }
    class XoopsObject
    {
        public array $row = [];
        public function getVar($key)
        {
            return $this->row[$key];
        }
        public function setVar($key, $value): void
        {
            $this->row[$key] = $value;
        }
        public function setVars($row): void
        {
            $this->row = $row;
        }
    }
    class XoopsDatabase
    {
        public function __construct(public mysqli $conn)
        {
        }
        public function prefix($name)
        {
            return $name;
        }
        public function quote($value)
        {
            return "'" . $this->escape($value) . "'";
        }
        public function escape($value)
        {
            return $this->conn->real_escape_string((string) $value);
        }
    }
    class XoopsPersistableObjectHandler
    {
        public function __construct(protected XoopsDatabase $db, public string $table, private string $class, private string $key, ...$rest)
        {
        }
        public function create()
        {
            return (new ReflectionClass($this->class))->newInstanceWithoutConstructor();
        }
        public function get($id)
        {
            return current($this->getAll(new Criteria($this->key, $id)));
        }
        public function getAll($criteria)
        {
            $rows = [];
            foreach ($this->db->conn->query("SELECT * FROM $this->table " . $criteria->renderWhere($this->db)) as $row) {
                $obj = $this->create();
                $obj->row = array_map(static fn ($v) => is_numeric($v) ? (int) $v : $v, $row);
                $rows[$row[$this->key]] = $obj;
            }
            return $rows;
        }
        public function getCount($criteria)
        {
            $rows = $this->getAll($criteria);
            return $criteria->getGroupby() ? array_column(array_map(fn ($o) => $o->row, $rows), 'ip', 'ip') : count($rows);
        }
    }

    function checkBallots(mysqli $conn, string $root, ?mysqli $other = null): void
    {
        define('XOOPS_ROOT_PATH', $root);
        global $xoopsDB, $xoopsUser;
        $xoopsUser = null;
        $xoopsDB = new XoopsDatabase($conn);
        require $root . '/class/criteria.php';
        require dirname(__DIR__) . '/preloads/autoloader.php';
        $polls = Helper::$handlers['Poll'] = new PollHandler($xoopsDB);
        Helper::$handlers['Log'] = new LogHandler($xoopsDB);
        Helper::$handlers['Option'] = new OptionHandler($xoopsDB);
        preg_match_all('/CREATE TABLE [^;]*?ENGINE\s*=\s*MyISAM;/si', file_get_contents(dirname(__DIR__) . '/sql/mysql.sql'), $schema);
        foreach ($schema[0] as $sql) {
            $conn->query($sql);
        }
        $conn->query("INSERT INTO xoopspoll_desc (poll_id,description,anonymous) VALUES (1,'test',1),(2,'test',1)");
        $conn->query("INSERT INTO xoopspoll_option (option_id,poll_id) VALUES (1,1),(2,1),(3,2),(4,1)");
        $conn->query("CREATE TRIGGER fail_second BEFORE INSERT ON xoopspoll_log FOR EACH ROW
            BEGIN IF NEW.option_id=4 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture'; END IF; END");
        $conn->query("CREATE TRIGGER fail_count BEFORE UPDATE ON xoopspoll_option FOR EACH ROW
            BEGIN IF NEW.option_id=2 AND NEW.option_count>0 AND @fail_count=1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture'; END IF; END");
        $conn->query("CREATE TRIGGER fail_total BEFORE UPDATE ON xoopspoll_desc FOR EACH ROW
            BEGIN IF @fail_total=1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture'; END IF; END");
        $failed = [];
        $check = static function ($ok, $name) use (&$failed) {
            echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
            if (!$ok) {
                $failed[] = $name;
            }
        };
        $counts = static fn () => array_map('intval', $conn->query('SELECT
            (SELECT COUNT(*) FROM xoopspoll_log), (SELECT SUM(option_count) FROM xoopspoll_option),
            votes, voters FROM xoopspoll_desc WHERE poll_id=1')->fetch_row());
        foreach (['other poll' => [3], 'single choice' => [1, 2], 'missing' => [1, 99],
            'duplicate' => [1, 1], 'limit' => [1, 2, 4], 'malformed' => ['1x'], 'nested' => [[1]],
            'second insert' => [1, 4], 'failed count' => [1, 2], 'failed total' => [1, 2]] as $name => $ids) {
            $conn->query('DELETE FROM xoopspoll_log');
            $conn->query('UPDATE xoopspoll_option SET option_count=0');
            $conn->query('SET @fail_count=' . (int) ($name === 'failed count'));
            $conn->query('SET @fail_total=' . (int) ($name === 'failed total'));
            $poll = $polls->get(1);
            $poll->setVar('multiple', (int) ($name !== 'single choice'));
            $poll->setVar('multilimit', 2);
            $check(!$poll->vote($ids, '192.0.2.1', time()) && $counts() === [0, 0, 0, 0], $name);
        }
        $conn->query('DELETE FROM xoopspoll_log');
        $conn->query('UPDATE xoopspoll_option SET option_count=0');
        $conn->query('SET @fail_count=0, @fail_total=0');
        $check($poll->vote(['1', '2'], '192.0.2.1', time()), 'valid ballot');
        $conn->query("UPDATE xoopspoll_desc SET question='edited', votes=0, voters=0 WHERE poll_id=1");
        $check($counts() === [2, 2, 0, 0], 'seed stale poll totals');
        $polls->updateCount($poll);
        $check($counts() === [2, 2, 2, 1] && $polls->get(1)->getVar('question') === 'edited', 'recount preserves concurrent edit');
        $check(!$poll->vote(1, '192.0.2.1', time()) && $counts() === [2, 2, 2, 1], 'second submission');
        $check($poll->vote(1, '192.0.2.2', time()) && $counts() === [3, 3, 3, 2], 'different voter');
        $logs = Helper::$handlers['Log'];
        if ($other) {
            // A second connection holds the ballot lock, as a vote in progress would.
            $other->query("SELECT GET_LOCK(SHA2(CONCAT(DATABASE(), ':xoopspoll_log:1'), 256), 0)");
            $check(!$logs->resetPoll($poll) && $counts() === [3, 3, 3, 2], 'reset waits for a ballot in progress');
            $other->query("SELECT RELEASE_LOCK(SHA2(CONCAT(DATABASE(), ':xoopspoll_log:1'), 256))");
        }
        $check($logs->resetPoll($poll) && $counts() === [0, 0, 0, 0], 'reset clears votes and totals');
        $check($poll->vote(1, '192.0.2.1', time()) && $counts() === [1, 1, 1, 1], 'vote after reset');
        if ($failed) {
            throw new RuntimeException(implode(', ', $failed));
        }
    }
}

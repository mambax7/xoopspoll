<?php declare(strict_types=1);

use XoopsModules\Xoopspoll\Common\BlockActionsHandler;
use XoopsModules\Xoopspoll\Helper;

if (PHP_SAPI !== 'cli' || (int) ini_get('zend.assertions') !== 1) {
    exit(1);
}
define('XOOPS_ROOT_PATH', $argv[1] ?? dirname(__DIR__, 3));
define('_NOPERM', 'Denied');
require XOOPS_ROOT_PATH . '/xoops_lib/vendor/autoload.php';
require XOOPS_ROOT_PATH . '/class/xoopssecurity.php';
require dirname(__DIR__) . '/preloads/autoloader.php';

function xoops_getHandler(string $name): object
{
    return new class {
        public function getByDirname(string $dirname): self
        {
            return $this;
        }
        public function getVar(string $key): string
        {
            return 'xoopspoll';
        }
    };
}
function redirect_header(string $url, int $delay, string $message): never
{
    throw new RuntimeException($message);
}

session_start();
$xoopsLogger = new class {
    public function addExtra(string $key, string $value): void
    {
    }
};
$xoopsSecurity = new XoopsSecurity();
$token = $xoopsSecurity->createToken();
foreach ([['GET', $token, false], ['POST', '', false], ['POST', 'wrong', false],
    ['POST', $token, true], ['POST', $token, false]] as [$method, $value, $expected]) {
    $_SERVER['REQUEST_METHOD'] = $method;
    $_POST = ['XOOPS_TOKEN_REQUEST' => $value];
    assert(Helper::verifiedPost() === $expected);
}

$blocks = new class {
    public array $calls = [];
    public function __call(string $method, array $args): void
    {
        $this->calls[] = [$method, $args];
    }
};
$handler = new BlockActionsHandler($blocks);
foreach (['edit_ok' => 'updateBlock', 'clone_ok' => 'isBlockCloned', 'delete' => 'deleteBlock'] as $op => $method) {
    $_POST = ['ok' => '1', 'bid' => '42', 'bcachetime' => '7200'];
    $data = $handler->processPostData();
    $data->op = $op;
    try {
        $handler->handleActions($data);
        throw new LogicException('Expected token check');
    } catch (RuntimeException $error) {
        assert($error->getMessage() === _NOPERM && !$blocks->calls);
    }
    $_POST['XOOPS_TOKEN_REQUEST'] = $xoopsSecurity->createToken();
    $handler->handleActions($data);
    [$called, $args] = array_pop($blocks->calls);
    assert($called === $method && $args[0] === 42);
    assert($op === 'delete' || in_array('7200', $args, true));
}
echo "PASS form tokens, one-time use and block actions\n";

foreach (['irmtfan', 'trunk_5_00'] as $example) {
    $source = file_get_contents(dirname(__DIR__) . "/extras/newbb_5x/$example/polls.php");
    assert(str_contains($source, '->renderOptionFormTray((int) $poll_id)'), "$example must pass the integer ID to the option renderer");
}
echo "PASS legacy NewBB option forms pass an integer poll ID\n";

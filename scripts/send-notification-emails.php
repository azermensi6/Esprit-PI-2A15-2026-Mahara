<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/app/helpers.php';
spl_autoload_register(static function (string $class): void {
    $relative = str_replace(['App\\','\\'],['','/'],$class);
    $file = dirname(__DIR__) . '/app/' . $relative . '.php';
    if (is_file($file)) require_once $file;
});
$result = App\Models\EmailQueue::traiterLot(25);
fwrite(STDOUT,json_encode($result,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL);
if (!$result['smtp_configure']) exit(2);

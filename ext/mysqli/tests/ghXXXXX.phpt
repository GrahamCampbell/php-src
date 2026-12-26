--TEST--
GH-XXXXX (mysqlnd crashes on an error packet with number 0)
--EXTENSIONS--
mysqli
--FILE--
<?php
require_once 'fake_server.inc';

$process = run_fake_server_in_background('greet_error_number_zero');
$process->wait();

try {
    $conn = new mysqli("127.0.0.1", "root", "", "", $process->getPort());
} catch (mysqli_sql_exception $e) {
    echo $e->getCode(), ": ", $e->getMessage(), PHP_EOL;
}

$process->terminate();

print "done!";
?>
--EXPECTF--
[*] Server started on 127.0.0.1:%d
[*] Connection established
[*] Sending - Server Error instead of a Greeting [error number 0]: 08000000ff00006572726f72
2000: error
done!

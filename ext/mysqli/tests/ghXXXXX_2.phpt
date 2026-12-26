--TEST--
GH-XXXXX (mysqlnd crashes on an error packet with number 0 - column definition)
--EXTENSIONS--
mysqli
--FILE--
<?php
require_once 'fake_server.inc';

$process = run_fake_server_in_background('rset_field_error_number_zero');
$process->wait();

try {
    $conn = new mysqli("127.0.0.1", "root", "", "", $process->getPort());
    var_dump($conn->query("SELECT 1"));
} catch (mysqli_sql_exception $e) {
    echo $e->getCode(), ": ", $e->getMessage(), PHP_EOL;
}

$process->terminate();

print "done!";
?>
--EXPECTF--
[*] Server started on 127.0.0.1:%d
[*] Connection established
[*] Sending - Server Greeting: 580000000a352e352e352d31302e352e31382d4d6172696144420003000000473e3f6047257c6700fef7080200ff81150000000000000f0000006c6b55463f49335f686c6431006d7973716c5f6e61746976655f70617373776f7264
[*] Received: 6900000185a21a00000000c0080000000000000000000000000000000000000000000000726f6f7400006d7973716c5f6e61746976655f70617373776f7264002c0c5f636c69656e745f6e616d65076d7973716c6e640c5f7365727665725f686f7374093132372e302e302e31
[*] Sending - Server OK: 0700000200000002000000
[*] Received: 090000000353454c4543542031
[*] Sending - Server Error instead of a Column Definition [error number 0]: 010000010108000002ff00006572726f72
2000: error
done!

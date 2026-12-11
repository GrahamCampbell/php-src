--TEST--
mysqli_options() with MYSQLI_OPT_SSL_GROUPS
--EXTENSIONS--
mysqli
openssl
--SKIPIF--
<?php
require_once 'connect.inc';

$link = mysqli_init();
if (!@my_mysqli_real_connect($link, $host, $user, $passwd, $db, $port, $socket, MYSQLI_CLIENT_SSL | MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT))
    die(sprintf("skip Connect using SSL failed, [%d] %s", mysqli_connect_errno(), mysqli_connect_error()));

$res = $link->query("SHOW VARIABLES LIKE 'tls_version'");
$row = $res ? $res->fetch_row() : null;
if (!$row || !str_contains($row[1], 'TLSv1.3'))
    die("skip Server must support TLSv1.3");
?>
--FILE--
<?php
require_once 'connect.inc';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$link = mysqli_init();
$link->options(MYSQLI_OPT_SSL_GROUPS, 'secp384r1');
my_mysqli_real_connect($link, $host, $user, $passwd, $db, $port, $socket, MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT);
var_dump($link->query("SHOW SESSION STATUS LIKE 'Ssl_version'")->fetch_row()[1]);

$link = mysqli_init();
$link->options(MYSQLI_OPT_SSL_GROUPS, 'not-a-real-group');
try {
    my_mysqli_real_connect($link, $host, $user, $passwd, $db, $port, $socket, MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT);
} catch (mysqli_sql_exception $e) {
    echo $e->getMessage(), "\n";
}
?>
--EXPECTF--
string(7) "TLSv1.3"

Warning: mysqli_real_connect(): Failed setting TLS groups "not-a-real-group"%S in %s on line %d
Cannot connect to MySQL using SSL

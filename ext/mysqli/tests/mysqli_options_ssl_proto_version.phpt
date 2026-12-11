--TEST--
mysqli_options() with MYSQLI_OPT_SSL_MIN_PROTO_VERSION and MYSQLI_OPT_SSL_MAX_PROTO_VERSION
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
if (!$row || !str_contains($row[1], 'TLSv1.2') || !str_contains($row[1], 'TLSv1.3'))
    die("skip Server must support TLSv1.2 and TLSv1.3");
?>
--FILE--
<?php
require_once 'connect.inc';

function ssl_version(array $options): string
{
    global $host, $user, $passwd, $db, $port, $socket;

    $link = mysqli_init();
    foreach ($options as $option => $version) {
        $link->options($option, $version);
    }
    my_mysqli_real_connect($link, $host, $user, $passwd, $db, $port, $socket, MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT);

    return $link->query("SHOW SESSION STATUS LIKE 'Ssl_version'")->fetch_row()[1];
}

var_dump(ssl_version([MYSQLI_OPT_SSL_MIN_PROTO_VERSION => STREAM_CRYPTO_PROTO_TLSv1_3]));
var_dump(ssl_version([MYSQLI_OPT_SSL_MAX_PROTO_VERSION => STREAM_CRYPTO_PROTO_TLSv1_2]));
var_dump(ssl_version([
    MYSQLI_OPT_SSL_MIN_PROTO_VERSION => STREAM_CRYPTO_PROTO_TLSv1_2,
    MYSQLI_OPT_SSL_MAX_PROTO_VERSION => STREAM_CRYPTO_PROTO_TLSv1_2,
]));

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$link = mysqli_init();
try {
    $link->options(MYSQLI_OPT_SSL_MIN_PROTO_VERSION, STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT);
} catch (mysqli_sql_exception $e) {
    echo $e->getMessage(), "\n";
}
try {
    ssl_version([
        MYSQLI_OPT_SSL_MIN_PROTO_VERSION => STREAM_CRYPTO_PROTO_TLSv1_3,
        MYSQLI_OPT_SSL_MAX_PROTO_VERSION => STREAM_CRYPTO_PROTO_TLSv1_2,
    ]);
} catch (mysqli_sql_exception $e) {
    echo $e->getMessage(), "\n";
}
try {
    ssl_version([
        MYSQLI_OPT_SSL_MAX_PROTO_VERSION => STREAM_CRYPTO_PROTO_TLSv1_2,
        MYSQLI_OPT_SSL_MIN_PROTO_VERSION => STREAM_CRYPTO_PROTO_TLSv1_3,
    ]);
} catch (mysqli_sql_exception $e) {
    echo $e->getMessage(), "\n";
}
?>
--EXPECT--
string(7) "TLSv1.3"
string(7) "TLSv1.2"
string(7) "TLSv1.2"
Invalid TLS protocol version
Minimum TLS protocol version is above the maximum
Minimum TLS protocol version is above the maximum

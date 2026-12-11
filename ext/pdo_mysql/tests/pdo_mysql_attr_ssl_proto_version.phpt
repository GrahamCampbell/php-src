--TEST--
Pdo\Mysql::ATTR_SSL_MIN_PROTO_VERSION and Pdo\Mysql::ATTR_SSL_MAX_PROTO_VERSION
--EXTENSIONS--
pdo_mysql
openssl
--SKIPIF--
<?php
require_once __DIR__ . '/inc/mysql_pdo_test.inc';
MySQLPDOTest::skip();
MySQLPDOTest::skipNotMySQLnd();

try {
    $db = @new PDO(MySQLPDOTest::getDSN(), PDO_MYSQL_TEST_USER, PDO_MYSQL_TEST_PASS, [
        Pdo\Mysql::ATTR_SSL_CIPHER => 'HIGH',
        Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT => false,
    ]);
} catch (PDOException $e) {
    die('skip Connect using SSL failed');
}

$row = $db->query("SHOW VARIABLES LIKE 'tls_version'")->fetch(PDO::FETCH_NUM);
if (!$row || !str_contains($row[1], 'TLSv1.2') || !str_contains($row[1], 'TLSv1.3')) {
    die('skip Server must support TLSv1.2 and TLSv1.3');
}
?>
--FILE--
<?php
require_once __DIR__ . '/inc/mysql_pdo_test.inc';

function ssl_version(array $attributes): string
{
    $db = new PDO(MySQLPDOTest::getDSN(), PDO_MYSQL_TEST_USER, PDO_MYSQL_TEST_PASS, $attributes + [
        Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT => false,
    ]);

    return $db->query("SHOW SESSION STATUS LIKE 'Ssl_version'")->fetch(PDO::FETCH_NUM)[1];
}

var_dump(ssl_version([Pdo\Mysql::ATTR_SSL_MIN_PROTO_VERSION => STREAM_CRYPTO_PROTO_TLSv1_3]));
var_dump(ssl_version([Pdo\Mysql::ATTR_SSL_MAX_PROTO_VERSION => STREAM_CRYPTO_PROTO_TLSv1_2]));
var_dump(ssl_version([
    Pdo\Mysql::ATTR_SSL_MIN_PROTO_VERSION => STREAM_CRYPTO_PROTO_TLSv1_2,
    Pdo\Mysql::ATTR_SSL_MAX_PROTO_VERSION => STREAM_CRYPTO_PROTO_TLSv1_2,
]));

try {
    new PDO(MySQLPDOTest::getDSN(), PDO_MYSQL_TEST_USER, PDO_MYSQL_TEST_PASS, [
        Pdo\Mysql::ATTR_SSL_MIN_PROTO_VERSION => STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT,
    ]);
} catch (PDOException $e) {
    echo $e->getMessage(), "\n";
}
try {
    ssl_version([
        Pdo\Mysql::ATTR_SSL_MIN_PROTO_VERSION => STREAM_CRYPTO_PROTO_TLSv1_3,
        Pdo\Mysql::ATTR_SSL_MAX_PROTO_VERSION => STREAM_CRYPTO_PROTO_TLSv1_2,
    ]);
} catch (PDOException $e) {
    echo $e->getMessage(), "\n";
}
?>
--EXPECT--
string(7) "TLSv1.3"
string(7) "TLSv1.2"
string(7) "TLSv1.2"
SQLSTATE[HY000] [2000] Invalid TLS protocol version
SQLSTATE[HY000] [2000] Minimum TLS protocol version is above the maximum

--TEST--
Pdo\Mysql::ATTR_SSL_GROUPS
--EXTENSIONS--
pdo_mysql
openssl
--SKIPIF--
<?php
require_once __DIR__ . '/inc/mysql_pdo_test.inc';
MySQLPDOTest::skipNotMySQLnd();
MySQLPDOTest::skip();

try {
    $db = @new PDO(MySQLPDOTest::getDSN(), PDO_MYSQL_TEST_USER, PDO_MYSQL_TEST_PASS, [
        Pdo\Mysql::ATTR_SSL_CIPHER => 'HIGH',
        Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT => false,
    ]);
} catch (PDOException $e) {
    die('skip Connect using SSL failed');
}

$row = $db->query("SHOW VARIABLES LIKE 'tls_version'")->fetch(PDO::FETCH_NUM);
if (!$row || !str_contains($row[1], 'TLSv1.3')) {
    die('skip Server must support TLSv1.3');
}
?>
--FILE--
<?php
require_once __DIR__ . '/inc/mysql_pdo_test.inc';

$db = new PDO(MySQLPDOTest::getDSN(), PDO_MYSQL_TEST_USER, PDO_MYSQL_TEST_PASS, [
    Pdo\Mysql::ATTR_SSL_GROUPS => 'secp384r1',
    Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT => false,
]);
var_dump($db->query("SHOW SESSION STATUS LIKE 'Ssl_version'")->fetch(PDO::FETCH_NUM)[1]);

try {
    new PDO(MySQLPDOTest::getDSN(), PDO_MYSQL_TEST_USER, PDO_MYSQL_TEST_PASS, [
        Pdo\Mysql::ATTR_SSL_GROUPS => 'not-a-real-group',
        Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT => false,
    ]);
} catch (PDOException $e) {
    echo $e->getMessage(), "\n";
    echo $e->getPrevious()->getMessage(), "\n";
}
?>
--EXPECTF--
string(7) "TLSv1.3"
SQLSTATE[HY000] [2002] Cannot connect to MySQL using SSL
PDO::__construct(): Failed setting TLS groups "not-a-real-group"%S

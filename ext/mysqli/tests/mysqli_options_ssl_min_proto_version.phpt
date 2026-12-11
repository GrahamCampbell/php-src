--TEST--
MYSQLI_OPT_SSL_MIN_PROTO_VERSION refuses a server with a lower TLS version
--EXTENSIONS--
mysqli
openssl
--SKIPIF--
<?php
if (!function_exists("proc_open")) die("skip no proc_open");
?>
--FILE--
<?php
$certFile = __DIR__ . DIRECTORY_SEPARATOR . 'mysqli_options_ssl_min_proto_version.pem.tmp';

$serverCode = <<<'CODE'
    require '%s';

    $ctx = stream_context_create(['ssl' => ['local_cert' => '%s']]);
    $server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr, STREAM_SERVER_BIND | STREAM_SERVER_LISTEN, $ctx);
    phpt_notify_server_start($server);

    $generator = new my_mysqli_fake_packet_generator();
    $greeting = $generator->server_greetings();
    // Offer CLIENT_SSL
    $greeting->server_capabilities = $generator::create_packet_item(0b1111111111111110);

    for ($i = 0; $i < 2; $i++) {
        $conn = stream_socket_accept($server, 10);
        fwrite($conn, $greeting->to_bytes());
        // fread() could buffer the start of the handshake
        stream_socket_recvfrom($conn, 36);
        if (@stream_socket_enable_crypto($conn, true, STREAM_CRYPTO_METHOD_TLSv1_2_SERVER)) {
            fread($conn, 1024);
            fwrite($conn, $generator->server_ok("03")->to_bytes());
        }
        fclose($conn);
    }
CODE;

$clientCode = <<<'CODE'
    [$host, $port] = explode(':', '{{ ADDR }}');

    foreach ([STREAM_CRYPTO_PROTO_TLSv1_3, STREAM_CRYPTO_PROTO_TLSv1_2] as $version) {
        $link = mysqli_init();
        $link->options(MYSQLI_OPT_SSL_MIN_PROTO_VERSION, $version);
        try {
            var_dump(@$link->real_connect($host, 'root', '', '', $port, null, MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT));
        } catch (mysqli_sql_exception $e) {
            echo $e->getMessage(), "\n";
        }
    }
CODE;

include __DIR__ . '/../../openssl/tests/CertificateGenerator.inc';
$certificateGenerator = new CertificateGenerator();
$certificateGenerator->saveNewCertAsFileWithKey('mysqli_options_ssl_min_proto_version', $certFile);

include __DIR__ . '/../../openssl/tests/ServerClientTestCase.inc';
ServerClientTestCase::getInstance()->run($clientCode, sprintf($serverCode, __DIR__ . '/fake_server.inc', $certFile));
?>
--CLEAN--
<?php
@unlink(__DIR__ . DIRECTORY_SEPARATOR . 'mysqli_options_ssl_min_proto_version.pem.tmp');
?>
--EXPECT--
Cannot connect to MySQL using SSL
bool(true)

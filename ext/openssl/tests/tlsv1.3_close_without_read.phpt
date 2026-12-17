--TEST--
Data written over TLS 1.3 arrives in full when the client closes without reading
--EXTENSIONS--
openssl
--SKIPIF--
<?php
if (!function_exists("proc_open")) die("skip no proc_open");
?>
--FILE--
<?php
$certFile = __DIR__ . DIRECTORY_SEPARATOR . 'tlsv1.3_close_without_read.pem.tmp';

$serverCode = <<<'CODE'
    $serverCtx = stream_context_create(['ssl' => ['local_cert' => '%s']]);
    $server = stream_socket_server("tlsv1.3://127.0.0.1:0", $errno, $errstr,
        STREAM_SERVER_BIND | STREAM_SERVER_LISTEN, $serverCtx);
    phpt_notify_server_start($server);

    $conn = stream_socket_accept($server);
    usleep(100000); /* let the client close first */
    phpt_notify(message: (string) strlen(@stream_get_contents($conn)));
CODE;
$serverCode = sprintf($serverCode, $certFile);

$clientCode = <<<'CODE'
    $clientCtx = stream_context_create(['ssl' => [
        'verify_peer' => false,
        'verify_peer_name' => false,
    ]]);
    $client = stream_socket_client("tlsv1.3://{{ ADDR }}", $errno, $errstr, 2, STREAM_CLIENT_CONNECT, $clientCtx);

    var_dump(fwrite($client, str_repeat('x', 500000)));
    var_dump(fclose($client));
    var_dump((int) phpt_wait());
CODE;

include 'CertificateGenerator.inc';
(new CertificateGenerator())->saveNewCertAsFileWithKey('tlsv1.3_close_without_read', $certFile);

include 'ServerClientTestCase.inc';
ServerClientTestCase::getInstance()->run($clientCode, $serverCode);
?>
--CLEAN--
<?php
@unlink(__DIR__ . DIRECTORY_SEPARATOR . 'tlsv1.3_close_without_read.pem.tmp');
?>
--EXPECT--
int(500000)
bool(true)
int(500000)

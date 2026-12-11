--TEST--
stream_get_meta_data() crypto array: negotiated post-quantum hybrid key exchange group
--EXTENSIONS--
openssl
--SKIPIF--
<?php
if (!function_exists("proc_open")) die("skip no proc_open");
if (OPENSSL_VERSION_NUMBER < 0x30500000) die("skip OpenSSL >= 3.5 required for X25519MLKEM768");
?>
--FILE--
<?php
$certFile = __DIR__ . DIRECTORY_SEPARATOR . 'stream_crypto_meta_group_pq.pem.tmp';

$serverCode = <<<'CODE'
    $serverUri = "ssl://127.0.0.1:0";
    $serverFlags = STREAM_SERVER_BIND | STREAM_SERVER_LISTEN;
    $serverCtx = stream_context_create(['ssl' => [
        'local_cert' => '%s',
        'groups' => 'X25519MLKEM768',
    ]]);

    $server = stream_socket_server($serverUri, $errno, $errstr, $serverFlags, $serverCtx);
    phpt_notify_server_start($server);

    @stream_socket_accept($server, 30);
CODE;
$serverCode = sprintf($serverCode, $certFile);

$clientCode = <<<'CODE'
    $serverUri = "ssl://{{ ADDR }}";
    $clientFlags = STREAM_CLIENT_CONNECT;
    $clientCtx = stream_context_create(['ssl' => [
        'groups' => 'X25519MLKEM768:X25519',
        'verify_peer' => false,
        'verify_peer_name' => false,
    ]]);
    $client = stream_socket_client($serverUri, $errno, $errstr, 30, $clientFlags, $clientCtx);

    var_dump(stream_get_meta_data($client)['crypto']['group']);
CODE;

include 'CertificateGenerator.inc';
$certificateGenerator = new CertificateGenerator();
$certificateGenerator->saveNewCertAsFileWithKey('stream_crypto_meta_group_pq', $certFile);

include 'ServerClientTestCase.inc';
ServerClientTestCase::getInstance()->run($clientCode, $serverCode);
?>
--CLEAN--
<?php
@unlink(__DIR__ . DIRECTORY_SEPARATOR . 'stream_crypto_meta_group_pq.pem.tmp');
?>
--EXPECT--
string(14) "X25519MLKEM768"

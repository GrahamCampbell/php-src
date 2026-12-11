--TEST--
stream_get_meta_data() crypto array: negotiated key exchange group
--EXTENSIONS--
openssl
--SKIPIF--
<?php
if (!function_exists("proc_open")) die("skip no proc_open");
if (OPENSSL_VERSION_NUMBER < 0x30000000) die("skip OpenSSL >= 3.0 required to report the negotiated group");
?>
--FILE--
<?php
$certFile = __DIR__ . DIRECTORY_SEPARATOR . 'stream_crypto_meta_group.pem.tmp';

$serverCode = <<<'CODE'
    $serverUri = "ssl://127.0.0.1:0";
    $serverFlags = STREAM_SERVER_BIND | STREAM_SERVER_LISTEN;
    $serverCtx = stream_context_create(['ssl' => [
        'local_cert' => '%s',
        'groups' => 'secp384r1',
    ]]);

    $server = stream_socket_server($serverUri, $errno, $errstr, $serverFlags, $serverCtx);
    phpt_notify_server_start($server);

    for ($i = 0; $i < 3; $i++) {
        $client = @stream_socket_accept($server, 30);
        if ($client) {
            fwrite($client, (stream_get_meta_data($client)['crypto']['group'] ?? 'none') . "\n");
            fclose($client);
        }
    }
CODE;
$serverCode = sprintf($serverCode, $certFile);

$clientCode = <<<'CODE'
    $serverUri = "ssl://{{ ADDR }}";
    $clientFlags = STREAM_CLIENT_CONNECT;

    $cases = [
        [STREAM_CRYPTO_PROTO_TLSv1_3, []],
        [STREAM_CRYPTO_PROTO_TLSv1_2, []],
        // RSA key exchange does not use a group.
        [STREAM_CRYPTO_PROTO_TLSv1_2, ['ciphers' => 'AES256-GCM-SHA384']],
    ];
    foreach ($cases as [$version, $options]) {
        $clientCtx = stream_context_create(['ssl' => $options + [
            'groups' => 'secp256r1:secp384r1',
            'min_proto_version' => $version,
            'max_proto_version' => $version,
            'verify_peer' => false,
            'verify_peer_name' => false,
        ]]);
        $client = stream_socket_client($serverUri, $errno, $errstr, 30, $clientFlags, $clientCtx);
        $crypto = stream_get_meta_data($client)['crypto'];
        echo $crypto['protocol'], " client: ", $crypto['group'] ?? 'none', "\n";
        echo $crypto['protocol'], " server: ", trim(fgets($client)), "\n";
        fclose($client);
    }
CODE;

include 'CertificateGenerator.inc';
$certificateGenerator = new CertificateGenerator();
$certificateGenerator->saveNewCertAsFileWithKey('stream_crypto_meta_group', $certFile);

include 'ServerClientTestCase.inc';
ServerClientTestCase::getInstance()->run($clientCode, $serverCode);
?>
--CLEAN--
<?php
@unlink(__DIR__ . DIRECTORY_SEPARATOR . 'stream_crypto_meta_group.pem.tmp');
?>
--EXPECT--
TLSv1.3 client: secp384r1
TLSv1.3 server: secp384r1
TLSv1.2 client: secp384r1
TLSv1.2 server: secp384r1
TLSv1.2 client: none
TLSv1.2 server: none

--TEST--
ftps:// negotiates TLS 1.3 by default, except for uploads
--EXTENSIONS--
openssl
--SKIPIF--
<?php
if (!function_exists("proc_open")) die("skip no proc_open");
if (!@stream_socket_server('tlsv1.3://127.0.0.1:0')) die("skip TLS 1.3 not available");
?>
--FILE--
<?php
$certFile = __DIR__ . DIRECTORY_SEPARATOR . 'ftps_tlsv1.3.pem.tmp';

$serverCode = <<<'CODE'
    $flags = STREAM_SERVER_BIND|STREAM_SERVER_LISTEN;
    $ctx = stream_context_create(['ssl' => [
        'local_cert' => '%s',
    ]]);

    $server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr, $flags, $ctx);
    phpt_notify_server_start($server);

    for ($i = 0; $i < 4; $i++) {
        $control = stream_socket_accept($server, 3);
        fwrite($control, "220 Service ready\r\n");

        while (($line = fgets($control)) !== false) {
            switch (strtok($line, " \r\n")) {
                case 'AUTH':
                    fwrite($control, "234 Proceed\r\n");
                    stream_socket_enable_crypto($control, true, STREAM_CRYPTO_METHOD_TLS_SERVER);
                    break;
                case 'EPSV':
                    fwrite($control, "500 Not supported\r\n");
                    break;
                case 'PASV':
                    $listener = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr, $flags, $ctx);
                    $port = (int) substr(strrchr(stream_socket_get_name($listener, false), ':'), 1);
                    fwrite($control, "227 Passive mode (127,0,0,1," . ($port >> 8) . "," . ($port & 255) . ")\r\n");
                    break;
                case 'RETR':
                case 'NLST':
                case 'STOR':
                case 'APPE':
                    fwrite($control, "150 Opening data connection\r\n");
                    $data = stream_socket_accept($listener, 3);
                    stream_socket_enable_crypto($data, true, STREAM_CRYPTO_METHOD_TLS_SERVER);
                    $versions = 'control ' . stream_get_meta_data($control)['crypto']['protocol']
                        . ', data ' . stream_get_meta_data($data)['crypto']['protocol'];
                    if (preg_match('/^(RETR|NLST) /', $line)) {
                        fwrite($data, $versions);
                    } else {
                        phpt_notify(message: stream_get_contents($data) . ': ' . $versions);
                    }
                    fclose($data);
                    fwrite($control, "226 Transfer complete\r\n");
                    break;
                default:
                    fwrite($control, "200 OK\r\n");
            }
        }
        fclose($control);
    }
CODE;
$serverCode = sprintf($serverCode, $certFile);

$clientCode = <<<'CODE'
    $ctx = stream_context_create([
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
        ],
        'ftp' => [
            'overwrite' => true,
        ],
    ]);

    var_dump(file_get_contents('ftps://{{ ADDR }}/file', false, $ctx));
    var_dump(scandir('ftps://{{ ADDR }}/', SCANDIR_SORT_ASCENDING, $ctx));

    file_put_contents('ftps://{{ ADDR }}/file', 'write', 0, $ctx);
    echo phpt_wait();
    file_put_contents('ftps://{{ ADDR }}/file', 'append', FILE_APPEND, $ctx);
    echo phpt_wait();
CODE;

include sprintf("%s/../../../openssl/tests/CertificateGenerator.inc", __DIR__);
$certificateGenerator = new CertificateGenerator();
$certificateGenerator->saveNewCertAsFileWithKey('ftps_tlsv1.3', $certFile);

include sprintf("%s/../../../openssl/tests/ServerClientTestCase.inc", __DIR__);
ServerClientTestCase::getInstance()->run($clientCode, $serverCode);
?>
--CLEAN--
<?php
@unlink(__DIR__ . DIRECTORY_SEPARATOR . 'ftps_tlsv1.3.pem.tmp');
?>
--EXPECT--
string(29) "control TLSv1.3, data TLSv1.3"
array(1) {
  [0]=>
  string(29) "control TLSv1.3, data TLSv1.3"
}
write: control TLSv1.2, data TLSv1.2
append: control TLSv1.2, data TLSv1.2

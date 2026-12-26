--TEST--
socket_close() of the socket from a user filter's callback on its stream
--EXTENSIONS--
sockets
--FILE--
<?php
class Closer extends php_user_filter {
    public function filter($in, $out, &$consumed, bool $closing): int {
        global $socket;
        if (!$closing) {
            socket_close($socket);
        }
        while ($bucket = stream_bucket_make_writeable($in)) {
            $consumed += $bucket->datalen;
            stream_bucket_append($out, $bucket);
        }
        return PSFS_PASS_ON;
    }
}

stream_filter_register('closer', 'Closer');
$domain = PHP_OS_FAMILY == 'Windows' ? STREAM_PF_INET : STREAM_PF_UNIX;
[$stream, $peer] = stream_socket_pair($domain, STREAM_SOCK_STREAM, 0);
$socket = socket_import_stream($stream);
stream_filter_append($stream, 'closer', STREAM_FILTER_WRITE);
var_dump(fwrite($stream, 'abc'));
socket_close($socket);
var_dump(is_resource($stream));
var_dump(stream_get_contents($peer));
?>
--EXPECTF--
Warning: socket_close(): Cannot close the socket, as its stream must not be manually closed in %s on line %d
int(3)
bool(false)
string(3) "abc"

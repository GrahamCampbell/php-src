--TEST--
GH-XXXXX (Connecting with an infinite timeout gives up after the first address)
--INI--
default_socket_timeout=-1
--FILE--
<?php
// localhost usually resolves to ::1 first, where nothing listens
$server = stream_socket_server('tcp://127.0.0.1:0');
$port = (int) substr(strrchr(stream_socket_get_name($server, false), ':'), 1);

var_dump(fsockopen('localhost', $port));
var_dump(fsockopen('localhost', $port, $errno, $errstr, -1));
var_dump(stream_socket_client("tcp://localhost:$port"));
?>
--EXPECTF--
resource(%d) of type (stream)
resource(%d) of type (stream)
resource(%d) of type (stream)

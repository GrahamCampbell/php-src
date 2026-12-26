--TEST--
GH-XXXXX (RegexIterator accepts elements when PCRE fails)
--INI--
pcre.backtrack_limit=100
pcre.jit=0
--FILE--
<?php
$h = new ArrayIterator(['a,b', str_repeat('a', 40), '1,2,3,' . str_repeat('a', 40)]);
foreach (['ALL_MATCHES', 'GET_MATCH', 'SPLIT'] as $mode) {
    foreach ([0, RegexIterator::INVERT_MATCH] as $flags) {
        $i = new RegexIterator($h, '/,|(?:a+)+b/', constant("RegexIterator::$mode"), $flags);
        echo $mode, $flags ? ' inverted: ' : ': ', json_encode(iterator_to_array($i)), "\n";
    }
}
?>
--EXPECT--
ALL_MATCHES: [[[","]]]
ALL_MATCHES inverted: []
GET_MATCH: {"0":[","],"2":[","]}
GET_MATCH inverted: []
SPLIT: [["a","b"]]
SPLIT inverted: []

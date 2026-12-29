<?php
require __DIR__ . '/../wp-service-requests/includes/validator.php';
$fails = 0;
function check($name, $cond) { global $fails; echo ($cond ? "ok   " : "FAIL ") . $name . PHP_EOL; if (!$cond) { $fails++; } }

$ok = wsr_validate(['email' => ' Client@Example.com ', 'subject' => '<b>Printer</b> offline', 'details' => 'Printer in room 2 is offline since Monday']);
check('valid input is sanitised', $ok === ['email' => 'client@example.com', 'subject' => 'Printer offline', 'details' => 'Printer in room 2 is offline since Monday']);
$bad = wsr_validate(['email' => 'nope', 'subject' => '', 'details' => 'short']);
check('three errors reported', count($bad['errors']) === 3);
check('subject length limit', isset(wsr_validate(['email' => 'a@b.co', 'subject' => str_repeat('x', 121), 'details' => 'long enough text'])['errors']));
exit($fails ? 1 : 0);

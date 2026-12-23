<?php

/** The hours, at moments that do not depend on when the tests run: php hours.php */

require __DIR__ . '/../classes/Hours.php';
require __DIR__ . '/../classes/Number.php';
require __DIR__ . '/../classes/Color.php';

use WhatsappButton\Color;
use WhatsappButton\Hours;
use WhatsappButton\Number;

$bad = 0;
function is($what, $got, $want)
{
	global $bad;
	$good = $got === $want;
	$bad += !$good;
	echo $good ? 'ok   ' : 'FAIL ', $what, $good ? '' : ' got ' . json_encode($got), PHP_EOL;
}
function at($days, $opens, $closes, $moment)
{
	$now = (new Hours($days, $opens, $closes))->now(new DateTimeImmutable($moment, new DateTimeZone('Africa/Cairo')));

	return $now['open'] ? 'open' : ($now['next'] === null ? 'closed' : $now['next']['day'] . ' ' . $now['next']['time']);
}

// 2026-12-23 is a Wednesday, day 3.
$week = array(1, 2, 3, 4, 7);
is('in the hours', at($week, '09:00', '17:00', '2026-12-23 09:00'), 'open');
is('before them', at($week, '09:00', '17:00', '2026-12-23 08:59'), '3 09:00');
is('at the last minute', at($week, '09:00', '17:00', '2026-12-23 16:59'), 'open');
is('after them', at($week, '09:00', '17:00', '2026-12-23 17:00'), '4 09:00');
is('before a weekend', at($week, '09:00', '17:00', '2026-12-24 18:00'), '7 09:00');
is('on a day off', at($week, '09:00', '17:00', '2026-12-25 12:00'), '7 09:00');
is('one day a week, after it', at(array(3), '09:00', '17:00', '2026-12-23 18:00'), '3 09:00');
is('a night, in the evening', at(array(3), '18:00', '02:00', '2026-12-23 23:00'), 'open');
is('a night, after midnight', at(array(3), '18:00', '02:00', '2026-12-24 01:59'), 'open');
is('a night, over', at(array(3), '18:00', '02:00', '2026-12-24 02:00'), '3 18:00');
is('a night does not open the morning before it', at(array(3), '18:00', '02:00', '2026-12-23 01:00'), '3 18:00');
is('no hours: the whole day', at($week, '', '', '2026-12-23 03:00'), 'open');
is('no hours, on a day off', at($week, '', '', '2026-12-25 03:00'), '7 00:00');
is('only one of the two hours is no hours', at($week, '09:00', '', '2026-12-23 03:00'), 'open');
is('the same hour twice: the whole day', at($week, '09:00', '09:00', '2026-12-23 03:00'), 'open');
is('no day at all', at(array(), '09:00', '17:00', '2026-12-23 10:00'), 'closed');

is('a number as people write it', Number::read('+20 (100) 123-4567'), '201001234567');
is('with 00', Number::read('0020 100 123 4567'), '201001234567');
is('in Arabic digits', Number::read('‎+٢٠١٠٠١٢٣٤٥٦٧'), '201001234567');
is('in Persian digits', Number::read('+۹۸ ۹۱۲ ۳۴۵ ۶۷۸۹'), '989123456789');
foreach (array('01001234567', '1234', '', 'call me', '20100123456789012', '+20 100 123 4567 ext 5') as $wrong) {
	is('not a full number: ' . $wrong, Number::read($wrong), null);
}

is('white on the usual green', Color::textOn(Color::USUAL), '#ffffff');
is("black on WhatsApp's own green", Color::textOn('#25d366'), '#000000');
is('not a color', Color::read('red;} body{display:none'), Color::USUAL);
exit($bad ? 1 : 0);

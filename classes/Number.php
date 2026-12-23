<?php

namespace WhatsappButton;

/**
 * A phone number as WhatsApp's links want it: the country code first, and digits only.
 */
class Number
{
	/** @return string|null null when it is not a full number, such as one that starts with a 0 instead of the country code */
	public static function read($written)
	{
		$digits = array();
		foreach (array('٠١٢٣٤٥٦٧٨٩', '۰۱۲۳۴۵۶۷۸۹') as $row) {
			foreach (preg_split('//u', $row, -1, PREG_SPLIT_NO_EMPTY) as $value => $digit) {
				$digits[$digit] = $value;
			}
		}

		$number = strtr((string) $written, $digits);

		if (preg_match('/\pL/u', $number) !== 0) {
			return null;
		}

		$number = preg_replace('/^00/', '', preg_replace('/\D+/', '', $number));

		return preg_match('/^[1-9]\d{7,14}$/', $number) ? $number : null;
	}
}

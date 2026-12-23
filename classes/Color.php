<?php

namespace WhatsappButton;

/**
 * The button's colour, and a colour for its words that can be read on it.
 */
class Color
{
	const USUAL = '#0b7a4b';

	public static function read($written)
	{
		return preg_match('/^#[0-9a-f]{6}$/i', (string) $written) ? strtolower($written) : self::USUAL;
	}

	/** White or black, whichever stands out more. One of them always reaches 4.5:1, what WCAG asks for. */
	public static function textOn($color)
	{
		$light = 0.0;
		foreach (array(1 => 0.2126, 3 => 0.7152, 5 => 0.0722) as $at => $weight) {
			$part = hexdec(substr($color, $at, 2)) / 255;
			$light += $weight * ($part <= 0.04045 ? $part / 12.92 : (($part + 0.055) / 1.055) ** 2.4);
		}

		return 1.05 / ($light + 0.05) >= ($light + 0.05) / 0.05 ? '#ffffff' : '#000000';
	}
}

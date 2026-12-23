<?php

namespace WhatsappButton;

/**
 * The days and the hours in which someone answers.
 */
class Hours
{
	/** @var int[] 1 is Monday and 7 is Sunday */
	private $days;

	/** @var string|null "09:00"; null when no hours were chosen */
	private $opens;

	/** @var string|null before the opening it means the next morning; the same as the opening, the whole day */
	private $closes;

	public function __construct(array $days, $opens, $closes)
	{
		$this->days = $days;
		$chosen = self::isTime($opens) && self::isTime($closes);
		$this->opens = $chosen ? $opens : null;
		$this->closes = $chosen ? $closes : null;
	}

	private static function isTime($text)
	{
		return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $text) === 1;
	}

	/**
	 * @param \DateTimeImmutable $now in the site's time zone
	 * @return array open, and next: the day and the time of the next opening, null while open or when there is none
	 */
	public function now(\DateTimeImmutable $now)
	{
		if ($this->isOpen($now)) {
			return array('open' => true, 'next' => null);
		}

		$opens = $this->opens ?? '00:00';

		for ($ahead = 0; $ahead <= 7; $ahead++) {
			$day = (int) $now->modify("+$ahead days")->format('N');

			if (in_array($day, $this->days, true) && ($ahead > 0 || $now->format('H:i') < $opens)) {
				return array('open' => false, 'next' => array('day' => $day, 'time' => $opens));
			}
		}

		return array('open' => false, 'next' => null);
	}

	private function isOpen(\DateTimeImmutable $now)
	{
		$time = $now->format('H:i');
		$today = in_array((int) $now->format('N'), $this->days, true);

		if ($this->opens === null || $this->opens === $this->closes) {
			return $today;
		}

		if ($this->opens < $this->closes) {
			return $today && $time >= $this->opens && $time < $this->closes;
		}

		// 18:00 to 02:00: this evening, or what is left of last night's.
		$yesterday = in_array((int) $now->modify('-1 day')->format('N'), $this->days, true);

		return ($today && $time >= $this->opens) || ($yesterday && $time < $this->closes);
	}
}

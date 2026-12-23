<?php

/**
 * WhatsApp Button: a link in the corner of the site that opens a chat with the site's owner.
 *
 * Bludit makes a plugin of every class it finds while it loads this file, so the other classes are loaded only when used.
 */
class pluginWhatsappButton extends Plugin
{
	const DAYS = array('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday');

	public function init()
	{
		$this->dbFields = array(
			'number' => '',
			'message' => '',
			'label' => '',
			'side' => 'right',
			'color' => '#0b7a4b',
			'opens' => '',
			'closes' => '',
			'outside' => 'note',
			'note' => ''
		) + array_fill_keys(self::DAYS, true);
	}

	private function load()
	{
		foreach (array('Number', 'Hours', 'Color') as $class) {
			require_once $this->phpPath() . 'classes' . DS . $class . '.php';
		}
	}

	private function hours()
	{
		$this->load();
		$days = array();
		foreach (self::DAYS as $i => $day) {
			if ($this->getValue($day)) {
				$days[] = $i + 1;
			}
		}

		return new \WhatsappButton\Hours($days, $this->getValue('opens', false), $this->getValue('closes', false));
	}

	// ------------------------------------------------------------------ Texts

	private function text($key)
	{
		global $L;

		// Texts of all plugins share one list in Bludit, so each key starts with the plugin's name.
		return $L->get('whatsapp-button-' . $key);
	}

	/** What the owner wrote, or our own words in the site's language. */
	private function written($field)
	{
		return trim($this->getValue($field, false)) ?: $this->text('default-' . $field);
	}

	private static function escape($text)
	{
		return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	}

	// ------------------------------------------------------------------ The site

	public function siteHead()
	{
		return $this->getValue('number') === '' ? '' : $this->includeCSS('button.css');
	}

	public function siteBodyEnd()
	{
		global $page, $site, $url;

		$onPage = $url->whereAmI() === 'page' && !$url->notFound() && is_object($page);

		return $this->button(
			$onPage ? $page->title() : $site->title(),
			$onPage ? $page->permalink() : $site->url(),
			$this->hours()->now(new DateTimeImmutable('now'))
		);
	}

	/**
	 * @param string $title and $address of the page the visitor is on, as Bludit keeps them, ready for HTML
	 * @param array $hours what Hours::now() says
	 */
	private function button($title, $address, array $hours, $place = 'fixed')
	{
		$number = \WhatsappButton\Number::read($this->getValue('number', false));
		$outside = $this->getValue('outside');

		if ($number === null || (!$hours['open'] && $outside === 'hide')) {
			return '';
		}

		$message = strtr($this->written('message'), array('{title}' => Sanitize::htmlDecode($title), '{url}' => $address));
		$color = \WhatsappButton\Color::read($this->getValue('color', false));
		$note = '';

		if (!$hours['open'] && $outside === 'note' && $hours['next'] !== null) {
			$opens = $this->text(self::DAYS[$hours['next']['day'] - 1]) . ' ' . $hours['next']['time'];
			$note = '<small>' . self::escape(str_replace('{opens}', $opens, $this->written('note'))) . '</small>';
		}

		return '<a class="whatsapp-button whatsapp-button-' . $place . ' whatsapp-button-' . ($this->getValue('side') === 'left' ? 'left' : 'right') . '"'
			. ' href="https://wa.me/' . $number . '?text=' . rawurlencode($message) . '" target="_blank" rel="noopener nofollow" dir="auto"'
			. ' style="background:' . $color . ';color:' . \WhatsappButton\Color::textOn($color) . '">'
			. '<svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true" focusable="false"><path d="' . self::ICON . '"/></svg>'
			. '<span><b>' . self::escape($this->written('label')) . '</b>' . $note . '</span></a>';
	}

	/** WhatsApp's mark, from Simple Icons (CC0). */
	const ICON = 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z';

	// ------------------------------------------------------------------ Admin area

	public function form()
	{
		global $site;

		$html = $this->state();
		$html .= $this->field('number', $this->input('number', 'tel', '+20 100 123 4567', 'dir="ltr" autocomplete="off"'));
		$html .= $this->field('message', '<textarea class="form-control" id="jsmessage" name="message" rows="2" dir="auto" placeholder="' . self::escape($this->text('default-message')) . '">' . $this->getValue('message') . '</textarea>');
		$html .= $this->field('label', $this->input('label', 'text', $this->text('default-label'), 'dir="auto"'));
		$html .= $this->field('side', $this->select('side', array('right', 'left')));
		$html .= $this->field('color', '<input class="form-control form-control-color" style="width:5rem;height:2.6rem;padding:4px" id="jscolor" name="color" type="color" value="' . self::escape($this->getValue('color')) . '">');

		$html .= '<h6 class="mt-4 mb-1">' . self::escape($this->text('hours')) . '</h6><p class="text-muted mb-2"><small>'
			. self::escape(sprintf($this->text('hours-help'), date('H:i'), $site->timezone())) . '</small></p><div class="mb-2">';
		foreach (self::DAYS as $day) {
			// A box that is not ticked sends nothing, so the hidden field says it for it.
			$html .= '<label style="display:inline-block;margin:0 0 .5rem;margin-inline-end:1.25rem;font-weight:400"><input type="hidden" name="' . $day . '" value="false"><input type="checkbox" name="' . $day . '" value="true"' . ($this->getValue($day) ? ' checked' : '') . '> ' . self::escape($this->text($day)) . '</label>';
		}
		$html .= '</div><div class="row"><div class="col">' . $this->field('opens', $this->input('opens', 'time')) . '</div><div class="col">' . $this->field('closes', $this->input('closes', 'time')) . '</div></div>';
		$html .= $this->field('outside', $this->select('outside', array('note', 'show', 'hide')));

		return $html . $this->field('note', $this->input('note', 'text', $this->text('default-note'), 'dir="auto"'));
	}

	/** The button as visitors see it, or what is missing for it to show. */
	private function state()
	{
		global $site;

		$this->load();
		$written = trim($this->getValue('number', false));

		if ($written === '') {
			return $this->alert('info', 'no-number');
		}

		if (\WhatsappButton\Number::read($written) === null) {
			return $this->alert('danger', 'wrong-number');
		}

		$hours = $this->hours()->now(new DateTimeImmutable('now'));
		$button = $this->button($site->title(), $site->url(), $hours, 'preview');

		return $this->includeCSS('button.css') . '<div class="mt-3">' . ($button === '' ? $this->alert('info', 'hidden-now') : $button . '<small class="form-text text-muted d-block mt-2">' . self::escape($this->text('try')) . '</small>') . '</div>';
	}

	private function alert($kind, $text)
	{
		return '<div class="alert alert-' . $kind . ' mt-3">' . self::escape($this->text($text)) . '</div>';
	}

	private function field($name, $input)
	{
		$help = $this->text($name . '-help');

		return '<div class="mb-3 mt-3"><label class="form-label" for="js' . $name . '">' . self::escape($this->text($name)) . '</label>' . $input
			. ($help === '' ? '' : '<small class="form-text text-muted">' . self::escape($help) . '</small>') . '</div>';
	}

	private function input($name, $type, $example = '', $more = '')
	{
		return '<input class="form-control" id="js' . $name . '" name="' . $name . '" type="' . $type . '" placeholder="' . self::escape($example) . '" value="' . $this->getValue($name) . '" ' . $more . '>';
	}

	private function select($name, array $choices)
	{
		$html = '<select class="form-control form-select" id="js' . $name . '" name="' . $name . '">';
		foreach ($choices as $choice) {
			$html .= '<option value="' . $choice . '"' . ($this->getValue($name) === $choice ? ' selected' : '') . '>' . self::escape($this->text($name . '-' . $choice)) . '</option>';
		}

		return $html . '</select>';
	}
}

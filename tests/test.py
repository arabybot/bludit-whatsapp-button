"""test.py <address of the site> <its folder> <folder for the pictures>, run in the folder above the site."""
import html, os, re, sys, urllib.parse
from bludit import PASSWORD, Bludit, Checks, words
from playwright.sync_api import sync_playwright

base, site, out = sys.argv[1:4]
ok, admin, visitor = Checks(), Bludit(base), Bludit(base)
PLUGIN = 'pluginWhatsappButton'
DAYS = 'monday tuesday wednesday thursday friday saturday sunday'.split()
ALL = dict.fromkeys(DAYS, 'true')
NONE = dict.fromkeys(DAYS, 'false')


def button(path='/'):
    found = re.search(r'(?s)<a class="whatsapp-button.*?</a>', visitor.open(path))
    return found and found.group(0)


def message(tag):
    link = html.unescape(re.search(r'href="([^"]+)"', tag).group(1))
    return link.split('?')[0], urllib.parse.parse_qs(link.split('?')[1])['text'][0]


admin.install()
admin.turn(True, PLUGIN)
page = words(admin.settings(PLUGIN))
ok('it has its settings, with their texts', 'Your WhatsApp number' in page and 'whatsapp-button-' not in page, page)
ok('without a number there is no button', 'Write your WhatsApp number' in page and button() is None and 'button.css' not in visitor.open('/'), page)

page = words(admin.configure(PLUGIN, number='01001234567', **ALL))
ok('a number without its country: it says so, and shows nothing', 'not a full number' in page and button() is None, page)

page = admin.configure(PLUGIN, number='+٢٠ ١٠٠ ١٢٣ ٤٥٦٧', **ALL)
ok('a right number: the button is in the settings', 'This is your button' in words(page), words(page))
first = button()
ok('and on the site', first and message(first) == ('https://wa.me/201001234567', 'Hello, I am writing about BLUDIT'), first)
ok('with its words and no note', words(first) == 'Chat on WhatsApp', first)

title = 'Tea & "Coffee" <5%'
admin.open('/admin/new-content', {'tokenCSRF': admin.token('/admin/new-content'), 'uuid': 'a' * 32, 'type': 'published', 'title': title, 'content': '<p>Text</p>', 'slug': 'tea', 'save': '1', 'date': '', 'position': '0', 'tags': '', 'category': '', 'parent': '', 'template': '', 'externalCoverImage': '', 'coverImage': ''})
admin.configure(PLUGIN, number='+20 100 123 4567', message='About {title}\n{url} 100%', label='<b>Ask</b> & go', color='#25D366', side='left', **ALL)
tag = button('/tea')
got = tag and message(tag)
ok('the page is named in the message', got and re.fullmatch(r'About Tea & "Coffee" <5%\r?\n' + re.escape(base) + '/tea 100%', got[1]), (tag, got))
ok('what the owner writes stays text', tag and '&lt;b&gt;Ask&lt;/b&gt; &amp; go' in tag, tag)
ok('its colour and its corner', tag and 'background:#25d366;color:#000000' in tag and 'whatsapp-button-left' in tag, tag)
ok('a page that does not exist: the name of the site', message(button('/no-such-page'))[1].startswith('About BLUDIT'), button('/no-such-page'))
admin.configure(PLUGIN, color='red;} body{display:none', opens='"><script>x</script>', **ALL)
ok('a wrong colour or hour changes nothing', 'background:#0b7a4b' in button() and '<script>x' not in admin.settings(PLUGIN), button())

admin.configure(PLUGIN, message='', label='', opens='', closes='', color='#0b7a4b', side='right', outside='note', **NONE)
ok('closed on every day: no opening to name', words(button()) == 'Chat on WhatsApp', button())
tomorrow = (int(os.popen('TZ=Africa/Cairo date +%u').read()) % 7)
admin.configure(PLUGIN, opens='09:30', closes='17:00', **{**NONE, DAYS[tomorrow]: 'true'})
ok('closed today: it says when it opens', words(button()) == f'Chat on WhatsApp We answer from {DAYS[tomorrow].capitalize()} 09:30', button())
admin.configure(PLUGIN, note='Back on {opens}, inshallah')
ok("with the owner's own words", words(button()).endswith(f'Back on {DAYS[tomorrow].capitalize()} 09:30, inshallah'), button())
admin.configure(PLUGIN, outside='show')
ok('or as usual', words(button()) == 'Chat on WhatsApp', button())
page = words(admin.configure(PLUGIN, outside='hide'))
ok('or not at all, and the settings say why', button() is None and 'hidden now' in page, page)
ok('the boxes keep what was chosen', len(re.findall(r'<input type="checkbox" name="[a-z]+day" value="true" checked>', admin.settings(PLUGIN))) == 1)

with sync_playwright() as p:
    browser = p.chromium.launch()
    asked = []

    def show(name, width, height=800, path='/', **settings):
        admin.configure(PLUGIN, **settings)
        tab = browser.new_page(viewport={'width': width, 'height': height}, device_scale_factor=2)
        tab.on('request', lambda r: asked.append(r.url))
        tab.goto(base + path)
        box = tab.locator('.whatsapp-button').bounding_box()
        tab.screenshot(path=f'{out}/{name}.png')
        return tab, box

    tab, box = show('site', 1280, outside='show', note='', **ALL)
    ok('in the right corner', 1280 - box['x'] - box['width'] == 16 and 800 - box['y'] - box['height'] == 16, box)
    ok('big enough for a finger', box['height'] >= 48, box)
    tab.emulate_media(media='print')
    ok('not on paper', not tab.locator('.whatsapp-button').is_visible())
    tab, box = show('note', 800, 600, '/create-your-own-content', outside='note', opens='09:30', closes='17:00', **{**NONE, DAYS[tomorrow]: 'true'})
    tab, box = show('phone', 390, outside='show', side='left', **ALL)
    ok('a round mark on a phone', box['width'] == box['height'] == 56 and box['x'] == 16, box)
    ok('which still has a name', 'Chat on WhatsApp' in tab.locator('.whatsapp-button').inner_text() or 'Chat on WhatsApp' in tab.locator('.whatsapp-button').text_content())
    ok('nothing is asked of another server', [u for u in asked if not u.startswith(base) and not u.startswith('data:')] == [], asked)

    admin.configure(PLUGIN, side='right', outside='note', opens='09:00', closes='17:00', **{**ALL, 'friday': 'false'})
    tab = browser.new_page(viewport={'width': 1280, 'height': 1000}, device_scale_factor=1.5)
    errors = []
    tab.on('pageerror', lambda e: errors.append(str(e)))
    tab.goto(base + '/admin/')
    tab.fill('input[name=username]', 'admin')
    tab.fill('input[name=password]', PASSWORD)
    tab.press('input[name=password]', 'Enter')
    tab.wait_for_timeout(2500)
    # Bludit 3 has a script error of its own; only what this plugin adds counts.
    tab.goto(base + '/admin/settings')
    tab.wait_for_timeout(1000)
    theirs = set(errors)
    tab.goto(f'{base}/admin/configure-plugin/{PLUGIN}')
    tab.wait_for_timeout(1500)
    tab.screenshot(path=f'{out}/settings.png', full_page=True)
    ok('no script error of its own', set(errors) <= theirs, errors)

admin.turn(False, PLUGIN)
ok('turned off, it is gone', button() is None)
log = open('php.log', encoding='utf-8').read() if os.path.exists('php.log') else ''
ours = [l for l in log.splitlines() if 'bl-plugins/whatsapp-button' in l]
ok('no complaint from PHP about it', ours == [], '\n'.join(ours))
sys.exit(1 if ok.bad else 0)

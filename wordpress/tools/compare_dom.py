"""Compare the <body> of the original index.html with the WordPress output, element by element.
Asset URLs are compared by file name only (WordPress serves them from the theme folder).
Usage: python3 -I compare_dom.py original.html wordpress.html
"""
import sys, re
from bs4 import BeautifulSoup, Comment, NavigableString, Tag

WP_ONLY_IDS = re.compile(r'^(yf-[\w-]+-js|wpadminbar|wp-[\w-]+)$')


def norm_url(v):
    if v.startswith(('http://localhost', '/')) or 'wp-content' in v or v.startswith('assets/'):
        v = v.split('?')[0].rsplit('/', 1)[-1]
    elif re.match(r'^[\w.-]+\.(css|js)(\?.*)?$', v):
        v = v.split('?')[0]
    return v.replace('&amp;', '&')


def norm_text(t):
    t = t.replace('\u2019', "'").replace('&#039;', "'")
    return re.sub(r'\s+', ' ', t).strip()


def walk(el, out, path='body'):
    for i, c in enumerate(el.children):
        if isinstance(c, Comment):
            continue
        if isinstance(c, NavigableString):
            t = norm_text(str(c))
            if t:
                out.append(('text', path, t))
            continue
        if not isinstance(c, Tag):
            continue
        if c.name == 'script' or (c.get('id') and WP_ONLY_IDS.match(c['id'])):
            continue
        attrs = {}
        for k, v in c.attrs.items():
            if isinstance(v, list):
                v = ' '.join(v)
            if k in ('src', 'href', 'srcset'):
                v = norm_url(v)
            attrs[k] = norm_text(v)
        p = f"{path}>{c.name}{'.' + '.'.join(c.get('class', [])) if c.get('class') else ''}"
        out.append(('tag', p, tuple(sorted(attrs.items()))))
        if c.name == 'template':
            inner = BeautifulSoup(''.join(str(x) for x in c.contents), 'html.parser')
            walk(inner, out, p)
        else:
            walk(c, out, p)


def load(f):
    soup = BeautifulSoup(open(f, encoding='utf-8').read(), 'html.parser')
    body = soup.body
    if 'class' in body.attrs:
        del body.attrs['class']
    out = []
    walk(body, out)
    return soup, out


a_soup, a = load(sys.argv[1])
b_soup, b = load(sys.argv[2])
print(f'original: {len(a)} nodes, wordpress: {len(b)} nodes')
import difflib
diff = [d for d in difflib.unified_diff([repr(x) for x in a], [repr(x) for x in b], lineterm='', n=0) if not d.startswith(('---', '+++'))]
print('differences:', len([d for d in diff if d[:1] in '+-']))
for d in diff[:80]:
    print(d[:300])

# head: compare the assets that matter
def head_assets(s):
    h = s.head
    return {
        'title': h.title.get_text() if h.title else '',
        'description': (h.find('meta', attrs={'name': 'description'}) or {}).get('content'),
        'stylesheets': [norm_url(l['href']) for l in h.find_all('link', rel='stylesheet')],
        'preloads': [norm_url(l['href']) for l in h.find_all('link', rel='preload')],
        'preconnect': [l['href'] for l in h.find_all('link', rel='preconnect')],
        'scripts': [norm_url(x['src']) for x in s.find_all('script', src=True)],
    }
ha, hb = head_assets(a_soup), head_assets(b_soup)
for k in ha:
    print(('OK  ' if ha[k] == hb[k] else 'DIFF'), k, '' if ha[k] == hb[k] else f'\n   orig: {ha[k]}\n   wp:   {hb[k]}')

"""Extract repeating content from the original index.html into a PHP seed array.

Usage: python3 -I extract_seed.py <index.html> <out seed.php> <out svg dir>
"""
import sys, re, json
from bs4 import BeautifulSoup

src, out, svgdir = sys.argv[1], sys.argv[2], sys.argv[3]
html = open(src, encoding='utf-8').read()
soup = BeautifulSoup(html, 'html.parser')


def php(v, ind=0):
    pad = '  ' * ind
    if isinstance(v, dict):
        items = [f"{pad}  {php(k)} => {php(x, ind + 1)}," for k, x in v.items()]
        return "[\n" + "\n".join(items) + f"\n{pad}]"
    if isinstance(v, list):
        items = [f"{pad}  {php(x, ind + 1)}," for x in v]
        return "[\n" + "\n".join(items) + f"\n{pad}]"
    if isinstance(v, bool):
        return 'true' if v else 'false'
    if isinstance(v, int):
        return str(v)
    s = str(v).replace('\\', '\\\\').replace("'", "\\'")
    return f"'{s}'"


def inner(tag):
    return ''.join(str(c) for c in tag.contents).strip()


# --- committees
committees = []
for card in soup.select('.agenda-card'):
    title_el = card.select_one('.agenda-card__title')
    pre = title_el.select_one('.title-pre')
    prefix = pre.get_text().strip()
    pre.extract()
    title = title_el.get_text().strip()
    tpl = card.select_one('template.agenda-brief')
    tsoup = BeautifulSoup(inner(tpl), 'html.parser')
    topic_el = tsoup.select_one('.agenda-topic')
    topic = topic_el.get_text().strip()
    topic_el.extract()
    team_el = tsoup.select_one('.agenda-team')
    bits = [c.get_text().strip() for c in team_el.find_all(['span', 'strong'])]
    team = '\n'.join(f"{bits[i]} | {bits[i + 1]}" for i in range(0, len(bits), 2))
    team_el.extract()
    paras = [p.get_text() for p in tsoup.find_all('p')]
    committees.append({
        'title': title, 'prefix': prefix, 'topic': topic,
        'content': '\n\n'.join(paras), 'team': team,
    })

# --- leaders
leaders = []
for el in soup.select('.home-leaders .leader'):
    img = el.select_one('img')
    leaders.append({
        'title': el.select_one('.leader__name-in').get_text().strip(),
        'role': el.select_one('.leader__role').get_text().strip(),
        'asset': img['src'],
    })

# --- faq
faq = []
for d in soup.select('.faq-list details'):
    s = d.select_one('summary')
    s.select_one('span').extract()
    faq.append({'title': s.get_text().strip(), 'content': inner(d.select_one('p'))})

# --- contacts (grouped)
groups = []
section = soup.select_one('#contact .page-width')
current = None
for node in section.children:
    if getattr(node, 'name', None) == 'h3' and 'contact-group' in node.get('class', []):
        current = {'title': node.get_text().strip(), 'items': []}
        groups.append(current)
    elif getattr(node, 'name', None) == 'div' and 'contact-grid' in node.get('class', []):
        current['columns'] = 3 if 'contact-grid--three' in node['class'] else 2
        for card in node.select('.contact-card'):
            mail = card.select_one('.contact-card__mail')
            href = mail['href']
            name = card.select_one('.contact-card__name')
            action = card.select_one('.contact-card__gmail')
            long_ = action.select_one('.g-long').get_text()
            short = action.find(string=True, recursive=False)
            # text node after .g-long, e.g. "Gmail "
            texts = [t for t in action.find_all(string=True, recursive=False) if t.strip()]
            item = {
                'title': card.select_one('.contact-card__role').get_text().strip(),
                'person': name.get_text().strip() if name else '',
                'action_long': long_,
                'action_text': texts[0].strip() if texts else '',
            }
            if href.startswith('mailto:'):
                item.update({'kind': 'email', 'email': href[7:], 'icon': 'mail'})
            else:
                item.update({'kind': 'link', 'url': href, 'label': mail.get_text().strip(),
                             'icon': 'instagram' if 'ico-ig' in str(action) else 'link'})
            current['items'].append(item)

# --- partners
partners = []
for li in soup.select('.partner-logos .partner img'):
    partners.append({'title': li['alt'], 'asset': li['src'], 'w': int(li['width']), 'h': int(li['height'])})

seed = {'committees': committees, 'leaders': leaders, 'faq': faq,
        'contact_groups': groups, 'partners': partners}
with open(out, 'w', encoding='utf-8') as f:
    f.write("<?php\n/**\n * Original site content, extracted from index.html.\n"
            " * Used once to fill the admin with the current content.\n */\n\n"
            "defined( 'ABSPATH' ) || exit;\n\nreturn " + php(seed) + ";\n")

# --- inline SVGs kept verbatim for the theme
hero_svg = re.search(r'(      <svg class="eagle-atmosphere hero-scene".*?</svg>\n)', html, re.S).group(1)
map_svg = re.search(r'(<svg class="campus-map.*?</svg>)', html, re.S).group(1)
open(f'{svgdir}/hero-eagle.php', 'w', encoding='utf-8').write(
    "<?php defined( 'ABSPATH' ) || exit; /* Hero emblem — design element, kept verbatim. */ ?>\n" + hero_svg)
open(f'{svgdir}/campus-map.php', 'w', encoding='utf-8').write(
    "<?php defined( 'ABSPATH' ) || exit; /* Venue sketch map — design element, kept verbatim. */ ?>\n" + map_svg)
print(json.dumps({k: len(v) for k, v in seed.items()}),
      [len(g['items']) for g in groups])

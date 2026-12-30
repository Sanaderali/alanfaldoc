#!/usr/bin/env python3
"""Country pages, investment and holding articles, and the general guides: plain text -> starter data + import pack.

Usage: python3 build.py
Reads  *.txt here (one file per country: === hub, === fdi, === holding) and ../guides-src/guides.txt and ../regions-src/regions.txt.
Writes wordpress/alanfal-core/data/countries.json and posts.json, and ../seo-pack-3.json (import with "update").
Same line codes as ../landings-src/build.py, plus T: title and F: facts.
"""
import glob, json, os, re, sys

HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, HERE + '/../landings-src')
from build import SRC, inline  # noqa: E402

D = HERE + '/../../wordpress/alanfal-core/data/'
MERGED = ('attest-', 'ejari-rules-dubai-', 'dubai-licence-types-', 'set-up-business-dubai-from-')
load = lambda n: json.load(open(D + n + '.json', encoding='utf-8'))
C, P, L, S = load('countries'), load('posts'), load('landings'), load('services')
P['posts'] = [p for p in P['posts'] if not p['slug'].startswith(MERGED)]
posts = {p['slug']: p for p in P['posts']}
countries = {c['slug']: c for c in C['countries']}
known = {f"/services/{r['service']}/{r['country']}/" for r in L['landings']} | {f"/services/{s['slug']}/" for s in S['services'] if s['slug'] not in ('business-consulting', 'business-immigration')} \
    | {f'/countries/{c}/' for c in countries} | {f'/blog/{p}/' for p in posts}


def pairs(v):
    return [dict(zip(('label', 'value'), x.strip().split('=', 1))) for x in v.split('||')]


def parse(text, where):
    out, body, lst, kind, faqs = {}, [], [], '', []

    def flush():
        nonlocal lst, kind
        if lst:
            body.append(f'<{kind}>' + ''.join(f'<li>{x}</li>' for x in lst) + f'</{kind}>')
        lst, kind = [], ''
    for l in filter(None, map(str.strip, text.split('\n'))):
        m = re.match(r'([TDEAKBFQRS]): (.*)', l)
        if m:
            flush()
            k, v = m.groups()
            if k == 'T': out['title'] = v
            elif k == 'D': out['desc'] = v
            elif k == 'E': out['summary'] = v
            elif k == 'A': out['answer'] = v
            elif k == 'K': out['takeaways'] = [x.strip() for x in v.split(' | ')]
            elif k == 'B': out['summaryTable'] = pairs(v)
            elif k == 'F': out['facts'] = pairs(v)
            elif k == 'Q': faqs.append({'question': v})
            elif k == 'R': faqs[-1]['answer'] = v
            else: out['sources'] = [dict(zip(('title', 'url'), SRC[x])) for x in v.split()]
        elif l.startswith('## '):
            flush(); body.append('<h2>' + inline(l[3:]) + '</h2>')
            if re.match(r'(Example|A worked example|An example|Two short cases|A pilot year|Picture two owners|Five short examples)', l[3:]):
                body.append('<p><em>For illustration only, not a client case.</em></p>')
        elif re.match(r'- |\d+\. ', l):
            k = 'ul' if l[0] == '-' else 'ol'
            if kind and k != kind: flush()
            kind = k; lst.append(inline(re.sub(r'^(- |\d+\. )', '', l)))
        else:
            flush(); body.append('<p>' + inline(l) + '</p>')
    flush()
    out['faqs'], out['contentHtml'] = faqs, '\n'.join(body)
    assert set(out) >= {'desc', 'summary', 'answer', 'takeaways', 'sources'}, (where, set(out))
    assert 70 <= len(out['desc']) <= 160, (where, len(out['desc']))
    assert len(out.get('title', '')) <= 60, (where, len(out['title']))
    assert faqs and all('answer' in f for f in faqs), where
    for h in re.findall(r'href="([^"]+)"', out['contentHtml']):
        assert h in known, (where, h)
    assert not re.search(r'\]\(|\*\*|\|', out['contentHtml']), where
    return out


def blocks(f):
    for b in re.split(r'^=== ', open(f, encoding='utf-8').read(), flags=re.M)[1:]:
        k, t = b.split('\n', 1)
        yield k.strip(), t


def put_post(slug, d, where):
    p = posts[slug]
    p.pop('body', None)
    p.pop('summaryTable', None)
    t = d['title']
    p.update(title=t, excerpt=d['summary'], seo={**p.get('seo', {}), 'title': t + ' | Al Anfal Doc' if len(t) <= 45 else t, 'description': d['desc']},
             **{k: d[k] for k in ('answer', 'takeaways', 'summaryTable', 'sources', 'faqs', 'contentHtml') if k in d})
    words = len(re.sub('<[^>]+>', ' ', d['contentHtml']).split())
    p['readMinutes'] = max(2, round(words / 200))
    return p


pack = {'format': C['format'], 'countries': [], 'posts': []}
for f in sorted(glob.glob(HERE + '/*.txt')):
    c = os.path.basename(f)[:-4]
    b = {k: parse(t, c + '/' + k) for k, t in blocks(f)}
    assert set(b) == {'hub', 'fdi', 'holding'}, c
    r, h = countries[c], b['hub']
    title = re.sub(r'from (UK|USA|Netherlands)\b', r'from the \1', r['seo']['title'])
    r.update({k: h[k] for k in ('summary', 'answer', 'takeaways', 'summaryTable', 'sources', 'faqs', 'contentHtml')},
             facts=h['facts'] + [{'label': 'Licence in Dubai', 'value': 'Department of Economy and Tourism (mainland) or a free zone authority'}],
             seo={**r['seo'], 'title': title, 'description': h['desc']})
    pack['countries'].append(r)
    pack['posts'] += [put_post(f'fdi-routes-dubai-{c}-investors', b['fdi'], c), put_post(f'holding-company-uae-{c}-owners', b['holding'], c)]
n = 0
for k, t in blocks(HERE + '/../regions-src/regions.txt'):
    c, g = k.split('/')
    r, d = next(x for x in countries[c]['regions'] if x.get('slug') == g and x.get('contentHtml')), parse(t, k)
    r.update({x: d[x] for x in ('summary', 'answer', 'takeaways', 'sources', 'faqs', 'contentHtml')}, headline=d['title'],
             facts=[{'label': 'Country', 'value': countries[c]['name']}] + d['facts'], cities=d['facts'][0]['value'],
             seo={**r['seo'], 'description': d['desc']})
    n += 1
assert n == 20
for k, t in blocks(HERE + '/../guides-src/guides.txt'):
    pack['posts'].append(put_post(k, parse(t, k), k))
assert len(pack['countries']) == 20 and len(pack['posts']) == 46
for n, o in (('countries', C), ('posts', P)):
    json.dump(o, open(D + n + '.json', 'w', encoding='utf-8'), ensure_ascii=False, separators=(',', ':'))
json.dump(pack, open(HERE + '/../seo-pack-3.json', 'w', encoding='utf-8'), ensure_ascii=False, separators=(',', ':'))
ti = [x['seo']['title'] for x in pack['countries'] + pack['posts']] + [x['seo']['title'] for c in C['countries'] for x in c.get('regions', []) if x.get('contentHtml') and x.get('seo')]
print(len(ti), 'items; longest title', max(map(len, ti)), '; unique', len(set(ti)), '; posts left', len(P['posts']))

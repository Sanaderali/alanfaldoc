#!/usr/bin/env python3
"""One-time correction: the UAE is not in the Apostille Convention. Services, FAQs and the 20 draft region pages."""
import json, os, re
D = os.path.dirname(os.path.abspath(__file__)) + '/../../wordpress/alanfal-core/data/'
load = lambda n: json.load(open(D + n + '.json', encoding='utf-8'))
S, F, C, L, P = map(load, ('services', 'faqs', 'countries', 'landings', 'posts'))
REP = [
 ('home country foreign ministry or apostille authority, UAE embassy', 'home country foreign ministry or named authority, UAE embassy'),
 ('and an embassy or apostille', 'and the embassy of the destination country'),
 ('is typically notarised, legalised or apostilled at home, attested by the UAE embassy', 'is typically notarised, legalised by the foreign ministry or competent authority at home, attested by the UAE embassy'),
 ('An apostille is a single certificate used between countries that joined the Hague Apostille system.', 'An apostille is a single certificate used between countries that joined the Hague Apostille system. The UAE is not a member, so an apostille alone is not enough here.'),
 ('Legalisation or apostille<', 'Legalisation, not only an apostille<'),
 ('depending on whether it participates in the apostille system and on how the UAE treats it.', 'normally its foreign ministry. The UAE is not in the Apostille Convention, so ask for legalisation or authentication for the UAE.'),
 ('and then the foreign embassy or an apostille where available.', 'and then attestation by the embassy of the destination country.'),
 ('for the foreign destination, an embassy attestation or an apostille where available.', 'for the foreign destination, attestation by its embassy. The UAE does not issue apostilles.'),
 ('Both go through notarisation, apostille or legalisation, embassy and ministry steps', 'Both go through notarisation, legalisation, embassy and ministry steps'),
 ("legalised or apostilled as that country's rules require,", "legalised by that country's competent authority,"),
 ("legalised or apostilled according to that country's rules and attested", "legalised by that country's competent authority and attested"),
 ('and then an embassy attestation or, where available, an apostille.', 'and then attestation by the embassy of the destination country.'),
 ("the destination country's embassy or apostille route.", "the destination country's embassy."),
 ('and then an embassy attestation or an apostille.', 'and then attestation by the embassy of the destination country.'),
 ('a notary, an apostille or legalisation in the home country, embassy attestation where required', 'a notary, legalisation in the home country, attestation by the UAE embassy there'),
]
used = set()
def walk(o, fn):
    if isinstance(o, dict): return {k: walk(v, fn) for k, v in o.items()}
    if isinstance(o, list): return [walk(v, fn) for v in o]
    return fn(o) if isinstance(o, str) else o
def fix(s):
    for a, b in REP:
        if a in s: used.add(a); s = s.replace(a, b)
    return s
S, F = walk(S, fix), walk(F, fix)
route = {r['country']: r['answer'] for r in L['landings'] if r['service'] == 'document-clearing'}
sent = lambda c: re.sub(r'\s*We (check|confirm|sort|describe)[^.]*\.', '', route[c]).strip()
for c in C['countries']:
    k = c['slug']
    def rf(s):
        if not re.search('apostil', s, re.I): return s
        def one(m):
            one.n += 1
            return (m.group(1) or '') + sent(k) if one.n == 1 else (m.group(1) or '')
        one.n = 0
        return re.sub('(?<=\\.)  +', ' ', re.sub(r'(^|(?<=[.>])\s*)[^.<>]*apostil[^.<>]*\.', one, s, flags=re.I))
    c['regions'] = [walk(r, rf) if isinstance(r, dict) and r.get('contentHtml') else r for r in c.get('regions', [])]
    if k == 'germany':
        c['regions'] = walk(c['regions'], lambda s: s.replace('Germany and the UAE have a double tax agreement.', 'The double tax agreement between Germany and the UAE expired on 31 December 2021, and no new one is in force yet.'))
for n, o in (('services', S), ('faqs', F), ('countries', C)):
    json.dump(o, open(D + n + '.json', 'w', encoding='utf-8'), ensure_ascii=False, separators=(',', ':'))
print('not found:', [a for a, _ in REP if a not in used])

#!/usr/bin/env python3
"""Turn the plain text files in this folder into an import pack and refresh the starter data.

Usage: python3 build.py            (all *.txt)
Writes ../landings-pack-country-1.json and updates wordpress/alanfal-core/data/landings.json.
Titles and headlines stay as they are; everything else on the page comes from the text file.
"""
import glob, html, json, os, re, sys

HERE = os.path.dirname(os.path.abspath(__file__))
DATA = os.path.join(HERE, '../../wordpress/alanfal-core/data/landings.json')
PACK = os.path.join(HERE, '../landings-pack-country-1.json')
MOFA = 'https://www.mofa.gov.ae/en/Missions/'
SRC = {
    'det': ('Invest in Dubai (business setup and licences)', 'https://www.investindubai.gov.ae/business-setup'),
    'ugov': ('UAE Government Portal (u.ae)', 'https://u.ae/en/information-and-services'),
    'mohre': ('Ministry of Human Resources and Emiratisation (MOHRE)', 'https://www.mohre.gov.ae'),
    'gdrfa': ('General Directorate of Residency and Foreigners Affairs, Dubai (GDRFA)', 'https://gdrfad.gov.ae'),
    'icp': ('Federal Authority for Identity, Citizenship, Customs and Port Security (ICP)', 'https://icp.gov.ae'),
    'courts': ('Dubai Courts (Notary Public)', 'https://www.dc.gov.ae'),
    'mofa': ('UAE Ministry of Foreign Affairs (attestation)', 'https://www.mofa.gov.ae'),
    'tax': ('Federal Tax Authority (corporate tax)', 'https://tax.gov.ae'),
    'dld': ('Dubai Land Department (Ejari)', 'https://dubailand.gov.ae'),
    'rera': ('Dubai Land Department (Real Estate Regulatory Agency)', 'https://dubailand.gov.ae'),
    'dm': ('Dubai Municipality', 'https://www.dm.gov.ae'),
    'dha': ('Dubai Health Authority', 'https://www.dha.gov.ae'),
    'khda': ('Knowledge and Human Development Authority (KHDA)', 'https://web.khda.gov.ae'),
    'rta': ('Roads and Transport Authority (RTA)', 'https://www.rta.ae'),
    'moiat': ('Ministry of Industry and Advanced Technology (MoIAT)', 'https://moiat.gov.ae'),
    'tdra': ('Telecommunications and Digital Government Regulatory Authority', 'https://tdra.gov.ae'),
    'customs': ('Dubai Customs', 'https://www.dubaicustoms.gov.ae'),
    'gpssa': ('General Pension and Social Security Authority (GPSSA)', 'https://gpssa.gov.ae'),
    'vara': ('Virtual Assets Regulatory Authority (VARA)', 'https://www.vara.ae'),
    'rbi': ('Reserve Bank of India', 'https://www.rbi.org.in'),
    'mea': ('Ministry of External Affairs, India', 'https://www.mea.gov.in'),
    'cgidubai': ('Consulate General of India, Dubai', 'https://www.cgidubai.gov.in'),
    'emigrate': ('eMigrate, Government of India', 'https://emigrate.gov.in'),
    'govuklegal': ('UK government: get a document legalised', 'https://www.gov.uk/get-document-legalised'),
    'hmrc': ('UK government: tax on foreign income', 'https://www.gov.uk/tax-foreign-income'),
    'mofalondon': ('Embassy of the UAE in London', MOFA + 'London'),
    'mofabeijing': ('Embassy of the UAE in Beijing', MOFA + 'Beijing'),
    'mofariyadh': ('Embassy of the UAE in Riyadh', MOFA + 'Al-Riyadh'),
    'ndrc': ('National Development and Reform Commission, China', 'https://en.ndrc.gov.cn'),
    'mofcom': ('Ministry of Commerce, China', 'https://english.mofcom.gov.cn'),
    'safe': ('State Administration of Foreign Exchange, China', 'https://www.safe.gov.cn/en/'),
    'cnmfa': ('Ministry of Foreign Affairs, China', 'https://www.mfa.gov.cn/eng/'),
    'cnconsulate': ('Consulate General of China in Dubai', 'https://dubai.china-consulate.gov.cn'),
    'zatca': ('Zakat, Tax and Customs Authority, Saudi Arabia', 'https://zatca.gov.sa'),
    'mofaksa': ('Ministry of Foreign Affairs, Saudi Arabia', 'https://www.mofa.gov.sa'),
    'mojksa': ('Ministry of Justice, Saudi Arabia', 'https://www.moj.gov.sa'),
    'chiksa': ('Council of Health Insurance, Saudi Arabia', 'https://www.chi.gov.sa'),
    'sfda': ('Saudi Food and Drug Authority', 'https://www.sfda.gov.sa'),
    'irs': ('IRS: international taxpayers', 'https://www.irs.gov/individuals/international-taxpayers'),
    'fincen': ('FinCEN: foreign bank account report (FBAR)', 'https://www.fincen.gov/report-foreign-bank-and-financial-accounts'),
    'statedept': ('US Department of State: authentications', 'https://travel.state.gov/content/travel/en/replace-certify-docs/authenticate-your-document.html'),
    'uaeusa': ('Embassy of the UAE in Washington, DC', 'https://www.uae-embassy.org'),
    'usmission': ('US Embassy and Consulate in the UAE', 'https://ae.usembassy.gov'),
    'medicare': ('Medicare: travel outside the US', 'https://www.medicare.gov/coverage/travel-outside-the-u.s.'),
    'fda': ('US Food and Drug Administration', 'https://www.fda.gov'),
}
ADJ = {'india': 'Indian', 'united-kingdom': 'British', 'china': 'Chinese', 'saudi-arabia': 'Saudi', 'united-states': 'American'}
WHO = {
    'company-formation': ('Company Formation in Dubai for', 'Investors'), 'moa-drafting-amendments': ('Dubai MOA Drafting for', 'Shareholders'),
    'trade-license': ('Trade License Renewal in Dubai for', 'Owners'), 'det-services': ('DED & DET Services in Dubai for', 'Businesses'),
    'visa-processing': ('Dubai Residence Visa for', 'Nationals'), 'emirates-id-medical-fitness': ('Emirates ID & Medical Test for', 'Residents'),
    'family-visit-visa-documentation': ('Dubai Family Visa for', 'Families'), 'document-clearing': ('Attestation for Dubai:', 'Documents'),
    'notary-public-legal-attestations': ('Notary Public in Dubai for', 'Clients'), 'online-poa-drafting-attestation': ('Power of Attorney for Dubai:', 'Clients'),
    'legal-typing-form-drafting': ('Legal Typing in Dubai for', 'Clients'), 'pro-services': ('PRO Services in Dubai for', 'Companies'),
    'amer-tasheel-tadbeer-services': ('Amer, Tasheel & Tadbeer for', 'Residents'), 'corporate-medical-insurance-processing': ('Health Insurance in Dubai for', 'Residents'),
    'dubai-municipality-approvals': ('Dubai Municipality Approval for', 'Brands'), 'official-government-approvals-clearances': ('Dubai Government Approvals for', 'Investors'),
    'virtual-office-ejari-registration': ('Virtual Office & Ejari for', 'Companies'),
}

def seo_title(s, c):
    a, b = WHO[s]
    t = f'{a} {ADJ[c]} {b}'
    return t + ' | Al Anfal Doc' if len(t) <= 47 else t

def inline(t):
    t = html.escape(t, quote=False)
    t = re.sub(r'\*\*(.+?)\*\*', r'<strong>\1</strong>', t)
    t = re.sub(r'\[([^\]]+)\]\((/[^)]+)\)', r'<a href="\2">\1</a>', t)
    return re.sub(r'\*(.+?)\*', r'<em>\1</em>', t)

def parse(block, country, known):
    lines = block.strip().split('\n')
    slug = lines[0].strip()
    out, body, lst, kind = {'service': slug, 'country': country}, [], [], ''
    faqs = []
    def flush():
        nonlocal lst, kind
        if lst:
            body.append(f'<{kind}>' + ''.join(f'<li>{x}</li>' for x in lst) + f'</{kind}>')
        lst, kind = [], ''
    for l in lines[1:]:
        l = l.strip()
        m = re.match(r'([DEAKBQRS]): (.*)', l)
        if not l:
            continue
        if m:
            flush()
            k, v = m.groups()
            if k == 'D': out['seo'] = {'description': v}
            elif k == 'E': out['summary'] = v
            elif k == 'A': out['answer'] = v
            elif k == 'K': out['takeaways'] = [x.strip() for x in v.split(' | ')]
            elif k == 'B': out['summaryTable'] = [dict(zip(('label', 'value'), x.strip().split('=', 1))) for x in v.split('||')]
            elif k == 'Q': faqs.append({'question': v})
            elif k == 'R': faqs[-1]['answer'] = v
            else: out['sources'] = [dict(zip(('title', 'url'), SRC[x])) for x in v.split()]
        elif l.startswith('## '):
            flush(); body.append('<h2>' + inline(l[3:]) + '</h2>')
        elif re.match(r'- |\d+\. ', l):
            k = 'ul' if l[0] == '-' else 'ol'
            if kind and k != kind: flush()
            kind = k; lst.append(inline(re.sub(r'^(- |\d+\. )', '', l)))
        else:
            flush(); body.append('<p>' + inline(l) + '</p>')
    flush()
    out['faqs'], out['contentHtml'] = faqs, '\n'.join(body)
    where = f'{country}/{slug}'
    assert slug in WHO, where
    assert set(out) >= {'seo', 'summary', 'answer', 'takeaways', 'summaryTable', 'sources'}, where
    assert 70 <= len(out['seo']['description']) <= 160, (where, len(out['seo']['description']))
    assert len(faqs) == 4 and all('answer' in f for f in faqs), where
    assert all(set(x) == {'label', 'value'} for x in out['summaryTable']), where
    for h in re.findall(r'href="([^"]+)"', out['contentHtml']):
        assert h in known, (where, h)
    assert '|' not in out['contentHtml'] and '](' not in out['contentHtml'] and '**' not in out['contentHtml'], where
    return out

data = json.load(open(DATA, encoding='utf-8'))
by = {(r['service'], r['country']): r for r in data['landings']}
known = {f'/services/{s}/{c}/' for s, c in by}
pack = []
for f in sorted(glob.glob(HERE + '/*.txt')):
    c = os.path.basename(f)[:-4]
    pages = [parse(b, c, known) for b in re.split(r'^=== ', open(f, encoding='utf-8').read(), flags=re.M)[1:]]
    assert {p['service'] for p in pages} == set(WHO) and len(pages) == 17, c
    for p in pages:
        r = by[(p['service'], c)]
        p['seo'] = {**r.get('seo', {}), 'title': seo_title(p['service'], c), 'description': p['seo']['description']}
        r.update(p)
        pack.append(r)
json.dump(data, open(DATA, 'w', encoding='utf-8'), ensure_ascii=False, separators=(',', ':'))
json.dump({'format': data['format'], 'landings': pack}, open(PACK, 'w', encoding='utf-8'), ensure_ascii=False, separators=(',', ':'))
print(len(pack), 'pages; longest title', max(len(p['seo']['title']) for p in pack))

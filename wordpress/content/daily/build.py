#!/usr/bin/env python3
"""Turns the day files (2027-01-03.txt ...) into articles.json and stops when a rule is broken. Rules: README.md."""
import datetime as D,glob,html,json,os,re,sys
os.chdir(os.path.dirname(os.path.abspath(__file__)))
CATS={'Company Formation','Licensing & Ejari','Documents & Attestation','Customs & Tax','Visa','Banking'}
SERV=set('company-formation pro-services visa-processing document-clearing trade-license legal-translation bank-account-opening dubai-municipality-approvals det-services online-poa-drafting-attestation moa-drafting-amendments legal-typing-form-drafting virtual-office-ejari-registration amer-tasheel-tadbeer-services family-visit-visa-documentation corporate-medical-insurance-processing official-government-approvals-clearances notary-public-legal-attestations emirates-id-medical-fitness'.split())
old=[(p['slug'],re.sub('<[^>]+>',' ',p['content'])+p['answer']) for f in glob.glob('../articles-*/posts*.json') for p in json.load(open(f))]
bad=[]
def inl(t,s):
    def L(m):
        u=m[2]
        if u[0]=='/':
            q=re.fullmatch(r'/blog/([a-z0-9-]+)/',u)
            if not q and u not in('/contact/','/services/','/countries/','/about/'): bad.append(f'{s}: link {u}')
        elif u in SERV: u=f'/services/{u}/'
        else: bad.append(f'{s}: unknown service {u}')
        return f'<a href="{u}">{m[1]}</a>'
    t=re.sub(r'\[([^\]]+)\]\(([^)]+)\)',L,html.escape(t,quote=False))
    return re.sub(r'\*(.+?)\*',r'<em>\1</em>',re.sub(r'\*\*(.+?)\*\*',r'<strong>\1</strong>',t))
def blocks(body,s):
    o=[];ls=body.strip().split('\n');i=0
    def B(n,h,a=''): o.append(f'<!-- wp:{n}{" "+a if a else ""} -->\n{h}\n<!-- /wp:{n} -->')
    while i<len(ls):
        l=ls[i].rstrip()
        if not l: i+=1
        elif l.startswith('## '): B('heading',f'<h2 class="wp-block-heading">{inl(l[3:],s)}</h2>');i+=1
        elif re.match(r'(- |\d+\. )',l):
            n=l[0]!='-';it=''
            while i<len(ls) and re.match(r'\d+\. ' if n else r'- ',ls[i]):
                it+='<!-- wp:list-item -->\n<li>%s</li>\n<!-- /wp:list-item -->'%inl(re.sub(r'^(- |\d+\. )','',ls[i]),s);i+=1
            t='ol' if n else 'ul';B('list',f'<{t} class="wp-block-list">{it}</{t}>','{"ordered":true}' if n else '')
        elif l[0]=='|':
            r=[]
            while i<len(ls) and ls[i].startswith('|'): r.append([inl(x.strip(),s) for x in ls[i].strip()[1:-1].split('|')]);i+=1
            r=[x for x in r if not all(re.fullmatch('-+',y) for y in x)]
            if len({len(x) for x in r})!=1: bad.append(f'{s}: table columns')
            row=lambda x,t:'<tr>'+''.join(f'<{t}>{y}</{t}>' for y in x)+'</tr>'
            B('table','<figure class="wp-block-table"><table><thead>'+row(r[0],'th')+'</thead><tbody>'+''.join(row(x,'td') for x in r[1:])+'</tbody></table></figure>')
        else: B('paragraph',f'<p>{inl(l,s)}</p>');i+=1
    return '\n\n'.join(o)
def grams(t): w=re.findall(r"[a-z']+",t.lower());return {tuple(w[i:i+5]) for i in range(len(w)-4)}
seen=[(a,grams(b)) for a,b in old];out=[];times={}
for f in sorted(glob.glob('20??-??-??.txt')):
    for ch in re.split(r'^=== ',open(f).read(),flags=re.M)[1:]:
        h,_,r=ch.partition('\n');s,cat,kw,at=[x.strip() for x in h.split('|')]
        p=dict(slug=s,cat=cat,keyword=kw,date=at,faqs=[],sources=[]);body=[];start=0
        for l in r.split('\n'):
            m=None if start else re.match(r'([TSDEAKQX]) (.+)',l)
            if m:
                a,v=m[1],m[2].strip()
                if a=='Q': q,z=v.split(' => ');p['faqs'].append(dict(question=q,answer=z))
                elif a=='X': z=re.match(r'(.+) <(https://.+)>$',v);p['sources'].append(dict(title=z[1],url=z[2]))
                elif a=='K': p['takeaways']=v.split(' | ')
                else: p[dict(T='title',S='seotitle',D='desc',E='excerpt',A='answer')[a]]=v
            else: start=start or l.startswith('## ');body.append(l)
        raw='\n'.join(body);p['content']=blocks(raw,s);n=len((raw+' '+p['answer']+' '.join(x['question']+' '+x['answer'] for x in p['faqs'])).split())
        def need(c,t):
            if not c: bad.append(f'{s}: {t}')
        need(re.fullmatch('[a-z0-9-]{8,70}',s),'slug');need(cat in CATS,'category '+cat);need(at[:10]==f[:10],'date is not the file name');D.datetime.strptime(at,'%Y-%m-%d %H:%M')
        need(at not in times,'two posts at the same time');times[at]=s
        need(len(p['seotitle'])<=60,'S over 60');need(110<=len(p['desc'])<=160,f"D is {len(p['desc'])} characters");need(len(p['answer'].split())<=75,'A too long')
        need(n>=430,f'only {n} words');need(len(p['faqs'])>=4,'4 questions');need(len(p['sources'])>=2,'2 sources');need(len(p['takeaways'])==3,'3 takeaways')
        need(not re.search(r'guaranteed approval for|\b100% approval|\bwe guarantee\b|\+971(?! 50 952 9201)|—',raw+p['answer']),'forbidden wording')
        g=grams(re.sub('<[^>]+>',' ',p['content'])+p['answer'])
        for a,b in seen:
            need(a!=s,'slug used twice');k=len(g&b)/max(1,min(len(g),len(b)));need(k<.06,f'{k:.0%} the same as {a}')
        seen.append((s,g));out.append(p);print(at,n,s)
if bad: print('\nNOT BUILT\n'+'\n'.join(bad));sys.exit(1)
json.dump(out,open('articles.json','w'),ensure_ascii=False,indent=0);print(len(out),'articles written')

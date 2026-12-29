# Al Anfal Doc: WordPress theme

Upload karne wali file `alanfal-doc.zip` hai (`./build.sh` ise `dist/` mein banata hai). Al Anfal Core plugin is ke andar hai.

## Lagane ka tareeqa

1. WordPress admin > Appearance > Themes > Add New > Upload Theme > `alanfal-doc.zip` > Install > Activate.
2. Appearance > Al Anfal setup: "Al Anfal Core" aur "Elementor (free)" ke buttons dabayein.
3. "Go to the import" > Start import. Services, countries, regions, blog, FAQs, pages, menu aur logo ban jate hain.
   Live dashboard mein jo tabdeeliyan ki hain woh lane ke liye wahan se Import / Export > Export karke JSON file yahan chunein.
4. Al Anfal > Settings: phone, email, WhatsApp, social links, Google Analytics ID.

Pehle subdomain ya staging par lagayein, `alanfaldoc.com` par baad mein.

## Live server aur VS Code se deploy

`server/install.sh` cPanel > Terminal mein ek dafa chalta hai: purani site ka backup, WordPress, database, content, phir domain ko WordPress par le jata hai.
Us ke baad server har 2 minute mein GitHub dekhta hai:

1. VS Code mein `wordpress/alanfal-doc` (theme) ya `wordpress/alanfal-core` (plugin) ki file badlein.
2. Commit, phir `main` branch par Push (Source Control panel).
3. Taqreeban 2 minute mein live. Kharab code live nahi hota: pehle check hota hai, aur site na chale to pichla version khud wapas aa jata hai.

| Kya | Kahan |
| --- | --- |
| Deploy ka record | `~/alanfal-wp/deploy.log` |
| Purani website wapas | `bash ~/alanfal-wp/rollback.sh` |
| Dobara WordPress | `bash ~/alanfal-wp/go-live.sh` |

Git sirf theme aur plugin ka code le jata hai. Elementor ka design, pages, posts, events aur pictures database mein hain: woh live `wp-admin` mein badlein, deploy unhe nahi chherta.

## Rozana ka kaam

| Kaam | Kahan |
| --- | --- |
| Page ka design ya text | Pages > Edit with Elementor. Section par click karein, left mein text badlein. Naye sections: "Al Anfal sections" |
| Naya event | Events > Add Event: tareekh, jagah, seats. Home aur calendar par khud aata hai, guzarne par "Past events" mein chala jata hai |
| Service, country, region | Services / Countries / Regions menu |
| Form ki requests aur event registrations | Enquiries |
| Client reviews | Reviews. Jab tak koi review na ho, section visitors ko nahi dikhta |
| Header / footer menu | Appearance > Menus |

Heading mein `*lafz*` likhne se woh lal ho jata hai. Link ki jagah `whatsapp` likhne se WhatsApp chat khulti hai.

## For developers

- `alanfal-doc/`: theme (templates, one CSS file, one small JS file). `alanfal-core/`: plugin (content types, sections, forms, SEO data, importer).
- `./build.sh` makes the zips in `dist/`.
- Every section is one entry in `alanfal-core/includes/sections.php` and becomes an Elementor widget automatically (class list in `elementor-widgets.php`).
- Fast mode: pages made only of Al Anfal sections with untouched containers are printed for visitors without Elementor's files. Any other page uses normal Elementor output.
- Terminal: `wp alanfal import [--file=export.json] [--update]`.

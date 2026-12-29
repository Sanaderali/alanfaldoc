# Al Anfal Doc: WordPress theme

Upload karne wali file `alanfal-doc.zip` hai (`./build.sh` ise `dist/` mein banata hai). Al Anfal Core plugin is ke andar hai.

## Lagane ka tareeqa

1. WordPress admin > Appearance > Themes > Add New > Upload Theme > `alanfal-doc.zip` > Install > Activate.
2. Appearance > Al Anfal setup: "Al Anfal Core" aur "Elementor (free)" ke buttons dabayein.
3. "Go to the import" > Start import. Services, countries, regions, blog, FAQs, pages, menu aur logo ban jate hain.
   Live dashboard mein jo tabdeeliyan ki hain woh lane ke liye wahan se Import / Export > Export karke JSON file yahan chunein.
4. Al Anfal > Settings: phone, email, WhatsApp, social links, Google Analytics ID.

Pehle subdomain ya staging par lagayein, `alanfaldoc.com` par baad mein.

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

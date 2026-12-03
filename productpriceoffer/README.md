# Cenová ponuka pri kopírovaní

Modul `productpriceoffer` pre PrestaShop 9.2.x. Zákazníkovi umožní požiadať o lepšiu cenu po výbere konkurenčného e-shopu. Rozhranie modulu je v slovenčine.

## Inštalácia a nastavenie

1. V administrácii otvorte **Moduly → Správca modulov → Nahrať modul** a nahrajte `productpriceoffer.zip`.
2. V nastavení modulu vyberte spracovanie žiadostí. Predvolené je **Ukladať do administrácie**. Pre režim e-mail alebo oboje zadajte adresu príjemcu a skontrolujte funkčnosť odosielania e-mailov v PrestaShope.
3. V sekcii **Konkurenčné e-shopy** pridajte názov a doménu e-shopu, napríklad `konkurent.sk`, a označte kategórie. Doménu zadajte bez `www`, ak má platiť aj pre subdomény. Produkt zaradený do viacerých kategórií ponúkne všetky vyhovujúce aktívne e-shopy, každý raz. Podkategórie vyberajte výslovne. Pri multistore nastavujte každý obchod samostatne.
4. Upravte nadpis, text ponuky a prípadne doplňte odkaz na zásady ochrany osobných údajov. Znenie cenového tvrdenia prispôsobte ponuke obchodu.
5. Overte jeden produkt z priradenej a jeden z nepriradenej kategórie. Na prvom označte a skopírujte názov. Potom vypnite JavaScript a odošlite skúšobnú žiadosť cez odkaz pod produktom.

Pri aktualizácii z `0.1.0` nahrajte nový ZIP cez rovnaké tlačidlo. Aktualizácia zachová existujúce nastavenia, žiadosti aj štatistiky.

## Správanie na produkte

- Modul zachytáva kopírovanie textu označeného v názve produktu. Po prvom kopírovaní na otvorenej stránke zobrazí okno. Bežné kopírovanie do schránky pokračuje. Pri manuálnom otvorení sa kopírovanie nepripočíta.
- Odkaz **Našli ste nižšiu cenu? Požiadajte o lepšiu ponuku** je na produkte stále dostupný. Bez JavaScriptu alebo podpory okna otvorí samostatnú stránku s formulárom. Pre odoslanie formulára je potrebná funkčná cookie obchodu.
- Formulár vyžaduje e-shop, odkaz v jeho doméne, cenu v mene zobrazenej pri produkte a e-mail. Poznámka je nepovinná. Cenovú požiadavku vyhodnocuje obsluha obchodu. Modul nemení ceny ani nevytvára zľavový kupón.
- V režime **Posielať e-mailom** modul ukladá technický záznam na počítanie prijatých žiadostí a zabránenie duplicite. Obsah formulára server modulu uloží do zoznamu žiadostí iba v režimoch s ukladaním.
- V režime **Ukladať a posielať e-mailom** ostane žiadosť dostupná v administrácii aj pri zlyhaní e-mailu. Stav odoslania vidno pri žiadosti. Vymazaním údajov žiadosti sa zachová jej počet v štatistikách.

## Štatistiky a témy

Prehľad obsahuje kopírovania, odhad počtu prehliadačov s kopírovaním a prijaté žiadosti podľa produktu a obdobia. Modul odhaduje prehliadače podľa odvodeného identifikátora z platnej cookie relácie obchodu. Viac prehliadačov jednej osoby alebo obnovená cookie môžu zvýšiť počet. Metrika kopírovania potrebuje JavaScript a zachytenie udalosti `copy` v prehliadači. Meranie možno v nastavení vypnúť. Prijaté formuláre sa počítajú aj bez JavaScriptu.

Server zaznamená najviac 120 hlásení o kopírovaní za kalendárnu minútu pre jeden obchod a IP adresu, ktorú vidí server. Limit sa týka merania. Okná ponuky, kopírovanie do schránky aj odosielanie formulára fungujú aj po jeho dosiahnutí.

Modul využíva body `displayProductAdditionalInfo` a `displayFooterProduct`. Prvý zobrazuje odkaz, druhý okno a prípadne náhradný odkaz. Pri vlastnej téme možno nastaviť CSS selektor názvu produktu. Ak server poskytuje celé produktové stránky z medzipamäte spoločnej pre všetkých návštevníkov, produktové stránky s modulom z nej vynechajte alebo v nej zabezpečte individuálne vykreslenie okna. Formulárový token je viazaný na cookie návštevníka.

Deaktivovanie ponechá nastavenia a historické údaje. Pri odinštalovaní sa modul najprv deaktivuje vo všetkých obchodoch a potom odstráni vlastné tabuľky a nastavenia. Ak čistenie zlyhá, po odstránení chyby odinštalovanie zopakujte v Správcovi modulov. Už odoslané e-maily a systémové denníky sa pri odinštalovaní nemažú.

# Cenová ponuka pri kopírovaní

Modul `productpriceoffer` pre PrestaShop 9.2.x. Zákazníkovi umožní požiadať o lepšiu cenu po výbere konkurenčného e-shopu. Rozhranie a e-mailové šablóny sú dostupné po slovensky, česky, maďarsky, nemecky a anglicky.

## Inštalácia a nastavenie

1. V administrácii otvorte **Moduly → Správca modulov → Nahrať modul** a nahrajte `productpriceoffer.zip`.
2. V nastavení modulu vyberte spracovanie žiadostí. Predvolené je **Ukladať do administrácie**. Pri režime s odoslaním e-mailu sa zobrazí pole s adresou príjemcu. Skontrolujte funkčnosť odosielania e-mailov v PrestaShope.
3. V sekcii **Konkurenčné e-shopy** pridajte názov a doménu e-shopu, napríklad `konkurent.sk`. Zaškrtnite **Všetky kategórie**, ak má e-shop platiť aj pre budúce kategórie. Pri výbere jednotlivých kategórií označte aj požadované podkategórie. Doménu zadajte bez `www`, ak má platiť aj pre subdomény. Produkt zaradený do viacerých kategórií ponúkne všetky vyhovujúce aktívne e-shopy, každý raz. Pri multistore sa voľba vzťahuje na konkrétny obchod.
4. Nadpis a text ponuky môžete upraviť pre každý jazyk obchodu. Prázdne polia použijú predvolený preklad. Prípadne doplňte odkaz na zásady ochrany osobných údajov. Znenie cenového tvrdenia prispôsobte ponuke obchodu.
5. Overte jeden produkt z priradenej a jeden z nepriradenej kategórie. Na prvom označte a skopírujte názov. Potom vypnite JavaScript a odošlite skúšobnú žiadosť cez odkaz pod produktom.

Pri aktualizácii nahrajte nový ZIP cez rovnaké tlačidlo. Aktualizácia zachová existujúce nastavenia, priradenia kategórií, žiadosti aj štatistiky. Voľbu **Všetky kategórie** možno zapnúť pre každý e-shop samostatne. Pri aktualizácii z verzie pred `0.1.2` sa vlastný nadpis a text priradia predvolenému jazyku obchodu.

## Hromadný import a export konkurentov

V sekcii **Konkurenčné e-shopy** rozbaľte **Import a export CSV** a kliknite na **Exportovať CSV**. Export obsahuje aj neaktívne e-shopy a slúži ako šablóna. Súbor uložte v kódovaní UTF-8. Export používa bodkočiarku, import prijíma aj čiarku ako oddeľovač stĺpcov. Po úpravách použite **Importovať CSV**.

| Stĺpec | Hodnota |
| --- | --- |
| `id` | Existujúce ID v tomto obchode. Pri prázdnej hodnote modul vyhľadá konkurenta podľa domény alebo pridá nový záznam. Pri viacerých záznamoch s rovnakou doménou zadajte ID. Celý stĺpec je nepovinný. |
| `name` | Názov e-shopu. |
| `domain` | Doména, napríklad `example.com`. |
| `active` | `1` pre aktívny, `0` pre vypnutý záznam. |
| `category_ids` | Samostatná hodnota `*` pre všetky súčasné aj budúce kategórie alebo zoznam ID, napríklad `12\|34`. Pre aktívny e-shop je jedna z týchto možností povinná. |

Import nahradí priradenie kategórií iba pri riadkoch zo súboru. Existujúce ID konkurentov sa pri aktualizácii zachovajú. Chybný riadok zastaví celý import. Jeden súbor môže mať najviac 1 MB a 1 000 záznamov.

## Správanie na produkte

- Modul zachytáva kopírovanie textu označeného v názve produktu. Po prvom kopírovaní na otvorenej stránke zobrazí okno približne po pol sekunde. Bežné kopírovanie do schránky pokračuje. Pri manuálnom otvorení sa okno zobrazí hneď a kopírovanie sa nepripočíta. Animácia rešpektuje nastavenie obmedzeného pohybu v zariadení.
- Na téme s podporovaným zobrazovacím bodom je dostupný odkaz **Našli ste nižšiu cenu? Požiadajte o lepšiu ponuku**. Bez JavaScriptu alebo podpory okna otvorí samostatnú stránku s formulárom. Pre odoslanie formulára je potrebná funkčná cookie obchodu.
- Formulár vyžaduje e-shop, odkaz v jeho doméne, cenu v mene zobrazenej pri produkte a e-mail. Voliteľná poznámka je dostupná na samostatnej stránke formulára. Cenovú požiadavku vyhodnocuje obsluha obchodu. Modul nemení ceny ani nevytvára zľavový kupón.
- Pri odosielaní iba e-mailom sa v databáze uložia počítadlá a údaje na štatistiky cien, produktov, kategórií a konkurentov. E-mail zákazníka, odkaz a poznámka sa ukladajú do zoznamu žiadostí iba v režimoch s ukladaním.
- V režime **Ukladať a posielať e-mailom** ostane žiadosť dostupná v administrácii aj pri zlyhaní e-mailu. Stav odoslania vidno pri žiadosti. Vymazaním údajov žiadosti sa zachová jej počet v štatistikách.

## Štatistiky a témy

Prehľad obsahuje kopírovania, odhad počtu prehliadačov s kopírovaním a prijaté žiadosti podľa produktu a obdobia. Modul odhaduje prehliadače podľa odvodeného identifikátora z platnej cookie relácie obchodu. Viac prehliadačov jednej osoby alebo obnovená cookie môžu zvýšiť počet. Metrika kopírovania potrebuje JavaScript a zachytenie udalosti `copy` v prehliadači. Meranie možno v nastavení vypnúť. Prijaté formuláre sa počítajú aj bez JavaScriptu.

Server zaznamená najviac 120 hlásení o kopírovaní za kalendárnu minútu pre jeden obchod a IP adresu, ktorú vidí server. Limit sa týka merania. Okná ponuky, kopírovanie do schránky aj odosielanie formulára fungujú aj po jeho dosiahnutí.

Žiadosti možno vyhodnotiť podľa produktu, predvolenej kategórie produktu a konkurenčného e-shopu. Priemerný rozdiel vyjadruje našu jednotkovú cenu s DPH v čase odoslania mínus cenu zadanú zákazníkom. Pri produktoch s variantmi ide o predvolený variant. Meny sa vyhodnocujú samostatne. Prehľady kategórií, konkurentov a cenových rozdielov vychádzajú zo žiadostí od verzie `0.1.2`. Počty podľa produktu zahŕňajú aj staršie žiadosti.

Modul vykresľuje odkaz a formulár cez `displayProductAdditionalInfo`, `displayFooterProduct` alebo `displayBeforeBodyClosingTag`. Ak téma formulár nevykreslí, skript ho po skopírovaní názvu produktu vyžiada zo servera. Téma musí načítavať štandardné skripty PrestaShopu. Bez JavaScriptu je pre odkaz potrebný aspoň jeden z uvedených zobrazovacích bodov. Modul štandardne vyhľadá názov v `h1`. Pre vlastné témy sa dá nastaviť aj CSS selektor názvu produktu.

Ak server poskytuje celé produktové stránky z medzipamäte spoločnej pre všetkých návštevníkov, produktové stránky s vloženým formulárom z nej vynechajte alebo zabezpečte individuálne vykreslenie okna. Formulárový token je viazaný na cookie návštevníka. Formulár vyžiadaný po skopírovaní sa doručuje bez ukladania do medzipamäte.

Deaktivovanie ponechá nastavenia a historické údaje. Pri odinštalovaní sa modul najprv deaktivuje vo všetkých obchodoch a potom odstráni vlastné tabuľky a nastavenia. Ak čistenie zlyhá, po odstránení chyby odinštalovanie zopakujte v Správcovi modulov. Už odoslané e-maily a systémové denníky sa pri odinštalovaní nemažú.

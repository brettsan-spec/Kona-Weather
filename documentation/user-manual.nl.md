# Weerdashboard: handleiding

[English](user-manual.md) · [日本語](user-manual.ja.md) · [Español](user-manual.es.md) · [Français](user-manual.fr.md) · [Deutsch](user-manual.de.md) · [Italiano](user-manual.it.md) · **Nederlands** · [繁體中文](user-manual.zh.md) · [한국어](user-manual.ko.md) · [Ελληνικά](user-manual.el.md)

> **Machinevertaling:** deze handleiding is automatisch uit het Engels vertaald en kan fouten of stroeve zinnen bevatten. Bij verschillen geldt de [Engelse versie](user-manual.md). De teksten op het scherm kunnen iets afwijken, afhankelijk van de taal die op de pagina is gekozen.

Deze handleiding legt elke functie van het weerdashboard uit en hoe je die gebruikt.

Het dashboard toont het actuele weer van een particulier weerstation in Fujisato, prefectuur Akita (Japan). Het kan ook geschat weer tonen voor elke andere plaats ter wereld. Alles staat op één pagina, verdeeld in kaarten.

> **Concept.** Deze handleiding beschrijft de site zoals die er in december 2026 uitzag. De afbeeldingen komen van de pagina van het station Fujisato in december 2026; de pagina van een ander station kan andere kaarten, kleuren of talen gebruiken. Om het dashboard op je eigen server te installeren, zie de [installatiehandleiding](installation-guide.md) (in het Engels).

<img src="images/overview.webp" alt="Het hele dashboard op een breed scherm: kop, kaart Nu, verwachting en radar, daaronder de kaarten wind, barometer, regen en UV" width="880">

*Het dashboard op een computerscherm (donker thema, avond in Fujisato).*

---

## Inhoud

1. [Je weg vinden](#1-getting-around)
2. [De kop: instellingen en status](#2-the-header-settings-and-status)
3. [Het weer op een andere plaats bekijken](#3-seeing-the-weather-for-another-place)
4. [Nu: actuele omstandigheden](#4-now-current-conditions)
5. [Verwachting en radar](#5-forecast-and-radar)
6. [Wind](#6-wind)
7. [Barometer](#7-barometer)
8. [Regen en sneeuw](#8-rain-and-snow)
9. [Zon en UV](#9-sun-and-uv)
10. [Astronomie en ruimte](#10-astronomy-and-space)
11. [Afgelopen 24 uur](#11-last-24-hours)
12. [Windroos](#12-wind-rose)
13. [Informatie lokaal vliegveld](#13-local-airport-information)
14. [Geschiedenis en vergelijking](#14-history-and-comparison)
15. [Totalen, records en gemiddeld jaar](#15-totals-records-and-average-year)
16. [Voettekst: updates, bronnen en privacy](#16-footer-updates-credits-and-privacy)
17. [Stationsgegevens en geschatte gegevens](#17-station-data-and-estimated-data)
18. [Vragen en problemen oplossen](#18-questions-and-troubleshooting)

---

<a id="1-getting-around"></a>
## 1. Je weg vinden

- **De pagina werkt zichzelf bij.** Je hoeft nooit te vernieuwen. Nieuwe metingen komen om de paar seconden binnen, en andere informatie (verwachtingen, waarschuwingen, aardbevingen, vliegveldberichten) wordt volgens een eigen schema vernieuwd.
- **Gewijzigde waarden lichten op.** Als een meting verandert, licht ze even op en vervaagt dan, zodat je ziet wat net veranderd is.
- **Wijs aan of tik voor meer.** Veel getallen, labels en pictogrammen tonen uitleg als je ze met de muis aanwijst of er op een telefoon of tablet op tikt.
- **Goed met het toetsenbord te gebruiken.** Je bereikt elk bedieningselement met Tab en opent het met Enter. Esc sluit elk open venster.
- **Telefoons en tablets.** Op kleine schermen staan de kaarten onder elkaar in één kolom. Op bredere schermen staan ze naast elkaar.
- **Op je beginscherm.** Je kunt de pagina op het beginscherm van je telefoon zetten, of op een computer installeren, en hem openen als een app: zie [De pagina op je beginscherm zetten](#add-to-home-screen) hieronder.

<img src="images/phone-light.webp" alt="Het dashboard op een telefoon in het lichte thema: knoppen van de kop boven de kaart Nu" width="300">

*Op een telefoon (licht thema): de knoppen in de kop lopen over meerdere regels en de kaarten staan onder elkaar.*

<a id="add-to-home-screen"></a>

### De pagina op je beginscherm zetten

De pagina kan als een app op je beginscherm staan (of in de lijst met apps op je computer). Hij opent in een eigen venster zonder adresbalk en toont altijd de nieuwste gegevens; er wordt niets bewaard voor gebruik zonder internet. Je browser doet het toevoegen, dus de stappen hangen af van het apparaat. De namen van de knoppen kunnen per versie iets verschillen.

**iPhone en iPad (Safari)**

1. Open de weerpagina in Safari.
2. Tik op de knop **Deel**: een vierkant met een pijl omhoog. In iOS en iPadOS 26 staat die niet meer los: tik eerst op **⋯** (drie puntjes) naast het adres en daarna op **Deel**. In oudere versies staat hij in de balk onderaan (iPhone) of rechtsboven (iPad).
3. Er opent een lijst. Scrol **omlaag**, voorbij de rij apps en de eerste acties, naar **Zet op beginscherm**. Die staat vaak onderaan. Is de lijst kort, open dan de rest met de pijl omlaag. Staat hij er helemaal niet, tik dan helemaal onderaan op **Wijzig taken** en voeg hem toe.
4. Laat **Open als webapp** aan staan (iOS en iPadOS 26), controleer de naam en tik rechtsboven op **Voeg toe**.

Het pictogram verschijnt op de laatste pagina van je beginscherm. Chrome, Edge en Firefox op iPhone of iPad hebben dezelfde **Zet op beginscherm** in hun eigen deelmenu.

De app op een iPhone of iPad heeft eigen instellingen, los van Safari: misschien moet je daar je taal, eenheden, thema en bewaarde plaatsen opnieuw kiezen.

**Op een iPhone of iPad legt de pagina het zelf uit.** Onder de kop staat de balk **Open deze pagina als een app** met de knop **Laat zien hoe** en deze stappen. Sluit je hem met **✕**, dan komt hij niet terug; dezelfde hulp blijft in de voettekst staan onder **Zet op beginscherm**. Bij je allereerste bezoek komt eerst de welkomstbalk, en deze bij een later bezoek. In de app zelf zie je geen van beide.

**Android-telefoons en -tablets**

1. Open de weerpagina in Chrome.
2. Tik rechtsboven op **⋮** (drie puntjes).
3. Tik op **Toevoegen aan startscherm** (sommige versies: **App installeren**) en daarna op **Installeren**.

Samsung Internet: tik rechtsonder op **≡**, dan **Pagina toevoegen aan**, dan **Startscherm**. Firefox: **⋮**, dan **Toevoegen aan startscherm**.

**Computers**

- **Chrome:** klik op de installeerknop (een scherm met een pijltje) aan het eind van de adresbalk, of **⋮** → **Casten, opslaan en delen** → **Pagina installeren als app**.
- **Edge:** klik op de installeerknop in de adresbalk, of **⋯** → **Apps** → **Deze site installeren als een app**.
- **Safari op een Mac** (macOS Sonoma of nieuwer): **Archief** → **Voeg toe aan Dock**.
- Firefox op een computer kan geen pagina's installeren; gebruik een bladwijzer.

Verwijderen gaat zoals bij elke andere app (op een telefoon: houd het pictogram ingedrukt).

<a id="alerts"></a>

### Meldingen op je telefoon, tablet of computer

De pagina kan een melding naar je telefoon, tablet of computer sturen als er iets gebeurt met het weer **bij het station**, ook als de pagina gesloten is. De eigenaar van de site bepaalt of dit wordt aangeboden; staat er geen knop **Meldingen** (een bel) in de kop, dan is het uitgeschakeld.

Druk op **Meldingen**, kies wat je wilt, druk op **Aanzetten** en sta meldingen toe als de browser erom vraagt. **Test sturen** laat zien hoe een melding eruitziet.

<img src="images/alerts.webp" alt="Het venster Meldingen met de keuzes: officiële waarschuwingen, adviezen, bliksem, vorst en stille uren" width="480">

*De keuzes achter de knop Meldingen (in het Engels).*

- **Officiële waarschuwingen:** als er een nieuwe weerwaarschuwing voor het station wordt uitgegeven. **Ook adviezen** voegt de minder ernstige toe, die vaker komen. Geldt er al iets als je ze aanzet, dan krijg je daarover binnen ongeveer een minuut één melding, die begint met "Al van kracht", ook tijdens de stille uren.
- **Bliksem in de buurt:** bliksem binnen 25 km (16 mi) van het station, één keer per onweersbui.
- **Vorst vannacht:** om 18:00 als de nacht volgens de verwachting afkoelt tot 2 °C (36 °F) of lager. Midden in de winter, als de meeste nachten zo koud zijn, blijft het stil.
- **’s Nachts stil:** staat aan het begin uit, meldingen komen dag en nacht. Zet je het aan, dan komt een officiële waarschuwing tussen de twee ingestelde tijden (aan het begin 22:00 tot 07:00, tijd bij het station) pas aan het einde ervan, als ze dan nog geldt; bliksemmeldingen vervallen. Waarschuwingen voor levensgevaar komen altijd meteen. Niet storen op je apparaat kan elke melding stil houden, maar meestal wacht ze dan tussen je meldingen. Gebruik je beide, laat de stille uren dan het laatst eindigen.

Een keuze die je niet ziet, is voor dit station niet beschikbaar. Druk opnieuw op **Meldingen** om iets te wijzigen: wijzigingen worden meteen opgeslagen. **Uitzetten** verwijdert je apparaat van de site.

**Wat meldingen nodig hebben:** de pagina geopend op haar `https://`-adres, een actuele browser en je toestemming voor meldingen. Welke keuzes je ziet, hangt van de site af: bliksem vraagt een Xweather-sleutel van de eigenaar van de site, officiële waarschuwingen een weerdienst die het station dekt.

**iPhone en iPad:** Apple staat meldingen alleen toe als de pagina op je beginscherm staat (iOS 16.4 of nieuwer). [Zet hem daar](#add-to-home-screen), open hem vanaf daar en druk op **Meldingen**.

**Vertrouw er niet alleen op.** Een melding kan te laat komen of uitblijven: je apparaat kan offline zijn of stroom besparen, of deze site kan gestoord zijn. Volg voor je veiligheid altijd ook de officiële diensten.

<a id="2-the-header-settings-and-status"></a>
## 2. De kop: instellingen en status

Bovenaan de pagina staan de plaatsnaam en een rij kleine knoppen, "chips" genoemd.

<img src="images/header.webp" alt="De kop: plaatsnaam, knop Bekijk het weer bij jou, statuschips en instellingschips" width="880">

*De kop: plaatsnaam en plaatsknop (linksboven), statuschips eronder, instellingschips rechts.*

### Statuschips

| Chip | Wat hij toont |
|---|---|
| **Davis / CumulusMX** | Het weerstation en de software die de metingen leveren. Alleen bij het eigen station. Stuurt het station zijn metingen rechtstreeks naar de site, dan staat hier alleen het station. |
| **Live** | Of de gegevens actueel zijn. De groene stip **pulseert** alleen zolang er live metingen binnenkomen van het eigen weerstation van deze site. Bij andere plaatsen en als de gegevens niet bereikbaar zijn, **staat hij stil**. **Live** betekent verse stationsmetingen. **Geschat** betekent modelgegevens voor een andere plaats. **Demogegevens** betekent dat er geen actuele gegevens bereikbaar waren en dat voorbeeldwaarden worden getoond. **Offline** betekent dat de gegevens van het station leesbaar zijn maar al meer dan 10 minuten niet zijn veranderd (wijs de chip aan om te zien wanneer de laatste meting kwam). De rand van de chip toont het station: **groen** zolang een echt station meldt (het eigen station, of een station in de buurt voor een andere plaats), **rood** als dat station offline is, en gewoon grijs als er geen station is (modelschattingen). De stip past erbij: rood (en stil) als het station offline is, grijs als de gegevens van een andere plaats niet bereikbaar zijn (**Niet beschikbaar**). |
| **Klok** | De huidige tijd op de getoonde plaats, met de tijdzone. Wijs de klok aan of geef hem focus om te wisselen tussen 12- en 24-uursweergave. |
| **Aardbevingen** | De laatste aardbeving in de buurt (magnitude 2,5 of meer, binnen 500 km, in de afgelopen 14 dagen): de sterkte, de afstand en hoe lang geleden. Wijs hem aan, tik erop of druk op Enter voor de lijst met recente bevingen. De chip verschijnt alleen zolang de laatste beving minder dan 7 dagen oud is; als er een week niets gebeurd is, blijft hij uit beeld. |

### Instellingschips

Wijs een chip aan (of tik erop, of ga er met Tab naartoe) om de keuzes te tonen en kies er een. Er zijn steeds maar van één chip keuzes te zien; een keuze maken, ergens anders tikken of op Esc drukken sluit ze. Je keuzes worden in je browser onthouden voor je volgende bezoek.

<img src="images/header-theme-menu.webp" alt="De chip Thema geopend, met Donker, Licht en Auto" width="880">

*De chip Thema met de keuzes open.*

| Chip | Keuzes |
|---|---|
| **Temperatuur** | °F of °C. Regen volgt deze instelling: °F toont inches, °C toont millimeters. |
| **Wind** | mph, km/h of m/s. Afstanden volgen deze instelling: mph toont mijlen, de andere kilometers. |
| **Luchtdruk** | inHg of hPa. |
| **Thema** | Donker, Licht of **Auto**. Auto is overdag licht en 's nachts donker: het wordt licht bij zonsopkomst en donker bij zonsondergang op de getoonde plaats, op hetzelfde moment dat de kaart Nu wisselt tussen dag- en nachthemel (wijs Auto aan voor deze uitleg). Ben je op dat moment met de pagina bezig, dan wachten beide tot je even gestopt bent (hooguit 10 minuten) en gaan ze dan samen in ongeveer 3 seconden zacht over van het ene thema naar het andere, in plaats van te springen. De eigenaar van de site kan Auto uitzetten, en kan Auto ook de keuze maken die je bij je eerste bezoek krijgt (tot je Licht of Donker kiest). Donkere of lichte kleuren: in het lichte thema toont de kaart Nu een daghemel die het weer volgt (blauw bij helder weer, grijsblauw bij bewolking, leigrijs bij regen); 's nachts wordt het in beide thema's een donkere nachthemel met witte tekst, sterren, de maan (met de echte fase van vannacht, zoals in de kaart Astronomie, op het zuidelijk halfrond ondersteboven) en vallende sterren, terwijl de chips en de andere kaarten licht blijven. Gewijzigde waarden lichten kort blauw op. Beide thema's voldoen aan de contrastrichtlijn WCAG AA voor tekst, zodat alles leesbaar blijft. |
| **Taal** | English, 日本語, Español, Français, Deutsch, Italiano, Nederlands, 繁體中文, 한국어, Ελληνικά. |

**Talen en eenheden.** Als je een taal kiest, schakelt de pagina ook over op de eenheden die gewoonlijk worden gebruikt waar die taal gesproken wordt:

| Taal | Temperatuur | Wind | Luchtdruk |
|---|---|---|---|
| Engels, in een Amerikaanse browser | °F | mph | inHg |
| Engels, in een Britse browser | °C | mph | hPa |
| Engels, in een andere browser | °C | km/h | hPa |
| Japans, Chinees, Koreaans | °C | m/s | hPa |
| Spaans, Frans, Duits, Italiaans, Nederlands, Grieks | °C | km/h | hPa |

Je kunt daarna elke eenheid nog veranderen. Bij je eerste bezoek kiest de pagina een taal en eenheden op basis van de instellingen van je browser.

**Vertalingen.** Tekst die nog niet vertaald is, blijft Engels. De Japanse tekst wordt nagekeken door een moedertaalspreker. De andere vertalingen zijn concepten die nog nagekeken moeten worden. Chinees wordt geschreven in traditionele karakters (zoals in Taiwan).

### Mededelingen van de eigenaar van het station

Soms verschijnt er onder de kop een korte mededeling, bijvoorbeeld "Onderhoud aan de site zondag van 10:00 tot 12:00". Een blauwe mededeling (in de accentkleur) is informatie, een oranjegele met een waarschuwingsteken is een waarschuwing. Druk op **✕** om hem te sluiten; je browser onthoudt dat, en alleen een nieuwe of gewijzigde mededeling verschijnt opnieuw. Mededelingen met een eindtijd verdwijnen vanzelf. Ze worden door de eigenaar geschreven en niet vertaald.

<a id="3-seeing-the-weather-for-another-place"></a>
## 3. Het weer op een andere plaats bekijken

Je kunt het dashboard voor elke plaats ter wereld tonen.

1. Open de plaatskiezer op een van deze manieren:
   - klik op de blauwe knop **Bekijk het weer bij jou** bovenaan de pagina (er staat **Plaats wijzigen** zolang een andere plaats wordt getoond);
   - klik op de **plaatsnaam** zelf (de grote kop met het pijltje ▾);
   - gebruik bij een eerste bezoek de blauwe **welkomstbalk** onder de kop: **Mijn locatie gebruiken** of **Zoek je woonplaats**. Sluit je hem met ✕, dan verschijnt hij niet meer; hij verdwijnt ook voorgoed zodra je een plaats hebt gekozen.
2. Kies hoe je de plaats zoekt:
   - **Zoeken:** typ de naam van een plaats of stad, in elke taal, en kies hem uit de lijst.
   - **Mijn locatie gebruiken:** je browser vraagt om toestemming, daarna gebruikt de pagina je positie. Je exacte positie wordt nooit verstuurd: die wordt eerst afgerond (zie [hoofdstuk 16](#16-footer-updates-credits-and-privacy)).
   - **Terug naar station Fujisato:** terug naar het eigen station.
   - **Link kopiëren:** kopieer een webadres dat het dashboard voor deze plaats opent. Deel het of sla het op als bladwijzer.

<img src="images/place-picker.webp" alt="De plaatskiezer geopend met zoekresultaten voor &quot;Lond&quot;: London in Engeland, Canada en de VS, en andere plaatsen" width="880">

*Een plaats zoeken: typ een deel van de naam en kies uit de lijst.*

### Je favoriete plaatsen opslaan

- **Opslaan:** druk, terwijl een andere plaats wordt getoond, op de **ster** ☆ naast de naam. De ster wordt gevuld en de plaats komt in je lijst. Je kunt maximaal **8 plaatsen** opslaan.
- **Openen:** druk op de plaatsnaam (of op **Plaats wijzigen**) en kies er een uit **Opgeslagen plaatsen**. Het eigen station staat altijd bovenaan, en een vinkje geeft aan welke plaats je bekijkt.
- **De volgorde wijzigen:** sleep een plaats omhoog of omlaag aan de **greep** (zes puntjes) links ervan, met de muis of je vinger. Of druk één keer op de greep: in die rij verschijnen twee pijlknoppen om de plaats stap voor stap te verplaatsen; druk nog eens op de greep als je klaar bent. Met het toetsenbord gebruik je ↑ en ↓ op de greep. Het eigen station blijft bovenaan. De grepen verschijnen zodra je twee of meer plaatsen hebt opgeslagen.
- **Verwijderen:** druk op de gevulde ster ★, naast de naam of in de lijst. Na verwijderen in de lijst kun je op **Ongedaan maken** drukken.
- **Het station staat altijd in de lijst:** terwijl het station wordt getoond, is de ster gevuld. Het kan niet worden verwijderd; erop drukken legt alleen dat uit.
- **Kies de plaats waarmee de pagina opent:** druk op de **speld** naast een plaats onder **Opgeslagen plaatsen** (ook bij het station). Vanaf dan opent de pagina met die plaats, welke plaats je ook als laatste bekeek; de regel onder de lijst noemt hem. Druk nog eens op de speld om hem weg te halen. Zonder speld opent de pagina met de laatste plaats die je bekeek. Een gedeelde link opent nog steeds zijn eigen plaats.
- **Als de lijst vol is,** vraagt de pagina je eerst een plaats te verwijderen. Er verdwijnt niets vanzelf.
- **Alleen in deze browser opgeslagen:** je hebt geen account nodig en de lijst wordt nooit naar de server gestuurd. Daarom verschijnt hij niet op je andere apparaten, en raak je hem kwijt als je de browsergegevens wist of een privévenster gebruikt. Safari kan hem ook wissen als je Safari ongeveer 7 dagen gebruikt zonder deze site te openen.

<img src="images/saved-places.webp" alt="De plaatskiezer met drie opgeslagen plaatsen onder het eigen station en een gevulde ster naast de naam Londen; Londen heeft de speld, dus de pagina opent met Londen" width="880">

*Opgeslagen plaatsen: eerst het station, dan je eigen lijst. De ster naast de naam slaat de getoonde plaats op of verwijdert hem. De speld kiest de plaats waarmee de pagina opent.*

**Wat er verandert bij een andere plaats:**

- De pagina onthoudt de plaats en opent daar bij je volgende bezoek.
- **Een zachte overgang:** de kop geeft even aan dat er geladen wordt, daarna vloeit de hele pagina over van de oude naar de nieuwe plaats, ook tussen een dag- en een nachthemel (en tussen licht en donker, als je thema op Auto staat). Kaarten die langer nodig hebben tonen alleen hun titel en verschijnen geleidelijk zodra hun gegevens er zijn. Als je apparaat is ingesteld op minder beweging, wisselt de pagina zonder overgang.
- De statuschip in de kop zegt **Geschat** (of **Live** als een weerstation in de buurt de temperatuur levert) en heeft een oranjegele **ⓘ**. Wijs de chip aan, tik erop of ga er met Tab naartoe om te lezen waar de waarden vandaan komen. De ⓘ pulseert een paar keer als een plaats opent en staat daarna stil.
- **Geen plaats op precies dat punt?** Je positie wordt afgerond op ongeveer 5 km en kan aan de kust dus in het water vallen. De pagina toont dan de dichtstbijzijnde plaats, bijvoorbeeld "Nabij Séné".
- **Weerstation in de buurt:** als iemand binnen 5 km van de plaats een openbaar weerstation heeft (openlijk gedeeld op Windy.com), op ongeveer dezelfde hoogte (niet meer dan 150 m hoger of lager), met een meting van de afgelopen 30 minuten, gebruikt de kaart Nu de **echte metingen** daarvan voor temperatuur, gevoelstemperatuur, dauwpunt, luchtvochtigheid, de hoogste en laagste waarde van vandaag (als het station sinds middernacht heeft gemeld) en de verandering in het afgelopen uur. De statuschip zegt dan **Live**, en een regel onder de getallen noemt het station (met een link naar zijn pagina op Windy.com), de beheerder en de afstand, met een link om je eigen station toe te voegen. De andere kaarten blijven modelschattingen. Waar zo'n station er niet is, blijft alles geschat: dit is een extraatje, niets waar de pagina op rekent. Op een site zonder eigen weerstation werkt de thuisplaats op dezelfde manier.
- Een paar onderdelen die alleen bij het station horen verdwijnen: de Davis-chip, de windmeting per 2 seconden, de eigen verwachtingszin van het station, het aantal zonuren en de softwareversie.

Elk punt binnen ongeveer 8 km van het station geldt als het station zelf. Hoe schattingen verschillen van stationsmetingen, lees je in [hoofdstuk 17](#17-station-data-and-estimated-data).

<img src="images/place-london.webp" alt="Het dashboard voor Londen: de statuschip in de kop zegt Geschat, met een oranjegeel informatieteken" width="880">

*Een andere plaats (centrum van Londen): **Geschat** in de kop; de oranjegele ⓘ legt uit wat dat betekent.*

<a id="4-now-current-conditions"></a>
## 4. Nu: actuele omstandigheden

De grote kaart linksboven toont het weer op dit moment.

<img src="images/now-card.webp" alt="De kaart Nu 's nachts: een grote temperatuur, waarschuwings- en vooruitzichtchips, omstandigheden en chips Hoog / Laag boven een sterrenhemel en donkere sparren" width="440"> <img src="images/now-card-light.webp" alt="De kaart Nu overdag in het lichte thema: een zonnige hemel met de zon en een maansikkel overdag, sparren en kale bomen onderaan" width="440">

*De kaart Nu op een heldere winteravond (donker thema, links) en op een zonnige dag (licht thema, rechts).*

- **Temperatuur:** groot in het midden.
- **Weeranimatie:** de achtergrond van de kaart toont de hemel van nu, zoals zon, wolken, regen, sneeuw, mist, nevel, wind of onweer. Hij volgt de echte omstandigheden en het tijdstip. Elke toestand heeft een eigen kleur, zodat je ze in één oogopslag uit elkaar houdt: gouden zon op blauw bij zonnig weer (in het donkere thema een fel witgouden zon in een blauwe daghemel die bij de horizon het lichtst is, op bredere schermen nog iets helderder), grijs bij bewolking, staalblauw bij regen, violet bij onweer, blauwgroen bij hagel, lavendel bij sneeuw, indigo bij natte sneeuw, cyaan bij ijzel, melkgrijs bij mist (de mist drijft ook voor de bomen langs en ligt het dikst over de grond, zodat de bomen erin vervagen), zandkleur bij nevel, oker bij stof, oranje bij hitte en indigo bij heldere nachten. Een zachte schaduw aan de tekstkant houdt de getallen leesbaar, wat de hemel ook doet. Wolken, mist, windstrepen, schuine regen en waaiende bloesemblaadjes of bladeren bewegen in de richting waarin de wind waait. Regen en sneeuw volgen de gemeten wind, windstoten inbegrepen: sneeuw dwarrelt neer bij windstil weer, drijft mee met een briesje en vliegt bijna horizontaal bij harde windstoten. Als de wind draait, vertragen ze, staan ze stil en drijven ze in ongeveer een halve minuut de andere kant op, in plaats van in één keer om te slaan. Een wind die rond pal noord of pal zuid schommelt, laat ze niet heen en weer wisselen.
  - **Zon en maan:** beide volgen hun echte baan over het rechterdeel van de kaart: ze komen links op bij de echte zons- of maansopkomst, klimmen naar de top van de open hemel op hun hoogste punt van de dag (in de winter komt dat eerder na zonsopkomst, omdat de echte winterzon laag blijft) en gaan rechts onder, zakkend onder de verre grondlijn en achter de bomen, zodat er na ondergang niets meer van te zien is (op het zuidelijk halfrond andersom, zoals de hemel daar eruitziet). De zon is bij de horizon zwakker en oranjer. De maan toont de echte fase van vannacht, en een dunne sikkel schijnt 's nachts helder wit; staat hij overdag aan de hemel, dan is alleen het verlichte deel te zien, zoals aan de echte hemel (in het lichte thema is het verlichte deel helder wit en is de rest van de maan te zien als een vage grijze cirkel, zodat de fase goed te herkennen is tegen de bleke hemel; hij schuift net als de zon achter wolken langs). Ze gaan achter de chips in de kaart Nu langs, zoals achter een wolk, maar staan nooit achter een tekstregel: als een regel een lage zon of maan zou verbergen, schuiven ze een stukje verder langs hun baan, of net boven de tekst, zodat ze zichtbaar blijven en de tekst leesbaar. De zon blijft ook uit de buurt van de maan.
  - **Zonsopkomst en zonsondergang:** vanaf ongeveer een uur voor zonsondergang kleurt de horizon achter de bomen goudkleurig, wordt oranjeroze als de zon hem raakt, en dan violet in de schemering terwijl de sterren een voor een verschijnen; zonsopkomst gaat net zo, maar andersom. Wolken, mist en onweer verbergen de kleuren, net als in het echt.
  - **Het landschap onderaan:** een winterbos, het hele jaar te zien onder de chips Hoog / Laag: een nevelig sparrenbos in de verte, glooiende grond, en rechtsonder een groep hoge sparren met drie kleine loofbomen aan hun voet (een kers, een Japanse esdoorn en een ginkgo), in verhouding tot de sparren en onder de chips Hoog / Laag gehouden zodat ze nooit met het weer concurreren. Op brede schermen rijzen de hoge sparren op in de lege rechterkant van de kaart; ze blijven altijd vrij van de tekst van de kaart, in elke taal of tekstgrootte (op telefoons zijn ze klein). De grond volgt het weer: een zachte glans als het regent, een zilveren rand bij vorst.
  - **De seizoenen:** hetzelfde landschap verandert met het seizoen op de getoonde plaats (op het zuidelijk halfrond omgekeerd; in de tropen ziet het er altijd uit als zomer):
    - **Lente:** frisgroene grond met gras, de kers in bleke sakurabloesem met de donkere takken erdoorheen, esdoorn en ginkgo in fris groen, en op droge, winderige dagen bloesemblaadjes die over de kaart drijven.
    - **Zomer:** diepgroene grond met gras, de kleine bomen vol groen blad, een blauwgroene waas over het verre bos, en op warme, vochtige, windstille nachten een paar vuurvliegjes die boven de grond knipperen.
    - **Herfst:** goudbruine grond, de esdoorn dieprood, de ginkgo goud en de kers oranjebruin, sommige verre bomen kleuren amber en rood, en op droge, winderige dagen waaien er bladeren voorbij.
    - **Winter:** kale grijsbruine grond en kale kleine bomen, met rijp en sneeuw als die er zijn.
    Om op elk moment elk seizoen te zien, voeg je `?season=spring` (of `summer`, `autumn`, `winter`) toe aan het adres van de pagina; het pictogram in het browsertabblad volgt dezelfde instelling. Met "beweging beperken" aan zijn er geen bloesemblaadjes, bladeren of vuurvliegjes. De chips Hoog / Laag hebben een effen achtergrond, zodat de bomen erachter hun tekst nooit moeilijk leesbaar maken.
  - **Sneeuw op de grond**: de grond verandert in witte sneeuwduinen die dieper zijn naarmate er meer sneeuw ligt, en er liggen hoopjes sneeuw op de sparren en langs de kale takken van de kleine bomen. De precieze hoogte staat in de regel "Sneeuw op de grond". De chips in de kaart Nu krijgen dan ook een effen achtergrond, zodat het landschap erachter hun tekst nooit moeilijk leesbaar maakt. Vallende sneeuw is dichter dan regen.
  - **Vorst:** bij temperaturen op of onder het vriespunt (rijp, sneeuw, ijzel, of 0 °C / 32 °F of kouder) groeien er fijne ijskristallen vanaf de randen van de kaart naar binnen, zoals ijsbloemen op een raam: in ongelijke plekken, het dikst in de hoeken, elke keer dat je de pagina opent een beetje anders, en nooit over de tekst van de kaart.
  - **Animaties bekijken:** klik op de kleine knop **voorbeeld** naast de titel en kies een weerbeeld, zoals *Zware regen* of *Sneeuwstorm*. De regel onder de temperatuur zegt "(voorbeeld)" zolang er een speelt. Kies **Actueel weer** om terug te gaan naar het echte weer.
- **Omstandigheden nu:** een korte beschrijving van wat er nu gebeurt, afgeleid uit de metingen, zoals "Half zonnig · Winderig" of "Lichte regen · 1,3 mm/u". Het beschrijft het heden, niet de verwachting; de verwachtingszin van het station staat bij **Verwachting en radar**. Sneeuw kan de regenmeter van het station verstoppen. Daarom telt regen of sneeuw ook als de minuut-voor-minuutverwachting (het label "Het sneeuwt nu") of, in Japan, de nabije regen- en sneeuwmeters van de JMA laten zien dat het valt; de hoeveelheid per uur wordt dan weggelaten, omdat alleen de eigen meter van het station die geeft. Op een koude dag toont ze de eerste seconden na het openen van de pagina "—" en een bewolkte lucht terwijl die bronnen worden opgevraagd, zodat er nooit eerst zon en daarna sneeuw verschijnt.
- **Voelt als:** hoe warm of koud het aanvoelt. Bij koud, winderig weer wordt de gevoelstemperatuur door wind gebruikt, bij warm, vochtig weer de hitte-index.
- **Dauwpunt en luchtvochtigheid.**
- **Wolkenbasis:** een schatting van hoe hoog de onderkant van de wolken ligt, berekend uit de temperatuur en het dauwpunt (ongeveer 120 m, of 400 ft, hoger per 1 °C verschil), dezelfde regel als de CumulusMX-software van het station gebruikt. Het is het betrouwbaarst bij de bolle mooiweerwolken van een zonnige dag en geen meting; wijs het aan voor deze uitleg. Het staat in voet als de wind in mph staat, anders in meters.
- **Sneeuw op de grond** (alleen als er sneeuw ligt): een kleine regel met een sneeuwvlok, bijvoorbeeld "Sneeuw op de grond 42 cm" (inches bij °F). Het komt van het dichtstbijzijnde station van de Japanse Meteorologische Dienst (JMA) dat sneeuwhoogte meet; wijs het aan of tik erop om te zien welk station, hoe ver weg, de verse sneeuw in de afgelopen 24 uur en de normale hoogte voor vandaag. Zolang er sneeuw ligt, wordt het landschap onderaan de kaart wit, met diepere duinen naarmate er meer ligt (zie de weeranimatie hierboven). Buiten Japan komt de sneeuwhoogte uit andere bronnen: zie [Regen en sneeuw](#8-rain-and-snow).
- **Hoog, Laag en trend:** de hoogste en laagste temperatuur van vandaag, en hoeveel de temperatuur **in het afgelopen uur** veranderde (bijvoorbeeld −3,0°/u na een plotselinge daling). Wijs de trend aan of tik erop voor deze uitleg. Even na het openen van de pagina, voordat de geschiedenis geladen is, toont hij in plaats daarvan de gemiddelde verandering per uur over de afgelopen 3 uur volgens het station; de uitleg zegt dat dan.

<img src="images/now-card-snow.webp" alt="De kaart Nu met sneeuw op de grond: witte duinen, sneeuw op de sparren en een regel Sneeuw op de grond 42 cm" width="440">

*Met sneeuw (hier het voorbeeld `?snowdemo=1`): de regel "Sneeuw op de grond" en een wit landschap.*

### Waarschuwingen

Officiële weerwaarschuwingen en adviezen verschijnen als een strook onder de temperatuur:
- **Eigen station:** de waarschuwingen komen van de Japanse Meteorologische Dienst (JMA). (Een station buiten Japan gebruikt in plaats daarvan Xweather.)
- **Andere plaats:** de waarschuwingen komen van Xweather, voor de landen die het dekt. Waar geen bron is, zegt de strook "Geen waarschuwingsbron voor dit land".
- **Een plaats in Japan:** ook hier komen de waarschuwingen rechtstreeks van de JMA, met Xweather als reserve. De JMA verdeelt sommige grote steden, zoals Nagano, in delen; bij een waarschuwing voor één deel staat "alleen voor …".
- **VS:** voor een station of plaats in de VS of hun gebieden komen de waarschuwingen rechtstreeks van de Amerikaanse National Weather Service en worden ze elke minuut gecontroleerd. Xweather is de reserve.
- **Europa:** als de site geen Xweather-sleutel heeft, of als Xweather niet antwoordt, komen de waarschuwingen van MeteoAlarm, de gezamenlijke dienst van 39 Europese weerdiensten, en worden ze om de paar minuten gecontroleerd. Geel, oranje en rood zijn de drie niveaus. De officiële tekst wordt ongewijzigd getoond: in uw taal als de dienst die aanbiedt, anders in het Engels of de taal van het land.

Wijs de strook aan voor een korte samenvatting. Klik op de knop erop voor alle details. Klik ernaast of druk op Esc om ze te sluiten.

Als de waarschuwingsdienst niet meer antwoordt, zegt de strook sinds wanneer de waarschuwingen niet zijn bevestigd. Een oud 'geen waarschuwingen' wordt nooit als actueel getoond.

#### Dringende waarschuwingen

Geldt er op de getoonde plaats een levensbedreigende waarschuwing, dan verschijnt er een rode banner boven de kaarten. Die zegt wat het gevaar is, hoe lang het duurt en wat u nu moet doen. **Wat te doen** opent meer advies; **Officiële pagina** opent de pagina van de dienst. Met de pijl in de hoek klapt u de banner in tot één regel, maar sluiten kan niet zolang de waarschuwing geldt. Bij een nieuwe of zwaardere waarschuwing gaat hij weer open.

<img src="images/urgent-banner.webp" alt="De rode banner voor een tornadowaarschuwing, met de resterende tijd en het advies dekking te zoeken" width="600">

*De dringende banner (een voorbeeld, geen echte waarschuwing).*

- **Japan:** waarschuwingen van niveau 4 en 5.
- **VS:** waarschuwingen voor tornado's, extreme wind, tsunami's, orkanen (tyfoons) en stormvloed, en evacuatiebevelen; plotselinge overstromingen en zwaar onweer alleen als de National Weather Service ze als bijzonder gevaarlijk aanmerkt.
- **Elders:** waarschuwingen die als 'extreem' of als noodsituatie zijn aangemerkt. In Europa zijn dat de rode waarschuwingen. Ze komen vaak een dag vooraf: tot de waarschuwing ingaat, raadt de banner aan u voor te bereiden.

Wordt de banner bruin, dan kon de waarschuwing enkele minuten niet worden bevestigd: ga ervan uit dat ze nog geldt en volg lokale media. **Deze pagina helpt alleen zolang ze open is en kan u niet wekken, dus vertrouw er niet alleen op:** laat de noodmeldingen van uw telefoon aan staan.

### Vooruitzichtchips

Een rij chips geeft vooruitzichten voor de korte termijn. Ze verschijnen alleen als er iets te tonen is.

| Chip | Wat hij toont |
|---|---|
| **Natuurbrand** (alleen VS) | De dichtstbijzijnde gemelde natuurbrand, als er een in de buurt van de getoonde plaats is, bijvoorbeeld "Natuurbrand op 18 km afstand · 2.400 acres · 35% ingedamd". Het gaat om branden vanaf 100 acres (40 ha) binnen 50 km, en branden vanaf 10 acres (4 ha), of waarvan de grootte nog niet bekend is, binnen 15 km. Klik of tik voor de lijst, met de richting, het laatste officiële rapport en een link naar de officiële brand- en rookkaart. Kleine branden, geplande branden, volledig ingedamde branden en branden zonder officieel rapport in de laatste 7 dagen staan er niet bij. De afstand geldt tot waar de brand begon; de rand kan dichterbij zijn. De lijst kan uren achterlopen: volg altijd de lokale autoriteiten. |
| **Regen** | Of het nu regent, en of er in het komende uur of de komende uren regen of sneeuw wordt verwacht. Als er regen in de buurt is, wordt een verwachting per minuut gebruikt. |
| **Luchtkwaliteit** | De huidige luchtkwaliteitsindex en de categorie. Klik of tik erop voor een kaart van het gebied rond de getoonde plaats (ongeveer 240 km breed), die zonder scrollen op het scherm past (op brede schermen staat de legenda naast de kaart; op telefoons is de legenda korter en toont alleen je huidige categorie haar advies): de kleuren zijn de berekende Amerikaanse luchtkwaliteitsindex, en een legenda eronder legt elke kleur in woorden uit (Goed, Matig … Gevaarlijk), met het getalbereik en wat het betekent voor buiten zijn. Je categorie is gemarkeerd, een stip markeert de plaats en een schaalstreep toont 50 km (of 30 mijl). De kaart is een modelschatting die om de paar uur wordt vernieuwd; elke kleur is een gemiddelde over een groot gebied, dus vlak naast een drukke weg of een brand kan de lucht slechter zijn dan getoond. Voor een andere plaats dan het eigen station komt het getal op de chip van Open-Meteo en de kaart van Xweather, en het venster zegt dat, omdat de twee iets kunnen verschillen. |
| **Bliksem** | De dichtstbijzijnde blikseminslag binnen 50 km (ongeveer 30 mijl) in de afgelopen 5 minuten. De afstand van een inslag wordt in hele mijlen of kilometers getoond met de richting, bijvoorbeeld "Bliksem 21 km NO"; dichterbij dan 1 km (of 1 mijl) staat er "Bliksem minder dan 1 km". Als er geen is, zegt de chip "Geen bliksem binnen 50 km", of "binnen ongeveer 30 mi" als mijlen gekozen zijn. Bij een inslag staat er ook hoeveel er in die 5 minuten waren, bijvoorbeeld "Bliksem 21 km NO · 23 in 5 min" (de uitleg vermeldt hoeveel er wolk-grond waren). Er wordt alleen gecontroleerd als onweer mogelijk is. |
| **Bliksemtotalen** (alleen eigen station) | Van de eerste inslag van de dag tot middernacht: "Bliksem: 140 in het afgelopen uur · 312 vandaag", of "Bliksem vandaag: 312 · laatste om 15:42" zodra het laatste uur rustig was. Inslagen binnen 50 km worden geteld uit controles elke 4–5 minuten zolang onweer mogelijk is (door de pagina, en door een taak op de server als niemand de pagina open heeft). Bliksem buiten die momenten wordt niet geteld, dus het echte aantal kan hoger zijn; de uitleg zegt wanneer het tellen begon. Elke inslag wordt ook bewaard voor later onderzoek. **Klik of tik op deze chip (▾) voor de inslagenkaart:** de inslagen van vandaag rond het station, met het station in het midden, ringen op 10, 25 en 50 km (5, 15 en 30 mi bij mijlen) en N, O, Z, W. Elke stip is één inslag op de echte afstand en richting. Grote stippen met een ring zijn van de laatste 15 minuten, middelgrote van het laatste uur, kleine grijze van eerder vandaag, zodat je een onweersbui kunt zien trekken. Gevulde stippen raakten de grond; holle ringen bleven in de wolk. Wijs een stip aan of tik erop (of gebruik ← → op de kaart) voor de tijd, afstand en richting. Onder de kaart: inslagen per uur, een legenda en een samenvatting (totaal, dichtstbijzijnde inslag, drukste uur). Sluit hem met ✕, Esc of een klik ernaast. **Bliksem uit het verleden:** de knoppen bovenaan wisselen tussen **Vandaag**, **Gisteren**, **7 dagen**, **30 dagen** en een **Kalender**. De kalender toont één maand (‹ › voor andere maanden); dagen met bliksem zijn oranje gekleurd (donkerder = meer) en tonen het aantal inslagen. Tik op een dag voor de kaart daarvan (‹ › gaat dan naar de dag ervoor of erna), of op **Toon de hele maand op de kaart**. Bij perioden in het verleden zijn de stippen gekleurd naar tijd, van blauwviolet (vroegst) via cyaan en groen naar geel (laatst), zodat je ziet welke kant een bui op ging. Bij meer dan 1.500 inslagen schakelt de kaart over op een **dichtheidsweergave**: vakken van 2,5 km (1,5 mi), donkerder of helderder naarmate er meer inslagen vielen (de legenda geeft de aantallen); **Stippen \| Dichtheid** schakelt terug als dat kan. Wijs een vak aan of tik erop voor het aantal. **▶ Afspelen** speelt de periode af in ongeveer 20 seconden: elke inslag verschijnt groot en krimpt dan, zodat je de bui ziet trekken; versleep de schuif om naar elk moment te springen. De samenvatting voegt een kleine richtingsgrafiek toe (waar de meeste inslagen waren), hoeveel er binnen elke ring vielen, en bij één dag welke kant de bui op trok. Een opmerking zegt hoe volledig het logboek is: voordat de taak per minuut was ingesteld, werden inslagen alleen geteld als iemand de pagina open had, en de opmerking zegt ook of de taak een deel van de periode niet liep. De achtergrond van de kaart toont de kustlijn (blauw), prefectuur- of staatsgrenzen (gestreept) en plaatsen, in jouw taal waar OpenStreetMap de naam heeft ("Kaartgegevens © OpenStreetMap-bijdragers"). |
| **Wegen** | Een verwachting van het wegdek (droog, nat, sneeuw, ijs enzovoort). Alleen bij het eigen station, en alleen op koude of winterse dagen: bij 6 °C (43 °F) of kouder, met sneeuw, natte sneeuw of ijzel in de komende 12 uur, een winteradvies van de JMA, of nadat de vorige verwachting gladde wegen of een wegdek van 3 °C of kouder liet zien. Op zachte dagen wordt de chip niet getoond (en wordt er geen wegverwachting opgevraagd, wat Xweather-tegoed spaart). Klik of tik op de chip voor de komende 24 uur: een gekleurde strook van het wegdek per uur, de lijn van de wegdektemperatuur met het vriespunt aangegeven, en een legenda; wijs de strook aan (of tik erop, of gebruik de pijltjestoetsen) om elk uur af te lezen. Bij een station in Japan staat er ook een link naar de sneeuwhoogte- en sneeuwvalkaart van de JMA. Er is geen kaart met de toestand van de wegen: geen enkele dienst biedt er een voor Japan. |
| **Meteorenzwerm** | 's Nachts, zolang een meteorenzwerm actief is op de getoonde plaats en vanaf dat halfrond te zien is, bijvoorbeeld "Meteorenzwerm Geminiden vannacht · ~9/u" of "Piek van de meteorenzwerm … vannacht". Het getal is een ruwe telling per uur vanaf een donkere plek, lager buiten de piekNacht. Wijs het aan voor de helderheid van de maan, of er wolken in de weg zitten en tips voor deze zwerm. Op heldere nachten schiet er af en toe ook een vallende ster door de hemel van de kaart. |

<img src="images/air-quality-map.webp" alt="Het venster luchtkwaliteit: een kaart rond het station gekleurd naar luchtkwaliteit, met een legenda van Goed tot Gevaarlijk" width="600">

*De luchtkwaliteitskaart, geopend vanuit de chip Luchtkwaliteit.*

<img src="images/road-popup.webp" alt="Het wegvenster: een strook gekleurd naar het wegdek voor de komende 24 uur en een lijn voor de wegdektemperatuur" width="360"> <img src="images/lightning-map.webp" alt="De inslagenkaart van één dag: stippen rond het station naar afstand en richting, inslagen per uur en een samenvatting" width="360">

*Links: de wegverwachting voor de komende 24 uur, vanuit de chip Wegen. Rechts: de inslagenkaart van een dag in het verleden, geopend vanuit de kalender.*

<a id="5-forecast-and-radar"></a>
## 5. Verwachting en radar

- **Stationsverwachting:** een zin uit de eigen verwachting van het weerstation. Alleen bij het eigen station.
- **Per uur / 5 dagen / 2 weken:** de schakelaar rechtsboven (naast de verwachtingszin van het station, of op de titelregel bij een andere plaats) kiest de weergave. De pagina opent altijd op **5 dagen**.
- **Per uur:** de rest van vandaag en de twee volgende hele dagen als één grafiek (er zijn dus altijd drie dagknoppen, ook vlak na middernacht), op een computer een dag tegelijk (op een telefoon ongeveer 8 uur tegelijk). De radar is in deze weergave verborgen en de grafiek gebruikt die ruimte.
  - **Boven:** de temperatuurlijn. **Midden:** balken voor de kans op regen of sneeuw, alleen als er een kans is. De **hoogte** van de balk is de kans; het **patroon** toont het soort (regen effen blauw, motregen gestippeld, sneeuw wit met kleine sneeuwvlokjes door het midden (met een grijze rand in het lichte thema), natte sneeuw of winterse mix gestreept, ijzel ijzig met een rand, onweer met een klein bliksemflitsje, hagel met korrels); de **tint** toont hoeveel (lichter = licht, donkerder = zwaar). De legenda noemt alleen de soorten die in beeld zijn. **Onder:** wind (doorgetrokken) en windstoten (gestreept), met de windsnelheid en de eenheid (bijvoorbeeld "15 km/h") en elke 3 uur een klein pijltje dat aanwijst waarheen de wind waait.
  - De nacht is gearceerd, en zonsopkomst en zonsondergang staan erbij met hun tijden. Het eerste uur heet **Nu**.
  - **Je weg vinden:** **Vandaag / Morgen / …** springen naar een dag, en de dag die je bekijkt blijft gemarkeerd. Je kunt ook opzij vegen of scrollen.
  - **Een uur aflezen:** wijs het aan (of tik erop op een telefoon) en het weer, de temperatuur, de kans op regen, de hoeveelheid en de wind verschijnen rechtsboven. Tik nog eens om los te laten. Met het toetsenbord: klik op de grafiek en gebruik dan ← → (Home / End voor het eerste en laatste uur, Esc om te wissen).
- **Verwachting voor 5 dagen:** één tegel per dag, met een pictogram, de hoogste en laagste temperatuur en de kans op regen of sneeuw.
- **Verwachting voor 2 weken:** 14 tegels in twee rijen van zeven, één week per rij, met dag en datum, pictogram, hoogste en laagste temperatuur, het weer in woorden, de kans op regen of sneeuw en de verwachte hoeveelheid. De radar is in deze weergave verborgen (die toont wat er nu gebeurt, niet over twee weken; ga terug naar **5 dagen** om hem te zien), en de tegels gebruiken die ruimte, zodat de kaart even groot blijft. Open je hier de uren van een dag, dan klapt week 2 weg tot je ze sluit. Op een telefoon wordt het een lijst, één regel per dag, met een gekleurde balk van de laagste naar de hoogste temperatuur van de dag, zodat je dagen in één oogopslag vergelijkt. De tweede week staat onder "Week 2 · minder zeker": verwachtingen zo ver vooruit veranderen vaak.
  - Wijs een tegel aan voor details: het weer in woorden, de kans op neerslag, hoeveelheden en sneeuwval.
  - **Klik op een dag om de uren te zien** (de eerste drie dagen, gemarkeerd met een klein pijltje). Een grafiek per uur van die dag opent over de radar, in dezelfde stijl als de weergave **Per uur**: temperatuur, kans op regen of sneeuw, wind met richtingspijltjes, nachtarcering en zonsopkomst/zonsondergang. Wijs een uur aan (of tik erop) om de waarden boven de grafiek af te lezen. Sluit met ✕, door nog eens op de dag te klikken, of met Esc.
- **Radar:** waar het nu regent of sneeuwt, met de getoonde plaats gemarkeerd op de kaart. Regen is groen (geel en rood bij zware regen), sneeuw blauw en een mengsel van beide roze. Elke 10 minuten komt er een nieuw beeld. Druk op ▶ om de laatste 2 uur af te spelen, of verschuif de tijdbalk; **+** en **−** veranderen de grootte van het gebied. Plaatsnamen staan in de gekozen taal. De kaart kun je niet verslepen: probeer je het toch, dan verschijnt een link naar hetzelfde gebied op Windy.com. Zie je in plaats daarvan een kaart van Windy.com, dan heeft de site geen Xweather-sleutel of zijn de radarbeelden voor vandaag op.

<img src="images/forecast-5days.webp" alt="De kaart Verwachting in de weergave 5 dagen: vijf dagtegels boven de radarkaart" width="440"> <img src="images/forecast-hourly.webp" alt="De kaart Verwachting in de weergave Per uur: temperatuurlijn, balken voor de kans op regen of sneeuw en wind onderaan" width="440">

*Links: **5 dagen** met de radar. Rechts: **Per uur**.*

<img src="images/forecast-2weeks.webp" alt="De kaart Verwachting in de weergave 2 weken: twee rijen van zeven dagtegels, de tweede rij onder Week 2 minder zeker" width="440">

***2 weken**: de tweede week heeft gestreepte randen omdat die minder zeker is.*

<a id="6-wind"></a>
## 6. Wind

De windkaart heeft twee kompasstijlen. Kies er een met de schakelaar **Modern** / **Eenvoudig** rechtsboven op de kaart; de gekozen stijl is gemarkeerd. Je keuze wordt onthouden.

<img src="images/wind-modern.webp" alt="De kaart Wind in de stijl Modern: snelheid in het midden van de wijzerplaat, een driehoekje op de ring, Windstoot en Gemiddeld eronder" width="300"> <img src="images/wind-simple.webp" alt="De kaart Wind in de stijl Eenvoudig: een naald op de wijzerplaat, Nu, Gemiddeld en Windstoot eronder" width="300">

*Links: stijl Modern. Rechts: stijl Eenvoudig.*

Beide hebben dezelfde wijzerplaat: een ring van streepjes (elke 5°, langer elke 30°, het langst bij de vier hoofdrichtingen), met N (in rood), O, Z en W en de kleinere NO, ZO, ZW en NW binnen de ring. Bij het eigen station toont een zachte band op de ring hoe ver de windrichting de afgelopen 10 minuten heeft geschommeld: smal als de wind stabiel is, breed als hij steeds draait (wijs hem aan voor het precieze bereik). Hij is het helderst waar de wind in die 10 minuten vooral vandaan kwam en vervaagt naar beide uiteinden, en hij heeft dezelfde kleur als de windsnelheid: blauw bij weinig wind, dan groen, geel, oranje en rood naarmate hij sterker wordt. Hij is verborgen bij windstilte, en voor andere plaatsen, die zo'n meting niet hebben.

### Stijl Modern

- **Midden van het kompas:** de huidige windsnelheid in grote cijfers, gekleurd naar sterkte, met de eenheid en de windrichting eronder, als kompasrichting en in graden (bijv. "NW 309°").
- **Driehoekje op de ring:** wijst de richting aan waarin de wind waait, van de rand naar het midden. Het beweegt vloeiend als de richting verandert en laat een kort vervagend spoor achter.
- **Onder het kompas:** **Windstoot**, **Gemiddeld** en **Gevoelstemperatuur door wind**.
  - De gevoelstemperatuur door wind toont hoe koud de lucht in de wind aanvoelt.
  - Ze verschijnt alleen als de lucht 10 °C (50 °F) of kouder is en er wat wind staat (ongeveer 5 km/h / 3 mph of meer), want alleen dan betekent ze iets. Anders is het vakje verborgen.

### Stijl Eenvoudig

- Een naald wijst aan waar de wind vandaan komt, met een stip op de ring.
- Onder het kompas: **Nu** (bij het eigen station elke 2 seconden bijgewerkt), **Gemiddeld** en **Windstoot**, plus de huidige windrichting als kompasrichting en in graden (bijv. "NW • 315°"), naast de windkracht in Beaufort. Beide stijlen houden de kaart even hoog, zodat wisselen de pagina niet laat verspringen.

### In beide stijlen

- **Kleuren:** windsnelheden zijn gekleurd naar sterkte: blauw (zwak), groen, geel, oranje, rood (storm of sterker).
- **Max. windstoot vandaag:** de sterkste windstoot sinds middernacht en het tijdstip.
- **Windloop vandaag:** hoe ver de wind vandaag heeft "gereisd" (gemiddelde snelheid × tijd).
- **Beaufort:** het getal en de naam van de windkracht in Beaufort, zoals "4 · Matige wind", op basis van de gemiddelde wind.

<a id="7-barometer"></a>
## 7. Barometer

<img src="images/barometer.webp" alt="De kaart Barometer: 995,6 hPa met een gele badge Dalend (−6,4 in 3 u), een grafiek van de afgelopen 12 uur, het laagste en hoogste punt van 12 uur en de balk Afgelopen 12 maanden van 989,5 (2 mei) tot 1034,2 (2 dec) met het bereik van vandaag in blauw en een lijn ‘Nu 995,6’" width="300">

*De barometer met de grafiek van 12 uur en de balk van de afgelopen 12 maanden, op een dag met snel dalende luchtdruk.*

- **Luchtdruk:** de huidige luchtdruk. Ernaast een trendwoord (*Stijgend*, *Stabiel* of *Dalend*) met een pijl, en eronder hoeveel de luchtdruk in de afgelopen 3 uur veranderde, bijvoorbeeld "+1,4 in 3 u" (weervoorspellers gebruiken deze verandering over 3 uur). Stabiel betekent minder dan ongeveer 0,5 hPa (0,015 inHg) in 3 uur. De trend staat in een badge: getint in de accentkleur als de druk stijgt, en geel als hij snel daalt (3,6 hPa, ongeveer 0,11 inHg, of meer in 3 uur), wat vaak voorafgaat aan stormachtig weer.
- **Grafiek van de afgelopen 12 uur:** die vult de kaart. Een stippellijn markeert 3 uur geleden, het punt waarvandaan de verandering hierboven gemeten wordt.
- **Laagste 12 u en hoogste 12 u** onder de grafiek.
- **Afgelopen 12 maanden** (alleen eigen station): een balk van de laagste tot de hoogste luchtdruk van de afgelopen 12 maanden, met *Laag* en *Hoog*, waarde en datum onder de uiteinden. De grijze balk is het bereik van 12 maanden, de smalle blauwe strook erin het bereik van vandaag en de verticale lijn met *Nu* (en de waarde) de luchtdruk nu, zodat u in één oogopslag ziet of de druk vandaag ongewoon hoog of laag is. Dicht bij een uiteinde staat er *Dicht bij het hoogste* of *Dicht bij het laagste*; gaat vandaag voorbij het hoogste of laagste punt van 12 maanden, dan staat er in een badge *Vandaag nieuw hoogste* of *Vandaag nieuw laagste* en wordt de datum aan dat uiteinde „Vandaag”. Wijs de balk aan of tik erop voor uitleg. Voor andere plaatsen wordt hij niet getoond, omdat het weermodel geen luchtdrukgeschiedenis heeft.
- **Wat het betekent:** dalende luchtdruk betekent vaak dat er wisselvallig weer aankomt, stijgende luchtdruk vaak dat het opklaart.

<a id="8-rain-and-snow"></a>
## 8. Regen en sneeuw

<img src="images/rain.webp" alt="De kaart Regen op een gewone dag: regen van vandaag, intensiteit, totalen van maand en jaar en een balk voor elk van de afgelopen 7 dagen" width="300"> <img src="images/rain-snow.webp" alt="Dezelfde kaart in de winter, met de schakelaar Regen | Sneeuw op Sneeuw: een melding Regenmeter mogelijk verstopt door sneeuw, de sneeuwhoogte, de verse sneeuw en een balk per uur" width="300">

*Links: een gewone dag, als de kaart alleen "Regen" heet. Rechts: in de winter met sneeuw (het voorbeeld `?snowdemo=1`).*

- **Vandaag:** de regen sinds middernacht.
- **Intensiteit:** hoe hard het nu regent, per uur.
- **Hoogste intensiteit vandaag:** de zwaarste intensiteit van vandaag, en wanneer.
- **Deze maand en dit jaar:** regentotalen.
- **Afgelopen 7 dagen:** één balk voor elk van de afgelopen zeven dagen (vandaag rechts, vetgedrukt), zodat je in één oogopslag ziet of het een natte of droge week was, met het weektotaal erboven. Een droge dag toont een vaag streepje. Wijs een balk aan voor de datum en de hoeveelheid. Op een smal scherm met grote tekst worden de dagnamen afgekort tot één letter.
- **Regen | Sneeuw:** zolang er sneeuw is, heet de kaart "Regen & sneeuw" en heeft ze rechtsboven deze schakelaar, net als de windkaart. Ze opent op Sneeuw zolang er sneeuw ligt, anders op Regen. Je keuze wordt in deze browser onthouden. De kaart blijft aan beide kanten even hoog.
- **Regenmeter mogelijk verstopt door sneeuw** (eigen station in Japan): de regenmeter van een station raakt verstopt door sneeuw en meet dan te weinig. De regenmeter van de JMA in de buurt is verwarmd, smelt de sneeuw dus en blijft tellen. Als die vandaag duidelijk meer mat dan de onze (minstens 1 mm, en de onze minder dan de helft daarvan) terwijl het sneeuwt of rond het vriespunt is, zegt een oranjegele melding dat en geeft het cijfer van de JMA. Wijs hem aan of tik erop voor beide getallen. Hij beweert nooit zeker dat de meter verstopt is: een plaatselijke bui kan ook een verschil geven.
- **Sneeuw** (in Japan, alleen in de winter als er sneeuw ligt): van het dichtstbijzijnde sneeuwmeetstation van de JMA. Voor een andere plaats in Japan is het de best passende sneeuwmeter van de JMA: binnen 25 km en hoogstens 300 m hoger of lager. Ligt die 50 m of meer hoger of lager dan de plaats, dan zegt de kleine regel dat, want de sneeuwhoogte verandert snel met de hoogte. Is er geen meter dichtbij genoeg, dan wordt er niets getoond. De melding over de regenmeter, de JMA-regenmeter en de wintertotalen zijn er alleen voor het eigen station.
  - **Op de grond:** de sneeuwhoogte nu, en hoeveel die in 24 uur veranderde (▲ dieper, ▼ minder).
  - **Verse sneeuw, afgelopen 24 u** en **Diepste vandaag.**
  - **Normaal voor vandaag:** de gemiddelde hoogte op deze datum over lange tijd, en de hoogte van vandaag als percentage daarvan.
  - **JMA-regenmeter vandaag:** de regen en gesmolten sneeuw van vandaag bij de verwarmde regenmeter van de JMA. De regel vervalt zolang de oranjegele melding hierboven hetzelfde cijfer al geeft.
  - **Verse sneeuw per uur:** een balk voor elk van de afgelopen 24 uur. Is er geen verse sneeuw gevallen, dan tonen de balken de sneeuwhoogte.
  - De kleine regel eronder noemt de stations, hun afstand en wanneer de JMA voor het laatst bijwerkte, en de diepste sneeuw ooit op dat station (tot vorige winter).
- **Sneeuw in andere landen:** dezelfde kaart en dezelfde regel "Sneeuw op de grond", met de gegevens die de bron levert.
  - **VS:** het dichtstbijzijnde geschikte station van de weerdienst, het sneeuwmeetnet in de bergen of een vrijwillige waarnemer. De meeste meten één keer per dag, 's ochtends; daarom noemt de kleine regel eronder de dag van de meting.
  - **Canada:** het dichtstbijzijnde geschikte automatische station van Environment and Climate Change Canada, elk uur bijgewerkt.
  - **Zwitserland:** het SLF, het Zwitserse sneeuw- en lawine-instituut: waarnemers in en boven de dorpen (één keer per dag, rond 7 uur) en automatische stations in de bergen (elk uur).
  - **Zweden:** de weerdienst SMHI, één keer per dag, 's ochtends.
  - **Finland:** het Fins Meteorologisch Instituut, elk uur.
  - In alle vijf landen telt een station als het binnen 25 km ligt en hoogstens 300 m hoger of lager. De sneeuwhoogte kan binnen één stad sterk verschillen, zie het dus als een richtlijn.
  - **Overal elders**, en waar geen station dichtbij genoeg is: een **schatting** uit weermodellen, aangegeven met **~** (bijvoorbeeld "~38 cm"). In heuvelachtig gebied, of als de modellen het niet eens zijn, wordt geen getal getoond, want een verkeerd getal is erger dan geen.
  - Het tabblad Sneeuw bij de afgelopen 24 uur verschijnt waar er waarden per uur zijn: in Japan, in Finland, bij de automatische Zwitserse stations en bij schattingen.

<a id="9-sun-and-uv"></a>
## 9. Zon en UV

<img src="images/sun-uv.webp" alt="De kaart Zon en UV: UV-index met de gekleurde balk, de zonlichtcurve van vandaag en de zon van vandaag" width="300">

*UV-index, de zonlichtcurve van vandaag, de zonnestraling en de zon van vandaag.*

- **UV-index:** met een balk gekleurd naar niveau (Laag groen, Matig geel, Hoog oranje, Zeer hoog rood, Extreem paars) en de naam van het niveau, plus het hoogste van vandaag. De naam van het niveau staat in een badge in dezelfde kleur.
- **Zonlicht vandaag:** een gouden curve van de zonnestraling van vandaag van middernacht tot middernacht, met een stip op het huidige moment. Een gladde heuvel betekent een heldere dag, een grillige of lage een bewolkte dag. Wijs hem aan of tik erop voor deze uitleg.
- **Zonnestraling:** in W/m², met het hoogste van vandaag en het **theoretisch maximum**. Dat is de meeste zon die op dit moment mogelijk is op een volkomen heldere dag. Als je de twee vergelijkt, zie je hoeveel bewolking de zon tegenhoudt.
- **Zon vandaag:** in uren en minuten (alleen eigen station). Ernaast of er meer (▲) of minder (▼) zon was dan **gisteren op hetzelfde tijdstip**, zodat een ochtend nooit met de hele dag van gisteren wordt vergeleken; binnen 5 minuten staat er "Ongeveer gelijk". Wijs het aan of tik erop om het totaal van gisteren tot dit tijdstip en voor de hele dag te zien.

<a id="10-astronomy-and-space"></a>
## 10. Astronomie en ruimte

<img src="images/astronomy.webp" alt="De kaart Astronomie: de hemelgrafiek met de curven van zon en maan, zonsopkomst, zonsondergang en daglengte, de maan en chips" width="600">

*De hemelgrafiek (zon in geel, maan in wit) en de maan.*

- **Hemelgrafiek:** toont hoe hoog de zon en de maan vandaag aan de hemel staan, van middernacht (links) tot middernacht (rechts).
  - **Kleuren:** de **gele** lijn is de zon en de **witte** lijn de maan.
  - **Horizon:** de doorgetrokken grijze lijn in het midden is de horizon. Erboven staat de zon of maan aan de hemel. Eronder (gestreept, op de donkere band) is hij onder.
  - **Nu:** de stippen tonen waar elk op dit moment is. Een stip onder de horizon is vervaagd. Zolang de zon op is, pulseert haar stip zacht, zoals de stip van Live; na zonsondergang stopt dat. De stip van de maan pulseert nooit.
  - **Seizoenen:** de curve van de zon is in de winter laag en in de zomer hoog.
  - **Hulp:** wijs de grafiek aan of tik erop voor een geheugensteuntje over wat ze toont.
  - De tijden van zonsopkomst en zonsondergang staan eronder, aan beide uiteinden. Wijs ze aan voor uitleg.
  - De daglengte staat in het midden, met hoeveel die sinds gisteren veranderde. Wijs haar aan voor het tijdstip waarop de zon het hoogst staat.
  - Dicht bij de polen, waar de zon de hele dag op of onder kan blijven, staat er in plaats daarvan **Middernachtzon** of **Poolnacht**, met de datum van de volgende zonsondergang of zonsopkomst.
- **Maan:**
  - **Afbeelding:** de huidige fase, met de naam en het verlichte percentage. Een dunne sikkel is helder wit met een scherpe rand getekend, zoals hij aan de echte nachthemel schijnt (in het lichte thema heeft de maan een dunne grijze omtrek, zodat de heldere sikkel en de volle maan opvallen op de witte kaart). Voor plaatsen op het zuidelijk halfrond is de afbeelding gedraaid zoals hij er daar uitziet.
  - **Tijden:** maanopkomst en maanondergang.
  - **Meer:** wijs de maan aan voor haar leeftijd en wat de fase betekent.
- **Getijden** (alleen voor een gekozen plaats binnen ongeveer 25 km van zee; nooit voor het eigen station):
  - **Kopregel:** of het water stijgt of daalt, en de tijd en hoogte van het volgende hoog- of laagwater, bijvoorbeeld "Opkomend, hoogwater om 14:32 (1,2 m)". Hoogtes staan in voet als de temperatuur in °F staat.
  - **Grafiek:** het getij van vandaag van middernacht tot middernacht (dezelfde tijden als de hemelgrafiek erboven). Elk hoog- en laagwater staat er met tijd en hoogte bij; de stip is nu. Wijs de grafiek aan of tik erop voor een korte uitleg.
  - **Waar het vandaan komt**, onder de grafiek: in Japan het dichtstbijzijnde getijstation van de JMA (getijtafels), in de VS het dichtstbijzijnde getijstation van NOAA (officiële voorspellingen), en elders een schatting uit het oceaanmodel van Open-Meteo, goed genoeg om een strandwandeling te plannen maar **niet voor navigatie**. Officiële stations worden gebruikt als er een binnen 25 km is; het model reikt alleen tot plaatsen binnen ongeveer 10 tot 25 km van de kust, dus verder landinwaarts blijft het onderdeel verborgen.
  - **Hoogtes:** bij een station gemeten vanaf het gebruikelijke laagwaterniveau; bij het model vanaf het gemiddeld zeeniveau, dus laagwater staat dan onder nul.
  - **Springtij en doodtij:** ongeveer 1 tot 2 dagen na nieuwe of volle maan betekent "Springtij" een groter verschil tussen hoog- en laagwater dan normaal; na halve maan betekent "Doodtij" een kleiner verschil.
  - Plaatsen waar het water nauwelijks stijgt of daalt (minder dan ongeveer 10 cm, zoals in de Oostzee) tonen geen getijden. De eigenaar van de site kan getijden uitzetten in het beheergedeelte.
- **Poollichtchip:** de kans om het noorder- of zuiderlicht te zien vanaf de getoonde plaats, op basis van de ruimteweeractiviteit van NOAA (de Kp-index, elke 15 minuten gecontroleerd). Wijs hem aan voor advies.
- **Meteorenchip:** welke meteorenzwermen actief zijn of binnenkort komen, en wanneer ze pieken. Wijs hem aan voor details. De data zijn bij benadering.
- **Verduisteringen** (voor het eigen station en elke gekozen plaats):
  - **Verduisteringschip:** als er binnen de komende 12 maanden een maans- of zonsverduistering te zien is vanaf de getoonde plaats, noemt een chip die, bijvoorbeeld "Volgende verduistering: Totale maansverduistering, ma 1 jan 2029" of "Volgende verduistering: Gedeeltelijke zonsverduistering, zo 2 sep 2035 (88%)" (het deel van de zon dat daar bedekt wordt). Wijs hem aan voor het tijdschema in plaatselijke tijd (begin, gedeeltelijke fase, totaliteit, maximum, einde), hoe hoog de maan of zon zal staan, of die tijdens de verduistering op- of ondergaat, en wat je kunt verwachten. In de laatste twee dagen ervoor zegt hij ook wat de verwachting voor die dag over bewolking zegt.
  - Alleen verduisteringen die je echt vanaf die plaats kunt zien, worden genoemd: de maan of zon moet dan boven de horizon staan. Zeer zwakke bijschaduwverduisteringen van de maan (als de maan alleen de rand van de buitenste schaduw van de aarde raakt) worden weggelaten, omdat je ze niet opmerkt.
  - **Voorbeeld:** druk op de chip om de komende verduistering in ongeveer 10 seconden in de maanafbeelding te zien, met de tijd eronder lopend. Druk nog eens, op de knop Stop of op Esc om te stoppen.
  - **Tijdens een verduistering** (zolang de maan of zon boven de horizon staat): een vak boven de maanafbeelding noemt haar ("Totale maansverduistering") met een regel die meeloopt, bijvoorbeeld "Totaliteit tot 02:27: de maan gloeit koperrood" of "84% van de zon bedekt · maximum om 10:09". De afbeelding toont wat er gebeurt: de schaduw van de aarde die over de maan schuift, die tijdens de totaliteit **koperrood** wordt (een "bloedmaan"; de echte tint verschilt per verduistering en is niet te voorspellen), of de zon met de maan ervoor, een "vuurring" bij een ringvormige verduistering, of de corona tijdens de totaliteit. De hemelgrafiek markeert het tijdstip van de verduistering op de lijn van de maan of zon. **Opnieuw afspelen** toont de hele verduistering nog eens in 10 seconden.
  - **De hemel van de kaart Nu doet mee:** ook daar kleurt de maan rood, en tijdens een zonsverduistering heeft de zon dezelfde hap eruit; rond de totaliteit wordt de hemel donker en komen er sterren tevoorschijn.
  - **Veiligheid:** tijdens een zonsverduistering zegt het vak altijd dat je nooit zonder echte eclipsbril naar de zon moet kijken. Een maansverduistering kun je veilig met het blote oog bekijken.
  - Met "beweging beperken" aan op je apparaat bewegen herhalingen in een paar stilstaande stappen in plaats van vloeiend.
  - De tijden worden op de pagina berekend uit de eclipsvoorspellingen van NASA (Fred Espenak, NASA GSFC): maansverduisteringen tot op de minuut, zonsverduisteringen voor de precieze plaats tot op ongeveer een minuut. Er wordt geen externe dienst gevraagd.
  - **Om op elk moment te zien hoe het eruitziet**, voeg je `?eclipse=lunar` of `?eclipse=solar` toe aan het adres van de pagina (of `?eclipse=2035-09-02` voor de datum van een bepaalde verduistering): de volgende verduistering van dat soort die vanaf de getoonde plaats te zien is, speelt af alsof ze nu gebeurt, 60 keer sneller, in de kaart en in de hemel van de kaart Nu. Haal het weg uit het adres om terug te gaan naar normaal.

<a id="11-last-24-hours"></a>
## 11. Afgelopen 24 uur

<img src="images/last-24-hours.webp" alt="De kaart Afgelopen 24 uur: tabbladen, een temperatuurgrafiek en de zoomknoppen en -strook eronder" width="600">

*De kaart Afgelopen 24 uur met tabbladen, snelle zoomknoppen en zoomstrook.*

Lijngrafieken van de afgelopen 24 uur. Gebruik de tabbladen om te wisselen tussen **Temp**, **Luchtdruk**, **Wind**, **Regen**, **Sneeuw** (alleen als er sneeuw ligt), **Zon / UV**, **Luchtvochtigheid** en **Wolkenbasis** (de geschatte wolkenbasis, berekend uit elke gelogde temperatuur en luchtvochtigheid, zoals in de kaart Nu). Beweeg de muis (of je vinger) langs een grafiek om op elk moment de waarde af te lezen. Grafieken met meer dan één lijn hebben er een kleine legenda boven.

- **Wind:** de windstoten (geel) en de gemiddelde snelheid (blauw). De kleine witte pijltjes langs de bovenkant tonen de belangrijkste windrichting voor elk deel van de grafiek en wijzen aan waarheen de wind waait (een pijl naar rechtsonder betekent een noordwestenwind). Het zijn er nooit meer dan 12, hoe ver je ook inzoomt; windstille perioden krijgen geen pijl. Het station registreert één richting, dus de pijlen gelden voor beide lijnen. De aflezing noemt ook de richting, bijvoorbeeld "Uit NW".
- **Regen:** de lijn is de regen van vandaag tot nu (die begint om middernacht opnieuw); het gearceerde vlak is de **intensiteit**, hoe hard het regende, in mm/u of in/u, af te lezen op de schaal rechts.
- **Sneeuw:** het gearceerde vlak is de sneeuwhoogte bij het JMA-station (linkerschaal); de blauwe lijn is de verse sneeuw per uur (rechterschaal). De JMA meldt sneeuw eens per uur, dus deze grafiek heeft één punt per uur.
- **Zon / UV:** het gearceerde vlak is de sterkte van de zonnestraling (W/m², linkerschaal); de paarse lijn is de **UV-index** (rechterschaal, hele getallen).

**Inzoomen voor meer detail.** De grote grafiek kan een deel van de dag tonen, en de schaal past zich aan zodat kleine veranderingen zichtbaar worden. Bij 6 uur of minder is elke gelogde meting met een stip aangegeven.

- **Snel zoomen:** tik onder de grafiek op **24 u**, **12 u**, **6 u**, **3 u** of **1 u** om de laatste uren te zien. Voor een andere plaats, met metingen per uur, is de kortste 6 u.
- **Zoomstrook:** de dunne strook onder de grafiek toont de hele dag in het klein, met het getoonde deel blauw gemarkeerd.
  - Versleep het blauwe venster om langs de dag te bewegen.
  - Versleep de linker- of rechterrand om meer of minder tijd te tonen.
  - Tik ergens op de strook om daarheen te springen.
- **Toetsenbord:** klik op de strook, of ga er met Tab naartoe, en dan:
  - ← en → verschuiven het venster
  - ↑ zoomt in, ↓ zoomt uit
  - Home gaat naar het begin van de dag, End naar de laatste meting
- **Tijdlabel:** het label naast de knoppen toont de getoonde tijden, of "Hele dag".
- **Live bijwerken:** zolang het venster de laatste meting bevat, schuift het mee als er nieuwe metingen binnenkomen. Ben je teruggegaan in de tijd, dan blijft het staan waar je het neerzette.

<a id="12-wind-rose"></a>
## 12. Windroos

<img src="images/wind-rose.webp" alt="De kaart Windroos: spaken gekleurd naar snelheidsklasse rond het aandeel windstilte in het midden, met tabbladen en een legenda" width="600">

*De windroos: langere spaken betekenen dat de wind daar vaker vandaan kwam.*

Een windroos toont **waar de wind vandaan heeft gewaaid**, en hoe hard.

- **Zo lees je hem:** elke spaak wijst naar een richting. Hoe langer de spaak, hoe vaker de wind daar vandaan kwam. De kleuren tonen snelheidsklassen; zie de legenda eronder.
- **Tabbladen:** **Vandaag**, **7 dagen**, **30 dagen**, **60 dagen**, **90 dagen**, **12 maanden** en **Gekozen periode**. Met Gekozen periode kies je je eigen data in een kalender.
- **Windstil:** het getal in het midden is het deel van de tijd dat er helemaal geen wind was.
- **Vandaag:** net als de andere tabbladen toont Vandaag de snelheidskleuren en het aandeel windstilte. Bij het station telt elke meting sinds middernacht mee. Voor een andere plaats tellen de uren van het weermodel tot nu toe vandaag. Als die metingen niet opgehaald kunnen worden, toont Vandaag in plaats daarvan de eenvoudige eigen roos van het station, zonder snelheden.

<a id="13-local-airport-information"></a>
## 13. Informatie lokaal vliegveld

<img src="images/airport.webp" alt="De kaart Informatie lokaal vliegveld: METAR- en TAF-berichten in code en in gewone woorden, het vertragingsvooruitzicht en de schatting van de baan" width="600">

*De vliegveldkaart met het actuele bericht (METAR) en de verwachting (TAF).*

Deze kaart toont luchtvaartweerberichten voor een vliegveld, uitgelegd in gewone taal. Het eigen vliegveld is **Odate–Noshiro (RJSR)**.

- **METAR (actueel bericht) en TAF (verwachting):**
  - Beide worden getoond als de oorspronkelijke code en vertaald in alledaagse woorden, met hoe oud elk bericht is.
  - **Geschatte wolkenbasis:** als het vliegveld meldt hoe hoog de wolken zijn, toont een regel eronder de wolkenbasis die bij het station (of de plaats die je bekijkt) is geschat uit temperatuur en dauwpunt, met de afstand tot het vliegveld, zodat je de twee kunt vergelijken. Ze wordt weggelaten als het vliegveld meer dan 50 km weg is, waar de luchten niet vergelijkbaar zijn. De wolkenhoogtes van het vliegveld zijn gemeten; de schatting niet.
  - **Verwachting in gewone taal** opent een makkelijk leesbare versie van de TAF.
  - Een vliegveld dat zelf geen TAF uitgeeft, gebruikt die van het dichtstbijzijnde vliegveld dat dat wel doet.
- **"Het weer kan vertraging veroorzaken":**
  - Een vooruitzicht van *Onwaarschijnlijk*, *Mogelijk* of *Waarschijnlijk*, alleen op basis van het weer (mist, lage bewolking, sterke zijwind, sneeuw, ijs, onweer).
  - Het is geen melding van echte vertragingen van vluchten.
- **Geschatte baanrichting:** in welke richting vliegtuigen waarschijnlijk landen en opstijgen, op basis van de wind. Het is maar een schatting; geen openbare bron geeft de baan in gebruik.
- **Andere vliegvelden:**
  - Typ een ICAO-code (bijv. *RJTT*), een IATA-code (bijv. *HND*) of een naam in het zoekvak.
  - De pagina onthoudt je keuze. **Terug naar RJSR** gaat terug naar het eigen vliegveld.
  - Als je een andere plaats bekijkt, opent de kaart op het dichtstbijzijnde vliegveld dat berichten geeft.
- **'s Nachts:**
  - Kleine vliegvelden stoppen 's nachts met berichten. De kaart zegt dan dat het vliegveld 's nachts gesloten is en wanneer het volgende bericht wordt verwacht.
  - Als een bericht tijdens normale uren te laat is, zegt de kaart dat en biedt het dichtstbijzijnde vliegveld aan dat nog wel berichten geeft.

<a id="14-history-and-comparison"></a>
## 14. Geschiedenis en vergelijking

Grafieken van het weer bij het station in het verleden.

<img src="images/history.webp" alt="De kaart Geschiedenis en vergelijking: een balk voor het temperatuurbereik van elke dag met die van vorig jaar als omlijnde balken erachter, en de samenvatting eronder" width="880">

*Afgelopen 30 dagen vergeleken met dezelfde dagen vorig jaar: de volle balken zijn dit jaar, de omlijnde vorig jaar.*

1. **Kies een periode:** afgelopen 30 dagen, afgelopen 60 dagen, afgelopen 90 dagen, dit jaar tot nu, afgelopen 12 maanden, afgelopen 5 jaar, alles, of **Eigen periode…** met een kalender.
2. **Kies een vergelijking:** geen, **dezelfde periode vorig jaar**, of **de vorige N dagen** (evenveel dagen vlak voor de periode: bij "Afgelopen 30 dagen" van 4 nov tot 3 dec is dat 5 okt tot 3 nov). Elke dag wordt gekoppeld aan zijn eigen vergelijkingsdag: 12 nov aan 12 nov vorig jaar, of aan 13 okt bij de vorige 30 dagen. Let op: vergelijken met de dagen vlak ervoor wordt beïnvloed door het seizoen (november is van nature kouder dan oktober); "dezelfde periode vorig jaar" vergelijkt gelijke met gelijke. Vandaag wordt weggelaten tot de dagsamenvatting om middernacht is opgeslagen.
3. **Kies met de tabbladen wat je wilt zien:**
   - **Temperatuurbereik:** de laagste tot hoogste temperatuur van elke dag (of maand) als balk. De vergelijking is de holle omlijnde balk erachter, zodat je in één oogopslag ziet of deze periode warmer of kouder was.
   - **Regen:** de regen van elke dag (of maand) als balk, met dezelfde dag van de vergelijking als omlijnde balk erachter. Wijs een dag aan om hem af te lezen; de aflezing geeft ook het lopende totaal tot dan in beide perioden.
   - **Hoogste windstoot:** de sterkste windstoot van elke dag, op dezelfde manier.
   - **Zonneschijn** (alleen eigen station) en **Windloop:** net als regen: balken, met de lopende totalen in de aflezing.
   - **Luchtdruk** (alleen eigen station): de laagste tot hoogste druk van elke dag (of maand) als balk, met de vergelijking als omlijnde balk erachter, net als bij Temperatuurbereik.
4. **Elke dag aflezen:** wijs de grafiek aan, tik erop, of klik erop en gebruik de pijltjestoetsen (Home en End springen naar de uiteinden, Esc wist). De regel boven de grafiek toont de waarden van die dag en van de vergelijkingsdag, met zijn eigen datum, bijvoorbeeld "do 12 nov · 0,1–10,3 °C · 12 nov 2025: 2,6–12,2 °C" of "… · 13 okt: 9,3–26,7 °C". Bij lange perioden is elke balk een maand.

5. **Een dag per uur openen:** in de weergaven per dag (afgelopen 30, 60 of 90 dagen, of een eigen periode tot ongeveer 200 dagen) klik of tik je op de balk van een dag (of druk je op Enter bij de gekozen dag). De grafiek toont dan die dag van middernacht tot middernacht, vergeleken met de vergelijkingsdag (bijvoorbeeld dezelfde datum vorig jaar):
   - **Temperatuurbereik:** de temperatuur door de dag heen; de doorgetrokken lijn is de gekozen dag en de gestreepte grijze lijn de vergelijkingsdag, met de hoogste en laagste waarden van beide dagen aangegeven (volle stippen voor de gekozen dag, holle voor de vergelijkingsdag; op telefoons staan alleen de getallen van de gekozen dag in de grafiek, en die van de vergelijkingsdag in de samenvatting eronder).
   - **Regen, Zonneschijn, Windloop:** hoe het totaal door de dag heen opliep, zodat je ziet wanneer het regende of de zon scheen.
   - **Hoogste windstoot:** de windstoten door de dag heen.
   - **Luchtdruk:** de druk door de dag heen.
   De knoppen **‹ ›** aan weerszijden van de datum gaan naar de dag ervoor of erna (de vergelijkingsdag schuift mee, en een gekozen aflezing blijft op hetzelfde tijdstip); Page Up en Page Down doen hetzelfde met het toetsenbord. Ze blijven binnen de gekozen periode, en de pijl is grijs op de eerste of laatste dag. **Terug** gaat daarna terug naar de periode, met de dag waar je eindigde gemarkeerd.
   Wijs aan of gebruik de pijltjestoetsen om beide dagen op elk tijdstip af te lezen. Je kunt van tabblad wisselen en op dezelfde dag blijven. De samenvatting eronder zet die dag tegenover de vergelijkingsdag. Om terug te gaan klik of tik je opnieuw op de grafiek, druk je op **Terug naar …** of op Esc. Met muis of toetsenbord blijft de bekeken dag gemarkeerd; op een aanraakscherm blijft niets geselecteerd, zodat je meteen verder kunt scrollen. Bij het eigen station heeft de dag elke 5 of 10 minuten een meting; voor andere plaatsen geeft het model er één per uur.

<img src="images/history-day.webp" alt="Eén dag per uur geopend: de gekozen dag als doorgetrokken lijn en dezelfde datum vorig jaar als gestreepte lijn, met hoogste en laagste waarden aangegeven" width="880">

*Eén dag per uur geopend, vergeleken met dezelfde datum vorig jaar.*

De legenda onder de grafiek zegt welke data elke kleur of lijn beslaat. De schaal toont ronde getallen met de eenheid bovenaan.

**Samenvatting:** een lijst onder de grafiek geeft de gemiddelde temperatuur, de hoogste, de laagste, de totale regen, de zon en de hoogste windstoot van de periode, elk met een eenvoudige vergelijking zoals "1,1° warmer", "27% droger" of "Ongeveer gelijk" (oranje = warmer, blauw = kouder of natter, oranjegeel = droger). Bij het eigen station geeft de lijst ook de **gemiddelde luchtdruk** (het midden tussen het hoogste en laagste punt van elke dag), bijvoorbeeld „2.7 hPa hoger”; een hogere gemiddelde druk betekent meestal rustiger weer.

### Klimaatrapporten

<img src="images/climate-reports.webp" alt="Een klimaatrapport: november 2026 dag voor dag, met bovenaan het gemiddelde, de uitersten, regen, zon en zwaarste windstoot van de maand" width="880">

*Een klimaatrapport: november 2026 dag voor dag, met bovenaan het gemiddelde, de uitersten, regen, zon en zwaarste windstoot van de maand.*

De knop **Klimaatrapporten** boven aan deze kaart (alleen het eigen station) opent een pagina met de metingen van het station in tabellen:

- **Maand** toont elke dag: gemiddelde, hoogste en laagste temperatuur met de tijden, regen, zon, wind en de zwaarste windstoot. **Jaar** toont elke maand op dezelfde manier; klik op een maand om die te openen. De uitersten van de periode zijn gemarkeerd.
- Kies met de lijst en **Tonen**, of blader met **‹ ›**. °C/°F en de windeenheid worden overgenomen van de weerpagina en zijn hier ook te wijzigen.
- **Graaddagen** laten zien hoeveel verwarming of koeling het weer vroeg: elke dag telt de graden dat het gemiddelde onder (verwarmen) of boven (koelen) 18,3 °C (65 °F) lag.
- **Afdrukken** zet een maand of een jaar op één A4. **Downloaden als tekst** bewaart het klassieke klimaatoverzicht als platte tekst (altijd in het Engels), in de vorm die veel weerprogramma’s gebruiken.
- Vandaag wordt na middernacht toegevoegd.

<a id="15-totals-records-and-average-year"></a>
## 15. Totalen, records en gemiddeld jaar

<img src="images/records.webp" alt="De kaart Totalen en records: de panelen Regen, Zon en Records naast elkaar" width="880">

*De drie panelen: Regen, Zon en Records.*

Drie panelen die de langetermijngegevens samenvatten. De titel zegt "Totalen & records" tot er een gemiddeld jaar is, daarna "Totalen, records & gemiddeld jaar".

- **Regen:** regen deze maand en dit jaar; **natte dagen dit jaar** (dagen met minstens 0,3 mm / 0,01 in); **laatste regen** ("Vandaag", "Gisteren" of "12 dagen geleden", met de hoeveelheid van die dag); en **op deze datum vorig jaar**, de regen op dezelfde dagen van de maand vorig jaar (bijvoorbeeld 1–3 dec vorig jaar als het 3 dec is), zodat je deze maand tot nu kunt vergelijken. Wijs dat label aan of tik erop om te zien welke dagen worden vergeleken; het wordt weggelaten als vorig jaar geen volledige gegevens voor die dagen heeft. In de winter (eigen station in Japan) verschijnen er nog twee regels: **Sneeuwval deze winter**, de verse sneeuw uur na uur opgeteld sinds het begin van de winter (de JMA laat een winter op 1 augustus beginnen), en **Diepste deze winter** met de datum. Wijs "Sneeuwval deze winter" aan of tik erop om het station te zien en de dag waarop het tellen begon; de site telt pas vanaf de dag dat ze het sneeuwlogboek begon bij te houden. Zodra er een gemiddeld jaar is, toont een blauwe balk de regen van dit jaar tot nu als deel van die van een gemiddeld jaar (bijvoorbeeld "80% van de regen in een gemiddeld jaar"). Het kleine witte streepje op de balk toont hoeveel van het jaar voorbij is: een balk voorbij het streepje betekent tot nu toe natter dan gewoonlijk, een balk ervoor droger. Wijs de balk aan of tik erop voor deze uitleg. Daaronder: de regen van een gemiddeld jaar en het aantal natte dagen.
- **Zon:** deze maand en dit jaar, het **daggemiddelde deze maand** (alleen afgeronde dagen, zodat deze ochtend het niet omlaag trekt), de **zonnigste dag** ooit met de datum, en **op deze datum vorig jaar**, plus een gele balk zoals bij regen zodra er een gemiddeld jaar is (alleen eigen station). De zon staat in uren en minuten ("61 u 12 min"); jaartotalen in hele uren.
- **Records:** warmste dag, koudste dag, hoogste windstoot en natste dag, elk met de datum (het jaar erbij als het niet dit jaar is), plus de gemiddelde temperatuur van een gemiddeld jaar. Bij het eigen station is er ook **Meeste bliksem**: de dag met de meeste blikseminslagen in het logboek, en hoeveel. Klik of tik op de naam (⚡, onderstreept) om de inslagenkaart van die dag te openen. De regel onderaan zegt wanneer de records beginnen ("Records sinds …") en welke jaren de gemiddelden beslaan. Bij het eigen station staan er ook de **hoogste en laagste luchtdruk** ooit gemeten, met hun datum.
- **Gemiddeld jaar:** de gemiddelden komen uit elk volledig kalenderjaar met gegevens. Tot er een is, zegt het paneel "Gemiddelden verschijnen na het eerste volledige kalenderjaar met metingen." Met maar één of twee volledige jaren zou een "gemiddelde" eigenlijk één jaar zijn, dus vergelijkt de kaart dan met het nieuwste volledige jaar bij naam ("Totaal in 2026", "85% van de regen van 2026", titel "Totalen, records & 2026") en zegt "Gemiddelden beginnen zodra 3 volledige jaren zijn gemeten." Vanaf drie volledige jaren toont hij het echte gemiddelde jaar.
- Op een telefoon staan de drie panelen onder elkaar. Voor een andere plaats (zonder zongegevens) delen de panelen Regen en Records de breedte.
- **Voor een andere plaats** komen de records uit een historisch weermodel. De kaart zegt hoe ver ze teruggaan ("records sinds …"). In de loop van de tijd komen er meer jaren bij.

<a id="16-footer-updates-credits-and-privacy"></a>
## 16. Voettekst: updates, bronnen en privacy

- **Over dit station:** één regel die zegt wat de pagina toont en waar het station staat (alleen bij het eigen station).
- **Bijgewerkt:** wanneer de laatste meting binnenkwam, en de versie van de stationssoftware.
- **Feedback sturen:** opent een klein formulier om de eigenaar van de site iets te laten weten dat niet klopt, een idee, of een vertaling die beter kan. Kies waar het over gaat, schrijf je bericht (tot 1.000 tekens) en, alleen als je een antwoord wilt, je e-mailadres, en druk op **Versturen**. Het bericht gaat alleen naar de eigenaar van de site, die het in het beheergedeelte van de site leest; het wordt niet naar een ander bedrijf gestuurd. Meegestuurd worden de taal van de pagina, de getoonde plaats en de naam van je browser, verder niets. Je kunt een paar berichten per dag sturen. Sluit het formulier met ✕, Esc of een klik ernaast: wat je hebt getypt, blijft staan tot het verstuurd is. (De eigenaar kan het formulier uitzetten; de link is dan weg.)
- **Zet op beginscherm** (alleen iPhone en iPad): de stappen om [de pagina op je beginscherm te zetten](#add-to-home-screen).
- **Meldingen** (als de eigenaar van de site ze aanbiedt): hetzelfde venster als de knop **Meldingen** in de kop; zie [Meldingen op je telefoon, tablet of computer](#alerts).
- **Bronnen:** links naar elke gegevensbron die de pagina gebruikt:
  - het Davis-station en CumulusMX
  - Xweather en Open-Meteo (heeft de eigenaar voor de verwachting van het station één weermodel gekozen, zoals JMA of ECMWF, dan noemt de voettekst het)
  - JMA (waarschuwingen; bij het eigen station in Japan ook de AMeDAS-sneeuwhoogte en de verwarmde regenmeter, verwerkt door deze site) en USGS
  - EUMETNET – MeteoAlarm: waarschuwingen in Europa
  - National Interagency Fire Center (VS): natuurbranden in de VS
  - ACIS (regionale klimaatcentra van de NOAA): sneeuwhoogte in de VS, en Environment and Climate Change Canada: sneeuwhoogte in Canada (elk alleen genoemd zolang de waarde wordt getoond)
  - WSL-instituut voor sneeuw- en lawineonderzoek SLF (Zwitserland), SMHI (Zweden) en het Fins Meteorologisch Instituut: sneeuwhoogte, verwerkt door deze site (elk alleen genoemd zolang de waarde wordt getoond)
  - aviationweather.gov en OurAirports
  - NOAA SWPC, Windy.com en OpenStreetMap
- **Privacy:**
  - **Alle details:** **Privacy en je gegevens** onderaan de pagina vertelt wie de site beheert, wat er wordt bewaard, waarom en hoe lang, en welke rechten je hebt.
  - **Geen volgen:** de site plaatst geen cookies en volgt je niet.
  - **Je instellingen blijven in je browser:** je eenheden, taal, thema, kompasstijl, gekozen plaats, opgeslagen plaatsen en gekozen vliegveld worden alleen in je eigen browser bewaard, nooit op de server.
  - **Locaties worden afgerond:** elke locatie wordt afgerond (op ongeveer 1–10 km) voordat een weerdienst iets wordt gevraagd, dus je exacte positie wordt nooit verstuurd of bewaard.
  - **Bescherming tegen misbruik:** om misbruik te voorkomen wordt een onherkenbaar gemaakte vorm van je internetadres één dag bewaard.
  - **Anonieme paginatellingen:** de eigenaar van de site ziet hoe vaak de pagina elke dag bekeken werd, en dagtotalen van een paar keuzes (taal, eenheden, thema, telefoon of computer, de bekeken plaats, het land en de site die hierheen linkte). Niets wat jou herkenbaar maakt wordt bewaard, en er wordt helemaal niets geteld als je browser vraagt om niet gevolgd te worden (Do Not Track of Global Privacy Control). Als een deel van de pagina in je browser misgaat, worden de foutmelding en de naam van de browser verstuurd zodat het opgelost kan worden.
  - **Feedback:** als je feedback stuurt, wordt je bericht (en je e-mailadres, als je dat geeft) hoogstens 12 maanden bewaard.
  - **Meldingen:** alleen als je ze aanzet, bewaart deze site het adres dat je browser daarvoor geeft, twee sleutels die ze versleutelen, je keuzes en welke meldingen zijn verstuurd en aangekomen. Geen naam, e-mailadres of positie. De berichten gaan via de pushdienst van de maker van je browser (Apple, Google, Mozilla of Microsoft), die ze niet kan lezen. Alles wordt gewist als je ze uitzet, en ook na een jaar waarin je de pagina niet hebt geopend.
  - **Windy:** komt de radarkaart van Windy.com, een aparte dienst, dan wordt die pas geladen als je op **Kaart tonen** drukt. Windy ziet dan je internetadres en kan gegevens in je browser opslaan.

<a id="17-station-data-and-estimated-data"></a>
## 17. Stationsgegevens en geschatte gegevens

| | Eigen station (Fujisato) | Elke andere plaats |
|---|---|---|
| Actuele metingen | Gemeten door een echt weerstation, om de paar seconden | Geschat door een weermodel (Open-Meteo), ongeveer elke 10 minuten bijgewerkt |
| Wind "Nu" per 2 seconden | Ja (kompas Eenvoudig) | Nee |
| Geschiedenis en records | Eigen gegevens van het station | Historische modelgegevens (ERA5), gladder dan echte metingen |
| Zonuren | Ja | Niet getoond (modellen overschatten ze) |
| Waarschuwingen | Japanse Meteorologische Dienst | Xweather, waar beschikbaar; in Japan de JMA; in de VS de National Weather Service; in Europa MeteoAlarm als reserve |
| Temperatuur en luchtvochtigheid in de kaart Nu | Gemeten door het station | Van een openbaar weerstation in de buurt als dat dichtbij genoeg is (hoofdstuk 3), anders geschat |
| Statuschip | **Live** | **Live** met een station in de buurt, anders **Geschat** |

Modelschattingen beschrijven een gebied van een paar kilometer, niet één precieze plek. Heuvels, kusten en steden kunnen de echte omstandigheden laten afwijken.

<a id="18-questions-and-troubleshooting"></a>
## 18. Vragen en problemen oplossen

**De pagina zegt "Demogegevens".**

De actuele stationsgegevens waren niet bereikbaar, dus worden er voorbeeldwaarden getoond. De pagina blijft het proberen en schakelt vanzelf terug naar actuele gegevens.

**Een kaart toont "--".**

Die waarde is nu niet beschikbaar. Een sensor meldt bijvoorbeeld niets, of een externe dienst antwoordde niet. De pagina probeert het automatisch opnieuw.

**De pagina ziet er na een update van de site verouderd of vreemd uit.**

Normaal haalt je browser bij je volgende bezoek vanzelf de nieuwe versie op. Ziet het er nog steeds verkeerd uit, vernieuw dan volledig: **Ctrl+F5** op Windows, **Cmd+Shift+R** op een Mac. Sluit op een telefoon het tabblad en open de pagina opnieuw.

**Hoe zie ik hoe de sneeuwweergaven eruitzien als er geen sneeuw ligt?**

Voeg `?snowdemo=1` toe aan het eind van het adres van de pagina (bijvoorbeeld `…/pws/?snowdemo=1`) en open het. De pagina toont dan verzonnen sneeuw: de sneeuwregel en de besneeuwde grond in de kaart Nu, het sneeuwgedeelte in Regen & sneeuw, het tabblad Sneeuw in Afgelopen 24 uur en de winterregels in de recordskaart. Het werkt alleen voor het eigen station in Japan. Het verandert niets voor anderen, en de pagina openen zonder `?snowdemo=1` brengt de echte gegevens terug.

**"Mijn locatie gebruiken" werkt niet.**

Controleer of je browser toestemming heeft om je locatie met de site te delen. Je kunt de plaats ook altijd op naam zoeken.

**Hoe zet ik al mijn instellingen terug?**

Wis de opgeslagen gegevens van deze site in de instellingen van je browser. De pagina begint dan opnieuw zoals bij een eerste bezoek.

**Sommige tekst staat nog in het Engels.**

Die tekst is nog niet vertaald. Vertalingen worden in de loop van de tijd toegevoegd en nagekeken.

**Is er een beheerpagina?**

Ja, maar alleen voor de eigenaar van het station, en alleen vanaf het thuisnetwerk van de eigenaar: van elders zegt `/admin/` alleen "Niet beschikbaar". Ze toont of het station, de databases en de geplande taken werken (met een logboek van problemen en wanneer ze verholpen werden, de batterij en ontvangst van de console, en of er een update van CumulusMX is), en laat de eigenaar een korte mededeling plaatsen, kiezen welke kaarten verschijnen en in welke volgorde, welke talen worden aangeboden, de accentkleur, het lettertype en of de pagina donker of licht begint, en elke tekst anders verwoorden, dus de pagina van een ander station kan er iets anders uitzien (of minder talen aanbieden) dan hier beschreven. Het instellen staat beschreven in de installatiehandleiding.

# Wetter-Dashboard: Benutzerhandbuch

[English](user-manual.md) · [日本語](user-manual.ja.md) · [Español](user-manual.es.md) · [Français](user-manual.fr.md) · **Deutsch** · [Italiano](user-manual.it.md) · [Nederlands](user-manual.nl.md) · [繁體中文](user-manual.zh.md) · [한국어](user-manual.ko.md) · [Ελληνικά](user-manual.el.md)

> **Maschinelle Übersetzung:** Dieses Handbuch wurde maschinell aus dem Englischen übersetzt und kann Fehler oder holprige Formulierungen enthalten. Bei Abweichungen gilt die [englische Fassung](user-manual.md). Die Texte auf dem Bildschirm können je nach gewählter Sprache der Seite leicht abweichen.

Dieses Handbuch erklärt alle Funktionen des Wetter-Dashboards und wie man sie benutzt.

Das Dashboard zeigt Live-Wetterdaten einer privaten Wetterstation in Fujisato, Präfektur Akita (Japan). Es kann auch geschätztes Wetter für jeden anderen Ort der Welt anzeigen. Alles befindet sich auf einer Seite, aufgeteilt in Karten.

> **Entwurf.** Dieses Handbuch beschreibt die Seite mit Stand Dezember 2026. Die Bilder stammen von der Seite der Station Fujisato im Dezember 2026; die Seite einer anderen Station kann andere Karten, Farben oder Sprachen verwenden. Um das Dashboard auf Ihrem eigenen Server zu installieren, siehe die [Installationsanleitung](installation-guide.md) (auf Englisch).

<img src="images/overview.webp" alt="Das ganze Dashboard auf einem breiten Bildschirm: Kopfzeile, Jetzt-Karte, Vorhersage und Radar, darunter die Karten Wind, Barometer, Regen und UV" width="880">

*Das Dashboard auf einem Computerbildschirm (dunkles Design, Abend in Fujisato).*

---

## Inhalt

1. [Zurechtfinden](#1-getting-around)
2. [Die Kopfzeile: Einstellungen und Status](#2-the-header-settings-and-status)
3. [Das Wetter an einem anderen Ort ansehen](#3-seeing-the-weather-for-another-place)
4. [Jetzt: aktuelle Bedingungen](#4-now-current-conditions)
5. [Vorhersage und Radar](#5-forecast-and-radar)
6. [Wind](#6-wind)
7. [Barometer](#7-barometer)
8. [Regen und Schnee](#8-rain-and-snow)
9. [Sonne und UV](#9-sun-and-uv)
10. [Astronomie und Weltraum](#10-astronomy-and-space)
11. [Letzte 24 Stunden](#11-last-24-hours)
12. [Windrose](#12-wind-rose)
13. [Informationen zum nächsten Flughafen](#13-local-airport-information)
14. [Verlauf und Vergleich](#14-history-and-comparison)
15. [Summen, Rekorde und Durchschnittsjahr](#15-totals-records-and-average-year)
16. [Fußzeile: Aktualisierung, Quellen und Datenschutz](#16-footer-updates-credits-and-privacy)
17. [Stationsdaten und geschätzte Daten](#17-station-data-and-estimated-data)
18. [Fragen und Fehlerbehebung](#18-questions-and-troubleshooting)

---

<a id="1-getting-around"></a>
## 1. Zurechtfinden

- **Die Seite aktualisiert sich selbst.** Sie müssen sie nie neu laden. Neue Messwerte kommen alle paar Sekunden, und andere Informationen (Vorhersagen, Warnungen, Erdbeben, Flughafenmeldungen) erneuern sich nach ihrem eigenen Takt.
- **Geänderte Werte leuchten auf.** Wenn sich ein Messwert ändert, leuchtet er kurz auf und verblasst, damit Sie sehen, was sich gerade geändert hat.
- **Zeigen oder tippen für mehr.** Viele Zahlen, Beschriftungen und Symbole zeigen eine Erklärung, wenn Sie mit der Maus darauf zeigen oder sie auf Smartphone oder Tablet antippen.
- **Mit der Tastatur bedienbar.** Jedes Bedienelement erreichen Sie mit der Tab-Taste und öffnen es mit der Eingabetaste. Esc schließt jedes geöffnete Fenster.
- **Smartphones und Tablets.** Auf kleinen Bildschirmen stehen die Karten untereinander in einer Spalte. Auf breiteren Bildschirmen stehen sie nebeneinander.
- **Auf dem Startbildschirm.** Sie können die Seite auf den Startbildschirm des Smartphones legen oder auf einem Computer installieren und wie eine App öffnen: siehe [Die Seite auf den Startbildschirm legen](#add-to-home-screen) weiter unten.

<img src="images/phone-light.webp" alt="Das Dashboard auf einem Smartphone im hellen Design: die Schaltflächen der Kopfzeile über der Jetzt-Karte" width="300">

*Auf einem Smartphone (helles Design): Die Schaltflächen der Kopfzeile verteilen sich auf mehrere Zeilen, die Karten stehen untereinander.*

<a id="add-to-home-screen"></a>

### Die Seite auf den Startbildschirm legen

Die Seite kann wie eine App auf Ihrem Startbildschirm liegen (oder in der App-Liste des Computers). Sie öffnet sich in einem eigenen Fenster ohne Adressleiste und zeigt immer die neuesten Daten; für die Nutzung ohne Internet wird nichts gespeichert. Das Hinzufügen erledigt der Browser, daher hängen die Schritte vom Gerät ab. Die Namen der Schaltflächen können je nach Version etwas abweichen.

**iPhone und iPad (Safari)**

1. Öffnen Sie die Wetterseite in Safari.
2. Tippen Sie auf **Teilen**: ein Quadrat mit einem Pfeil nach oben. Unter iOS und iPadOS 26 wird die Taste nicht mehr allein angezeigt: Tippen Sie zuerst auf **⋯** (drei Punkte) neben der Adresse, dann auf **Teilen**. In älteren Versionen liegt sie in der Leiste unten (iPhone) oder oben rechts (iPad).
3. Eine Liste öffnet sich. Scrollen Sie **nach unten**, an der Reihe der Apps und den ersten Aktionen vorbei, zu **Zum Home-Bildschirm**. Der Eintrag steht oft weit unten. Ist die Liste kurz, öffnen Sie den Rest mit dem Pfeil nach unten. Fehlt er ganz, tippen Sie ganz unten auf **Aktionen bearbeiten** und fügen ihn hinzu.
4. Lassen Sie **Als Web-App öffnen** eingeschaltet (iOS und iPadOS 26), prüfen Sie den Namen und tippen Sie oben rechts auf **Hinzufügen**.

Das Symbol erscheint auf der letzten Seite des Startbildschirms. Chrome, Edge und Firefox auf iPhone oder iPad haben dasselbe **Zum Home-Bildschirm** in ihrem eigenen Teilen-Menü.

Die App auf iPhone oder iPad hat eigene Einstellungen, getrennt von Safari: Sprache, Einheiten, Design und gespeicherte Orte müssen dort eventuell noch einmal gewählt werden.

**Auf iPhone und iPad hilft Ihnen die Seite selbst.** Die Leiste **Diese Seite wie eine App öffnen** unter der Kopfzeile hat eine Schaltfläche **So geht's** mit diesen Schritten. Mit **✕** geschlossen, kommt sie nicht wieder; dieselbe Hilfe bleibt in der Fußzeile unter **Zum Home-Bildschirm**. Beim allerersten Besuch erscheint zuerst die Begrüßungsleiste, diese hier bei einem späteren Besuch. In der App selbst wird beides nicht angezeigt.

**Android-Smartphones und -Tablets**

1. Öffnen Sie die Wetterseite in Chrome.
2. Tippen Sie oben rechts auf **⋮** (drei Punkte).
3. Tippen Sie auf **Zum Startbildschirm hinzufügen** (manche Versionen: **App installieren**), dann auf **Installieren**.

Samsung Internet: unten rechts **≡**, dann **Seite hinzufügen zu**, dann **Startbildschirm**. Firefox: **⋮**, dann **Zum Startbildschirm hinzufügen**.

**Computer**

- **Chrome:** Klicken Sie auf die Installieren-Schaltfläche (ein Bildschirm mit kleinem Pfeil) am rechten Ende der Adressleiste, oder **⋮** → **Streamen, speichern und teilen** → **Seite als App installieren**.
- **Edge:** Klicken Sie auf die Installieren-Schaltfläche in der Adressleiste, oder **⋯** → **Apps** → **Diese Website als App installieren**.
- **Safari auf dem Mac** (macOS Sonoma oder neuer): **Ablage** → **Zum Dock hinzufügen**.
- Firefox auf dem Computer kann keine Seiten installieren; nutzen Sie ein Lesezeichen.

Zum Entfernen löschen Sie sie wie jede andere App (auf dem Smartphone: Symbol gedrückt halten).

<a id="alerts"></a>

### Meldungen auf Smartphone, Tablet oder Computer

Die Seite kann eine Benachrichtigung an Ihr Smartphone, Ihr Tablet oder Ihren Computer senden, wenn sich beim Wetter **an der Station** etwas tut, auch wenn die Seite geschlossen ist. Der Betreiber der Website entscheidet, ob er das anbietet; gibt es in der Kopfzeile keinen Knopf **Meldungen** (eine Glocke), ist es ausgeschaltet.

Drücken Sie **Meldungen**, wählen Sie aus, was Sie möchten, drücken Sie **Einschalten** und erlauben Sie Benachrichtigungen, wenn der Browser fragt. **Test senden** zeigt, wie eine Meldung aussieht.

<img src="images/alerts.webp" alt="Das Fenster Meldungen mit seiner Auswahl: amtliche Warnungen, Hinweise, Blitze, Frost und Ruhezeit" width="480">

*Die Auswahl hinter dem Knopf Meldungen (auf Englisch).*

- **Amtliche Warnungen:** wenn eine neue Wetterwarnung für die Station herausgegeben wird. **Auch Hinweise** ergänzt die weniger ernsten, die häufiger kommen. Gilt beim Einschalten schon etwas, bekommen Sie dazu innerhalb von etwa einer Minute eine einzige Meldung, die mit „Gilt bereits“ beginnt, auch während der Ruhezeit.
- **Blitze in der Nähe:** Blitze im Umkreis von 25 km (16 mi) um die Station, einmal pro Gewitter.
- **Frost heute Nacht:** um 18:00, wenn die Nacht laut Vorhersage auf 2 °C (36 °F) oder darunter abkühlt. Im Hochwinter, wenn die meisten Nächte so kalt sind, kommt nichts.
- **Nachts ruhig:** anfangs ausgeschaltet, Meldungen kommen Tag und Nacht. Eingeschaltet kommt eine amtliche Warnung aus der eingestellten Zeit (anfangs 22:00 bis 07:00, Uhrzeit an der Station) erst an deren Ende, falls sie dann noch gilt; Blitzmeldungen entfallen. Warnungen vor Lebensgefahr kommen immer sofort. „Nicht stören“ auf Ihrem Gerät kann jede Meldung stummschalten, meist wartet sie dann in Ihren Benachrichtigungen. Wenn Sie beides benutzen, lassen Sie die Ruhezeit zuletzt enden.

Eine Auswahl, die Sie nicht sehen, gibt es für diese Station nicht. Zum Ändern drücken Sie erneut **Meldungen**: Änderungen werden sofort gespeichert. **Ausschalten** löscht Ihr Gerät von der Website.

**Was Meldungen brauchen:** die Seite unter ihrer `https://`-Adresse, einen aktuellen Browser und Ihre Erlaubnis für Benachrichtigungen. Welche Auswahl Sie sehen, hängt von der Website ab: Blitze brauchen einen Xweather-Schlüssel des Betreibers, amtliche Warnungen einen Wetterdienst, der die Station abdeckt.

**iPhone und iPad:** Apple erlaubt Meldungen nur, wenn die Seite auf dem Home-Bildschirm liegt (iOS 16.4 oder neuer). [Fügen Sie sie hinzu](#add-to-home-screen), öffnen Sie sie von dort und drücken Sie **Meldungen**.

**Verlassen Sie sich nicht allein darauf.** Eine Meldung kann sich verspäten oder ausbleiben: Ihr Gerät ist vielleicht offline oder spart Strom, oder diese Website ist gestört. Beachten Sie zu Ihrer Sicherheit immer auch die amtlichen Dienste.

<a id="2-the-header-settings-and-status"></a>
## 2. Die Kopfzeile: Einstellungen und Status

Oben auf der Seite stehen der Ortsname und eine Reihe kleiner Schaltflächen, die „Chips“ genannt werden.

<img src="images/header.webp" alt="Die Kopfzeile: Ortsname, Schaltfläche Wetter für deinen Ort anzeigen, Status-Chips und Einstellungs-Chips" width="880">

*Die Kopfzeile: Ortsname und Orts-Schaltfläche (oben links), darunter die Status-Chips, rechts die Einstellungs-Chips.*

### Status-Chips

| Chip | Was er zeigt |
|---|---|
| **Davis / CumulusMX** | Die Wetterstation und die Software, die die Messwerte liefern. Nur bei der eigenen Station sichtbar. Sendet die Station ihre Messwerte direkt an die Website, steht hier nur die Station. |
| **Live** | Ob die Daten aktuell sind. Der grüne Punkt **pulsiert** nur, solange Live-Messwerte von der eigenen Wetterstation dieser Seite ankommen. Bei anderen Orten und wenn die Daten nicht erreichbar sind, **steht er still**. **Live** bedeutet frische Stationsmesswerte. **Geschätzt** bedeutet Modelldaten für einen anderen Ort. **Demodaten** bedeutet, dass keine Live-Daten erreichbar waren und Beispielwerte angezeigt werden. **Offline** bedeutet, dass die Stationsdaten lesbar sind, sich aber seit über 10 Minuten nicht geändert haben (zeigen Sie auf den Chip, um zu sehen, wann der letzte Messwert kam). Der Rand des Chips zeigt die Station: **grün**, solange eine echte Station meldet (die eigene Station oder eine nahe Station für einen anderen Ort), **rot**, wenn diese Station offline ist, und schlicht grau, wenn es keine Station gibt (Modellschätzungen). Der Punkt passt dazu: rot (und still), wenn die Station offline ist, grau, wenn die Daten eines anderen Ortes nicht erreichbar sind (**Nicht verfügbar**). |
| **Uhr** | Die aktuelle Uhrzeit am angezeigten Ort mit Zeitzone. Zeigen Sie auf die Uhr oder fokussieren Sie sie, um zwischen 12- und 24-Stunden-Anzeige zu wechseln. |
| **Erdbeben** | Das letzte Erdbeben in der Nähe (Magnitude 2,5 oder mehr, im Umkreis von 500 km, in den letzten 14 Tagen): Stärke, Entfernung und wie lange es her ist. Zeigen Sie darauf, tippen Sie darauf oder drücken Sie die Eingabetaste, um die Liste der jüngsten Beben zu sehen. Der Chip erscheint nur, solange das letzte Beben weniger als 7 Tage zurückliegt; war eine Woche lang nichts, bleibt er aus dem Weg. |

### Einstellungs-Chips

Zeigen Sie auf einen Chip (oder tippen Sie darauf, oder gehen Sie mit Tab dorthin), um seine Auswahl zu sehen, und wählen Sie eine Option. Es wird immer nur die Auswahl eines Chips angezeigt; eine Wahl, ein Tippen woanders oder Esc schließt sie. Ihre Auswahl wird in Ihrem Browser für den nächsten Besuch gespeichert.

<img src="images/header-theme-menu.webp" alt="Der Chip Design geöffnet, mit Dunkel, Hell und Auto" width="880">

*Der Chip Design mit geöffneter Auswahl.*

| Chip | Auswahl |
|---|---|
| **Temperatur** | °F oder °C. Der Regen folgt dieser Einstellung: °F zeigt Zoll, °C zeigt Millimeter. |
| **Wind** | mph, km/h oder m/s. Entfernungen folgen dieser Einstellung: mph zeigt Meilen, die anderen zeigen Kilometer. |
| **Luftdruck** | inHg oder hPa. |
| **Design** | Dunkel, Hell oder **Auto**. Auto ist tagsüber hell und nachts dunkel: Es wird bei Sonnenaufgang hell und bei Sonnenuntergang am angezeigten Ort dunkel, im selben Moment, in dem die Jetzt-Karte zwischen Tages- und Nachthimmel wechselt (zeigen Sie auf Auto für die Erklärung). Benutzen Sie die Seite gerade in diesem Moment, warten beide, bis Sie eine Weile innehalten (höchstens 10 Minuten), und blenden dann in etwa 3 Sekunden sanft vom einen Design ins andere über, statt zu springen. Der Betreiber der Seite kann Auto ausschalten und Auto auch zur Einstellung beim ersten Besuch machen (bis Sie Hell oder Dunkel wählen). Dunkle oder helle Farben: Im hellen Design zeigt die Jetzt-Karte einen Taghimmel, der dem Wetter folgt (blau bei klarem Himmel, graublau bei Bewölkung, schiefergrau bei Regen); nachts wird daraus in beiden Designs ein dunkler Nachthimmel mit weißer Schrift, Sternen, dem Mond (mit der echten Phase von heute Nacht wie in der Astronomie-Karte, südlich des Äquators auf dem Kopf) und Sternschnuppen, während die Chips und die anderen Karten hell bleiben. Geänderte Werte leuchten kurz blau auf. Beide Designs erfüllen die WCAG-AA-Kontrastrichtlinie für Text, alles bleibt also lesbar. |
| **Sprache** | English, 日本語, Español, Français, Deutsch, Italiano, Nederlands, 繁體中文, 한국어, Ελληνικά. |

**Sprachen und Einheiten.** Mit der Sprache wechseln auch die Einheiten zu denen, die dort üblich sind, wo die Sprache gesprochen wird:

| Sprache | Temperatur | Wind | Luftdruck |
|---|---|---|---|
| Englisch, Browser aus den USA | °F | mph | inHg |
| Englisch, Browser aus Großbritannien | °C | mph | hPa |
| Englisch, jeder andere Browser | °C | km/h | hPa |
| Japanisch, Chinesisch, Koreanisch | °C | m/s | hPa |
| Spanisch, Französisch, Deutsch, Italienisch, Niederländisch, Griechisch | °C | km/h | hPa |

Danach können Sie jede Einheit noch einzeln ändern. Beim ersten Besuch wählt die Seite Sprache und Einheiten nach den Einstellungen Ihres Browsers.

**Übersetzungen.** Noch nicht übersetzter Text bleibt Englisch. Das Japanische wird gerade von einer Muttersprachlerin geprüft. Die anderen Übersetzungen sind Entwürfe, die noch geprüft werden. Chinesisch wird in Langzeichen (wie in Taiwan) geschrieben.

### Hinweise des Stationsbetreibers

Manchmal erscheint unter der Kopfzeile ein kurzer Hinweis, zum Beispiel „Wartung der Seite am Sonntag von 10:00 bis 12:00“. Ein blauer Hinweis (Akzentfarbe) ist eine Information, ein bernsteinfarbener mit Warnzeichen eine Warnung. Drücken Sie **✕**, um ihn zu schließen; Ihr Browser merkt sich das, und nur ein neuer oder geänderter Hinweis erscheint wieder. Hinweise mit Endzeit verschwinden von selbst. Sie werden vom Betreiber geschrieben und nicht übersetzt.

<a id="3-seeing-the-weather-for-another-place"></a>
## 3. Das Wetter an einem anderen Ort ansehen

Sie können das Dashboard für jeden Ort der Welt anzeigen.

1. Öffnen Sie die Ortsauswahl auf eine dieser Arten:
   - Klicken Sie oben auf der Seite auf die blaue Schaltfläche **Wetter für deinen Ort anzeigen** (sie heißt **Ort ändern**, solange ein anderer Ort angezeigt wird);
   - klicken Sie auf den **Ortsnamen** selbst (die große Überschrift mit dem Pfeil ▾);
   - beim ersten Besuch nutzen Sie die blaue **Willkommensleiste** unter der Kopfzeile: **Meinen Standort verwenden** oder **Ihren Ort suchen**. Schließen Sie sie mit ✕, und sie erscheint nicht wieder; sie verschwindet auch endgültig, sobald Sie einen Ort gewählt haben.
2. Wählen Sie, wie Sie den Ort finden:
   - **Suchen:** Geben Sie den Namen eines Ortes oder einer Stadt in beliebiger Sprache ein und wählen Sie ihn aus der Liste.
   - **Meinen Standort verwenden:** Ihr Browser bittet um Erlaubnis, dann verwendet die Seite Ihre Position. Ihre genaue Position wird nie gesendet: Sie wird vorher gerundet (siehe [Abschnitt 16](#16-footer-updates-credits-and-privacy)).
   - **Zurück zur Station Fujisato:** zurück zur eigenen Station.
   - **Link kopieren:** eine Webadresse kopieren, die das Dashboard für diesen Ort öffnet. Teilen Sie sie oder legen Sie ein Lesezeichen an.

<img src="images/place-picker.webp" alt="Die Ortsauswahl geöffnet mit Suchergebnissen für „Lond“: London in England, Kanada und den USA und andere Orte" width="880">

*Einen Ort suchen: einen Teil des Namens eingeben und aus der Liste wählen.*

### Lieblingsorte speichern

- **Speichern:** Drücken Sie, während ein anderer Ort angezeigt wird, auf den **Stern** ☆ neben seinem Namen. Der Stern wird ausgefüllt und der Ort kommt in Ihre Liste. Sie können bis zu **8 Orte** speichern.
- **Öffnen:** Drücken Sie auf den Ortsnamen (oder auf **Ort ändern**) und wählen Sie einen Ort unter **Gespeicherte Orte**. Die eigene Station steht immer an erster Stelle, und ein Häkchen markiert den angezeigten Ort.
- **Reihenfolge ändern:** Ziehen Sie einen Ort am **Griff** (sechs Punkte) links davon nach oben oder unten, mit der Maus oder dem Finger. Oder drücken Sie einmal auf den Griff: In dieser Zeile erscheinen zwei Pfeiltasten, mit denen Sie den Ort schrittweise verschieben; drücken Sie zum Schluss noch einmal auf den Griff. Mit der Tastatur verwenden Sie ↑ und ↓ auf dem Griff. Die eigene Station bleibt an erster Stelle. Die Griffe erscheinen, sobald Sie zwei oder mehr Orte gespeichert haben.
- **Entfernen:** Drücken Sie auf den ausgefüllten Stern ★ neben dem Namen oder in der Liste. Nach dem Entfernen in der Liste können Sie **Rückgängig** drücken.
- **Die Station ist immer in der Liste:** Während die Station angezeigt wird, ist ihr Stern ausgefüllt. Sie kann nicht entfernt werden; ein Druck auf den Stern erklärt nur das.
- **Den Ort wählen, mit dem die Seite öffnet:** Drücken Sie unter **Gespeicherte Orte** auf die **Nadel** neben einem Ort (auch bei der Station). Ab dann öffnet die Seite mit diesem Ort, egal welchen Ort Sie zuletzt angesehen haben; die Zeile unter der Liste nennt ihn. Ein erneuter Druck auf die Nadel nimmt sie wieder weg. Ohne Nadel öffnet die Seite mit dem zuletzt angesehenen Ort. Ein geteilter Link öffnet weiterhin seinen eigenen Ort.
- **Wenn die Liste voll ist,** bittet die Seite Sie, zuerst einen Ort zu entfernen. Nichts wird von selbst entfernt.
- **Nur in diesem Browser gespeichert:** Sie brauchen kein Konto, und die Liste wird nie an den Server gesendet. Sie erscheint deshalb nicht auf Ihren anderen Geräten und geht verloren, wenn Sie die Browserdaten löschen oder ein privates Fenster verwenden. Safari kann sie auch löschen, wenn Sie Safari etwa 7 Tage lang benutzen, ohne diese Seite zu öffnen.

<img src="images/saved-places.webp" alt="Die Ortsauswahl mit drei gespeicherten Orten unter der eigenen Station und einem ausgefüllten Stern neben dem Namen London, London ist angeheftet, also öffnet die Seite mit London" width="880">

*Gespeicherte Orte: zuerst die Station, dann Ihre eigene Liste. Der Stern neben dem Namen speichert oder entfernt den angezeigten Ort. Die Nadel wählt den Ort, mit dem die Seite öffnet.*

**Was sich für einen anderen Ort ändert:**

- Die Seite merkt sich den Ort und öffnet ihn beim nächsten Besuch.
- **Ein sanfter Wechsel:** Die Überschrift zeigt kurz an, dass geladen wird, dann blendet die ganze Seite vom alten zum neuen Ort über, auch zwischen Tag- und Nachthimmel (und zwischen Hell und Dunkel, wenn Ihr Design auf Auto steht). Karten, die länger brauchen, zeigen nur ihren Titel und werden eingeblendet, sobald ihre Daten da sind. Wenn Ihr Gerät auf weniger Bewegung eingestellt ist, wechselt die Seite ohne Überblendung.
- Der Status-Chip in der Kopfzeile sagt **Geschätzt** (oder **Live**, wenn eine nahe Wetterstation die Temperatur liefert) und trägt ein bernsteinfarbenes **ⓘ**. Zeigen Sie auf den Chip, tippen Sie ihn an oder springen Sie mit Tab hin, um zu lesen, woher die Werte stammen. Das ⓘ pulsiert ein paar Mal, wenn ein Ort geöffnet wird, und steht dann still.
- **Kein Ort an genau dieser Stelle?** Ihre Position wird auf etwa 5 km gerundet und kann an der Küste deshalb im Wasser liegen. Die Seite zeigt dann den nächstgelegenen Ort, zum Beispiel „Nahe Séné“.
- **Nahe Wetterstation:** Betreibt jemand im Umkreis von 5 km um den Ort eine öffentliche Wetterstation (offen auf Windy.com geteilt), auf ähnlicher Höhe (höchstens 150 m höher oder tiefer), mit einem Messwert aus den letzten 30 Minuten, verwendet die Jetzt-Karte deren **echte Messwerte** für Temperatur, gefühlte Temperatur, Taupunkt, Luftfeuchte, heutiges Hoch und Tief (wenn die Station seit Mitternacht gemeldet hat) und die Änderung in der letzten Stunde. Der Status-Chip zeigt dann **Live**, und eine Zeile unter den Zahlen nennt die Station (mit Link zu ihrer Seite auf Windy.com), ihren Betreiber und die Entfernung, mit einem Link, um eine eigene Station hinzuzufügen. Die anderen Karten bleiben bei Modellschätzungen. Wo es keine solche Station gibt, bleibt alles geschätzt: Das ist eine Zugabe, auf die sich die Seite nicht verlässt. Auf einer Website ohne eigene Wetterstation funktioniert der Heimatort genauso.
- Einige reine Stationsangaben verschwinden: der Davis-Chip, der Windwert im 2-Sekunden-Takt, der Vorhersagesatz der Station selbst, die Sonnenscheindauer und die Softwareversion.

Jeder Punkt im Umkreis von etwa 8 km um die Station gilt als die Station selbst. Wie sich Schätzungen von Stationsmesswerten unterscheiden, steht in [Abschnitt 17](#17-station-data-and-estimated-data).

<img src="images/place-london.webp" alt="Das Dashboard zeigt London: Der Status-Chip in der Kopfzeile sagt Geschätzt und trägt ein bernsteinfarbenes Infozeichen" width="880">

*Ein anderer Ort (Londoner Innenstadt): **Geschätzt** in der Kopfzeile; das bernsteinfarbene ⓘ erklärt, was das bedeutet.*

<a id="4-now-current-conditions"></a>
## 4. Jetzt: aktuelle Bedingungen

Die große Karte oben links zeigt das Wetter in diesem Moment.

<img src="images/now-card.webp" alt="Die Jetzt-Karte bei Nacht: große Temperatur, Warn- und Ausblick-Chips, Bedingungen und Hoch-/Tief-Chips vor einem Sternenhimmel und dunklen Tannen" width="440"> <img src="images/now-card-light.webp" alt="Die Jetzt-Karte am Tag im hellen Design: sonniger Himmel mit Sonne und Tages-Mondsichel, Tannen und kahle Bäume am unteren Rand" width="440">

*Die Jetzt-Karte an einem klaren Winterabend (dunkles Design, links) und an einem sonnigen Tag (helles Design, rechts).*

- **Temperatur:** groß in der Mitte.
- **Wetteranimation:** Der Hintergrund der Karte zeigt den aktuellen Himmel, etwa Sonne, Wolken, Regen, Schnee, Nebel, Dunst, Wind oder ein Gewitter. Er folgt den echten Bedingungen und der Tageszeit. Jede Wetterlage hat ihre eigene Farbe, damit man sie auf einen Blick unterscheiden kann: goldene Sonne auf Blau bei Sonnenschein (im dunklen Design eine helle weißgoldene Sonne an einem blauen Taghimmel, der zum Horizont hin am hellsten ist, auf breiteren Bildschirmen noch etwas heller), Grau bei Bedeckung, Stahlblau bei Regen, Violett bei Gewitter, Blaugrün bei Hagel, Lavendel bei Schnee, Indigo bei Schneeregen, Cyan bei gefrierendem Regen, milchiges Grau bei Nebel (der Nebel zieht auch vor den Bäumen vorbei und liegt am Boden am dichtesten, sodass die Bäume darin verschwimmen), Sand bei Dunst, Ocker bei Staub, Orange bei Hitze und Indigo in klaren Nächten. Ein weicher Schatten hinter der Textseite hält die Zahlen lesbar, egal was der Himmel tut. Wolken, Nebel, Windstreifen, schräger Regen und fliegende Blüten oder Blätter bewegen sich in Windrichtung. Regen und Schnee folgen dem gemessenen Wind samt Böen: Bei Windstille schwebt der Schnee herab, bei leichtem Wind treibt er, und in starken Böen fliegt er fast waagerecht. Dreht der Wind, werden sie langsamer, halten an und ziehen in etwa einer halben Minute in die andere Richtung, statt schlagartig umzuschalten. Ein Wind, der um genau Nord oder Süd pendelt, lässt sie nicht hin und her springen.
  - **Sonne und Mond:** Beide folgen ihrer echten Bahn über den rechten Teil der Karte: Sie gehen links zur echten Sonnen- oder Mondaufgangszeit auf, steigen bei ihrem höchsten Stand des Tages bis an den oberen Rand des freien Himmels (im Winter früher nach Sonnenaufgang, weil die echte Wintersonne niedrig bleibt) und gehen rechts unter, indem sie unter die ferne Bodenlinie und hinter die Bäume sinken, sodass nach dem Untergang nichts mehr von ihnen zu sehen ist (südlich des Äquators umgekehrt, so wie der Himmel dort aussieht). Die Sonne ist nahe dem Horizont schwächer und orangener. Der Mond zeigt die echte Phase von heute Nacht, und eine schmale Sichel leuchtet nachts hell weiß; steht er am Tag am Himmel, ist nur sein beleuchteter Teil zu sehen, wie am echten Himmel (im hellen Design ist der beleuchtete Teil leuchtend weiß und der Rest des Mondes als blasser grauer Kreis zu sehen, sodass die Phase auch am blassen Himmel gut erkennbar ist; er zieht wie die Sonne hinter Wolken vorbei). Sie ziehen wie hinter einer Wolke hinter den Chips der Jetzt-Karte vorbei stehen aber nie hinter einer Textzeile: Würde eine Zeile eine tiefe Sonne oder einen tiefen Mond verdecken, rücken sie ein Stück weiter auf ihrer Bahn oder knapp über den Text, damit sie sichtbar bleiben und der Text lesbar. Die Sonne hält auch Abstand zum Mond.
  - **Sonnenauf- und -untergang:** Etwa eine Stunde vor Sonnenuntergang färbt sich der Horizont hinter den Bäumen golden, dann orangerosa, wenn die Sonne ihn berührt, und in der Dämmerung violett, während die Sterne einer nach dem anderen erscheinen; der Sonnenaufgang ist dasselbe umgekehrt. Wolken, Nebel und Gewitter verdecken die Farben, wie in Wirklichkeit.
  - **Die Landschaft am unteren Rand:** eine Winterwaldszene, das ganze Jahr unter den Hoch-/Tief-Chips zu sehen: ein dunstiger Tannenwald in der Ferne, welliger Boden und unten rechts eine Gruppe hoher Tannen mit drei kleinen Laubbäumen zu ihren Füßen (eine Kirsche, ein Fächerahorn und ein Ginkgo), passend zu den Tannen bemessen und unter den Hoch-/Tief-Chips gehalten, damit sie nie mit dem Wetter konkurrieren. Auf breiten Bildschirmen ragen die hohen Tannen in die leere rechte Seite der Karte; vom Text der Karte bleiben sie in jeder Sprache und Schriftgröße fern (auf Smartphones sind sie klein). Der Boden folgt dem Wetter: ein sanfter Glanz bei Regen, ein silberner Rand bei Frost.
  - **Die Jahreszeiten:** Dieselbe Szene ändert sich mit der Jahreszeit am angezeigten Ort (südlich des Äquators umgekehrt; in den Tropen sieht es immer nach Sommer aus):
    - **Frühling:** frischgrüner Boden mit Gras, die Kirsche in blasser Sakura-Blüte mit durchscheinenden dunklen Ästen, Ahorn und Ginkgo in frischem Grün, und an trockenen, windigen Tagen wehen Blütenblätter über die Karte.
    - **Sommer:** tiefgrüner Boden mit Gras, die kleinen Bäume in vollem Laub, ein blaugrüner Dunst über dem fernen Wald und in warmen, feuchten, windstillen Nächten ein paar Glühwürmchen, die über dem Boden blinken.
    - **Herbst:** goldbrauner Boden, der Ahorn tiefrot, der Ginkgo golden und die Kirsche orangebraun, einige ferne Bäume färben sich bernsteinfarben und rot, und an trockenen, windigen Tagen wehen Blätter vorbei.
    - **Winter:** kahler graubrauner Boden und kahle kleine Bäume, mit Frost und Schnee, wenn es sie gibt.
    Um jederzeit jede Jahreszeit zu sehen, fügen Sie `?season=spring` (oder `summer`, `autumn`, `winter`) an die Adresse der Seite an; das Symbol im Browser-Tab folgt derselben Einstellung. Mit eingeschalteter Einstellung „Bewegung reduzieren“ gibt es keine Blüten, Blätter oder Glühwürmchen. Die Hoch-/Tief-Chips haben einen deckenden Hintergrund, damit die Bäume dahinter ihren Text nie schwer lesbar machen.
  - **Schnee am Boden**: Der Boden wird zu weißen Schneewehen, die umso höher sind, je mehr Schnee liegt, und Schneehaufen liegen auf den Tannen und entlang der kahlen Äste der kleinen Bäume. Die genaue Höhe steht in der Zeile „Schnee am Boden“. Die Chips der Jetzt-Karte bekommen dann ebenfalls einen deckenden Hintergrund, damit die Szene dahinter ihren Text nie schwer lesbar macht. Fallender Schnee ist dichter als Regen.
  - **Frost:** Bei Frost (Reif, Schnee, gefrierender Regen oder 0 °C / 32 °F und darunter) wachsen feine Eiskristalle von den Rändern der Karte herein, wie Eisblumen an einem Fenster: in unregelmäßigen Flecken, in den Ecken am dichtesten, bei jedem Öffnen der Seite etwas anders und nie über dem Text der Karte.
  - **Vorschau der Animationen:** Klicken Sie auf die kleine Schaltfläche **preview** neben dem Titel und wählen Sie ein Aussehen, etwa *Starker Regen* oder *Schneesturm*. Die Zeile unter der Temperatur zeigt „(preview)“, solange eine läuft. Wählen Sie **Aktuelles Wetter**, um zum echten Wetter zurückzukehren.
- **Bedingungen jetzt:** eine kurze Beschreibung dessen, was gerade passiert, aus den Messwerten abgeleitet, etwa „Teils sonnig · Windig“ oder „Leichter Regen · 0.05 in/h“. Sie beschreibt die Gegenwart, nicht die Vorhersage; der Vorhersagesatz der Station steht unter **Vorhersage und Radar**. Schnee kann den Regenmesser der Station verstopfen. Deshalb zählen Regen oder Schnee auch, wenn die minutengenaue Vorhersage (der Chip „Es schneit“) oder in Japan die nahen Regen- und Schneemesser der JMA Niederschlag zeigen; die Menge pro Stunde fehlt dann, weil nur der eigene Messer der Station sie liefert. An kalten Tagen zeigt sie in den ersten Sekunden nach dem Öffnen der Seite „—“ und einen bedeckten Himmel, während diese Quellen abgefragt werden, damit nie erst Sonne und dann Schnee erscheint.
- **Gefühlt:** wie warm oder kalt es sich anfühlt. Bei Kälte und Wind wird der Windchill verwendet, bei Hitze und Feuchte der Hitzeindex.
- **Taupunkt und Luftfeuchte.**
- **Wolkenuntergrenze:** eine Schätzung, wie hoch die Unterseite der Wolken liegt, berechnet aus Temperatur und Taupunkt (etwa 400 Fuß bzw. 120 m höher pro 1 °C Unterschied), dieselbe Regel, die die Software CumulusMX der Station verwendet. Am zuverlässigsten ist sie für die Schönwetter-Quellwolken eines sonnigen Tages, und sie ist keine Messung; zeigen Sie darauf für diese Erklärung. Sie wird in Fuß angezeigt, wenn der Wind in mph steht, sonst in Metern.
- **Schnee am Boden** (nur solange Schnee liegt): eine kleine Zeile mit einer Schneeflocke, zum Beispiel „Schnee am Boden 42 cm“ (in Zoll bei °F). Die Angabe stammt von der nächstgelegenen Station des Japanischen Wetterdienstes (JMA), die die Schneehöhe misst; zeigen Sie darauf oder tippen Sie darauf, um zu sehen, welche Station, wie weit entfernt, den Neuschnee der letzten 24 Stunden und die normale Schneehöhe für heute. Solange Schnee liegt, wird die Landschaft am unteren Rand der Karte weiß, mit umso höheren Schneewehen, je mehr Schnee liegt (siehe Wetteranimation oben). Außerhalb Japans stammt die Schneehöhe aus anderen Quellen: siehe [Regen und Schnee](#8-rain-and-snow).
- **Hoch, Tief und Tendenz:** die höchste und tiefste Temperatur des Tages und wie stark sich die Temperatur **in der letzten Stunde** verändert hat (zum Beispiel −3,0°/h nach einem plötzlichen Rückgang). Zeigen Sie auf die Tendenz oder tippen Sie darauf für diese Erklärung. Kurz nach dem Öffnen der Seite, bevor der Verlauf geladen ist, zeigt sie stattdessen die durchschnittliche stündliche Änderung der Station über die letzten 3 Stunden; der Tooltip sagt das dann.

<img src="images/now-card-snow.webp" alt="Die Jetzt-Karte mit Schnee am Boden: weiße Schneewehen, Schnee auf den Tannen und die Zeile Schnee am Boden 42 cm" width="440">

*Mit liegendem Schnee (hier die Vorschau `?snowdemo=1`): die Zeile „Schnee am Boden“ und eine weiße Landschaft.*

### Warnungen

Amtliche Unwetterwarnungen und Hinweise erscheinen als Streifen unter der Temperatur:
- **Eigene Station:** Die Warnungen stammen vom Japanischen Wetterdienst (JMA). (Eine außerhalb Japans installierte Station verwendet stattdessen Xweather.)
- **Anderer Ort:** Die Warnungen stammen von Xweather, für die Länder, die es abdeckt. Wo es keinen Dienst gibt, steht im Streifen „Für dieses Land gibt es keinen Warndienst“.
- **Ort in Japan:** Auch hier kommen die Warnungen direkt von der JMA; Xweather ist die Reserve. Einige große Städte wie Nagano teilt die JMA in Gebiete auf; bei einer Warnung für nur ein Gebiet steht „nur für …“.
- **USA:** Für eine Station oder einen Ort in den USA oder ihren Außengebieten kommen die Warnungen direkt vom US-Wetterdienst (NWS) und werden jede Minute geprüft. Xweather dient als Reserve.
- **Europa:** Hat die Website keinen Xweather-Schlüssel oder antwortet Xweather nicht, kommen die Warnungen von MeteoAlarm, dem gemeinsamen Dienst von 39 europäischen Wetterdiensten, und werden alle paar Minuten geprüft. Gelb, Orange und Rot sind die drei Stufen. Der amtliche Text wird unverändert gezeigt: in Ihrer Sprache, wenn der Dienst sie anbietet, sonst auf Englisch oder in der Landessprache.

Zeigen Sie auf den Streifen für eine kurze Zusammenfassung. Klicken Sie auf seine Schaltfläche für alle Einzelheiten. Klicken Sie daneben oder drücken Sie Esc, um sie zu schließen.

Wenn der Warndienst nicht mehr antwortet, sagt die Leiste, seit wann die Warnungen nicht bestätigt sind. Ein altes „Keine Warnungen“ wird nie als aktuell angezeigt.

#### Dringende Warnungen

Gilt am gezeigten Ort eine lebensbedrohliche Warnung, erscheint über den Karten ein rotes Banner. Es nennt die Gefahr, ihre Dauer und was jetzt zu tun ist. **Was zu tun ist** öffnet weitere Hinweise, **Amtliche Seite** die Seite der Behörde. Der Pfeil in der Ecke klappt das Banner auf eine Zeile ein, schließen lässt es sich aber nicht, solange die Warnung gilt. Bei einer neuen oder stärkeren Warnung öffnet es sich wieder.

<img src="images/urgent-banner.webp" alt="Das rote Banner einer Tornadowarnung mit der verbleibenden Zeit und dem Hinweis, sofort Schutz zu suchen" width="600">

*Das dringende Banner (eine Vorschau, keine echte Warnung).*

- **Japan:** Warnungen der Stufen 4 und 5.
- **USA:** Warnungen vor Tornado, extremem Wind, Tsunami, Hurrikan (Taifun) und Sturmflut sowie Evakuierungsanordnungen; Sturzfluten und schwere Gewitter nur, wenn der US-Wetterdienst sie als besonders gefährlich kennzeichnet.
- **Anderswo:** Warnungen, die als „extrem“ oder als Notfall gekennzeichnet sind. In Europa sind das die roten Warnungen. Sie kommen oft einen Tag im Voraus: Bis die Warnung beginnt, rät das Banner, sich vorzubereiten.

Wird das Banner braun, konnte die Warnung seit einigen Minuten nicht bestätigt werden: Gehen Sie davon aus, dass sie noch gilt, und prüfen Sie lokale Medien. **Diese Seite hilft nur, solange sie geöffnet ist, und kann Sie nicht wecken. Verlassen Sie sich nicht allein darauf:** Lassen Sie die Notfallwarnungen Ihres Telefons eingeschaltet.

### Ausblick-Chips

Eine Reihe von Chips gibt kurzfristige Aussichten. Sie erscheinen nur, wenn es etwas zu zeigen gibt.

| Chip | Was er zeigt |
|---|---|
| **Waldbrand** (nur USA) | Der nächste gemeldete Waldbrand, wenn einer in der Nähe des angezeigten Orts ist, zum Beispiel „Waldbrand in 18 km Entfernung · 2.400 Acres · zu 35 % eingedämmt“. Gezählt werden Brände ab 100 Acres (40 ha) im Umkreis von 50 km sowie Brände ab 10 Acres (4 ha) oder noch ohne Größenangabe im Umkreis von 15 km. Klicken oder tippen Sie für die Liste mit Richtung, letztem amtlichem Bericht und einem Link zur amtlichen Feuer- und Rauchkarte. Kleine Brände, geplante Feuer, vollständig eingedämmte Brände und Brände ohne amtlichen Bericht in den letzten 7 Tagen fehlen. Die Entfernung gilt bis zum Ausbruchsort, der Rand kann näher sein. Die Liste kann Stunden hinterherhinken: Folgen Sie immer den örtlichen Behörden. |
| **Regen** | Ob es gerade regnet und ob in der nächsten Stunde oder den nächsten Stunden Regen oder Schnee erwartet wird. Ist Regen in der Nähe, wird eine minutengenaue Vorhersage verwendet. |
| **Luftqualität** | Der aktuelle Luftqualitätsindex und seine Stufe. Klicken oder tippen Sie darauf für eine Karte der Umgebung des angezeigten Ortes (etwa 240 km breit), die ohne Scrollen auf den Bildschirm passt (auf breiten Bildschirmen steht die Legende neben der Karte; auf Smartphones ist die Legende kürzer, und nur Ihre aktuelle Stufe zeigt ihren Rat): Die Farben sind der modellierte US-Luftqualitätsindex, und eine Legende darunter erklärt jede Farbe in Worten (Gut, Mäßig … Gefährlich), mit ihrem Zahlenbereich und was sie für den Aufenthalt im Freien bedeutet. Ihre Stufe ist hervorgehoben, ein Punkt markiert den Ort, und eine Maßstabsleiste zeigt 50 km (oder 30 Meilen). Die Karte ist eine Modellschätzung, die alle paar Stunden erneuert wird; jede Farbe ist ein Mittel über ein großes Gebiet, daher kann die Luft direkt an einer belebten Straße oder einem Feuer schlechter sein als angezeigt. Für einen anderen Ort als die eigene Station stammt die Zahl auf dem Chip von Open-Meteo und die Karte von Xweather, und das Fenster sagt das, weil die beiden etwas voneinander abweichen können. |
| **Blitze** | Der nächste Blitzeinschlag im Umkreis von 50 km (etwa 30 Meilen) in den letzten 5 Minuten. Die Entfernung wird in ganzen Meilen oder Kilometern mit Richtung angezeigt, zum Beispiel „Blitz 13 mi NO“; näher als 1 Meile (bzw. 1 km) heißt es „Blitz unter 1 mi“ (bzw. „unter 1 km“). Gibt es keinen, zeigt der Chip „Kein Blitz im Umkreis von 50 km“, bzw. „im Umkreis von etwa 30 mi“, wenn Meilen gewählt sind. Bei einem Einschlag nennt er auch, wie viele es in diesen 5 Minuten waren, zum Beispiel „Blitz 13 mi NO · 23 in 5 min“ (der Tooltip ergänzt, wie viele Wolke-Erde-Blitze waren). Geprüft wird nur, wenn Gewitter möglich sind. |
| **Blitzsummen** (nur eigene Station) | Vom ersten Einschlag des Tages bis Mitternacht: „Blitze: 140 in der letzten Stunde · 312 heute“, oder „Blitze heute: 312 · letzter um 15:42“, sobald die letzte Stunde ruhig war. Einschläge im Umkreis von 50 km werden bei Prüfungen alle 4–5 Minuten gezählt, solange Gewitter möglich sind (von der Seite und, wenn niemand die Seite geöffnet hat, von einem Task auf dem Server). Blitze außerhalb dieser Zeiten werden nicht gezählt, die tatsächliche Zahl kann also höher sein; der Tooltip sagt, wann die Zählung begann. Jeder Einschlag wird zudem für spätere Auswertungen gespeichert. **Klicken oder tippen Sie auf diesen Chip (▾) für die Blitzkarte:** die heutigen Einschläge rund um die Station, mit der Station in der Mitte, Ringen bei 10, 25 und 50 km (5, 15 und 30 mi bei Meilen) und N, O, S, W. Jeder Punkt ist ein Einschlag in seiner echten Entfernung und Richtung. Große Punkte mit Ring stammen aus den letzten 15 Minuten, mittlere aus der letzten Stunde, kleine graue von früher am Tag, sodass Sie ein Gewitter wandern sehen. Gefüllte Punkte trafen den Boden; hohle Ringe blieben in der Wolke. Zeigen Sie auf einen Punkt oder tippen Sie ihn an (oder nutzen Sie ← → auf der Karte), um Zeit, Entfernung und Richtung zu sehen. Unter der Karte: Einschläge pro Stunde, eine Legende und eine Zusammenfassung (Summe, nächster Einschlag, stärkste Stunde). Schließen mit ✕, Esc oder einem Klick daneben. **Frühere Blitze:** Die Schaltflächen oben wechseln zwischen **Heute**, **Gestern**, **7 Tage**, **30 Tage** und einem **Kalender**. Der Kalender zeigt einen Monat (‹ › für andere Monate); Tage mit Blitzen sind orange getönt (dunkler = mehr) und zeigen ihre Anzahl. Tippen Sie auf einen Tag für seine Karte (‹ › springt dann zum Vor- oder Folgetag) oder auf **Ganzen Monat auf der Karte zeigen**. Bei vergangenen Zeiträumen sind die Punkte nach der Zeit gefärbt, von Blauviolett (früheste) über Cyan und Grün bis Gelb (späteste), damit Sie sehen, in welche Richtung ein Gewitter zog. Bei mehr als 1.500 Einschlägen wechselt die Karte zu einer **Dichte**-Ansicht: Quadrate von 2,5 km (1,5 mi), dunkler oder heller, je mehr Einschläge dort fielen (die Legende nennt die Zahlen); **Punkte \| Dichte** schaltet zurück, wenn möglich. Zeigen Sie auf ein Quadrat oder tippen Sie es an für seine Anzahl. **▶ Abspielen** spielt den Zeitraum in etwa 20 Sekunden ab: Jeder Einschlag erscheint groß und schrumpft dann, sodass Sie das Gewitter wandern sehen; ziehen Sie den Schieberegler, um zu jeder Zeit zu springen. Die Zusammenfassung ergänzt ein kleines Richtungsdiagramm (wo die meisten Einschläge lagen), wie viele innerhalb jedes Rings fielen und an einem einzelnen Tag, wohin das Gewitter zog. Ein Hinweis sagt, wie vollständig das Protokoll ist: Bevor der minütliche Task eingerichtet war, wurden Einschläge nur gezählt, solange jemand die Seite geöffnet hatte, und der Hinweis sagt auch, wenn der Task während eines Teils des Zeitraums nicht lief. Der Kartenhintergrund zeigt die Küstenlinie (blau), Präfektur- oder Landesgrenzen (gestrichelt) und Orte, in Ihrer Sprache, wo OpenStreetMap den Namen hat („Kartendaten © OpenStreetMap-Mitwirkende“). |
| **Straßen** | Eine Vorhersage des Straßenzustands (trocken, nass, Schnee, Eis usw.). Nur bei der eigenen Station und nur an kalten oder winterlichen Tagen: bei 6 °C (43 °F) oder kälter, mit Schnee, Schneeregen oder gefrierendem Regen in den nächsten 12 Stunden, einem Winterhinweis der JMA oder nachdem die letzte Vorhersage glatte Straßen oder eine Fahrbahn von 3 °C oder kälter zeigte. An milden Tagen wird der Chip nicht angezeigt (und keine Straßenvorhersage abgerufen, was Xweather-Kontingent spart). Klicken oder tippen Sie auf den Chip für die nächsten 24 Stunden: ein farbiger Streifen des Straßenzustands Stunde für Stunde, die Linie der Fahrbahntemperatur mit markiertem Gefrierpunkt und eine Legende; zeigen Sie auf den Streifen (oder tippen Sie ihn an, oder nutzen Sie die Pfeiltasten), um jede Stunde abzulesen. Bei einer Station in Japan verlinkt er auch auf die Karte der JMA zu Schneehöhe und Schneefall. Eine Straßenzustandskarte gibt es nicht: Kein Dienst bietet eine für Japan an. |
| **Meteorstrom** | Nachts, solange ein Meteorstrom am angezeigten Ort aktiv und von dieser Erdhalbkugel aus sichtbar ist, zum Beispiel „Geminiden heute Nacht · ~9/h“ oder „… Maximum heute Nacht“. Die Zahl ist eine grobe Anzahl pro Stunde von einem dunklen Ort aus, geringer abseits der Maximumsnacht. Zeigen Sie darauf für die Helligkeit des Mondes, ob Wolken stören, und Tipps zum jeweiligen Strom. In klaren Nächten zieht ab und zu auch eine Sternschnuppe über den Himmel der Karte. |

<img src="images/air-quality-map.webp" alt="Das Luftqualitätsfenster: eine Karte rund um die Station, nach Luftqualität gefärbt, mit einer Legende von Gut bis Gefährlich" width="600">

*Die Luftqualitätskarte, geöffnet über den Chip Luftqualität.*

<img src="images/road-popup.webp" alt="Das Straßenfenster: ein nach Straßenzustand gefärbter Streifen für die nächsten 24 Stunden und eine Linie der Fahrbahntemperatur" width="360"> <img src="images/lightning-map.webp" alt="Die Blitzkarte für einen Tag: Punkte rund um die Station nach Entfernung und Richtung, Einschläge pro Stunde und eine Zusammenfassung" width="360">

*Links: die Straßenvorhersage für die nächsten 24 Stunden, über den Chip Straßen. Rechts: die Blitzkarte eines vergangenen Tages, über den Kalender geöffnet.*

<a id="5-forecast-and-radar"></a>
## 5. Vorhersage und Radar

- **Stationsvorhersage:** ein Satz aus der eigenen Vorhersage der Wetterstation. Nur bei der eigenen Station.
- **Stündlich / 5 Tage / 2 Wochen:** Der Umschalter oben rechts (neben dem Vorhersagesatz der Station oder bei einem anderen Ort in der Titelzeile) wählt die Ansicht. Die Seite öffnet immer mit **5 Tage**.
- **Stündlich:** der Rest von heute und die nächsten zwei ganzen Tage in einem Diagramm (daher gibt es immer drei Tagesschaltflächen, auch kurz nach Mitternacht), auf dem Computer jeweils ein Tag (auf dem Smartphone etwa 8 Stunden). Das Radar ist in dieser Ansicht ausgeblendet, und das Diagramm nutzt seinen Platz.
  - **Oben:** die Temperaturlinie. **Mitte:** Balken für die Wahrscheinlichkeit von Regen oder Schnee, nur wenn es eine gibt. Die **Höhe** des Balkens ist die Wahrscheinlichkeit; sein **Muster** zeigt die Art (Regen schlicht blau, Niesel gepunktet, Schnee weiß mit kleinen Schneeflocken in der Mitte (im hellen Design mit grauem Rand), Schneeregen oder winterlicher Mix gestreift, gefrierender Regen eisig mit Rand, Gewitter mit kleinem Blitz, Hagel mit Körnern); seine **Tönung** zeigt die Menge (blasser = leicht, dunkler = stark). Die Legende nennt nur die sichtbaren Arten. **Unten:** Wind (durchgezogen) und Böen (gestrichelt), mit Windgeschwindigkeit und Einheit (zum Beispiel „10 mph“) und alle 3 Stunden einem kleinen Pfeil, der in die Richtung zeigt, in die der Wind weht.
  - Die Nacht ist schattiert, Sonnenauf- und -untergang sind mit ihren Zeiten markiert. Die erste Stunde heißt **Jetzt**.
  - **Navigieren:** **Heute / Morgen / …** springen zu einem Tag, und der angezeigte Tag bleibt hervorgehoben. Sie können auch seitlich wischen oder scrollen.
  - **Eine Stunde ablesen:** Zeigen Sie darauf (oder tippen Sie auf dem Smartphone), und Wetter, Temperatur, Regenwahrscheinlichkeit, Menge und Wind erscheinen oben rechts. Erneut tippen gibt sie frei. Mit der Tastatur: Klicken Sie ins Diagramm und nutzen Sie ← → (Pos1 / Ende für die erste und letzte Stunde, Esc zum Aufheben).
- **5-Tage-Vorhersage:** eine Kachel pro Tag mit Symbol, Hoch und Tief und der Wahrscheinlichkeit von Regen oder Schnee.
- **2-Wochen-Vorhersage:** 14 Kacheln in zwei Reihen zu sieben, eine Woche pro Reihe, mit Tag und Datum, Symbol, Hoch und Tief, dem Wetter in Worten, der Wahrscheinlichkeit von Regen oder Schnee und der erwarteten Menge. Das Radar ist in dieser Ansicht ausgeblendet (es zeigt, was jetzt passiert, nicht in zwei Wochen; wechseln Sie zurück zu **5 Tage**, um es zu sehen), und die Kacheln nutzen seinen Platz, sodass die Karte gleich groß bleibt. Wenn Sie hier die Stunden eines Tages öffnen, klappt Woche 2 weg, bis Sie sie schließen. Auf dem Smartphone wird daraus eine Liste, eine Zeile pro Tag, mit einem farbigen Balken vom Tief zum Hoch des Tages, damit Sie Tage auf einen Blick vergleichen können. Die zweite Woche steht unter „Woche 2 · weniger sicher“: So weit im Voraus ändern sich Vorhersagen oft.
  - Zeigen Sie auf eine Kachel für Einzelheiten: das Wetter in Worten, Niederschlagswahrscheinlichkeit, Mengen und Schneefall.
  - **Klicken Sie auf einen Tag, um seine Stunden zu sehen** (die ersten drei Tage, mit einem kleinen Pfeil markiert). Ein stündliches Diagramm dieses Tages öffnet sich über dem Radar, im selben Stil wie die Ansicht **Stündlich**: Temperatur, Wahrscheinlichkeit von Regen oder Schnee, Wind mit Richtungspfeilen, Nachtschattierung und Sonnenauf-/untergang. Zeigen Sie auf eine Stunde (oder tippen Sie), um ihre Werte über dem Diagramm abzulesen. Schließen mit ✕, einem erneuten Klick auf den Tag oder Esc.
- **Radar:** wo es gerade regnet oder schneit, mit dem angezeigten Ort auf der Karte markiert. Regen ist grün (bei starkem Regen gelb und rot), Schnee blau und eine Mischung aus beidem rosa. Alle 10 Minuten kommt ein neues Bild. Drücken Sie ▶, um die letzten 2 Stunden abzuspielen, oder verschieben Sie den Zeitregler; **+** und **−** ändern den Ausschnitt. Die Ortsnamen stehen in der gewählten Sprache. Die Karte lässt sich nicht verschieben: Wenn Sie es versuchen, erscheint ein Link zum selben Gebiet auf Windy.com. Wird stattdessen eine Karte von Windy.com angezeigt, hat die Website keinen Xweather-Schlüssel oder ihre Radarbilder für heute aufgebraucht.

<img src="images/forecast-5days.webp" alt="Die Vorhersagekarte in der Ansicht 5 Tage: fünf Tageskacheln über der Radarkarte" width="440"> <img src="images/forecast-hourly.webp" alt="Die Vorhersagekarte in der Ansicht Stündlich: Temperaturlinie, Balken für Regen- oder Schneewahrscheinlichkeit und Wind am unteren Rand" width="440">

*Links: **5 Tage** mit dem Radar. Rechts: **Stündlich**.*

<img src="images/forecast-2weeks.webp" alt="Die Vorhersagekarte in der Ansicht 2 Wochen: zwei Reihen mit je sieben Tageskacheln, die zweite unter Woche 2 weniger sicher" width="440">

***2 Wochen**: Die zweite Woche hat gestrichelte Umrisse, weil sie weniger sicher ist.*

<a id="6-wind"></a>
## 6. Wind

Die Windkarte hat zwei Kompass-Stile. Wählen Sie mit dem Umschalter **Modern** / **Einfach** oben rechts auf der Karte; der gewählte Stil ist hervorgehoben. Ihre Wahl wird gespeichert.

<img src="images/wind-modern.webp" alt="Die Windkarte im Stil Modern: Geschwindigkeit in der Mitte des Zifferblatts, ein Dreieck auf dem Ring, Böe und Mittel darunter" width="300"> <img src="images/wind-simple.webp" alt="Die Windkarte im Stil Einfach: eine Nadel auf dem Zifferblatt, Jetzt, Mittel und Böe darunter" width="300">

*Links: Stil Modern. Rechts: Stil Einfach.*

Beide nutzen dasselbe Zifferblatt: einen Ring aus Teilstrichen (alle 5°, länger alle 30°, am längsten an den vier Hauptrichtungen), mit N (rot), E, S und W und kleiner NE, SE, SW und NW innerhalb des Rings. Bei der eigenen Station zeigt ein weiches Band auf dem Ring, wie weit die Windrichtung in den letzten 10 Minuten geschwankt hat: schmal bei stetigem Wind, breit, wenn er ständig dreht (zeigen Sie darauf für den genauen Bereich). Es ist dort am hellsten, woher der Wind in diesen 10 Minuten meist kam, verblasst zu beiden Enden hin und hat dieselbe Farbe wie die Windgeschwindigkeit: blau bei schwachem Wind, dann grün, gelb, orange und rot, je stärker er wird. Bei Windstille ist es ausgeblendet, ebenso für andere Orte, die diesen Wert nicht haben.

### Stil Modern

- **Mitte des Kompasses:** die aktuelle Windgeschwindigkeit in großen Ziffern, nach Stärke gefärbt, darunter die Einheit und die Windrichtung als Himmelsrichtung und in Grad (z. B. „NW 309°“).
- **Dreieck auf dem Ring:** zeigt vom Rand zur Mitte, in die Richtung, in die der Wind weht. Es bewegt sich sanft, wenn die Richtung wechselt, und hinterlässt eine kurze verblassende Spur.
- **Unter dem Kompass:** **Böe**, **Mittel** und **Windchill**.
  - Der Windchill zeigt, wie kalt sich die Luft im Wind anfühlt.
  - Er erscheint nur, wenn die Luft 10 °C (50 °F) oder kälter ist und etwas Wind weht (etwa 5 km/h / 3 mph oder mehr), weil er nur dann etwas aussagt. Sonst ist das Feld ausgeblendet.

### Stil Einfach

- Eine Nadel zeigt, woher der Wind kommt, mit einem Punkt auf dem Ring.
- Unter dem Kompass: **Jetzt** (bei der eigenen Station alle 2 Sekunden aktualisiert), **Mittel** und **Böe**, dazu die aktuelle Windrichtung als Himmelsrichtung und in Grad (z. B. „NW • 315°“) neben der Beaufort-Stärke. Beide Stile halten die Karte gleich hoch, ein Wechsel verschiebt die Seite also nicht.

### In beiden Stilen

- **Farben:** Windgeschwindigkeiten sind nach Stärke gefärbt: blau (schwach), grün, gelb, orange, rot (stürmisch oder mehr).
- **Stärkste Böe heute:** die stärkste Böe seit Mitternacht und ihre Uhrzeit.
- **Windweg heute:** wie weit der Wind heute „gereist“ ist (mittlere Geschwindigkeit × Zeit).
- **Beaufort:** die Beaufort-Stärke und ihr Name, etwa „4 · Mäßige Brise“, nach dem mittleren Wind.

<a id="7-barometer"></a>
## 7. Barometer

<img src="images/barometer.webp" alt="Die Barometerkarte: 995,6 hPa mit gelbem Badge Fallend (−6,4 in 3 h), ein Diagramm der letzten 12 Stunden, 12-h-Tief und -Hoch und der Balken Letzte 12 Monate von 989,5 (2. Mai) bis 1034,2 (2. Dez.) mit der heutigen Spanne in Blau und einer Linie „Jetzt 995,6“" width="300">

*Das Barometer mit seinem 12-Stunden-Diagramm und dem Balken der letzten 12 Monate, an einem Tag mit schnell fallendem Druck.*

- **Luftdruck:** der aktuelle Druck. Daneben ein Tendenzwort (*Steigend*, *Gleichbleibend* oder *Fallend*) mit Pfeil und darunter, wie stark sich der Druck in den letzten 3 Stunden geändert hat, zum Beispiel „+0.04 in 3 h“ (Meteorologen verwenden diese 3-Stunden-Änderung). Gleichbleibend heißt weniger als etwa 0,5 hPa (0,015 inHg) in 3 Stunden. Die Tendenz steht in einem Badge: in der Akzentfarbe getönt, wenn der Druck steigt, und gelb, wenn er schnell fällt (3,6 hPa, etwa 0,11 inHg, oder mehr in 3 Stunden), was oft stürmischem Wetter vorausgeht.
- **Diagramm der letzten 12 Stunden:** Es füllt die Karte. Eine gepunktete Linie markiert den Zeitpunkt vor 3 Stunden, von dem aus die obige Änderung gemessen wird.
- **12-h-Tief und 12-h-Hoch** unter dem Diagramm.
- **Letzte 12 Monate** (nur eigene Station): ein Balken vom tiefsten bis zum höchsten Luftdruck der letzten 12 Monate, mit *Tief* und *Hoch*, Wert und Datum unter den Enden. Der graue Balken ist die 12-Monats-Spanne, der schmale blaue Streifen darin die heutige Spanne und die senkrechte Linie mit *Jetzt* (und dem Wert) der aktuelle Druck, so sehen Sie auf einen Blick, ob der Druck heute ungewöhnlich hoch oder tief ist. Nahe an einem Ende steht *Nahe am Höchstwert* oder *Nahe am Tiefstwert*; geht der heutige Wert über das 12-Monats-Hoch oder -Tief hinaus, steht in einem Badge *Heute neuer Höchstwert* oder *Heute neuer Tiefstwert*, und das Datum an diesem Ende wird zu „Heute“. Zeigen Sie auf den Balken oder tippen Sie ihn an, um eine Erklärung zu sehen. Für andere Orte wird er nicht gezeigt, weil das Wettermodell keinen Luftdruckverlauf hat.
- **Was das bedeutet:** Fallender Druck kündigt oft unbeständiges Wetter an, steigender Druck oft Aufklaren.

<a id="8-rain-and-snow"></a>
## 8. Regen und Schnee

<img src="images/rain.webp" alt="Die Karte Regen an einem gewöhnlichen Tag: heutiger Regen, Intensität, Monats- und Jahressummen und ein Balken für jeden der letzten 7 Tage" width="300"> <img src="images/rain-snow.webp" alt="Dieselbe Karte im Winter mit dem Umschalter Regen | Schnee auf Schnee: ein Hinweis Regenmesser evtl. durch Schnee verstopft, Schneehöhe, Neuschnee und ein Balken pro Stunde" width="300">

*Links: ein gewöhnlicher Tag, an dem die Karte nur „Regen“ heißt. Rechts: im Winter mit liegendem Schnee (die Vorschau `?snowdemo=1`).*

- **Heute:** der Regen seit Mitternacht.
- **Intensität:** wie stark es gerade regnet, pro Stunde.
- **Höchste Intensität heute:** die stärkste Intensität des Tages und wann.
- **Diesen Monat und dieses Jahr:** Regensummen.
- **Letzte 7 Tage:** ein Balken für jeden der letzten sieben Tage (heute rechts, fett), damit Sie auf einen Blick sehen, ob die Woche nass oder trocken war, mit der Wochensumme darüber. Ein trockener Tag zeigt eine schwache Linie. Zeigen Sie auf einen Balken für Datum und Menge. Auf einem schmalen Bildschirm mit großer Schrift werden die Tagesnamen auf einen Buchstaben gekürzt.
- **Regen | Schnee:** Solange es Schnee gibt, heißt die Karte „Regen und Schnee“ und hat oben rechts diesen Umschalter, wie die Windkarte. Sie öffnet mit Schnee, solange Schnee liegt, sonst mit Regen. Ihre Wahl wird in diesem Browser gemerkt. Die Karte bleibt auf beiden Seiten gleich hoch.
- **Regenmesser evtl. durch Schnee verstopft** (eigene Station in Japan): Der Regenmesser einer Station verstopft mit Schnee und misst dann zu wenig. Der nahe Regenmesser der JMA ist beheizt, schmilzt also den Schnee und misst weiter. Hat er heute deutlich mehr gemessen als unserer (mindestens 1 mm, und unserer weniger als die Hälfte), während es schneit oder nahe dem Gefrierpunkt ist, sagt ein bernsteinfarbener Hinweis das und nennt den Wert der JMA. Zeigen Sie darauf oder tippen Sie darauf für beide Zahlen. Er behauptet nie sicher, dass der Messer verstopft ist: Auch ein örtlicher Schauer kann einen Unterschied verursachen.
- **Schnee** (in Japan, nur im Winter, solange Schnee liegt): von der nächstgelegenen schneemessenden Station der JMA. Für einen anderen Ort in Japan ist es die am besten passende Schneemessstelle der JMA: höchstens 25 km entfernt und höchstens 300 m höher oder tiefer. Liegt sie 50 m oder mehr höher oder tiefer als der Ort, steht das in der kleinen Zeile, denn die Schneehöhe ändert sich schnell mit der Höhe. Ist keine Messstelle nah genug, wird nichts angezeigt. Der Hinweis zum Regenmesser, der JMA-Regenmesser und die Wintersummen gibt es nur bei der eigenen Station.
  - **Schneehöhe:** die aktuelle Schneehöhe und ihre Änderung über 24 Stunden (▲ mehr, ▼ weniger).
  - **Neuschnee, letzte 24 h** und **Höchste heute.**
  - **Normal für heute:** die langjährige mittlere Schneehöhe für dieses Datum und die heutige Schneehöhe in Prozent davon.
  - **JMA-Regenmesser heute:** der heutige Regen und geschmolzene Schnee am beheizten Regenmesser der JMA. Die Zeile entfällt, solange der bernsteinfarbene Hinweis oben denselben Wert schon nennt.
  - **Neuschnee pro Stunde:** ein Balken für jede der letzten 24 Stunden. Ist kein Neuschnee gefallen, zeigen die Balken stattdessen die Schneehöhe.
  - Die kleine Zeile darunter nennt die Stationen, ihre Entfernung, wann die JMA zuletzt aktualisiert hat, und die größte je gemessene Schneehöhe der Station (bis zum letzten Winter).
- **Schnee in anderen Ländern:** dieselbe Karte und dieselbe Zeile „Schnee am Boden“, mit den Angaben, die die jeweilige Quelle liefert.
  - **USA:** die nächste passende Station des Wetterdienstes, des Schneemessnetzes in den Bergen oder eines freiwilligen Beobachters. Die meisten messen einmal am Tag, morgens; deshalb nennt die kleine Zeile darunter den Tag der Messung.
  - **Kanada:** die nächste passende automatische Station von Environment and Climate Change Canada, stündlich aktualisiert.
  - **Schweiz:** das SLF, das Schweizer Institut für Schnee- und Lawinenforschung: Beobachter in und oberhalb der Dörfer (einmal am Tag, gegen 7 Uhr) und automatische Stationen in den Bergen (stündlich).
  - **Schweden:** der Wetterdienst SMHI, einmal am Tag, morgens.
  - **Finnland:** das Finnische Meteorologische Institut, stündlich.
  - In allen fünf Ländern zählt eine Station, wenn sie höchstens 25 km entfernt ist und höchstens 300 m höher oder tiefer liegt. Die Schneehöhe kann schon innerhalb einer Stadt stark schwanken, nehmen Sie sie also als Anhaltspunkt.
  - **Überall sonst**, und wo keine Station nahe genug ist: eine **Schätzung** aus Wettermodellen, gekennzeichnet mit **~** (zum Beispiel „~38 cm“). In bergigem Gelände, oder wenn die Modelle sich nicht einig sind, wird keine Zahl angezeigt, denn eine falsche wäre schlechter als keine.
  - Den Reiter Schnee bei den letzten 24 Stunden gibt es überall, wo stündliche Werte vorliegen: in Japan, in Finnland, bei den automatischen Schweizer Stationen und bei Schätzungen.

<a id="9-sun-and-uv"></a>
## 9. Sonne und UV

<img src="images/sun-uv.webp" alt="Die Karte Sonne und UV: UV-Index mit farbigem Balken, die heutige Sonnenlichtkurve und die heutige Sonnenscheindauer" width="300">

*UV-Index, die heutige Sonnenlichtkurve, die Sonnenstrahlung und die heutige Sonnenscheindauer.*

- **UV-Index:** mit einem nach Stufe gefärbten Balken (Niedrig grün, Mäßig gelb, Hoch orange, Sehr hoch rot, Extrem lila) und dem Namen der Stufe, dazu der heutige Höchstwert. Der Name der Stufe steht in einem Badge in derselben Farbe.
- **Sonnenlicht heute:** eine goldene Kurve der heutigen Sonnenstrahlung von Mitternacht bis Mitternacht mit einem Punkt beim jetzigen Moment. Ein glatter Hügel bedeutet einen klaren Tag, ein zackiger oder niedriger einen bewölkten. Zeigen Sie darauf oder tippen Sie darauf für diese Erklärung.
- **Sonnenstrahlung:** in W/m², mit dem heutigen Höchstwert und dem **theoretischen Maximum**. Das ist die größtmögliche Einstrahlung in diesem Moment an einem völlig klaren Tag. Der Vergleich zeigt, wie viel die Wolken von der Sonne abhalten.
- **Sonne heute:** in Stunden und Minuten (nur eigene Station). Daneben, ob es mehr (▲) oder weniger (▼) Sonne gab als **gestern zur selben Tageszeit**, damit ein Vormittag nie mit dem ganzen gestrigen Tag verglichen wird; innerhalb von 5 Minuten heißt es „Etwa gleich“. Zeigen Sie darauf oder tippen Sie darauf, um die gestrige Summe bis zu dieser Uhrzeit und für den ganzen Tag zu sehen.

<a id="10-astronomy-and-space"></a>
## 10. Astronomie und Weltraum

<img src="images/astronomy.webp" alt="Die Astronomie-Karte: das Himmelsdiagramm mit den Kurven von Sonne und Mond, Sonnenauf- und -untergang, Tageslänge, das Mondbild und Chips" width="600">

*Das Himmelsdiagramm (Sonne gelb, Mond weiß) und der Mond.*

- **Himmelsdiagramm:** zeigt, wie hoch Sonne und Mond im Lauf des heutigen Tages am Himmel stehen, von Mitternacht (links) bis Mitternacht (rechts).
  - **Farben:** Die **gelbe** Linie ist die Sonne, die **weiße** Linie der Mond.
  - **Horizont:** Die durchgezogene graue Linie in der Mitte ist der Horizont. Darüber ist Sonne oder Mond aufgegangen. Darunter (gestrichelt, auf dem dunkleren Band) ist er untergegangen.
  - **Jetzt:** Die Punkte zeigen, wo jeder gerade steht. Ein Punkt unter dem Horizont ist abgeschwächt. Solange die Sonne oben ist, pulsiert ihr Punkt sanft wie der Live-Punkt; nach Sonnenuntergang hört das auf. Der Punkt des Mondes pulsiert nie.
  - **Jahreszeiten:** Die Kurve der Sonne ist im Winter niedrig und im Sommer hoch.
  - **Hilfe:** Zeigen Sie auf das Diagramm oder tippen Sie darauf für eine Erinnerung, was es zeigt.
  - Die Zeiten von Sonnenauf- und -untergang stehen darunter an beiden Enden. Zeigen Sie darauf für Erklärungen.
  - Die Tageslänge steht in der Mitte, mit ihrer Änderung seit gestern. Zeigen Sie darauf für die Zeit des wahren Mittags.
  - In Polnähe, wo die Sonne den ganzen Tag über oder unter dem Horizont bleiben kann, steht dort stattdessen **Mitternachtssonne** oder **Polarnacht**, mit dem Datum des nächsten Sonnenuntergangs oder -aufgangs.
- **Mond:**
  - **Bild:** die aktuelle Phase mit Namen und beleuchtetem Anteil in Prozent. Eine schmale Sichel wird hell weiß mit scharfem Rand gezeichnet, so wie sie am echten Nachthimmel leuchtet (im hellen Design hat der Mond einen dünnen grauen Umriss, damit die helle Sichel und der Vollmond sich von der weißen Karte abheben). Für Orte auf der Südhalbkugel wird das Bild so gedreht, wie er dort aussieht.
  - **Zeiten:** Mondaufgang und Monduntergang.
  - **Mehr:** Zeigen Sie auf den Mond für sein Alter und die Bedeutung der Phase.
- **Gezeiten** (nur für einen gewählten Ort, der höchstens etwa 25 km vom Meer entfernt liegt; nie für die eigene Station):
  - **Schlagzeile:** ob das Wasser steigt oder fällt, und Zeit und Höhe des nächsten Hoch- oder Niedrigwassers, zum Beispiel „Steigend, Hochwasser um 14:32 (1,2 m)“. Höhen sind in Fuß, wenn die Temperatur in °F steht.
  - **Diagramm:** die heutige Tide von Mitternacht bis Mitternacht (dieselben Zeiten wie das Himmelsdiagramm darüber). Jedes Hoch- und Niedrigwasser ist mit Zeit und Höhe markiert; der Punkt ist jetzt. Zeigen Sie auf das Diagramm oder tippen Sie darauf für eine kurze Erklärung.
  - **Woher die Daten stammen**, unter dem Diagramm vermerkt: in Japan die nächste Pegelstation der JMA (Gezeitentafeln), in den USA die nächste Gezeitenstation der NOAA (amtliche Vorausberechnungen) und überall sonst eine Schätzung aus dem Ozeanmodell von Open-Meteo, die für die Planung eines Strandspaziergangs taugt, aber **nicht für die Navigation**. Amtliche Stationen werden verwendet, wenn eine im Umkreis von 25 km liegt; das Modell erreicht nur Orte bis etwa 10 bis 25 km von der Küste, weiter im Landesinneren bleibt der Abschnitt daher ausgeblendet.
  - **Höhen:** Bei einer Station werden sie vom üblichen Niedrigwasserstand gemessen, beim Modell vom mittleren Meeresspiegel, daher erscheinen Niedrigwasser unter null.
  - **Spring- und Nippzeit:** Etwa 1 bis 2 Tage nach Neu- oder Vollmond bedeutet der Hinweis „Springtide“ einen größeren Unterschied zwischen Hoch- und Niedrigwasser als sonst; nach Halbmond bedeutet „Nipptide“ einen kleineren.
  - Orte, an denen die Tide kaum steigt oder fällt (weniger als etwa 10 cm, wie in der Ostsee), zeigen keine Gezeiten. Der Betreiber der Seite kann die Gezeiten im Admin-Bereich ausschalten.
- **Polarlicht-Chip:** die Chance, vom angezeigten Ort aus Nord- oder Südlichter zu sehen, basierend auf der Weltraumwetter-Aktivität der NOAA (dem Kp-Index, alle 15 Minuten geprüft). Zeigen Sie darauf für Ratschläge.
- **Meteor-Chip:** welche Meteorströme aktiv sind oder bald beginnen und wann sie ihr Maximum erreichen. Zeigen Sie darauf für Einzelheiten. Die Daten sind ungefähr.
- **Finsternisse** (für die eigene Station und jeden gewählten Ort):
  - **Finsternis-Chip:** Ist in den nächsten 12 Monaten vom angezeigten Ort aus eine Mond- oder Sonnenfinsternis zu sehen, nennt sie ein Chip, zum Beispiel „Nächste Finsternis: Totale Mondfinsternis, Mo., 1. Jan. 2029“ oder „Nächste Finsternis: Partielle Sonnenfinsternis, So., 2. Sept. 2035 (88 %)“ (der dort bedeckte Anteil der Sonne). Zeigen Sie darauf für den Zeitplan in Ortszeit (Beginn, partielle Phase, Totalität, Maximum, Ende), wie hoch Mond oder Sonne stehen werden, ob sie während der Finsternis auf- oder untergehen und was zu erwarten ist. In den letzten zwei Tagen vor der Finsternis sagt er auch, welche Bewölkung die Vorhersage für diesen Tag erwartet.
  - Nur Finsternisse, die man von diesem Ort aus tatsächlich sehen kann, werden aufgeführt: Mond oder Sonne müssen zu der Zeit über dem Horizont stehen. Sehr schwache Halbschatten-Mondfinsternisse (bei denen der Mond nur den Rand des äußeren Erdschattens streift) sind weggelassen, weil man sie nicht bemerkt.
  - **Vorschau:** Drücken Sie den Chip, um die kommende Finsternis in etwa 10 Sekunden im Mondbild abgespielt zu sehen, mit der laufenden Zeit darunter. Drücken Sie ihn erneut, die Stopp-Schaltfläche oder Esc, um anzuhalten.
  - **Während einer Finsternis** (solange Mond oder Sonne über dem Horizont steht): Ein Kasten über dem Mondbild nennt sie („Totale Mondfinsternis“) mit einer Zeile, die sich im Verlauf aktualisiert, zum Beispiel „Totalität bis 02:27: Der Mond leuchtet kupferrot“ oder „84 % der Sonne bedeckt · Maximum um 10:09“. Das Bild zeigt, was passiert: den Erdschatten, der über den Mond wandert, der während der Totalität **kupferrot** wird (ein „Blutmond“; der echte Farbton ändert sich von Finsternis zu Finsternis und lässt sich nicht vorhersagen), oder die Sonne mit dem Mond davor, einen „Feuerring“ bei einer ringförmigen Finsternis oder die Korona während der Totalität. Das Himmelsdiagramm markiert die Zeit der Finsternis auf der Linie von Mond oder Sonne. **Abspielen** zeigt die ganze Finsternis noch einmal in 10 Sekunden.
  - **Der Himmel der Jetzt-Karte macht mit:** Auch dort wird der Mond rot, und bei einer Sonnenfinsternis fehlt der Sonne dasselbe Stück; nahe der Totalität wird der Himmel dunkel und die Sterne kommen heraus.
  - **Sicherheit:** Während einer Sonnenfinsternis sagt der Kasten immer, dass man nie ohne geeignete Finsternisbrille in die Sonne schauen darf. Eine Mondfinsternis kann man gefahrlos mit bloßem Auge beobachten.
  - Ist „Bewegung reduzieren“ auf Ihrem Gerät eingeschaltet, laufen die Wiedergaben in wenigen festen Schritten statt fließend.
  - Die Zeiten werden auf der Seite aus den Finsternisvorhersagen der NASA (Fred Espenak, NASA's GSFC) berechnet: Mondfinsternisse auf die Minute, Sonnenfinsternisse für den genauen Ort auf etwa eine Minute genau. Kein externer Dienst wird abgefragt.
  - **Um das Aussehen jederzeit zu sehen**, fügen Sie `?eclipse=lunar` oder `?eclipse=solar` an die Adresse der Seite an (oder `?eclipse=2035-09-02` für das Datum einer bestimmten Finsternis): Die nächste von diesem Ort sichtbare Finsternis dieser Art läuft dann, als fände sie gerade statt, 60-mal schneller, in der Karte und am Himmel der Jetzt-Karte. Entfernen Sie es aus der Adresse, um zum Normalzustand zurückzukehren.

<a id="11-last-24-hours"></a>
## 11. Letzte 24 Stunden

<img src="images/last-24-hours.webp" alt="Die Karte Letzte 24 Stunden: Reiter, ein Temperaturdiagramm und darunter die Zoom-Schaltflächen und der Zoomstreifen" width="600">

*Die Karte Letzte 24 Stunden mit ihren Reitern, den Schnellzoom-Schaltflächen und dem Zoomstreifen.*

Liniendiagramme der letzten 24 Stunden. Mit den Reitern wechseln Sie zwischen **Temp.**, **Luftdruck**, **Wind**, **Regen**, **Schnee** (nur solange Schnee liegt), **Strahlung / UV**, **Luftfeuchte** und **Wolkenuntergrenze** (die geschätzte Wolkenuntergrenze, berechnet aus jeder aufgezeichneten Temperatur und Luftfeuchte, wie in der Jetzt-Karte). Bewegen Sie die Maus (oder den Finger) entlang eines Diagramms, um den Wert zu jeder Zeit abzulesen. Diagramme mit mehr als einer Linie haben darüber eine kleine Legende.

- **Wind:** die Geschwindigkeiten von Böe (gelb) und Mittel (blau). Die kleinen weißen Pfeile oben zeigen die Hauptwindrichtung für jeden Teil des Diagramms, in die Richtung, in die der Wind weht (ein Pfeil nach rechts unten bedeutet Nordwestwind). Es sind nie mehr als 12, egal wie weit Sie zoomen; windstille Phasen bekommen keinen Pfeil. Die Station zeichnet eine Richtung auf, die Pfeile gelten also für beide Linien. Die Ablesung nennt auch die Richtung, zum Beispiel „Aus NW“.
- **Regen:** Die Linie ist der bisherige Regen von heute (sie beginnt um Mitternacht neu); die schattierte Fläche ist die **Regenintensität**, also wie stark es regnete, in mm/h oder in/h, auf der rechten Skala.
- **Schnee:** Die schattierte Fläche ist die Schneehöhe an der JMA-Station (linke Skala); die blaue Linie ist der Neuschnee pro Stunde (rechte Skala). Die JMA meldet Schnee einmal pro Stunde, daher hat dieses Diagramm einen Punkt pro Stunde.
- **Strahlung / UV:** Die schattierte Fläche ist die Sonnenstärke (W/m², linke Skala); die lila Linie ist der **UV-Index** (rechte Skala, ganze Zahlen).

**Hineinzoomen für mehr Details.** Das große Diagramm kann nur einen Teil des Tages zeigen, und seine Skala passt sich an, damit kleine Änderungen sichtbar werden. Bei einem Zoom auf 6 Stunden oder weniger ist jeder aufgezeichnete Messwert mit einem Punkt markiert.

- **Schnellzoom:** Tippen Sie unter dem Diagramm auf **24 h**, **12 h**, **6 h**, **3 h** oder **1 h**, um die letzten Stunden zu sehen. Für einen anderen Ort, dessen Werte stündlich sind, ist 6 h die kürzeste Stufe.
- **Zoomstreifen:** Der schmale Streifen unter dem Diagramm zeigt den ganzen Tag in Miniatur, mit dem angezeigten Teil blau hervorgehoben.
  - Ziehen Sie das blaue Fenster, um sich im Tag zu bewegen.
  - Ziehen Sie seinen linken oder rechten Rand, um mehr oder weniger Zeit zu zeigen.
  - Tippen Sie irgendwo auf den Streifen, um dorthin zu springen.
- **Tastatur:** Klicken Sie auf den Streifen oder gehen Sie mit Tab dorthin, dann:
  - ← und → verschieben das Fenster
  - ↑ zoomt hinein, ↓ zoomt heraus
  - Pos1 geht zum Tagesbeginn, Ende zum neuesten Messwert
- **Zeitangabe:** Die Beschriftung neben den Schaltflächen zeigt die angezeigten Zeiten oder „Ganzer Tag“.
- **Live-Aktualisierung:** Solange das Fenster den neuesten Messwert enthält, wandert es mit, wenn neue Messwerte kommen. Haben Sie es in die Vergangenheit verschoben, bleibt es, wo Sie es hingelegt haben.

<a id="12-wind-rose"></a>
## 12. Windrose

<img src="images/wind-rose.webp" alt="Die Windrosen-Karte: nach Geschwindigkeitsklasse gefärbte Strahlen um den Windstille-Anteil in der Mitte, mit Reitern und Legende" width="600">

*Die Windrose: Längere Strahlen bedeuten, dass der Wind öfter von dort kam.*

Eine Windrose zeigt, **woher der Wind geweht hat** und wie stark.

- **So lesen Sie sie:** Jeder Strahl zeigt in eine Richtung. Je länger der Strahl, desto öfter kam der Wind von dort. Die Farben zeigen Geschwindigkeitsklassen; siehe die Legende darunter.
- **Reiter:** **Heute**, **7 Tage**, **30 Tage**, **60 Tage**, **90 Tage**, **12 Monate** und **Gewählter Zeitraum**. Beim gewählten Zeitraum suchen Sie Ihre eigenen Daten in einem Kalender aus.
- **Windstille:** Die Zahl in der Mitte ist der Anteil der Zeit, in der gar kein Wind wehte.
- **Heute:** Wie die anderen Reiter zeigt Heute die Geschwindigkeitsfarben und den Windstille-Anteil. An der Station zählt es jeden Messwert seit Mitternacht. Für einen anderen Ort zählt es die bisherigen Stunden des Wettermodells von heute. Lassen sich diese Werte nicht abrufen, zeigt Heute stattdessen die einfache Rose der Station selbst, ohne Geschwindigkeiten.

<a id="13-local-airport-information"></a>
## 13. Informationen zum nächsten Flughafen

<img src="images/airport.webp" alt="Die Flughafenkarte: METAR- und TAF-Meldungen im Code und in Klartext, der Verspätungsausblick und die Pistenschätzung" width="600">

*Die Flughafenkarte mit der aktuellen Meldung (METAR) und der Vorhersage (TAF).*

Diese Karte zeigt die Flugwettermeldungen eines Flughafens, in einfachen Worten erklärt. Der eigene Flughafen ist **Odate–Noshiro (RJSR)**.

- **METAR (aktuelle Meldung) und TAF (Vorhersage):**
  - Beide werden als ursprünglicher Codetext und entschlüsselt in Alltagssprache angezeigt, jeweils mit dem Alter der Meldung.
  - **Geschätzte Wolkenuntergrenze:** Meldet der Flughafen, wie hoch seine Wolken liegen, zeigt eine Zeile darunter die Wolkenuntergrenze, die an der Station (oder dem Ort, den Sie ansehen) aus Temperatur und Taupunkt geschätzt wurde, mit der Entfernung zum Flughafen, damit Sie beide vergleichen können. Sie entfällt, wenn der Flughafen mehr als 50 km entfernt ist, weil der Himmel dann nicht vergleichbar ist. Die Wolkenhöhen des Flughafens sind gemessen, die Schätzung nicht.
  - **Vorhersage in Klartext** öffnet eine leicht lesbare Fassung des TAF.
  - Ein Flughafen, der keinen eigenen TAF ausgibt, verwendet den des nächsten Flughafens, der einen ausgibt.
- **„Wetter kann Verspätungen verursachen“:**
  - Ein Ausblick *Unwahrscheinlich*, *Möglich* oder *Wahrscheinlich*, nur auf Grundlage des Wetters (Nebel, tiefe Wolken, starker Seitenwind, Schnee, Eis, Gewitter).
  - Es ist kein Bericht über tatsächliche Flugverspätungen.
- **Geschätzte Pistenrichtung:** in welche Richtung Flugzeuge wahrscheinlich landen und starten, nach dem Wind. Es ist nur eine Schätzung; keine öffentliche Quelle nennt die Piste in Betrieb.
- **Andere Flughäfen:**
  - Geben Sie einen ICAO-Code (z. B. *RJTT*), einen IATA-Code (z. B. *HND*) oder einen Namen in das Suchfeld ein.
  - Die Seite merkt sich Ihre Wahl. **Zurück zu RJSR** kehrt zum eigenen Flughafen zurück.
  - Wenn Sie einen anderen Ort ansehen, öffnet die Karte mit dem nächsten meldenden Flughafen.
- **Nachts:**
  - Kleine Flughäfen melden über Nacht nicht. Die Karte sagt dann, dass der Flughafen nachts geschlossen ist und wann die nächste Meldung zu erwarten ist.
  - Ist eine Meldung während der normalen Zeiten überfällig, sagt die Karte das und bietet den nächsten Flughafen an, der noch meldet.

<a id="14-history-and-comparison"></a>
## 14. Verlauf und Vergleich

Diagramme des vergangenen Wetters der Station.

<img src="images/history.webp" alt="Die Karte Verlauf und Vergleich: ein Balken für die Temperaturspanne jedes Tages, dahinter die des Vorjahres als umrandete Balken, darunter die Zusammenfassung" width="880">

*Die letzten 30 Tage im Vergleich mit denselben Tagen des Vorjahres: Die gefüllten Balken sind dieses Jahr, die umrandeten das Vorjahr.*

1. **Zeitraum wählen:** letzte 30 Tage, letzte 60 Tage, letzte 90 Tage, Jahr bis heute, letzte 12 Monate, letzte 5 Jahre, gesamter Zeitraum oder **Eigener Zeitraum…** mit einem Kalender.
2. **Vergleich wählen:** keiner, **derselbe Zeitraum im Vorjahr** oder die **vorherigen N Tage** (dieselbe Anzahl Tage direkt vor dem Zeitraum: bei „Letzte 30 Tage“ vom 4. Nov. bis 3. Dez. ist das der 5. Okt. bis 3. Nov.). Jeder Tag wird mit seinem eigenen Vergleichstag gepaart: der 12. Nov. mit dem 12. Nov. des Vorjahres oder mit dem 13. Okt. bei den vorherigen 30 Tagen. Beachten Sie, dass der Vergleich mit den Tagen direkt davor von der Jahreszeit beeinflusst wird (November ist naturgemäß kälter als Oktober); „derselbe Zeitraum im Vorjahr“ vergleicht Gleiches mit Gleichem. Heute wird ausgelassen, bis seine Tageszusammenfassung um Mitternacht gespeichert ist.
3. **Mit den Reitern wählen, was gezeigt wird:**
   - **Temperaturspanne:** Tief bis Hoch jedes Tages (oder Monats) als Balken. Der Vergleich ist der hohle umrandete Balken dahinter, damit Sie auf einen Blick sehen, ob dieser Zeitraum wärmer oder kälter war.
   - **Regen:** der Regen jedes Tages (oder Monats) als Balken, mit demselben Tag des Vergleichs als umrandetem Balken dahinter. Zeigen Sie auf einen Tag, um ihn abzulesen; die Ablesung nennt auch die bisherige laufende Summe in beiden Zeiträumen.
   - **Stärkste Böe:** die stärkste Böe jedes Tages, auf dieselbe Weise.
   - **Sonne** (nur eigene Station) und **Windweg:** wie Regen: Balken, mit den laufenden Summen in der Ablesung.
   - **Luftdruck** (nur eigene Station): tiefster bis höchster Druck jedes Tages (oder Monats) als Balken, mit dem Vergleich als umrandetem Balken dahinter, wie bei der Temperaturspanne.
4. **Jeden Tag ablesen:** Zeigen Sie auf das Diagramm, tippen Sie darauf oder klicken Sie es an und nutzen Sie die Pfeiltasten (Pos1 und Ende springen an die Enden, Esc hebt auf). Die Zeile über dem Diagramm zeigt die Werte dieses Tages und des Vergleichstags, mit dessen eigenem Datum benannt, zum Beispiel „Do. 12. Nov. · 32.1–50.5 °F · 12. Nov. 2025: 36.7–54.0 °F“ oder „… · 13. Okt.: 48.7–80.0 °F“. Bei langen Zeiträumen ist jeder Balken ein Monat.

5. **Einen Tag stundenweise öffnen:** In den Tagesansichten (letzte 30, 60 oder 90 Tage oder ein eigener Zeitraum bis etwa 200 Tage) klicken oder tippen Sie auf den Balken eines Tages (oder drücken die Eingabetaste auf dem gewählten Tag). Das Diagramm zeigt dann diesen Tag von Mitternacht bis Mitternacht, verglichen mit dem Vergleichstag (zum Beispiel demselben Datum im Vorjahr):
   - **Temperaturspanne:** die Temperatur im Tagesverlauf; die durchgezogene Linie ist der gewählte Tag, die gestrichelte graue Linie der Vergleichstag, mit markierten Hochs und Tiefs beider Tage (gefüllte Punkte für den gewählten Tag, hohle für den Vergleichstag; auf Smartphones stehen nur die Zahlen des gewählten Tages im Diagramm, die des Vergleichstags in der Zusammenfassung darunter).
   - **Regen, Sonne, Windweg:** wie sich die Summe im Tagesverlauf aufgebaut hat, damit Sie sehen, wann es regnete oder die Sonne schien.
   - **Stärkste Böe:** die Böen im Tagesverlauf.
   - **Luftdruck:** der Druck im Tagesverlauf.
   Die Schaltflächen **‹ ›** links und rechts vom Datum springen zum Vor- oder Folgetag (der Vergleichstag wandert mit, und eine gewählte Ablesung bleibt auf derselben Tageszeit); Bild auf und Bild ab tun dasselbe über die Tastatur. Sie bleiben im gewählten Zeitraum, und der Pfeil ist an dessen erstem oder letztem Tag ausgegraut. **Zurück** kehrt dann zum Zeitraum zurück, mit dem zuletzt angesehenen Tag markiert.
   Zeigen Sie darauf oder nutzen Sie die Pfeiltasten, um beide Tage zu jeder Tageszeit abzulesen. Sie können die Reiter wechseln und beim selben Tag bleiben. Die Zusammenfassung darunter vergleicht diesen Tag mit dem Vergleichstag. Zum Zurückgehen klicken oder tippen Sie erneut auf das Diagramm, drücken **Zurück zu …** oder Esc. Mit Maus oder Tastatur bleibt der angesehene Tag markiert; auf einem Touchscreen bleibt nichts ausgewählt, damit Sie gleich weiterscrollen können. Bei der eigenen Station hat der Tag alle 5 oder 10 Minuten einen Messwert; für andere Orte liefert das Modell einen pro Stunde.

<img src="images/history-day.webp" alt="Ein Tag stundenweise geöffnet: der gewählte Tag als durchgezogene Linie und dasselbe Datum im Vorjahr als gestrichelte Linie, mit markierten Hochs und Tiefs" width="880">

*Ein Tag stundenweise geöffnet, verglichen mit demselben Datum im Vorjahr.*

Die Legende unter dem Diagramm sagt, welche Daten jede Farbe oder Linie umfasst. Die Skala zeigt runde Zahlen mit der Einheit oben.

**Zusammenfassung:** Eine Liste unter dem Diagramm nennt die mittlere Temperatur des Zeitraums, das Höchste, das Tiefste, die Regensumme, die Sonne und die stärkste Böe, jeweils mit einem einfachen Vergleich wie „1,9° wärmer“, „27 % trockener“ oder „Etwa gleich“ (orange = wärmer, blau = kälter oder nasser, bernstein = trockener). An der eigenen Station nennt die Liste auch den **mittleren Luftdruck** (die Mitte zwischen Hoch und Tief jedes Tages), zum Beispiel „2.7 hPa höher“; ein höherer mittlerer Druck bedeutet meist beständigeres Wetter.

### Klimaberichte

<img src="images/climate-reports.webp" alt="Ein Klimabericht: November 2026 Tag für Tag, oben Mittel, Höchst- und Tiefstwert, Regen, Sonne und stärkste Böe des Monats" width="880">

*Ein Klimabericht: November 2026 Tag für Tag, oben Mittel, Höchst- und Tiefstwert, Regen, Sonne und stärkste Böe des Monats.*

Der Knopf **Klimaberichte** oben auf dieser Karte (nur eigene Station) öffnet eine Seite mit den Aufzeichnungen der Station als Tabellen:

- **Monat** zeigt jeden Tag: mittlere, höchste und tiefste Temperatur mit den Uhrzeiten, Regen, Sonne, Wind und die stärkste Böe. **Jahr** zeigt ebenso jeden Monat; ein Klick auf einen Monat öffnet ihn. Die Spitzenwerte des Zeitraums sind hervorgehoben.
- Wählen Sie mit der Liste und **Anzeigen** oder blättern Sie mit **‹ ›**. °C/°F und die Windeinheit werden von der Wetterseite übernommen und lassen sich auch hier ändern.
- **Gradtage** zeigen, wie viel Heizen oder Kühlen das Wetter verlangte: Jeder Tag zählt die Grade, um die sein Mittel unter (Heizen) oder über (Kühlen) 18,3 °C (65 °F) lag.
- **Drucken** bringt einen Monat oder ein Jahr auf ein A4-Blatt. **Als Text herunterladen** speichert die klassische Klimaübersicht als reinen Text (immer auf Englisch), in der Form, die viele Wetterprogramme verwenden.
- Der heutige Tag kommt nach Mitternacht dazu.

<a id="15-totals-records-and-average-year"></a>
## 15. Summen, Rekorde und Durchschnittsjahr

<img src="images/records.webp" alt="Die Karte Summen und Rekorde: die Felder Regen, Sonne und Rekorde nebeneinander" width="880">

*Die drei Felder: Regen, Sonne und Rekorde.*

Drei Felder, die die langjährigen Aufzeichnungen zusammenfassen. Der Titel lautet „Summen und Rekorde“, bis ein Durchschnittsjahr existiert, dann „Summen, Rekorde und Durchschnittsjahr“.

- **Regen:** Regen in diesem Monat und diesem Jahr; **Regentage dieses Jahr** (Tage mit mindestens 0,01 in / 0,3 mm); **letzter Regen** („Heute“, „Gestern“ oder „vor 12 Tagen“, mit der Menge dieses Tages); und **bis zu diesem Datum letztes Jahr**, der Regen an denselben Tagen des Vorjahresmonats (zum Beispiel 1.–3. Dez. des Vorjahres, wenn heute der 3. Dez. ist), um den bisherigen Monat zu vergleichen. Zeigen Sie auf diese Beschriftung oder tippen Sie darauf, um zu sehen, welche Tage verglichen werden; sie entfällt, wenn das Vorjahr für diese Tage keine vollständigen Aufzeichnungen hat. Im Winter (eigene Station in Japan) kommen zwei Zeilen hinzu: **Schneefall diesen Winter**, der Neuschnee Stunde für Stunde seit Winterbeginn aufaddiert (die JMA zählt einen Winter ab dem 1. August), und **Höchste Schneehöhe diesen Winter** mit Datum. Zeigen Sie auf „Schneefall diesen Winter“ oder tippen Sie darauf, um die Station und den Tag zu sehen, an dem die Zählung begann; die Seite zählt erst ab dem Tag, an dem sie das Schneeprotokoll begonnen hat. Sobald ein Durchschnittsjahr existiert, zeigt ein blauer Balken den bisherigen Regen dieses Jahres als Anteil an einem Durchschnittsjahr (zum Beispiel „80 % des Regens eines Durchschnittsjahres“). Die kleine weiße Marke auf dem Balken zeigt, wie viel vom Jahr vergangen ist: Ein Balken über die Marke hinaus bedeutet bisher nasser als üblich, einer davor trockener. Zeigen Sie auf den Balken oder tippen Sie darauf für diese Erklärung. Darunter: der Regen des Durchschnittsjahres und seine Zahl der Regentage.
- **Sonne:** diesen Monat und dieses Jahr, der **Tagesdurchschnitt diesen Monat** (nur abgeschlossene Tage, damit der heutige Morgen ihn nicht nach unten zieht), der **sonnigste Tag** der Aufzeichnungen mit Datum und **bis zu diesem Datum letztes Jahr**, dazu ein gelber Balken wie beim Regen, sobald ein Durchschnittsjahr existiert (nur eigene Station). Sonne wird in Stunden und Minuten angezeigt („61 h 12 min“); Jahressummen in ganzen Stunden.
- **Rekorde:** wärmster Tag, kältester Tag, stärkste Böe und nassester Tag, jeweils mit Datum (das Jahr wird ergänzt, wenn es nicht dieses Jahr ist), dazu die mittlere Temperatur eines Durchschnittsjahres. Bei der eigenen Station gibt es außerdem **Meiste Blitze**: der Tag mit den meisten Blitzeinschlägen im Protokoll und wie viele. Klicken oder tippen Sie auf seinen Namen (⚡, unterstrichen), um die Blitzkarte für diesen Tag zu öffnen. Die Zeile unten sagt, wann die Rekorde beginnen („Rekorde seit …“) und welche Jahre die Mittelwerte umfassen. An der eigenen Station stehen dort auch der **höchste und tiefste Luftdruck** der Aufzeichnung mit Datum.
- **Durchschnittsjahr:** Die Mittelwerte stammen aus jedem vollständigen Kalenderjahr der Aufzeichnungen. Bis es eines gibt, sagt das Feld „Mittelwerte erscheinen nach dem ersten vollständigen Kalenderjahr an Aufzeichnungen.“ Mit nur einem oder zwei vollständigen Jahren wäre ein „Mittelwert“ in Wirklichkeit nur ein Jahr, daher vergleicht die Karte stattdessen mit dem neuesten vollständigen Jahr und nennt es beim Namen („Summe 2026“, „85 % des Regens von 2026“, Titel „Summen, Rekorde und 2026“) und sagt „Mittelwerte beginnen, sobald 3 volle Jahre aufgezeichnet sind.“ Ab drei vollständigen Jahren zeigt sie das echte Durchschnittsjahr.
- Auf einem Smartphone stehen die drei Felder untereinander. Für einen anderen Ort (keine Sonnendaten) teilen sich die Felder Regen und Rekorde die Breite.
- **Für einen anderen Ort** stammen die Rekorde aus einem historischen Wettermodell. Die Karte sagt, wie weit sie zurückreichen („Rekorde seit …“). Mit der Zeit kommen weitere vergangene Jahre hinzu.

<a id="16-footer-updates-credits-and-privacy"></a>
## 16. Fußzeile: Aktualisierung, Quellen und Datenschutz

- **Über diese Station:** eine Zeile, die sagt, was die Seite zeigt und wo die Station steht (nur bei der eigenen Station).
- **Aktualisiert:** wann der neueste Messwert eintraf, und die Version der Stationssoftware.
- **Feedback senden:** öffnet ein kleines Formular, um dem Betreiber der Seite etwas mitzuteilen, das nicht richtig aussieht, eine Idee oder eine Übersetzung, die besser sein könnte. Wählen Sie, worum es geht, schreiben Sie Ihre Nachricht (bis zu 1.000 Zeichen) und, nur wenn Sie eine Antwort möchten, Ihre E-Mail-Adresse, dann drücken Sie **Senden**. Die Nachricht geht nur an den Betreiber der Seite, der sie im Admin-Bereich liest; sie wird an kein anderes Unternehmen gesendet. Mitgesendet werden die Sprache der Seite, der angezeigte Ort und der Name Ihres Browsers, sonst nichts. Sie können einige Nachrichten pro Tag senden. Schließen Sie das Formular mit ✕, Esc oder einem Klick daneben: Was Sie getippt haben, bleibt erhalten, bis es gesendet ist. (Der Betreiber kann das Formular ausschalten; der Link verschwindet dann.)
- **Zum Home-Bildschirm** (nur iPhone und iPad): die Schritte, um [die Seite auf den Startbildschirm zu legen](#add-to-home-screen).
- **Meldungen** (wenn der Betreiber sie anbietet): dasselbe Fenster wie der Knopf **Meldungen** in der Kopfzeile; siehe [Meldungen auf Smartphone, Tablet oder Computer](#alerts).
- **Datenquellen:** Links zu allen Datenquellen, die die Seite verwendet:
  - die Davis-Station und CumulusMX
  - Xweather und Open-Meteo (hat der Betreiber für die Vorhersage der Station ein bestimmtes Wettermodell gewählt, etwa JMA oder ECMWF, nennt die Fußzeile es)
  - JMA (Warnungen; bei der eigenen Station in Japan auch die AMeDAS-Schneehöhe und der beheizte Regenmesser, von dieser Seite verarbeitet) und USGS
  - EUMETNET – MeteoAlarm: Warnungen in Europa
  - National Interagency Fire Center (USA): Waldbrände in den USA
  - ACIS (regionale Klimazentren der NOAA): Schneehöhe in den USA, und Environment and Climate Change Canada: Schneehöhe in Kanada (jeweils nur genannt, solange der Wert angezeigt wird)
  - WSL-Institut für Schnee- und Lawinenforschung SLF (Schweiz), SMHI (Schweden) und Finnisches Meteorologisches Institut: Schneehöhe, von dieser Website verarbeitet (jeweils nur genannt, solange der Wert angezeigt wird)
  - aviationweather.gov und OurAirports
  - NOAA SWPC, Windy.com und OpenStreetMap
- **Datenschutz:**
  - **Alle Einzelheiten:** **Datenschutz und Ihre Daten** ganz unten auf der Seite sagt, wer die Website betreibt, was warum und wie lange gespeichert wird und welche Rechte Sie haben.
  - **Kein Tracking:** Die Seite setzt keine Cookies und betreibt kein Tracking.
  - **Ihre Einstellungen bleiben in Ihrem Browser:** Ihre Einheiten, Sprache, Ihr Design, Kompass-Stil, gewählter Ort, gespeicherte Orte und gewählter Flughafen werden nur in Ihrem eigenen Browser gespeichert, nie auf dem Server.
  - **Standorte werden gerundet:** Jeder Standort wird (auf etwa 1–10 km) gerundet, bevor ein Wetterdienst gefragt wird, Ihre genaue Position wird also nie gesendet oder gespeichert.
  - **Schutz vor Missbrauch:** Um Missbrauch zu verhindern, wird eine verschlüsselte Form Ihrer Internetadresse einen Tag lang gespeichert.
  - **Anonyme Seitenaufrufe:** Der Betreiber der Seite sieht, wie oft die Seite jeden Tag aufgerufen wurde, und Tagessummen einiger Auswahlen (Sprache, Einheiten, Design, Smartphone oder Computer, der angesehene Ort, das Land und die Seite, die hierher verlinkt hat). Nichts, was Sie identifiziert, wird gespeichert, und gar nichts wird gezählt, wenn Ihr Browser darum bittet, nicht verfolgt zu werden (Do Not Track oder Global Privacy Control). Schlägt ein Teil der Seite in Ihrem Browser fehl, werden die Fehlermeldung und der Name des Browsers gesendet, damit es behoben werden kann.
  - **Feedback:** Wenn Sie Feedback senden, wird Ihre Nachricht (und Ihre E-Mail-Adresse, falls angegeben) höchstens 12 Monate gespeichert.
  - **Meldungen:** nur wenn Sie sie einschalten, speichert diese Website die Adresse, die Ihr Browser dafür vergibt, zwei Schlüssel zum Verschlüsseln, Ihre Auswahl und welche Meldungen gesendet wurden und ankamen. Kein Name, keine E-Mail-Adresse, kein Standort. Die Nachrichten laufen über den Push-Dienst des Browserherstellers (Apple, Google, Mozilla oder Microsoft), der sie nicht lesen kann. Beim Ausschalten wird alles gelöscht, ebenso nach einem Jahr, in dem Sie die Seite nicht geöffnet haben.
  - **Windy:** Kommt die Radarkarte von Windy.com, einem eigenen Dienst, wird sie erst geladen, wenn Sie auf **Karte anzeigen** drücken. Windy sieht dann Ihre Internetadresse und kann Daten in Ihrem Browser speichern.

<a id="17-station-data-and-estimated-data"></a>
## 17. Stationsdaten und geschätzte Daten

| | Eigene Station (Fujisato) | Jeder andere Ort |
|---|---|---|
| Aktuelle Werte | Von einer echten Wetterstation gemessen, alle paar Sekunden | Von einem Wettermodell (Open-Meteo) geschätzt, etwa alle 10 Minuten aktualisiert |
| „Jetzt“-Wind im 2-Sekunden-Takt | Ja (Kompass Einfach) | Nein |
| Verlauf und Rekorde | Eigene Aufzeichnungen der Station | Historische Modelldaten (ERA5), glatter als echte Messungen |
| Sonnenstunden | Ja | Nicht angezeigt (Modelle überschätzen sie) |
| Warnungen | Japanischer Wetterdienst | Xweather, wo verfügbar; in Japan die JMA; in den USA der US-Wetterdienst (NWS); in Europa MeteoAlarm als Reserve |
| Temperatur und Luftfeuchte der Jetzt-Karte | Von der Station gemessen | Von einer nahen öffentlichen Wetterstation, wenn eine nah genug ist (Abschnitt 3), sonst geschätzt |
| Status-Chip | **Live** | **Live** mit einer nahen Station, sonst **Geschätzt** |

Modellschätzungen beschreiben ein Gebiet von einigen Kilometern, nicht einen genauen Punkt. Hügel, Küsten und Städte können die echten Bedingungen abweichen lassen.

<a id="18-questions-and-troubleshooting"></a>
## 18. Fragen und Fehlerbehebung

**Die Seite zeigt „Demodaten“.**

Die Live-Daten der Station waren nicht erreichbar, daher werden Beispielwerte angezeigt. Die Seite versucht es weiter und wechselt von selbst zurück zu Live-Daten.

**Eine Karte zeigt „--“.**

Dieser Wert ist gerade nicht verfügbar. Zum Beispiel meldet ein Sensor nicht, oder ein externer Dienst hat nicht geantwortet. Die Seite versucht es automatisch erneut.

**Nach einem Update der Seite wirkt sie veraltet oder seltsam angeordnet.**

Normalerweise lädt Ihr Browser die neue Version beim nächsten Besuch von selbst. Sieht etwas immer noch falsch aus, laden Sie vollständig neu: **Strg+F5** unter Windows, **Cmd+Umschalt+R** auf dem Mac. Auf einem Smartphone schließen Sie den Tab und öffnen die Seite erneut.

**Wie sehe ich, wie die Schneeanzeigen aussehen, wenn kein Schnee liegt?**

Fügen Sie `?snowdemo=1` an das Ende der Seitenadresse an (zum Beispiel `…/pws/?snowdemo=1`) und öffnen Sie sie. Die Seite zeigt dann ausgedachten Schnee: die Schneezeile und den verschneiten Boden in der Jetzt-Karte, den Abschnitt Schnee in Regen und Schnee, den Reiter Schnee in Letzte 24 Stunden und die Winterzeilen in der Rekordkarte. Das funktioniert nur für die eigene Station in Japan. Für niemanden sonst ändert sich etwas, und das Öffnen der Seite ohne `?snowdemo=1` bringt die echten Daten zurück.

**„Meinen Standort verwenden“ funktioniert nicht.**

Prüfen Sie, ob Ihr Browser die Erlaubnis hat, Ihren Standort mit der Seite zu teilen. Sie können den Ort jederzeit stattdessen nach Namen suchen.

**Wie setze ich alle Einstellungen zurück?**

Löschen Sie die gespeicherten Daten dieser Seite in den Einstellungen Ihres Browsers. Die Seite startet dann wie beim ersten Besuch.

**Manche Texte sind noch auf Englisch.**

Diese Texte sind noch nicht übersetzt. Übersetzungen werden nach und nach ergänzt und geprüft.

**Gibt es eine Admin-Seite?**

Ja, aber nur für den Betreiber der Station und nur aus dessen Heimnetz: Von überall sonst zeigt `/admin/` nur „Hier nicht verfügbar“. Sie zeigt, ob Station, Datenbanken und geplante Aufgaben funktionieren (mit einem Protokoll der Probleme und wann sie behoben wurden, Batterie und Empfang der Konsole und ob es für CumulusMX ein Update gibt), und lässt den Betreiber einen kurzen Hinweis veröffentlichen, wählen, welche Karten in welcher Reihenfolge erscheinen, welche Sprachen angeboten werden, die Akzentfarbe, die Schrift und ob die Seite dunkel oder hell startet, und jeden Text umformulieren; die Seite einer anderen Station kann daher etwas anders aussehen (oder weniger Sprachen anbieten) als hier beschrieben. Die Einrichtung ist in der Installationsanleitung (auf Englisch) beschrieben.

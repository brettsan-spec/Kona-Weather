# Dashboard meteo: manuale d'uso

[English](user-manual.md) · [日本語](user-manual.ja.md) · [Español](user-manual.es.md) · [Français](user-manual.fr.md) · [Deutsch](user-manual.de.md) · **Italiano** · [Nederlands](user-manual.nl.md) · [繁體中文](user-manual.zh.md) · [한국어](user-manual.ko.md) · [Ελληνικά](user-manual.el.md)

> **Traduzione automatica:** questo manuale è stato tradotto automaticamente dall'inglese e può contenere errori o frasi poco naturali. In caso di differenze vale la [versione inglese](user-manual.md). Le scritte sullo schermo possono essere leggermente diverse, a seconda della lingua scelta nella pagina.

Questo manuale spiega ogni funzione della dashboard meteo e come usarla.

La dashboard mostra il meteo in diretta di una stazione meteo privata a Fujisato, nella prefettura di Akita (Giappone). Può anche mostrare il meteo stimato per qualsiasi altro luogo del mondo. Tutto sta in una sola pagina, divisa in riquadri.

> **Bozza.** Questo manuale descrive il sito com'era a dicembre 2026. Le immagini vengono dalla pagina della stazione di Fujisato a dicembre 2026; la pagina di un'altra stazione può usare riquadri, colori o lingue diversi. Per installare la dashboard sul tuo server, vedi la [guida all'installazione](installation-guide.md) (in inglese).

<img src="images/overview.webp" alt="La dashboard intera su uno schermo largo: intestazione, riquadro Ora, previsioni e radar, sotto i riquadri vento, barometro, pioggia e UV" width="880">

*La dashboard sullo schermo di un computer (tema scuro, sera a Fujisato).*

---

## Indice

1. [Come muoversi](#1-getting-around)
2. [L'intestazione: impostazioni e stato](#2-the-header-settings-and-status)
3. [Vedere il meteo di un altro luogo](#3-seeing-the-weather-for-another-place)
4. [Ora: condizioni attuali](#4-now-current-conditions)
5. [Previsioni e radar](#5-forecast-and-radar)
6. [Vento](#6-wind)
7. [Barometro](#7-barometer)
8. [Pioggia e neve](#8-rain-and-snow)
9. [Sole e UV](#9-sun-and-uv)
10. [Astronomia e spazio](#10-astronomy-and-space)
11. [Ultime 24 ore](#11-last-24-hours)
12. [Rosa dei venti](#12-wind-rose)
13. [Informazioni sull'aeroporto locale](#13-local-airport-information)
14. [Storico e confronto](#14-history-and-comparison)
15. [Totali, record e anno medio](#15-totals-records-and-average-year)
16. [Piè di pagina: aggiornamenti, fonti e privacy](#16-footer-updates-credits-and-privacy)
17. [Dati della stazione e dati stimati](#17-station-data-and-estimated-data)
18. [Domande e soluzione dei problemi](#18-questions-and-troubleshooting)

---

<a id="1-getting-around"></a>
## 1. Come muoversi

- **La pagina si aggiorna da sola.** Non serve mai ricaricarla. Le nuove letture arrivano ogni pochi secondi, e le altre informazioni (previsioni, allerte, terremoti, bollettini aeroportuali) si aggiornano secondo un proprio orario.
- **I valori cambiati si illuminano.** Quando una lettura cambia, si illumina per un attimo e poi sfuma, così vedi cosa è appena cambiato.
- **Passa sopra o tocca per saperne di più.** Molti numeri, etichette e icone mostrano una spiegazione quando ci passi sopra con il mouse o li tocchi su telefono o tablet.
- **Comoda da tastiera.** Raggiungi ogni comando con Tab e lo apri con Invio. Esc chiude qualsiasi finestra aperta.
- **Telefoni e tablet.** Sugli schermi piccoli i riquadri stanno uno sotto l'altro in una colonna. Sugli schermi più larghi stanno affiancati.
- **Nella schermata Home.** Puoi mettere la pagina nella schermata Home del telefono, o installarla su un computer, e aprirla come un'app: vedi [Aggiungere la pagina alla schermata Home](#add-to-home-screen) più sotto.

<img src="images/phone-light.webp" alt="La dashboard su un telefono nel tema chiaro: pulsanti dell'intestazione sopra il riquadro Ora" width="300">

*Su un telefono (tema chiaro): i pulsanti dell'intestazione vanno a capo su più righe e i riquadri stanno uno sotto l'altro.*

<a id="add-to-home-screen"></a>

### Aggiungere la pagina alla schermata Home

La pagina può stare nella schermata Home (o nell'elenco delle app del computer) come un'app. Si apre in una finestra tutta sua senza barra degli indirizzi e mostra sempre i dati più recenti; non viene salvato nulla per l'uso offline. L'aggiunta la fa il browser, quindi i passaggi dipendono dal dispositivo. I nomi dei pulsanti possono variare un po' tra le versioni.

**iPhone e iPad (Safari)**

1. Apri la pagina del meteo in Safari.
2. Tocca il pulsante **Condividi**: un quadrato con una freccia verso l'alto. Su iOS e iPadOS 26 non compare più da solo: tocca prima **⋯** (tre puntini) accanto all'indirizzo, poi **Condividi**. Nelle versioni precedenti è nella barra in basso (iPhone) o in alto a destra (iPad).
3. Si apre un elenco. Scorri **verso il basso**, oltre la fila di app e le prime azioni, fino ad **Aggiungi alla schermata Home**. Spesso è verso la fine. Se l'elenco è corto, apri il resto con la freccia verso il basso. Se non c'è, tocca **Modifica azioni** in fondo e aggiungila.
4. Lascia attivo **Apri come app web** (iOS e iPadOS 26), controlla il nome e tocca **Aggiungi** in alto a destra.

L'icona compare nell'ultima pagina della schermata Home. Chrome, Edge e Firefox su iPhone o iPad hanno lo stesso **Aggiungi alla schermata Home** nel proprio menu di condivisione.

L'app su iPhone o iPad ha impostazioni proprie, separate da quelle di Safari: potresti dover scegliere di nuovo lingua, unità, tema e luoghi salvati.

**Su iPhone e iPad è la pagina a mostrarti come fare.** Sotto l'intestazione, la barra **Apri questa pagina come un'app** ha il pulsante **Mostrami come** con questi passaggi. Chiudila con **✕** e non torna più; lo stesso aiuto resta nel piè di pagina, in **Aggiungi alla schermata Home**. Alla primissima visita compare prima la barra di benvenuto, e questa in una visita successiva. Dentro l'app non compare nessuna delle due cose.

**Telefoni e tablet Android**

1. Apri la pagina del meteo in Chrome.
2. Tocca **⋮** (tre puntini) in alto a destra.
3. Tocca **Aggiungi a schermata Home** (alcune versioni dicono **Installa app**), poi **Installa**.

Samsung Internet: tocca **≡** in basso a destra, poi **Aggiungi pagina a**, poi **Schermata Home**. Firefox: **⋮**, poi **Aggiungi a schermata Home**.

**Computer**

- **Chrome:** fai clic sul pulsante di installazione (uno schermo con una piccola freccia) in fondo alla barra degli indirizzi, oppure **⋮** → **Trasmetti, salva e condividi** → **Installa pagina come app**.
- **Edge:** fai clic sul pulsante di installazione nella barra degli indirizzi, oppure **⋯** → **App** → **Installa questo sito come app**.
- **Safari su Mac** (macOS Sonoma o successivo): **Archivio** → **Aggiungi al Dock**.
- Firefox su computer non può installare pagine; usa un segnalibro.

Per toglierla, eliminala come qualsiasi altra app (sul telefono: tieni premuta l'icona).

<a id="alerts"></a>

### Notifiche su telefono, tablet o computer

La pagina può inviare una notifica al tuo telefono, tablet o computer quando succede qualcosa nel meteo **della stazione**, anche quando la pagina è chiusa. È il proprietario del sito a decidere se offrirlo; se nell’intestazione non c’è il pulsante **Notifiche** (una campana), la funzione è disattivata.

Premi **Notifiche**, scegli ciò che vuoi, premi **Attiva** e consenti le notifiche quando il browser lo chiede. **Invia una prova** mostra come appare una notifica.

<img src="images/alerts.webp" alt="La finestra Notifiche con le sue scelte: allerte ufficiali, avvisi minori, fulmini, gelo e ore di silenzio" width="480">

*Le scelte del pulsante Notifiche (in inglese).*

- **Allerte ufficiali:** quando viene emessa una nuova allerta meteo per la stazione. **Anche gli avvisi minori** aggiunge quelli meno gravi, più frequenti. Se al momento dell’attivazione c’è già qualcosa in vigore, ricevi una sola notifica entro circa un minuto, che inizia con "Già in vigore", anche nelle ore di silenzio.
- **Fulmini nelle vicinanze:** fulmini entro 25 km (16 mi) dalla stazione, una volta per temporale.
- **Gelo stanotte:** alle 18:00 quando si prevede che la notte scenda a 2 °C (36 °F) o meno. In pieno inverno, quando quasi tutte le notti sono così fredde, non arriva nulla.
- **Silenzio di notte:** all’inizio è disattivato e le notifiche arrivano giorno e notte. Se lo attivi, un’allerta ufficiale emessa tra i due orari scelti (all’inizio dalle 22:00 alle 07:00, ora della stazione) arriva quando finiscono, se è ancora in vigore; quelle dei fulmini non vengono inviate. Le allerte di pericolo per la vita arrivano sempre subito. La modalità Non disturbare del dispositivo può silenziare qualsiasi notifica, che di solito resta tra le tue notifiche. Se usi entrambe, fai finire per ultime le ore di silenzio.

Se non vedi una scelta, non è disponibile per questa stazione. Per cambiare qualcosa premi di nuovo **Notifiche**: le modifiche vengono salvate subito. **Disattiva** rimuove il tuo dispositivo dal sito.

**Che cosa serve per le notifiche:** la pagina aperta al suo indirizzo `https://`, un browser aggiornato e il tuo permesso per le notifiche. Le scelte che vedi dipendono dal sito: per i fulmini serve una chiave Xweather del proprietario del sito, per le allerte ufficiali un servizio meteo che copra la stazione.

**iPhone e iPad:** Apple consente le notifiche solo se la pagina è nella schermata Home (iOS 16.4 o successivo). [Aggiungila](#add-to-home-screen), aprila da lì e premi **Notifiche**.

**Non affidarti solo a questo.** Una notifica può arrivare in ritardo o non arrivare: il dispositivo può essere offline o in risparmio energetico, o questo sito può non funzionare. Per la tua sicurezza segui sempre anche i servizi ufficiali.

<a id="2-the-header-settings-and-status"></a>
## 2. L'intestazione: impostazioni e stato

In cima alla pagina ci sono il nome del luogo e una fila di piccoli pulsanti, chiamati "chip".

<img src="images/header.webp" alt="L'intestazione: nome del luogo, pulsante Guarda il meteo della tua zona, chip di stato e chip delle impostazioni" width="880">

*L'intestazione: nome del luogo e pulsante del luogo (in alto a sinistra), chip di stato sotto, chip delle impostazioni a destra.*

### Chip di stato

| Chip | Cosa mostra |
|---|---|
| **Davis / CumulusMX** | La stazione meteo e il programma che forniscono le letture. Solo per la stazione di casa. Quando la stazione invia le letture direttamente al sito, compare solo la stazione. |
| **Live** | Se i dati sono aggiornati. Il punto verde **pulsa** solo finché arrivano letture in tempo reale dalla stazione di questo sito. **Resta fermo** per gli altri luoghi e se i dati non sono raggiungibili. **Live** significa letture fresche della stazione. **Stimato** significa dati di modello per un altro luogo. **Dati dimostrativi** significa che non c'erano dati aggiornati raggiungibili e che vengono mostrati valori di esempio. **Offline** significa che i dati della stazione sono leggibili ma non cambiano da più di 10 minuti (passaci sopra per vedere quando è arrivata l'ultima lettura). Il bordo del chip mostra la stazione: **verde** finché una stazione vera trasmette (la stazione di casa, o una stazione vicina per un altro luogo), **rosso** quando quella stazione è offline, e grigio normale quando non c'è nessuna stazione (stime del modello). Il punto si abbina: rosso (e fermo) quando la stazione è offline, grigio quando i dati di un altro luogo non sono raggiungibili (**Non disponibile**). |
| **Orologio** | L'ora attuale nel luogo mostrato, con il fuso orario. Passaci sopra o dagli il focus per scegliere tra 12 e 24 ore. |
| **Terremoti** | L'ultimo terremoto vicino (magnitudo 2,5 o più, entro 500 km, negli ultimi 14 giorni): la forza, la distanza e quanto tempo fa. Passaci sopra, toccalo o premi Invio per l'elenco delle scosse recenti. Il chip compare solo finché l'ultima scossa ha meno di 7 giorni; dopo una settimana senza nulla resta nascosto. |

### Chip delle impostazioni

Passa sopra un chip (o toccalo, o raggiungilo con Tab) per vedere le scelte e scegline una. Si vedono le scelte di un solo chip alla volta; scegliere, toccare altrove o premere Esc le chiude. Le tue scelte vengono ricordate nel browser per la prossima visita.

<img src="images/header-theme-menu.webp" alt="Il chip Tema aperto, con Scuro, Chiaro e Auto" width="880">

*Il chip Tema con le scelte aperte.*

| Chip | Scelte |
|---|---|
| **Temperatura** | °F o °C. La pioggia segue questa impostazione: °F mostra pollici, °C millimetri. |
| **Vento** | mph, km/h o m/s. Le distanze seguono questa impostazione: mph mostra miglia, le altre chilometri. |
| **Pressione** | inHg o hPa. |
| **Tema** | Scuro, Chiaro o **Auto**. Auto è chiaro di giorno e scuro di notte: diventa chiaro all'alba e scuro al tramonto nel luogo mostrato, nello stesso momento in cui il riquadro Ora passa tra cielo diurno e notturno (passa sopra Auto per questa spiegazione). Se in quel momento stai usando la pagina, entrambi aspettano che ti fermi un attimo (al massimo 10 minuti) e poi passano insieme dolcemente da un tema all'altro in circa 3 secondi, invece di saltare. Il proprietario del sito può disattivare Auto, e può anche renderlo la scelta che ricevi alla prima visita (finché non scegli Chiaro o Scuro). Colori scuri o chiari: nel tema chiaro il riquadro Ora mostra un cielo diurno che segue il meteo (azzurro con tempo sereno, grigio-azzurro con nubi, grigio ardesia con pioggia); di notte, in entrambi i temi, diventa un cielo notturno scuro con testo bianco, stelle, la luna (con la vera fase di stanotte, come nel riquadro Astronomia, capovolta nell'emisfero australe) e stelle cadenti, mentre i chip e gli altri riquadri restano chiari. I valori cambiati si illuminano brevemente di azzurro. Entrambi i temi rispettano la linea guida di contrasto WCAG AA per il testo, così tutto resta leggibile. |
| **Lingua** | English, 日本語, Español, Français, Deutsch, Italiano, Nederlands, 繁體中文, 한국어, Ελληνικά. |

**Lingue e unità.** Quando scegli una lingua, la pagina passa anche alle unità usate di solito dove si parla quella lingua:

| Lingua | Temperatura | Vento | Pressione |
|---|---|---|---|
| Inglese, in un browser statunitense | °F | mph | inHg |
| Inglese, in un browser britannico | °C | mph | hPa |
| Inglese, in un altro browser | °C | km/h | hPa |
| Giapponese, cinese, coreano | °C | m/s | hPa |
| Spagnolo, francese, tedesco, italiano, olandese, greco | °C | km/h | hPa |

Puoi poi cambiare ancora ogni unità. Alla prima visita la pagina sceglie lingua e unità in base alle impostazioni del browser.

**Traduzioni.** Il testo non ancora tradotto resta in inglese. Il testo giapponese viene controllato da una persona di madrelingua. Le altre traduzioni sono bozze in attesa di revisione. Il cinese è scritto in caratteri tradizionali (come a Taiwan).

### Avvisi del proprietario della stazione

A volte sotto l'intestazione compare un breve avviso, per esempio "Manutenzione del sito domenica dalle 10:00 alle 12:00". Un avviso azzurro (nel colore d'accento) è un'informazione, uno giallo-arancio con un segnale di attenzione è un avvertimento. Premi **✕** per chiuderlo; il browser lo ricorda, e ricompare solo un avviso nuovo o modificato. Gli avvisi con un'ora di fine spariscono da soli. Li scrive il proprietario e non vengono tradotti.

<a id="3-seeing-the-weather-for-another-place"></a>
## 3. Vedere il meteo di un altro luogo

Puoi mostrare la dashboard per qualsiasi luogo del mondo.

1. Apri la scelta del luogo in uno di questi modi:
   - fai clic sul pulsante azzurro **Guarda il meteo della tua zona** in cima alla pagina (dice **Cambia località** mentre viene mostrato un altro luogo);
   - fai clic sul **nome del luogo** stesso (il grande titolo con la freccetta ▾);
   - alla prima visita, usa la **barra di benvenuto** azzurra sotto l'intestazione: **Usa la mia posizione** o **Cerca il tuo paese o la tua città**. Se la chiudi con ✕ non ricompare; sparisce per sempre anche appena scegli un luogo.
2. Scegli come cercare il luogo:
   - **Cerca:** scrivi il nome di un paese o di una città, in qualsiasi lingua, e sceglilo dall'elenco.
   - **Usa la mia posizione:** il browser chiede il permesso, poi la pagina usa la tua posizione. La tua posizione esatta non viene mai inviata: prima viene arrotondata (vedi il [capitolo 16](#16-footer-updates-credits-and-privacy)).
   - **Torna alla stazione di Fujisato:** torna alla stazione di casa.
   - **Copia il link a questo luogo:** copia un indirizzo web che apre la dashboard per questo luogo. Condividilo o salvalo nei preferiti.

<img src="images/place-picker.webp" alt="La scelta del luogo aperta con i risultati per &quot;Lond&quot;: London in Inghilterra, Canada e Stati Uniti, e altri luoghi" width="880">

*Cercare un luogo: scrivi parte del nome e scegli dall'elenco.*

### Salvare i luoghi preferiti

- **Salvare:** mentre è mostrato un altro luogo, premi la **stella** ☆ accanto al suo nome. La stella si riempie e il luogo entra nel tuo elenco. Puoi salvare fino a **8 luoghi**.
- **Aprire:** premi il nome del luogo (o **Cambia località**) e scegline uno in **Luoghi salvati**. La stazione di casa è sempre la prima dell'elenco, e un segno di spunta indica il luogo che stai guardando.
- **Cambiare l'ordine:** trascina un luogo in su o in giù con la **maniglia** (sei punti) alla sua sinistra, con il mouse o con il dito. Oppure premi una volta la maniglia: in quella riga compaiono due pulsanti freccia per spostarlo un passo alla volta; premi di nuovo la maniglia quando hai finito. Con la tastiera usa ↑ e ↓ sulla maniglia. La stazione di casa resta la prima. Le maniglie compaiono quando hai salvato due o più luoghi.
- **Rimuovere:** premi la stella piena ★, accanto al nome o nell'elenco. Dopo aver rimosso un luogo dall'elenco puoi premere **Annulla**.
- **La stazione è sempre nell'elenco:** quando è mostrata la stazione, la sua stella è piena. Non si può rimuovere; premendola compare solo questa spiegazione.
- **Scegliere il luogo con cui si apre la pagina:** premi la **puntina** accanto a un luogo in **Luoghi salvati** (anche la stazione). Da quel momento la pagina si apre su quel luogo, qualunque sia l'ultimo che hai guardato; la riga sotto l'elenco lo indica. Premi di nuovo la puntina per toglierla. Senza puntina, la pagina si apre sull'ultimo luogo che hai guardato. Un link condiviso apre sempre il proprio luogo.
- **Se l'elenco è pieno,** la pagina ti chiede di rimuovere prima un luogo. Niente viene rimosso da solo.
- **Salvati solo in questo browser:** non serve alcun account e l'elenco non viene mai inviato al server. Per questo non compare sugli altri tuoi dispositivi, e si perde se cancelli i dati del browser o usi una finestra privata. Anche Safari può cancellarlo se lo usi per circa 7 giorni senza aprire questo sito.

<img src="images/saved-places.webp" alt="La scelta del luogo con tre luoghi salvati sotto la stazione di casa e una stella piena accanto al nome di Londra; Londra ha la puntina, quindi la pagina si apre su Londra" width="880">

*Luoghi salvati: prima la stazione, poi il tuo elenco. La stella accanto al nome salva o rimuove il luogo mostrato. La puntina sceglie il luogo su cui si apre la pagina.*

**Cosa cambia con un altro luogo:**

- La pagina ricorda il luogo e si apre lì alla prossima visita.
- **Un cambio graduale:** il titolo indica per un momento il caricamento, poi tutta la pagina passa in dissolvenza dal vecchio luogo al nuovo, anche tra cielo diurno e notturno (e tra chiaro e scuro, se il tema è Auto). Le schede che richiedono più tempo mostrano solo il titolo e compaiono gradualmente quando arrivano i dati. Se il tuo dispositivo è impostato per ridurre il movimento, la pagina cambia senza dissolvenza.
- Il chip di stato nell'intestazione dice **Stimato** (o **Live** quando una stazione vicina fornisce la temperatura) e porta una **ⓘ** giallo-arancio. Passa sopra il chip, toccalo o raggiungilo con Tab per leggere da dove vengono i valori. La ⓘ pulsa qualche volta quando si apre un luogo, poi resta ferma.
- **Nessuna località in quel punto esatto?** La posizione viene arrotondata a circa 5 km, quindi sulla costa può cadere in acqua. La pagina mostra allora la località più vicina, per esempio "Vicino a Séné".
- **Stazione meteo vicina:** se qualcuno ha una stazione meteo pubblica entro 5 km dal luogo (condivisa apertamente su Windy.com), più o meno alla stessa altitudine (non più di 150 m più in alto o più in basso), con una lettura degli ultimi 30 minuti, il riquadro Ora usa le sue **letture vere** per temperatura, temperatura percepita, punto di rugiada, umidità, massima e minima di oggi (se la stazione trasmette da mezzanotte) e la variazione nell'ultima ora. Il chip di stato dice allora **Live**, e una riga sotto i numeri nomina la stazione (con un link alla sua pagina su Windy.com), il gestore e la distanza, con un link per aggiungere la tua stazione. Gli altri riquadri restano stime di modello. Dove non c'è una stazione del genere tutto resta stimato: è un extra, non qualcosa su cui la pagina conta. In un sito senza una propria stazione meteo, il luogo principale funziona allo stesso modo.
- Alcune parti che riguardano solo la stazione spariscono: il chip Davis, la lettura del vento ogni 2 secondi, la frase di previsione della stazione, le ore di sole e la versione del programma.

Ogni punto entro circa 8 km dalla stazione conta come la stazione stessa. Come le stime differiscono dalle letture della stazione è spiegato nel [capitolo 17](#17-station-data-and-estimated-data).

<img src="images/place-london.webp" alt="La dashboard per Londra: il chip di stato nell'intestazione dice Stimato, con un segno di informazione giallo-arancio" width="880">

*Un altro luogo (centro di Londra): **Stimato** nell'intestazione; la ⓘ giallo-arancio spiega che cosa significa.*

<a id="4-now-current-conditions"></a>
## 4. Ora: condizioni attuali

Il grande riquadro in alto a sinistra mostra il meteo di questo momento.

<img src="images/now-card.webp" alt="Il riquadro Ora di notte: una grande temperatura, chip di allerta e di tendenza, condizioni e chip Massima / Minima sopra un cielo stellato e abeti scuri" width="440"> <img src="images/now-card-light.webp" alt="Il riquadro Ora di giorno nel tema chiaro: un cielo soleggiato con il sole e una falce di luna diurna, abeti e alberi spogli in basso" width="440">

*Il riquadro Ora in una serata invernale serena (tema scuro, a sinistra) e in una giornata di sole (tema chiaro, a destra).*

- **Temperatura:** grande al centro.
- **Animazione meteo:** lo sfondo del riquadro mostra il cielo di adesso, come sole, nuvole, pioggia, neve, nebbia, foschia, vento o temporale. Segue le condizioni reali e l'ora del giorno. Ogni condizione ha il suo colore, così le distingui a colpo d'occhio: sole dorato sull'azzurro con il sereno (nel tema scuro un sole bianco-dorato luminoso in un cielo diurno blu, più chiaro verso l'orizzonte, ancora un po' più luminoso sugli schermi larghi), grigio con le nubi, blu acciaio con la pioggia, viola con il temporale, verde acqua con la grandine, lavanda con la neve, indaco con il nevischio, ciano con la pioggia gelata, grigio latte con la nebbia (la nebbia scorre anche davanti agli alberi ed è più fitta vicino al suolo, così gli alberi vi sfumano dentro), sabbia con la foschia, ocra con la polvere, arancio con il caldo e indaco nelle notti serene. Un'ombra morbida dal lato del testo mantiene leggibili i numeri, qualunque cosa faccia il cielo. Nuvole, nebbia, scie di vento, pioggia obliqua e petali o foglie al vento si muovono nella direzione in cui soffia il vento. Pioggia e neve seguono il vento misurato, raffiche comprese: la neve scende piano con aria calma, va alla deriva con la brezza e vola quasi in orizzontale con raffiche forti. Quando il vento gira, rallentano, si fermano e in circa mezzo minuto vanno dall'altra parte, invece di girarsi di colpo. Un vento che oscilla intorno a nord o a sud esatti non li fa andare avanti e indietro.
  - **Sole e luna:** entrambi seguono il loro vero percorso nella parte destra del riquadro: sorgono a sinistra all'ora reale della loro levata, salgono in cima al cielo aperto nel punto più alto del giorno (d'inverno arriva prima dopo l'alba, perché il vero sole invernale resta basso) e tramontano a destra, scendendo sotto la linea del terreno lontano e dietro gli alberi, così dopo il tramonto non se ne vede più niente (nell'emisfero australe al contrario, come appare il cielo laggiù). Vicino all'orizzonte il sole è più debole e più arancione. La luna mostra la vera fase di stanotte, e una falce sottile brilla bianca di notte; se è in cielo di giorno se ne vede solo la parte illuminata, come nel cielo vero (nel tema chiaro la parte illuminata è di un bianco brillante e il resto della luna appare come un tenue cerchio grigio, così la fase si riconosce bene sul cielo pallido; passa dietro le nuvole, come il sole). Passano dietro i chip del riquadro Ora, come dietro una nuvola, ma non stanno mai dietro una riga di testo: quando una riga coprirebbe un sole o una luna bassi, si spostano un po' più avanti lungo il loro percorso, o appena sopra il testo, così restano visibili e il testo leggibile. Il sole si tiene anche lontano dalla luna.
  - **Alba e tramonto:** da circa un'ora prima del tramonto l'orizzonte dietro gli alberi si colora d'oro, diventa rosa-arancio quando il sole lo tocca, poi viola nel crepuscolo mentre le stelle compaiono una a una; l'alba fa lo stesso al contrario. Nuvole, nebbia e temporali nascondono i colori, come nella realtà.
  - **Il paesaggio in basso:** un bosco invernale, visibile tutto l'anno sotto i chip Massima / Minima: un bosco di abeti nebbioso in lontananza, terreno ondulato e, in basso a destra, un gruppo di abeti alti con tre piccoli alberi a foglia larga ai loro piedi (un ciliegio, un acero giapponese e un ginkgo), in proporzione agli abeti e tenuti sotto i chip Massima / Minima così non fanno mai concorrenza al meteo. Sugli schermi larghi gli abeti alti si alzano nello spazio vuoto a destra del riquadro; restano sempre lontani dal testo del riquadro, in qualsiasi lingua o dimensione del testo (sui telefoni sono piccoli). Il terreno segue il meteo: una lucentezza morbida quando piove, un bordo argentato con il gelo.
  - **Le stagioni:** lo stesso paesaggio cambia con la stagione nel luogo mostrato (invertita nell'emisfero australe; ai tropici sembra sempre estate):
    - **Primavera:** terreno verde fresco con erba, il ciliegio in pallidi fiori di sakura con i rami scuri in mezzo, acero e ginkgo in verde tenero, e nei giorni asciutti e ventosi petali che volano attraverso il riquadro.
    - **Estate:** terreno verde intenso con erba, i piccoli alberi pieni di foglie, una foschia verde-azzurra sul bosco lontano, e nelle notti calde, umide e senza vento qualche lucciola che lampeggia sopra il terreno.
    - **Autunno:** terreno bruno-dorato, l'acero rosso intenso, il ginkgo dorato e il ciliegio bruno-arancio, alcuni alberi lontani si colorano d'ambra e di rosso, e nei giorni asciutti e ventosi passano foglie portate dal vento.
    - **Inverno:** terreno spoglio grigio-bruno e piccoli alberi spogli, con brina e neve quando ci sono.
    Per vedere qualsiasi stagione in qualsiasi momento, aggiungi `?season=spring` (o `summer`, `autumn`, `winter`) all'indirizzo della pagina; l'icona nella scheda del browser segue la stessa impostazione. Con "riduci movimento" attivo non ci sono petali, foglie né lucciole. I chip Massima / Minima hanno uno sfondo pieno, così gli alberi dietro non rendono mai difficile leggerne il testo.
  - **Neve al suolo**: il terreno diventa dune di neve bianca, più profonde quanta più neve c'è, e ci sono mucchietti di neve sugli abeti e lungo i rami spogli dei piccoli alberi. L'altezza precisa è nella riga "Neve al suolo". Anche i chip del riquadro Ora hanno allora uno sfondo pieno, così il paesaggio dietro non rende mai difficile leggerne il testo. La neve che cade è più fitta della pioggia.
  - **Gelo:** con temperature pari o sotto lo zero (brina, neve, pioggia gelata, o 0 °C / 32 °F o meno) dai bordi del riquadro crescono verso l'interno sottili cristalli di ghiaccio, come i fiori di ghiaccio su una finestra: a chiazze irregolari, più fitti negli angoli, un po' diversi ogni volta che apri la pagina, e mai sopra il testo del riquadro.
  - **Vedere le animazioni:** fai clic sul piccolo pulsante **anteprima** accanto al titolo e scegli un tipo di tempo, come *Pioggia forte* o *Tormenta di neve*. La riga sotto la temperatura dice "(anteprima)" mentre ne è in corso una. Scegli **Condizioni attuali** per tornare al meteo reale.
- **Condizioni adesso:** una breve descrizione di cosa succede ora, ricavata dalle letture, come "Parzialmente soleggiato · Ventoso" o "Pioggia debole · 1,3 mm/h". Descrive il presente, non la previsione; la frase di previsione della stazione è in **Previsioni e radar**. La neve può ostruire il pluviometro della stazione, quindi pioggia o neve contano anche quando la previsione minuto per minuto (il chip "Nevica ora") o, in Giappone, i vicini pluviometri e nivometri della JMA indicano che sta cadendo; la quantità oraria viene allora omessa, perché la fornisce solo il pluviometro della stazione. Nelle giornate fredde, per qualche secondo dopo l'apertura della pagina, mostra "—" e un cielo coperto mentre si consultano queste fonti, così non mostra prima il sole per poi passare alla neve.
- **Percepita:** quanto caldo o freddo si sente. Con tempo freddo e ventoso si usa la temperatura da raffreddamento eolico, con tempo caldo e umido l'indice di calore.
- **Punto di rugiada e umidità.**
- **Base delle nubi:** una stima di quanto in alto si trova la parte inferiore delle nuvole, calcolata dalla temperatura e dal punto di rugiada (circa 120 m, o 400 ft, più in alto per ogni 1 °C di differenza), la stessa regola che usa il programma CumulusMX della stazione. È più affidabile con le nuvole gonfie del bel tempo di una giornata di sole e non è una misura; passaci sopra per questa spiegazione. È in piedi quando il vento è in mph, altrimenti in metri.
- **Neve al suolo** (solo quando c'è neve): una piccola riga con un fiocco di neve, per esempio "Neve al suolo 42 cm" (pollici con °F). Viene dalla stazione più vicina dell'Agenzia Meteorologica Giapponese (JMA) che misura l'altezza della neve; passaci sopra o toccala per vedere quale stazione, quanto è lontana, la neve fresca delle ultime 24 ore e l'altezza normale per oggi. Finché c'è neve, il paesaggio in basso nel riquadro diventa bianco, con dune più profonde quanta più neve c'è (vedi l'animazione meteo sopra). Fuori dal Giappone il dato viene da altre fonti: vedi [Pioggia e neve](#8-rain-and-snow).
- **Massima, Minima e tendenza:** la temperatura più alta e più bassa di oggi, e quanto è cambiata la temperatura **nell'ultima ora** (per esempio −3,0°/h dopo un calo improvviso). Passa sopra la tendenza o toccala per questa spiegazione. Poco dopo l'apertura della pagina, prima che lo storico sia caricato, mostra invece la variazione media all'ora delle ultime 3 ore secondo la stazione; la spiegazione lo dice.

<img src="images/now-card-snow.webp" alt="Il riquadro Ora con neve al suolo: dune bianche, neve sugli abeti e una riga Neve al suolo 42 cm" width="440">

*Con la neve (qui l'esempio `?snowdemo=1`): la riga "Neve al suolo" e un paesaggio bianco.*

### Allerte

Le allerte e gli avvisi meteo ufficiali compaiono come una striscia sotto la temperatura:
- **Stazione di casa:** le allerte vengono dall'Agenzia Meteorologica Giapponese (JMA). (Una stazione fuori dal Giappone usa invece Xweather.)
- **Altro luogo:** le allerte vengono da Xweather, per i paesi che copre. Dove non c'è una fonte, la striscia dice "Nessun servizio di allerte per questo paese".
- **Un luogo in Giappone:** anche qui le allerte vengono direttamente dalla JMA, con Xweather come riserva. La JMA divide alcune grandi città, come Nagano, in zone; un'allerta per una sola zona dice "solo per …".
- **USA:** per una stazione o un luogo negli Stati Uniti o nei loro territori, le allerte vengono direttamente dal National Weather Service e sono controllate ogni minuto. Xweather è la riserva.
- **Europa:** se il sito non ha una chiave Xweather, o se Xweather non risponde, le allerte vengono da MeteoAlarm, il servizio comune di 39 servizi meteorologici europei, e sono controllate ogni pochi minuti. Giallo, arancione e rosso sono i suoi tre livelli. Il testo ufficiale è mostrato senza modifiche: nella tua lingua se il servizio la offre, altrimenti in inglese o nella lingua del paese.

Passa sopra la striscia per un breve riassunto. Fai clic sul pulsante sulla striscia per tutti i dettagli. Fai clic fuori o premi Esc per chiuderli.

Se il servizio di allerta smette di rispondere, la striscia dice da quando le allerte non sono confermate. Non mostra mai un vecchio «nessuna allerta» come se fosse attuale.

#### Allerte urgenti

Quando nel luogo mostrato è in vigore un'allerta con pericolo di vita, sopra le schede appare un banner rosso. Dice qual è il pericolo, quanto dura e cosa fare subito. **Cosa fare** apre altri consigli; **Pagina ufficiale** apre la pagina dell'ente. La freccia nell'angolo riduce il banner a una riga, ma non si può chiudere finché l'allerta è in vigore. Si riapre con un'allerta nuova o più grave.

<img src="images/urgent-banner.webp" alt="Il banner rosso di un'allerta tornado, con il tempo rimasto e il consiglio di mettersi al riparo" width="600">

*Il banner urgente (un'anteprima, non una vera allerta).*

- **Giappone:** allerte di livello 4 e 5.
- **USA:** allerte per tornado, vento estremo, tsunami, uragano (tifone) e mareggiata, e ordini di evacuazione; alluvioni lampo e temporali violenti solo se il National Weather Service li segnala come particolarmente pericolosi.
- **Altrove:** allerte indicate come «estreme» o di emergenza. In Europa sono le allerte rosse. Spesso arrivano un giorno prima: finché l'allerta non inizia, il banner consiglia di prepararsi.

Se il banner diventa marrone, l'allerta non è stata confermata da alcuni minuti: consideratela ancora in vigore e consultate i media locali. **Questa pagina aiuta solo mentre è aperta e non può svegliarvi, quindi non affidatevi solo a essa:** tenete attivi gli avvisi di emergenza del telefono.

### Chip di tendenza

Una fila di chip dà le tendenze a breve termine. Compaiono solo quando c'è qualcosa da mostrare.

| Chip | Cosa mostra |
|---|---|
| **Incendio boschivo** (solo USA) | L'incendio boschivo segnalato più vicino, quando ce n'è uno vicino al luogo mostrato, per esempio «Incendio boschivo a 18 km · 2.400 acri · contenuto al 35%». Conta gli incendi di almeno 100 acri (40 ha) entro 50 km e quelli di almeno 10 acri (4 ha), o di estensione non ancora nota, entro 15 km. Fate clic o toccate per l'elenco, con la direzione, l'ultimo rapporto ufficiale e un link alla mappa ufficiale di incendi e fumo. Non compaiono i piccoli incendi, i fuochi pianificati, gli incendi del tutto contenuti e quelli senza rapporti ufficiali negli ultimi 7 giorni. La distanza è fino al punto di origine; il bordo può essere più vicino. L'elenco può essere in ritardo di ore: seguite sempre le autorità locali. |
| **Pioggia** | Se piove adesso, e se è attesa pioggia o neve nella prossima ora o nelle prossime ore. Quando c'è pioggia vicino si usa una previsione minuto per minuto. |
| **Qualità dell'aria** | L'indice attuale di qualità dell'aria e la sua categoria. Fai clic o tocca per una mappa della zona intorno al luogo mostrato (larga circa 240 km), che sta sullo schermo senza scorrere (sugli schermi larghi la legenda è accanto alla mappa; sui telefoni la legenda è più corta e solo la tua categoria attuale mostra il suo consiglio): i colori sono l'indice di qualità dell'aria statunitense calcolato, e una legenda sotto spiega ogni colore a parole (Buona, Moderata … Pericolosa), con l'intervallo di valori e cosa significa per stare all'aperto. La tua categoria è evidenziata, un punto segna il luogo e una barra di scala mostra 50 km (o 30 miglia). La mappa è una stima di modello aggiornata ogni poche ore; ogni colore è una media su una zona ampia, quindi proprio accanto a una strada trafficata o a un incendio l'aria può essere peggiore di quanto mostrato. Per un luogo diverso dalla stazione di casa, il numero sul chip viene da Open-Meteo e la mappa da Xweather, e la finestra lo dice, perché i due possono differire un po'. |
| **Fulmini** | Il fulmine più vicino entro 50 km (circa 30 miglia) negli ultimi 5 minuti. La distanza di un fulmine è mostrata in miglia o chilometri interi con la direzione, per esempio "Fulmine 21 km NE"; sotto 1 km (o 1 miglio) dice "Fulmine a meno di 1 km". Se non ce ne sono, il chip dice "Nessun fulmine entro 50 km", o "entro circa 30 mi" se sono scelte le miglia. Con un fulmine dice anche quanti ce ne sono stati in quei 5 minuti, per esempio "Fulmine 21 km NE · 23 in 5 min" (la spiegazione dice quanti erano nube-suolo). Il controllo si fa solo quando un temporale è possibile. |
| **Totali dei fulmini** (solo stazione di casa) | Dal primo fulmine del giorno fino a mezzanotte: "Fulmini: 140 nell'ultima ora · 312 oggi", o "Fulmini oggi: 312 · ultimo alle 15:42" quando l'ultima ora è stata tranquilla. I fulmini entro 50 km vengono contati da controlli ogni 4–5 minuti finché un temporale è possibile (dalla pagina, e da un'attività sul server quando nessuno ha la pagina aperta). I fulmini fuori da quei momenti non vengono contati, quindi il numero vero può essere più alto; la spiegazione dice quando è iniziato il conteggio. Ogni fulmine viene anche conservato per studi futuri. **Fai clic o tocca questo chip (▾) per la mappa dei fulmini:** i fulmini di oggi intorno alla stazione, con la stazione al centro, cerchi a 10, 25 e 50 km (5, 15 e 30 mi con le miglia) e N, E, S, O. Ogni punto è un fulmine alla distanza e direzione reali. I punti grandi con un anello sono degli ultimi 15 minuti, quelli medi dell'ultima ora, quelli piccoli grigi di prima oggi, così puoi vedere un temporale muoversi. I punti pieni hanno colpito il suolo; gli anelli vuoti sono rimasti nella nube. Passa sopra un punto o toccalo (o usa ← → sulla mappa) per ora, distanza e direzione. Sotto la mappa: fulmini per ora, una legenda e un riassunto (totale, fulmine più vicino, ora più intensa). Chiudila con ✕, Esc o un clic fuori. **Fulmini del passato:** i pulsanti in alto passano tra **Oggi**, **Ieri**, **7 giorni**, **30 giorni** e un **Calendario**. Il calendario mostra un mese (‹ › per gli altri mesi); i giorni con fulmini sono colorati d'arancio (più scuro = più fulmini) e mostrano il numero. Tocca un giorno per la sua mappa (‹ › passa poi al giorno prima o dopo), o **Mostra tutto il mese sulla mappa**. Per i periodi passati i punti sono colorati per ora, dal blu-viola (prima) passando per ciano e verde fino al giallo (ultimi), così vedi da che parte è andato un temporale. Con più di 1.500 fulmini la mappa passa a una **vista di densità**: quadrati di 2,5 km (1,5 mi), più scuri o più luminosi quanti più fulmini sono caduti (la legenda dà i numeri); **Punti \| Densità** torna indietro quando si può. Passa sopra un quadrato o toccalo per il numero. **▶ Riproduci** riproduce il periodo in circa 20 secondi: ogni fulmine compare grande e poi si rimpicciolisce, così vedi il temporale muoversi; trascina il cursore per saltare a qualsiasi momento. Il riassunto aggiunge un piccolo grafico delle direzioni (dove c'erano più fulmini), quanti ne sono caduti dentro ogni cerchio e, per un solo giorno, da che parte si è spostato il temporale. Una nota dice quanto è completo il registro: prima che l'attività ogni minuto fosse configurata, i fulmini venivano contati solo quando qualcuno aveva la pagina aperta, e la nota dice anche se l'attività non ha funzionato per parte del periodo. Lo sfondo della mappa mostra la costa (blu), i confini di prefettura o stato (tratteggiati) e i luoghi, nella tua lingua dove OpenStreetMap ha il nome ("Dati della mappa © collaboratori di OpenStreetMap"). |
| **Strade** | Una previsione del fondo stradale (asciutto, bagnato, neve, ghiaccio e così via). Solo per la stazione di casa, e solo nei giorni freddi o invernali: a 6 °C (43 °F) o meno, con neve, nevischio o pioggia gelata nelle prossime 12 ore, un avviso invernale della JMA, o dopo che la previsione precedente mostrava strade scivolose o un fondo stradale a 3 °C o meno. Nei giorni miti il chip non viene mostrato (e non si chiede nessuna previsione stradale, il che risparmia credito Xweather). Fai clic o tocca il chip per le prossime 24 ore: una striscia colorata del fondo stradale ora per ora, la linea della temperatura del fondo stradale con lo zero segnato, e una legenda; passa sopra la striscia (o toccala, o usa i tasti freccia) per leggere ogni ora. Per una stazione in Giappone c'è anche un link alla mappa di altezza e caduta della neve della JMA. Non esiste una mappa dello stato delle strade: nessun servizio ne offre una per il Giappone. |
| **Sciame meteorico** | Di notte, finché uno sciame meteorico è attivo nel luogo mostrato e visibile da quell'emisfero, per esempio "Sciame meteorico delle Geminidi stanotte · ~9/h" o "Picco dello sciame meteorico … stanotte". Il numero è un conteggio orario approssimativo da un luogo buio, più basso fuori dalla notte del picco. Passaci sopra per la luminosità della luna, se le nuvole sono d'intralcio e consigli per questo sciame. Nelle notti serene ogni tanto una stella cadente attraversa anche il cielo del riquadro. |

<img src="images/air-quality-map.webp" alt="La finestra della qualità dell'aria: una mappa intorno alla stazione colorata secondo la qualità dell'aria, con una legenda da Buona a Pericolosa" width="600">

*La mappa della qualità dell'aria, aperta dal chip Qualità dell'aria.*

<img src="images/road-popup.webp" alt="La finestra delle strade: una striscia colorata secondo il fondo stradale per le prossime 24 ore e una linea per la temperatura del fondo stradale" width="360"> <img src="images/lightning-map.webp" alt="La mappa dei fulmini di un giorno: punti intorno alla stazione per distanza e direzione, fulmini per ora e un riassunto" width="360">

*A sinistra: la previsione stradale per le prossime 24 ore, dal chip Strade. A destra: la mappa dei fulmini di un giorno passato, aperta dal calendario.*

<a id="5-forecast-and-radar"></a>
## 5. Previsioni e radar

- **Previsione della stazione:** una frase dalla previsione della stazione meteo stessa. Solo per la stazione di casa.
- **Orarie / 5 giorni / 2 settimane:** il selettore in alto a destra (accanto alla frase di previsione della stazione, o sulla riga del titolo per un altro luogo) sceglie la vista. La pagina si apre sempre su **5 giorni**.
- **Orarie:** il resto di oggi e i due giorni interi successivi come un unico grafico (quindi ci sono sempre tre pulsanti dei giorni, anche subito dopo mezzanotte), su un computer un giorno alla volta (su un telefono circa 8 ore alla volta). Il radar è nascosto in questa vista e il grafico usa quello spazio.
  - **In alto:** la linea della temperatura. **Al centro:** barre per la probabilità di pioggia o neve, solo quando c'è una probabilità. L'**altezza** della barra è la probabilità; il **motivo** mostra il tipo (pioggia blu pieno, pioviggine a puntini, neve bianca con piccoli fiocchi lungo il centro (con un bordo grigio nel tema chiaro), nevischio o misto invernale a righe, pioggia gelata ghiacciata con un bordo, temporale con un piccolo lampo, grandine con chicchi); la **tonalità** mostra quanta (più chiara = debole, più scura = forte). La legenda elenca solo i tipi in vista. **In basso:** vento (continuo) e raffiche (tratteggiate), con la velocità del vento e l'unità (per esempio "15 km/h") e ogni 3 ore una piccola freccia che indica dove soffia il vento.
  - La notte è ombreggiata, e alba e tramonto sono segnati con i loro orari. La prima ora si chiama **Ora**.
  - **Muoversi:** **Oggi / Domani / …** saltano a un giorno, e il giorno che stai guardando resta evidenziato. Puoi anche scorrere di lato.
  - **Leggere un'ora:** passaci sopra (o toccala su un telefono) e meteo, temperatura, probabilità di pioggia, quantità e vento compaiono in alto a destra. Tocca di nuovo per rilasciare. Con la tastiera: fai clic sul grafico e usa ← → (Home / Fine per la prima e l'ultima ora, Esc per cancellare).
- **Previsione a 5 giorni:** un riquadro per giorno, con un'icona, la temperatura massima e minima e la probabilità di pioggia o neve.
- **Previsione a 2 settimane:** 14 riquadri in due file da sette, una settimana per fila, con giorno e data, icona, massima e minima, il tempo a parole, la probabilità di pioggia o neve e la quantità prevista. Il radar è nascosto in questa vista (mostra cosa succede adesso, non tra due settimane; torna a **5 giorni** per vederlo), e i riquadri usano quello spazio, così il riquadro resta della stessa dimensione. Se apri qui le ore di un giorno, la settimana 2 si richiude finché non le chiudi. Su un telefono diventa un elenco, una riga per giorno, con una barra colorata dalla minima alla massima del giorno, così confronti i giorni a colpo d'occhio. La seconda settimana sta sotto "Settimana 2 · meno sicura": le previsioni così lontane cambiano spesso.
  - Passa sopra un riquadro per i dettagli: il tempo a parole, la probabilità di precipitazioni, le quantità e la neve.
  - **Fai clic su un giorno per vedere le ore** (i primi tre giorni, segnati da una piccola freccia). Un grafico orario di quel giorno si apre sopra il radar, nello stesso stile della vista **Orarie**: temperatura, probabilità di pioggia o neve, vento con frecce di direzione, ombreggiatura notturna e alba/tramonto. Passa sopra un'ora (o toccala) per leggerne i valori sopra il grafico. Chiudi con ✕, facendo di nuovo clic sul giorno, o con Esc.
- **Radar:** dove piove o nevica adesso, con il luogo mostrato segnato sulla mappa. La pioggia è verde (gialla e rossa se forte), la neve blu e un misto delle due rosa. Ogni 10 minuti arriva una nuova immagine. Premi ▶ per rivedere le ultime 2 ore, o sposta la barra del tempo; **+** e **−** cambiano l'ampiezza della zona. I nomi delle città sono nella lingua scelta. La mappa non si può trascinare: se ci provi, compare un link alla stessa zona su Windy.com. Se al suo posto appare una mappa di Windy.com, il sito non ha una chiave Xweather o ha esaurito le immagini radar del giorno.

<img src="images/forecast-5days.webp" alt="Il riquadro Previsioni nella vista 5 giorni: cinque riquadri dei giorni sopra la mappa radar" width="440"> <img src="images/forecast-hourly.webp" alt="Il riquadro Previsioni nella vista Orarie: linea della temperatura, barre della probabilità di pioggia o neve e vento in basso" width="440">

*A sinistra: **5 giorni** con il radar. A destra: **Orarie**.*

<img src="images/forecast-2weeks.webp" alt="Il riquadro Previsioni nella vista 2 settimane: due file da sette riquadri dei giorni, la seconda fila sotto Settimana 2 meno sicura" width="440">

***2 settimane**: la seconda settimana ha i bordi tratteggiati perché è meno sicura.*

<a id="6-wind"></a>
## 6. Vento

Il riquadro del vento ha due stili di bussola. Usa l'interruttore **Moderna** / **Semplice** in alto a destra nel riquadro per sceglierne uno; lo stile scelto è evidenziato. La tua scelta viene ricordata.

<img src="images/wind-modern.webp" alt="Il riquadro Vento nello stile Moderna: velocità al centro del quadrante, un triangolino sull'anello, Raffica e Media sotto" width="300"> <img src="images/wind-simple.webp" alt="Il riquadro Vento nello stile Semplice: un ago sul quadrante, Ora, Media e Raffica sotto" width="300">

*A sinistra: stile Moderna. A destra: stile Semplice.*

Entrambi hanno lo stesso quadrante: un anello di tacche (ogni 5°, più lunghe ogni 30°, le più lunghe ai quattro punti cardinali), con N (in rosso), E, S e O e i più piccoli NE, SE, SO e NO dentro l'anello. Per la stazione di casa una banda morbida sull'anello mostra quanto ha oscillato la direzione del vento negli ultimi 10 minuti: stretta quando il vento è costante, larga quando continua a girare (passaci sopra per l'intervallo preciso). È più luminosa da dove il vento è venuto di più in quei 10 minuti e sfuma verso entrambe le estremità, e ha lo stesso colore della velocità del vento: blu con poco vento, poi verde, giallo, arancio e rosso man mano che si rinforza. È nascosta con la calma, e per gli altri luoghi, che non hanno una misura del genere.

### Stile Moderna

- **Centro della bussola:** la velocità del vento attuale in grandi cifre, colorata secondo la forza, con l'unità e sotto la direzione del vento, come punto cardinale e in gradi (per es. "NO 309°").
- **Triangolino sull'anello:** indica la direzione in cui soffia il vento, dal bordo verso il centro. Si muove con fluidità quando la direzione cambia e lascia una breve scia che sfuma.
- **Sotto la bussola:** **Raffica**, **Media** e **Temperatura da raffreddamento eolico**.
  - La temperatura da raffreddamento eolico mostra quanto fredda si sente l'aria nel vento.
  - Compare solo quando l'aria è a 10 °C (50 °F) o meno e c'è un po' di vento (circa 5 km/h / 3 mph o più), perché solo allora significa qualcosa. Altrimenti il riquadro è nascosto.

### Stile Semplice

- Un ago indica da dove viene il vento, con un punto sull'anello.
- Sotto la bussola: **Ora** (aggiornato ogni 2 secondi per la stazione di casa), **Media** e **Raffica**, più la direzione del vento attuale come punto cardinale e in gradi (per es. "NO • 315°"), accanto alla forza del vento Beaufort. Entrambi gli stili mantengono il riquadro della stessa altezza, così cambiare non fa saltare la pagina.

### In entrambi gli stili

- **Colori:** le velocità del vento sono colorate secondo la forza: blu (debole), verde, giallo, arancio, rosso (burrasca o più forte).
- **Raffica massima oggi:** la raffica più forte da mezzanotte e l'ora.
- **Percorso del vento oggi:** quanta strada ha "percorso" il vento oggi (velocità media × tempo).
- **Beaufort:** il numero e il nome della forza del vento Beaufort, come "4 · Vento moderato", basati sul vento medio.

<a id="7-barometer"></a>
## 7. Barometro

<img src="images/barometer.webp" alt="Il riquadro Barometro: 995,6 hPa con un badge giallo In calo (−6,4 in 3 h), un grafico delle ultime 12 ore, minima e massima delle 12 h e la barra Ultimi 12 mesi da 989,5 (2 mag) a 1034,2 (2 dic) con l’escursione di oggi in blu e una linea «Ora 995,6»" width="300">

*Il barometro con il grafico di 12 ore e la barra degli ultimi 12 mesi, in un giorno di pressione in rapido calo.*

- **Pressione:** la pressione atmosferica attuale. Accanto una parola di tendenza (*In aumento*, *Stabile* o *In calo*) con una freccia, e sotto quanto è cambiata la pressione nelle ultime 3 ore, per esempio "+1,4 in 3 h" (i previsori usano questa variazione su 3 ore). Stabile significa meno di circa 0,5 hPa (0,015 inHg) in 3 ore. La tendenza è mostrata in un badge: tinto del colore d'accento quando sale, e giallo quando la pressione scende in fretta (3,6 hPa, circa 0,11 inHg, o più in 3 ore), cosa che spesso precede il maltempo.
- **Grafico delle ultime 12 ore:** riempie il riquadro. Una linea tratteggiata segna 3 ore fa, il punto da cui si misura la variazione sopra.
- **Minima 12 h e massima 12 h** sotto il grafico.
- **Ultimi 12 mesi** (solo stazione propria): una barra dalla pressione più bassa alla più alta degli ultimi 12 mesi, con *Min* e *Max*, valore e data sotto gli estremi. La barra grigia è l’escursione dei 12 mesi, la sottile striscia blu al suo interno quella di oggi e la linea verticale con *Ora* (e il valore) la pressione attuale, così si vede a colpo d’occhio se la pressione di oggi è insolitamente alta o bassa. Vicino a un estremo la striscia dice *Vicino al massimo* o *Vicino al minimo*; quando oggi supera il massimo o il minimo dei 12 mesi un badge dice *Nuovo massimo oggi* o *Nuovo minimo oggi* e la data di quell’estremo diventa «Oggi». Punta o tocca la barra per una spiegazione. Non compare per altri luoghi, perché il modello meteorologico non ha uno storico della pressione.
- **Cosa significa:** una pressione in calo spesso significa che arriva tempo instabile, una pressione in aumento spesso che si rasserena.

<a id="8-rain-and-snow"></a>
## 8. Pioggia e neve

<img src="images/rain.webp" alt="Il riquadro Pioggia in un giorno normale: pioggia di oggi, intensità, totali del mese e dell'anno e una barra per ciascuno degli ultimi 7 giorni" width="300"> <img src="images/rain-snow.webp" alt="Lo stesso riquadro in inverno, con il selettore Pioggia | Neve su Neve: un avviso sul pluviometro forse ostruito dalla neve, l'altezza della neve, la neve fresca e una barra per ogni ora" width="300">

*A sinistra: un giorno normale, quando il riquadro si chiama solo "Pioggia". A destra: in inverno con la neve (l'esempio `?snowdemo=1`).*

- **Oggi:** la pioggia da mezzanotte.
- **Intensità:** quanto forte piove adesso, all'ora.
- **Intensità massima oggi:** l'intensità più forte di oggi, e quando.
- **Questo mese e quest'anno:** totali di pioggia.
- **Ultimi 7 giorni:** una barra per ciascuno degli ultimi sette giorni (oggi a destra, in grassetto), così vedi a colpo d'occhio se è stata una settimana piovosa o asciutta, con il totale della settimana sopra. Un giorno asciutto mostra un trattino sbiadito. Passa sopra una barra per la data e la quantità. Su uno schermo stretto con testo grande i nomi dei giorni si accorciano a una lettera.
- **Pioggia | Neve:** finché c'è neve, il riquadro si chiama "Pioggia e neve" e ha questo selettore in alto a destra, come quello del vento. Si apre su Neve quando c'è neve al suolo, altrimenti su Pioggia. La tua scelta viene ricordata in questo browser. Il riquadro mantiene la stessa altezza da entrambi i lati.
- **Pluviometro forse ostruito dalla neve** (stazione di casa in Giappone): il pluviometro di una stazione si ostruisce con la neve e allora misura troppo poco. Il pluviometro vicino della JMA è riscaldato, quindi scioglie la neve e continua a contare. Quando oggi ha misurato chiaramente più del nostro (almeno 1 mm, e il nostro meno della metà) mentre nevica o si è intorno a zero gradi, un avviso giallo-arancio lo dice e dà il valore della JMA. Passaci sopra o toccalo per entrambi i numeri. Non afferma mai con certezza che il pluviometro sia ostruito: anche un rovescio locale può dare una differenza.
- **Neve** (in Giappone, solo d'inverno quando c'è neve): dalla stazione nivometrica della JMA più vicina. Per un altro luogo in Giappone è il nivometro della JMA più adatto: entro 25 km e al massimo 300 m più in alto o più in basso. Se si trova 50 m o più sopra o sotto il luogo, la riga piccola lo dice, perché l'altezza della neve cambia in fretta con la quota. Dove non ce n'è uno abbastanza vicino, non viene mostrato nulla. L'avviso sul pluviometro, il pluviometro JMA e i totali dell'inverno ci sono solo per la stazione di casa.
  - **Al suolo:** l'altezza della neve adesso, e quanto è cambiata in 24 ore (▲ più alta, ▼ più bassa).
  - **Neve fresca, ultime 24 h** e **Massima oggi.**
  - **Normale per oggi:** l'altezza media a lungo termine in questa data, e l'altezza di oggi come percentuale di essa.
  - **Pluviometro JMA oggi:** la pioggia e la neve fusa di oggi al pluviometro riscaldato della JMA. La riga viene omessa finché l'avviso giallo-arancio qui sopra dà già lo stesso valore.
  - **Neve fresca all’ora:** una barra per ciascuna delle ultime 24 ore. Quando non è caduta neve fresca, le barre mostrano l'altezza della neve.
  - La piccola riga sotto nomina le stazioni, la loro distanza e quando la JMA ha aggiornato l'ultima volta, e la neve più alta mai registrata a quella stazione (fino all'inverno scorso).
- **Neve negli altri paesi:** lo stesso riquadro e la stessa riga "Neve al suolo", con le voci che la fonte fornisce.
  - **USA:** la stazione adatta più vicina del servizio meteorologico, della rete nivometrica di montagna o di un osservatore volontario. La maggior parte misura una volta al giorno, al mattino, perciò la piccola riga sotto indica il giorno della misura.
  - **Canada:** la stazione automatica adatta più vicina di Environment and Climate Change Canada, aggiornata ogni ora.
  - **Svizzera:** l'SLF, l'istituto svizzero per la neve e le valanghe: osservatori nei paesi e più in alto (una volta al giorno, verso le 7) e stazioni automatiche in montagna (ogni ora).
  - **Svezia:** l'SMHI, il servizio meteorologico svedese, una volta al giorno, al mattino.
  - **Finlandia:** l'Istituto meteorologico finlandese, ogni ora.
  - In tutti e cinque i paesi una stazione conta se è entro 25 km e al massimo 300 m più in alto o più in basso. L'altezza della neve può variare molto anche nella stessa città: consideratela indicativa.
  - **Altrove**, e dove nessuna stazione è abbastanza vicina: una **stima** dei modelli meteorologici, segnata con **~** (per esempio "~38 cm"). In zone montuose, o quando i modelli non concordano, non viene mostrato alcun numero, perché uno sbagliato sarebbe peggio di nessuno.
  - La scheda Neve delle ultime 24 ore appare dove ci sono valori orari: in Giappone, in Finlandia, nelle stazioni automatiche svizzere e per le stime.

<a id="9-sun-and-uv"></a>
## 9. Sole e UV

<img src="images/sun-uv.webp" alt="Il riquadro Sole e UV: indice UV con la barra colorata, la curva della luce solare di oggi e il sole di oggi" width="300">

*Indice UV, la curva della luce solare di oggi, la radiazione solare e il sole di oggi.*

- **Indice UV:** con una barra colorata secondo il livello (Basso verde, Moderato giallo, Alto arancio, Molto alto rosso, Estremo viola) e il nome del livello, più il massimo di oggi. Il nome del livello è in un badge dello stesso colore.
- **Luce solare oggi:** una curva dorata della radiazione solare di oggi da mezzanotte a mezzanotte, con un punto sul momento attuale. Una collina liscia significa una giornata serena, una frastagliata o bassa una giornata nuvolosa. Passaci sopra o toccala per questa spiegazione.
- **Radiazione solare:** in W/m², con il massimo di oggi e il **massimo teorico**. È il sole massimo possibile in questo momento in una giornata perfettamente serena. Confrontando i due vedi quanto sole bloccano le nuvole.
- **Sole oggi:** in ore e minuti (solo stazione di casa). Accanto, se c'è stato più (▲) o meno (▼) sole che **ieri alla stessa ora**, così una mattina non viene mai confrontata con tutta la giornata di ieri; entro 5 minuti dice "Più o meno uguale". Passaci sopra o toccalo per vedere il totale di ieri fino a quest'ora e per tutto il giorno.

<a id="10-astronomy-and-space"></a>
## 10. Astronomia e spazio

<img src="images/astronomy.webp" alt="Il riquadro Astronomia: il grafico del cielo con le curve del sole e della luna, alba, tramonto e durata del giorno, la luna e i chip" width="600">

*Il grafico del cielo (sole in giallo, luna in bianco) e la luna.*

- **Grafico del cielo:** mostra quanto alti sono oggi nel cielo il sole e la luna, da mezzanotte (a sinistra) a mezzanotte (a destra).
  - **Colori:** la linea **gialla** è il sole e quella **bianca** la luna.
  - **Orizzonte:** la linea grigia continua al centro è l'orizzonte. Sopra, il sole o la luna sono in cielo. Sotto (tratteggiata, sulla fascia scura) sono tramontati.
  - **Adesso:** i punti mostrano dove si trova ciascuno in questo momento. Un punto sotto l'orizzonte è sbiadito. Finché il sole è alto, il suo punto pulsa dolcemente, come il punto di Live; dopo il tramonto si ferma. Il punto della luna non pulsa mai.
  - **Stagioni:** la curva del sole è bassa d'inverno e alta d'estate.
  - **Aiuto:** passa sopra il grafico o toccalo per un promemoria di cosa mostra.
  - Gli orari di alba e tramonto sono sotto, alle due estremità. Passaci sopra per una spiegazione.
  - La durata del giorno è al centro, con quanto è cambiata da ieri. Passaci sopra per l'ora in cui il sole è più alto.
  - Vicino ai poli, dove il sole può restare sopra o sotto l'orizzonte tutto il giorno, la scheda indica **Sole di mezzanotte** o **Notte polare**, con la data del prossimo tramonto o della prossima alba.
- **Luna:**
  - **Immagine:** la fase attuale, con il nome e la percentuale illuminata. Una falce sottile è disegnata bianca brillante con un bordo netto, come brilla nel vero cielo notturno (nel tema chiaro la luna ha un sottile contorno grigio, così la falce luminosa e la luna piena si notano sul riquadro bianco). Per i luoghi dell'emisfero australe l'immagine è ruotata come appare laggiù.
  - **Orari:** levata e tramonto della luna.
  - **Altro:** passa sopra la luna per la sua età e cosa significa la fase.
- **Maree** (solo per un luogo scelto entro circa 25 km dal mare; mai per la stazione di casa):
  - **Riga principale:** se l'acqua sale o scende, e l'ora e l'altezza della prossima alta o bassa marea, per esempio "In crescita, alta marea alle 14:32 (1,2 m)". Le altezze sono in piedi quando la temperatura è in °F.
  - **Grafico:** la marea di oggi da mezzanotte a mezzanotte (gli stessi orari del grafico del cielo sopra). Ogni alta e bassa marea è segnata con ora e altezza; il punto è adesso. Passa sopra il grafico o toccalo per una breve spiegazione.
  - **Da dove viene**, sotto il grafico: in Giappone la stazione mareografica della JMA più vicina (tavole di marea), negli Stati Uniti la stazione mareografica NOAA più vicina (previsioni ufficiali), e altrove una stima dal modello oceanico di Open-Meteo, abbastanza buona per programmare una passeggiata sulla spiaggia ma **non per la navigazione**. Le stazioni ufficiali si usano quando ce n'è una entro 25 km; il modello arriva solo a luoghi entro circa 10–25 km dalla costa, quindi più all'interno la sezione resta nascosta.
  - **Altezze:** per una stazione misurate dal solito livello di bassa marea; per il modello dal livello medio del mare, quindi la bassa marea può essere sotto zero.
  - **Marea sizigiale e di quadratura:** circa 1–2 giorni dopo la luna nuova o piena, "Marea sizigiale" significa una differenza tra alta e bassa marea maggiore del solito; dopo il quarto di luna, "Marea di quadratura" significa una differenza minore.
  - I luoghi dove l'acqua sale e scende appena (meno di circa 10 cm, come nel Mar Baltico) non mostrano maree. Il proprietario del sito può disattivare le maree nell'area di amministrazione.
- **Chip dell'aurora:** la probabilità di vedere l'aurora boreale o australe dal luogo mostrato, basata sull'attività meteorologica spaziale della NOAA (l'indice Kp, controllato ogni 15 minuti). Passaci sopra per consigli.
- **Chip delle meteore:** quali sciami meteorici sono attivi o in arrivo, e quando raggiungono il picco. Passaci sopra per i dettagli. Le date sono approssimative.
- **Eclissi** (per la stazione di casa e ogni luogo scelto):
  - **Chip dell'eclisse:** quando nei prossimi 12 mesi c'è un'eclisse di luna o di sole visibile dal luogo mostrato, un chip la nomina, per esempio "Prossima eclisse: Eclisse totale di luna, lun 1 gen 2029" o "Prossima eclisse: Eclisse parziale di sole, dom 2 set 2035 (88%)" (la parte del sole coperta lì). Passaci sopra per l'orario in ora locale (inizio, fase parziale, totalità, massimo, fine), quanto alta sarà la luna o il sole, se sorge o tramonta durante l'eclisse, e cosa aspettarsi. Negli ultimi due giorni prima dice anche cosa prevede la previsione di quel giorno per le nuvole.
  - Vengono nominate solo le eclissi che puoi davvero vedere da quel luogo: la luna o il sole devono essere sopra l'orizzonte. Le eclissi di luna di penombra molto deboli (quando la luna sfiora solo il bordo dell'ombra esterna della Terra) sono omesse, perché non le noteresti.
  - **Anteprima:** premi il chip per vedere l'eclisse in arrivo in circa 10 secondi nell'immagine della luna, con l'ora che scorre sotto. Premi di nuovo, il pulsante Stop o Esc per fermarla.
  - **Durante un'eclisse** (finché la luna o il sole sono sopra l'orizzonte): un riquadro sopra l'immagine della luna la nomina ("Eclisse totale di luna") con una riga che la segue, per esempio "Totalità fino alle 02:27: la luna risplende rosso rame" o "84% del sole coperto · massimo alle 10:09". L'immagine mostra cosa succede: l'ombra della Terra che scorre sulla luna, che durante la totalità diventa **rosso rame** (una "luna di sangue"; il colore vero varia da un'eclisse all'altra e non si può prevedere), o il sole con la luna davanti, un "anello di fuoco" in un'eclisse anulare, o la corona durante la totalità. Il grafico del cielo segna il momento dell'eclisse sulla linea della luna o del sole. **Riproduci** mostra di nuovo tutta l'eclisse in 10 secondi.
  - **Il cielo del riquadro Ora partecipa:** anche lì la luna diventa rossa, e durante un'eclisse di sole il sole ha lo stesso morso; vicino alla totalità il cielo si oscura e compaiono le stelle.
  - **Sicurezza:** durante un'eclisse di sole il riquadro dice sempre di non guardare mai il sole senza veri occhiali per eclissi. Un'eclisse di luna si può guardare tranquillamente a occhio nudo.
  - Con "riduci movimento" attivo sul tuo dispositivo, le riproduzioni avanzano in pochi passi fermi invece che con fluidità.
  - Gli orari sono calcolati nella pagina dalle previsioni di eclissi della NASA (Fred Espenak, NASA GSFC): le eclissi di luna al minuto, quelle di sole per il luogo preciso entro circa un minuto. Non si interroga nessun servizio esterno.
  - **Per vedere com'è in qualsiasi momento**, aggiungi `?eclipse=lunar` o `?eclipse=solar` all'indirizzo della pagina (o `?eclipse=2035-09-02` per la data di un'eclisse precisa): la prossima eclisse di quel tipo visibile dal luogo mostrato viene riprodotta come se succedesse adesso, 60 volte più veloce, nel riquadro e nel cielo del riquadro Ora. Toglilo dall'indirizzo per tornare alla normalità.

<a id="11-last-24-hours"></a>
## 11. Ultime 24 ore

<img src="images/last-24-hours.webp" alt="Il riquadro Ultime 24 ore: schede, un grafico della temperatura e i pulsanti e la striscia dello zoom sotto" width="600">

*Il riquadro Ultime 24 ore con schede, pulsanti di zoom rapido e striscia dello zoom.*

Grafici a linee delle ultime 24 ore. Usa le schede per passare tra **Temp**, **Pressione**, **Vento**, **Pioggia**, **Neve** (solo quando c'è neve), **Sole / UV**, **Umidità** e **Base delle nubi** (la base delle nubi stimata, calcolata da ogni temperatura e umidità registrata, come nel riquadro Ora). Muovi il mouse (o il dito) lungo un grafico per leggere il valore in qualsiasi momento. I grafici con più di una linea hanno una piccola legenda sopra.

- **Vento:** le raffiche (giallo) e la velocità media (blu). Le piccole frecce bianche lungo il bordo superiore mostrano la direzione principale del vento per ogni parte del grafico e indicano dove soffia il vento (una freccia verso il basso a destra significa vento da nord-ovest). Non sono mai più di 12, per quanto ingrandisci; i periodi di calma non hanno freccia. La stazione registra una sola direzione, quindi le frecce valgono per entrambe le linee. La lettura nomina anche la direzione, per esempio "Da NO".
- **Pioggia:** la linea è la pioggia di oggi finora (riparte a mezzanotte); l'area ombreggiata è l'**intensità**, quanto forte pioveva, in mm/h o in/h, da leggere sulla scala a destra.
- **Neve:** l'area ombreggiata è l'altezza della neve alla stazione JMA (scala a sinistra); la linea blu è la neve fresca all'ora (scala a destra). La JMA comunica la neve una volta all'ora, quindi questo grafico ha un punto all'ora.
- **Sole / UV:** l'area ombreggiata è la forza della radiazione solare (W/m², scala a sinistra); la linea viola è l'**indice UV** (scala a destra, numeri interi).

**Ingrandire per vedere più dettagli.** Il grafico grande può mostrare una parte del giorno, e la scala si adatta così si vedono anche piccoli cambiamenti. A 6 ore o meno ogni lettura registrata è segnata con un punto.

- **Zoom rapido:** sotto il grafico tocca **24 h**, **12 h**, **6 h**, **3 h** o **1 h** per vedere le ultime ore. Per un altro luogo, con letture orarie, il più breve è 6 h.
- **Striscia dello zoom:** la sottile striscia sotto il grafico mostra tutto il giorno in miniatura, con la parte mostrata evidenziata in azzurro.
  - Trascina la finestra azzurra per muoverti lungo il giorno.
  - Trascina il bordo sinistro o destro per mostrare più o meno tempo.
  - Tocca un punto qualsiasi della striscia per saltarci.
- **Tastiera:** fai clic sulla striscia, o raggiungila con Tab, poi:
  - ← e → spostano la finestra
  - ↑ ingrandisce, ↓ riduce
  - Home va all'inizio del giorno, Fine all'ultima lettura
- **Etichetta dell'ora:** l'etichetta accanto ai pulsanti mostra gli orari mostrati, o "Tutto il giorno".
- **Aggiornamento in diretta:** finché la finestra include l'ultima lettura, scorre con l'arrivo di nuove letture. Se sei tornato indietro nel tempo, resta dove l'hai messa.

<a id="12-wind-rose"></a>
## 12. Rosa dei venti

<img src="images/wind-rose.webp" alt="Il riquadro Rosa dei venti: raggi colorati per classe di velocità intorno alla quota di calma al centro, con schede e una legenda" width="600">

*La rosa dei venti: raggi più lunghi significano che il vento è venuto più spesso da lì.*

Una rosa dei venti mostra **da dove è soffiato il vento**, e con che forza.

- **Come leggerla:** ogni raggio punta verso una direzione. Più lungo è il raggio, più spesso il vento è venuto da lì. I colori mostrano le classi di velocità; vedi la legenda sotto.
- **Schede:** **Oggi**, **7 giorni**, **30 giorni**, **60 giorni**, **90 giorni**, **12 mesi** e **Periodo selezionato**. Con Periodo selezionato scegli le tue date in un calendario.
- **Calma:** il numero al centro è la parte del tempo in cui non c'era affatto vento.
- **Oggi:** come le altre schede, Oggi mostra i colori della velocità e la quota di calma. Per la stazione conta ogni lettura da mezzanotte. Per un altro luogo contano le ore del modello meteo di oggi finora. Se quelle letture non si possono ottenere, Oggi mostra invece la semplice rosa della stazione, senza velocità.

<a id="13-local-airport-information"></a>
## 13. Informazioni sull'aeroporto locale

<img src="images/airport.webp" alt="Il riquadro Informazioni sull'aeroporto locale: bollettini METAR e TAF in codice e in parole semplici, la tendenza dei ritardi e la stima della pista" width="600">

*Il riquadro dell'aeroporto con il bollettino attuale (METAR) e la previsione (TAF).*

Questo riquadro mostra i bollettini meteo aeronautici di un aeroporto, spiegati in parole semplici. L'aeroporto di casa è **Odate–Noshiro (RJSR)**.

- **METAR (bollettino attuale) e TAF (previsione):**
  - Entrambi sono mostrati come codice originale e tradotti in parole di tutti i giorni, con l'età di ogni bollettino.
  - **Base delle nubi stimata:** quando l'aeroporto comunica quanto sono alte le nuvole, una riga sotto mostra la base delle nubi stimata alla stazione (o al luogo che stai guardando) da temperatura e punto di rugiada, con la distanza dall'aeroporto, così puoi confrontarle. Viene omessa quando l'aeroporto è a più di 50 km, dove i cieli non sono confrontabili. Le altezze delle nubi dell'aeroporto sono misurate; la stima no.
  - **Previsione in parole semplici** apre una versione facile da leggere del TAF.
  - Un aeroporto che non emette un proprio TAF usa quello dell'aeroporto più vicino che lo fa.
- **"Il meteo potrebbe causare ritardi":**
  - Una tendenza *Improbabile*, *Possibile* o *Probabile*, basata solo sul meteo (nebbia, nubi basse, forte vento al traverso, neve, ghiaccio, temporali).
  - Non è una segnalazione di ritardi reali dei voli.
- **Direzione stimata della pista:** in che direzione è probabile che gli aerei atterrino e decollino, in base al vento. È solo una stima; nessuna fonte pubblica dà la pista in uso.
- **Altri aeroporti:**
  - Scrivi un codice ICAO (per es. *RJTT*), un codice IATA (per es. *HND*) o un nome nella casella di ricerca.
  - La pagina ricorda la tua scelta. **Torna a RJSR** torna all'aeroporto di casa.
  - Quando guardi un altro luogo, il riquadro si apre sull'aeroporto più vicino che emette bollettini.
- **Di notte:**
  - I piccoli aeroporti di notte smettono di emettere bollettini. Il riquadro dice allora che l'aeroporto è chiuso di notte e quando è atteso il prossimo bollettino.
  - Se un bollettino è in ritardo durante l'orario normale, il riquadro lo dice e propone l'aeroporto più vicino che ne emette ancora.

<a id="14-history-and-comparison"></a>
## 14. Storico e confronto

Grafici del meteo passato alla stazione.

<img src="images/history.webp" alt="Il riquadro Storico e confronto: una barra per l'escursione termica di ogni giorno con quelle dell'anno scorso come barre bordate dietro, e il riassunto sotto" width="880">

*Ultimi 30 giorni confrontati con gli stessi giorni dell'anno scorso: le barre piene sono quest'anno, quelle bordate l'anno scorso.*

1. **Scegli un periodo:** ultimi 30 giorni, ultimi 60 giorni, ultimi 90 giorni, quest'anno finora, ultimi 12 mesi, ultimi 5 anni, tutto, o **Periodo personalizzato…** con un calendario.
2. **Scegli un confronto:** nessuno, **lo stesso periodo dell'anno scorso**, o **i N giorni precedenti** (lo stesso numero di giorni subito prima del periodo: con "Ultimi 30 giorni" dal 4 nov al 3 dic è dal 5 ott al 3 nov). Ogni giorno è abbinato al proprio giorno di confronto: il 12 nov al 12 nov dell'anno scorso, o al 13 ott con i 30 giorni precedenti. Nota: il confronto con i giorni subito prima risente della stagione (novembre è per natura più freddo di ottobre); "lo stesso periodo dell'anno scorso" confronta cose uguali. Oggi è omesso finché il riepilogo del giorno non viene salvato a mezzanotte.
3. **Scegli con le schede cosa vedere:**
   - **Escursione termica:** dalla temperatura minima alla massima di ogni giorno (o mese) come barra. Il confronto è la barra vuota bordata dietro, così vedi a colpo d'occhio se questo periodo è stato più caldo o più freddo.
   - **Pioggia:** la pioggia di ogni giorno (o mese) come barra, con lo stesso giorno del confronto come barra bordata dietro. Passa sopra un giorno per leggerlo; la lettura dà anche il totale progressivo fino a quel giorno in entrambi i periodi.
   - **Raffica massima:** la raffica più forte di ogni giorno, allo stesso modo.
   - **Sole** (solo stazione di casa) e **Percorso del vento:** come la pioggia: barre, con i totali progressivi nella lettura.
   - **Pressione** (solo stazione propria): la pressione più bassa e più alta di ogni giorno (o mese) come barra, con il confronto come barra con contorno dietro, come per l’escursione termica.
4. **Leggere ogni giorno:** passa sopra il grafico, toccalo, o fai clic e usa i tasti freccia (Home e Fine saltano alle estremità, Esc cancella). La riga sopra il grafico mostra i valori di quel giorno e del giorno di confronto, con la sua data, per esempio "gio 12 nov · 0,1–10,3 °C · 12 nov 2025: 2,6–12,2 °C" o "… · 13 ott: 9,3–26,7 °C". Nei periodi lunghi ogni barra è un mese.

5. **Aprire un giorno ora per ora:** nelle viste per giorno (ultimi 30, 60 o 90 giorni, o un periodo personalizzato fino a circa 200 giorni) fai clic o tocca la barra di un giorno (o premi Invio sul giorno scelto). Il grafico mostra allora quel giorno da mezzanotte a mezzanotte, confrontato con il giorno di confronto (per esempio la stessa data dell'anno scorso):
   - **Escursione termica:** la temperatura durante la giornata; la linea continua è il giorno scelto e quella grigia tratteggiata il giorno di confronto, con la massima e la minima di entrambi i giorni segnate (punti pieni per il giorno scelto, vuoti per quello di confronto; sui telefoni nel grafico ci sono solo i numeri del giorno scelto, e quelli del giorno di confronto nel riassunto sotto).
   - **Pioggia, Sole, Percorso del vento:** come è cresciuto il totale durante la giornata, così vedi quando ha piovuto o c'era il sole.
   - **Raffica massima:** le raffiche durante la giornata.
   - **Pressione:** la pressione nel corso della giornata.
   I pulsanti **‹ ›** ai lati della data vanno al giorno prima o dopo (il giorno di confronto si sposta insieme, e una lettura scelta resta alla stessa ora); Pagina su e Pagina giù fanno lo stesso da tastiera. Restano dentro il periodo scelto, e la freccia è grigia il primo o l'ultimo giorno. **Indietro** torna poi al periodo, con evidenziato il giorno in cui eri.
   Passa sopra o usa i tasti freccia per leggere entrambi i giorni a qualsiasi ora. Puoi cambiare scheda e restare sullo stesso giorno. Il riassunto sotto mette quel giorno a confronto con il giorno di confronto. Per tornare indietro fai di nuovo clic o tocca il grafico, premi **Torna a …** o Esc. Con mouse o tastiera il giorno guardato resta evidenziato; su uno schermo tattile non resta selezionato niente, così puoi continuare subito a scorrere. Per la stazione di casa il giorno ha una lettura ogni 5 o 10 minuti; per gli altri luoghi il modello ne dà una all'ora.

<img src="images/history-day.webp" alt="Un giorno aperto ora per ora: il giorno scelto come linea continua e la stessa data dell'anno scorso come linea tratteggiata, con massime e minime segnate" width="880">

*Un giorno aperto ora per ora, confrontato con la stessa data dell'anno scorso.*

La legenda sotto il grafico dice quali date copre ogni colore o linea. La scala mostra numeri tondi con l'unità in alto.

**Riassunto:** un elenco sotto il grafico dà la temperatura media, la massima, la minima, la pioggia totale, il sole e la raffica più forte del periodo, ognuno con un semplice confronto come "1,1° più caldo", "27% più asciutto" o "Più o meno uguale" (arancio = più caldo, blu = più freddo o più piovoso, giallo-arancio = più asciutto). Alla stazione propria l’elenco dà anche la **pressione media** (il punto medio tra massima e minima di ogni giorno), per esempio «2.7 hPa più alta»; una pressione media più alta di solito significa tempo più stabile.

### Rapporti climatici

<img src="images/climate-reports.webp" alt="Un rapporto climatico: novembre 2026 giorno per giorno, con in alto media, estremi, pioggia, sole e raffica massima del mese" width="880">

*Un rapporto climatico: novembre 2026 giorno per giorno, con in alto media, estremi, pioggia, sole e raffica massima del mese.*

Il pulsante **Rapporti climatici** in alto in questa scheda (solo la stazione di casa) apre una pagina con le registrazioni della stazione in tabelle:

- **Mese** mostra ogni giorno: temperatura media, massima e minima con gli orari, pioggia, sole, vento e raffica massima. **Anno** mostra ogni mese allo stesso modo; fai clic su un mese per aprirlo. I valori estremi del periodo sono evidenziati.
- Scegli con l’elenco e **Mostra**, oppure scorri con **‹ ›**. °C/°F e l’unità del vento sono quelli della pagina meteo e si possono cambiare anche qui.
- I **gradi giorno** indicano quanto riscaldamento o raffrescamento richiedeva il tempo: ogni giorno aggiunge i gradi di cui la sua media è stata sotto (riscaldamento) o sopra (raffrescamento) 18,3 °C (65 °F).
- **Stampa** mette un mese o un anno su un foglio A4. **Scarica come testo** salva il classico riepilogo climatico in testo semplice (sempre in inglese), nella forma usata da molti programmi meteo.
- Oggi viene aggiunto dopo mezzanotte.

<a id="15-totals-records-and-average-year"></a>
## 15. Totali, record e anno medio

<img src="images/records.webp" alt="Il riquadro Totali e record: i pannelli Pioggia, Sole e Record affiancati" width="880">

*I tre pannelli: Pioggia, Sole e Record.*

Tre pannelli che riassumono i dati a lungo termine. Il titolo dice "Totali e record" finché non c'è un anno medio, poi "Totali, record e anno medio".

- **Pioggia:** pioggia di questo mese e di quest'anno; **giorni piovosi quest'anno** (giorni con almeno 0,3 mm / 0,01 in); **ultima pioggia** ("Oggi", "Ieri" o "12 giorni fa", con la quantità di quel giorno); e **a questa data l'anno scorso**, la pioggia negli stessi giorni del mese dell'anno scorso (per esempio 1–3 dic dell'anno scorso quando è il 3 dic), così puoi confrontare questo mese finora. Passa sopra questa etichetta o toccala per vedere quali giorni vengono confrontati; viene omessa quando l'anno scorso non ha dati completi per quei giorni. D'inverno (stazione di casa in Giappone) compaiono altre due righe: **Neve caduta quest'inverno**, la neve fresca sommata ora per ora dall'inizio dell'inverno (la JMA fa iniziare l'inverno il 1° agosto), e **Massima quest'inverno** con la data. Passa sopra "Neve caduta quest'inverno" o toccala per vedere la stazione e il giorno in cui è iniziato il conteggio; il sito conta solo dal giorno in cui ha iniziato a tenere il registro della neve. Appena c'è un anno medio, una barra blu mostra la pioggia di quest'anno finora come parte di quella di un anno medio (per esempio "80% della pioggia di un anno medio"). La piccola tacca bianca sulla barra mostra quanta parte dell'anno è passata: una barra oltre la tacca significa finora più piovoso del solito, una barra prima più asciutto. Passa sopra la barra o toccala per questa spiegazione. Sotto: la pioggia di un anno medio e il numero di giorni piovosi.
- **Sole:** questo mese e quest'anno, la **media giornaliera di questo mese** (solo giorni conclusi, così questa mattina non la abbassa), il **giorno più soleggiato** di sempre con la data, e **a questa data l'anno scorso**, più una barra gialla come per la pioggia appena c'è un anno medio (solo stazione di casa). Il sole è in ore e minuti ("61 h 12 min"); i totali annuali in ore intere.
- **Record:** giorno più caldo, giorno più freddo, raffica più forte e giorno più piovoso, ognuno con la data (con l'anno se non è quest'anno), più la temperatura media di un anno medio. Per la stazione di casa c'è anche **Più fulmini**: il giorno con più fulmini nel registro, e quanti. Fai clic o tocca il nome (⚡, sottolineato) per aprire la mappa dei fulmini di quel giorno. La riga in fondo dice da quando partono i record ("Record dal …") e quali anni coprono le medie. Alla stazione propria elenca anche la **pressione più alta e più bassa** registrate, con le loro date.
- **Anno medio:** le medie vengono da ogni anno solare completo con dati. Finché non ce n'è uno, il pannello dice "Le medie compaiono dopo il primo anno solare completo di misure." Con solo uno o due anni completi una "media" sarebbe in realtà un anno solo, quindi il riquadro confronta allora con l'ultimo anno completo nominandolo ("Totale nel 2026", "85% della pioggia del 2026", titolo "Totali, record e 2026") e dice "Le medie iniziano quando sono registrati 3 anni completi." Da tre anni completi mostra il vero anno medio.
- Su un telefono i tre pannelli stanno uno sotto l'altro. Per un altro luogo (senza dati sul sole) i pannelli Pioggia e Record si dividono la larghezza.
- **Per un altro luogo** i record vengono da un modello meteo storico. Il riquadro dice fin dove arrivano ("record dal …"). Con il tempo si aggiungono altri anni.

<a id="16-footer-updates-credits-and-privacy"></a>
## 16. Piè di pagina: aggiornamenti, fonti e privacy

- **Su questa stazione:** una riga che dice cosa mostra la pagina e dove si trova la stazione (solo per la stazione di casa).
- **Aggiornato:** quando è arrivata l'ultima lettura, e la versione del programma della stazione.
- **Invia un commento:** apre un piccolo modulo per far sapere al proprietario del sito qualcosa che non va, un'idea, o una traduzione da migliorare. Scegli l'argomento, scrivi il messaggio (fino a 1.000 caratteri) e, solo se vuoi una risposta, il tuo indirizzo e-mail, e premi **Invia**. Il messaggio va solo al proprietario del sito, che lo legge nell'area di amministrazione del sito; non viene inviato a nessun'altra azienda. Insieme vengono inviati la lingua della pagina, il luogo mostrato e il nome del tuo browser, nient'altro. Puoi inviare alcuni messaggi al giorno. Chiudi il modulo con ✕, Esc o un clic fuori: quello che hai scritto resta finché non viene inviato. (Il proprietario può disattivare il modulo; il link allora sparisce.)
- **Aggiungi alla schermata Home** (solo iPhone e iPad): i passaggi per [mettere la pagina nella schermata Home](#add-to-home-screen).
- **Notifiche** (se il proprietario del sito le offre): la stessa finestra del pulsante **Notifiche** nell’intestazione; vedi [Notifiche su telefono, tablet o computer](#alerts).
- **Fonti:** link a ogni fonte di dati che la pagina usa:
  - la stazione Davis e CumulusMX
  - Xweather e Open-Meteo (se il proprietario del sito ha scelto un modello preciso per le previsioni della stazione, come JMA o ECMWF, il piè di pagina lo indica)
  - JMA (allerte; per la stazione di casa in Giappone anche l'altezza della neve AMeDAS e il pluviometro riscaldato, elaborati da questo sito) e USGS
  - EUMETNET – MeteoAlarm: allerte in Europa
  - National Interagency Fire Center (USA): incendi boschivi negli USA
  - ACIS (centri climatici regionali della NOAA): altezza della neve negli USA, ed Environment and Climate Change Canada: altezza della neve in Canada (ciascuno solo mentre il suo dato è mostrato)
  - WSL Istituto per lo studio della neve e delle valanghe SLF (Svizzera), SMHI (Svezia) e Istituto meteorologico finlandese: altezza della neve, elaborata da questo sito (ciascuno solo mentre il suo dato è mostrato)
  - aviationweather.gov e OurAirports
  - NOAA SWPC, Windy.com e OpenStreetMap
- **Privacy:**
  - **Tutti i dettagli:** **Privacy e i tuoi dati**, in fondo alla pagina, dice chi gestisce il sito, cosa viene conservato, perché e per quanto tempo, e quali diritti hai.
  - **Nessun tracciamento:** il sito non usa cookie e non ti traccia.
  - **Le tue impostazioni restano nel browser:** unità, lingua, tema, stile della bussola, luogo scelto, luoghi salvati e aeroporto scelto vengono conservati solo nel tuo browser, mai sul server.
  - **Le posizioni vengono arrotondate:** ogni posizione viene arrotondata (a circa 1–10 km) prima di chiedere qualcosa a un servizio meteo, quindi la tua posizione esatta non viene mai inviata né conservata.
  - **Protezione dagli abusi:** per evitare abusi, una forma resa irriconoscibile del tuo indirizzo internet viene conservata per un giorno.
  - **Conteggi anonimi delle pagine:** il proprietario del sito vede quante volte la pagina è stata vista ogni giorno, e i totali giornalieri di alcune scelte (lingua, unità, tema, telefono o computer, il luogo guardato, il paese e il sito che ha portato qui). Non viene conservato nulla che ti renda riconoscibile, e non si conta proprio niente se il tuo browser chiede di non essere tracciato (Do Not Track o Global Privacy Control). Se una parte della pagina si guasta nel tuo browser, vengono inviati il messaggio d'errore e il nome del browser perché si possa correggere.
  - **Commenti:** se invii un commento, il tuo messaggio (e il tuo indirizzo email, se lo indichi) viene conservato al massimo per 12 mesi.
  - **Notifiche:** solo se le attivi, questo sito conserva l’indirizzo che il browser gli fornisce per inviarle, due chiavi che le cifrano, le tue scelte e quali notifiche sono state inviate e sono arrivate. Nessun nome, indirizzo email o posizione. I messaggi passano dal servizio push del produttore del browser (Apple, Google, Mozilla o Microsoft), che non può leggerli. Tutto viene cancellato quando le disattivi, o dopo un anno senza aprire la pagina.
  - **Windy:** se la mappa radar è di Windy.com, un servizio separato, si carica solo dopo che premi **Mostra la mappa**. Windy vede allora il tuo indirizzo internet e può salvare dati nel browser.

<a id="17-station-data-and-estimated-data"></a>
## 17. Dati della stazione e dati stimati

| | Stazione di casa (Fujisato) | Qualsiasi altro luogo |
|---|---|---|
| Letture attuali | Misurate da una vera stazione meteo, ogni pochi secondi | Stimate da un modello meteo (Open-Meteo), aggiornate circa ogni 10 minuti |
| Vento "Ora" ogni 2 secondi | Sì (bussola Semplice) | No |
| Storico e record | Dati della stazione stessa | Dati storici di modello (ERA5), più regolari delle misure reali |
| Ore di sole | Sì | Non mostrate (i modelli le sovrastimano) |
| Allerte | Agenzia Meteorologica Giapponese | Xweather, dove disponibile; in Giappone la JMA; negli USA il National Weather Service; in Europa MeteoAlarm come riserva |
| Temperatura e umidità nel riquadro Ora | Misurate dalla stazione | Da una stazione meteo pubblica vicina se è abbastanza vicina (capitolo 3), altrimenti stimate |
| Chip di stato | **Live** | **Live** con una stazione vicina, altrimenti **Stimato** |

Le stime di modello descrivono una zona di qualche chilometro, non un punto preciso. Colline, coste e città possono far differire le condizioni reali.

<a id="18-questions-and-troubleshooting"></a>
## 18. Domande e soluzione dei problemi

**La pagina dice "Dati dimostrativi".**

I dati attuali della stazione non erano raggiungibili, quindi vengono mostrati valori di esempio. La pagina continua a provare e torna da sola ai dati attuali.

**Un riquadro mostra "--".**

Quel valore ora non è disponibile. Per esempio un sensore non trasmette, o un servizio esterno non ha risposto. La pagina riprova automaticamente.

**Dopo un aggiornamento del sito la pagina sembra vecchia o strana.**

Di solito il browser scarica da solo la nuova versione alla visita successiva. Se sembra ancora sbagliata, ricarica completamente: **Ctrl+F5** su Windows, **Cmd+Maiusc+R** su un Mac. Su un telefono chiudi la scheda e riapri la pagina.

**Come vedo come appaiono le viste della neve quando non c'è neve?**

Aggiungi `?snowdemo=1` alla fine dell'indirizzo della pagina (per esempio `…/pws/?snowdemo=1`) e aprilo. La pagina mostra allora neve inventata: la riga della neve e il terreno innevato nel riquadro Ora, la sezione neve in Pioggia e neve, la scheda Neve in Ultime 24 ore e le righe invernali nel riquadro dei record. Funziona solo per la stazione di casa in Giappone. Non cambia niente per gli altri, e aprire la pagina senza `?snowdemo=1` riporta i dati reali.

**"Usa la mia posizione" non funziona.**

Controlla che il browser abbia il permesso di condividere la tua posizione con il sito. Puoi sempre anche cercare il luogo per nome.

**Come riporto tutte le mie impostazioni all'inizio?**

Cancella i dati salvati di questo sito nelle impostazioni del browser. La pagina ricomincia allora come alla prima visita.

**Alcuni testi sono ancora in inglese.**

Quel testo non è ancora tradotto. Le traduzioni vengono aggiunte e controllate col tempo.

**C'è una pagina di amministrazione?**

Sì, ma solo per il proprietario della stazione, e solo dalla rete di casa del proprietario: da altrove `/admin/` dice solo "Non disponibile qui". Mostra se la stazione, i database e le attività pianificate funzionano (con un registro dei problemi e di quando sono stati risolti, la batteria e la ricezione della console, e se c'è un aggiornamento di CumulusMX), e permette al proprietario di pubblicare un breve avviso, scegliere quali riquadri compaiono e in che ordine, quali lingue sono offerte, il colore d'accento, il carattere e se la pagina parte scura o chiara, e riformulare qualsiasi testo, quindi la pagina di un'altra stazione può apparire un po' diversa (o offrire meno lingue) da quanto descritto qui. La configurazione è descritta nella guida all'installazione.

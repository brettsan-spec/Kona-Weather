# Tableau de bord météo : manuel d'utilisation

[English](user-manual.md) · [日本語](user-manual.ja.md) · [Español](user-manual.es.md) · **Français** · [Deutsch](user-manual.de.md) · [Italiano](user-manual.it.md) · [Nederlands](user-manual.nl.md) · [繁體中文](user-manual.zh.md) · [한국어](user-manual.ko.md) · [Ελληνικά](user-manual.el.md)

> **Traduction automatique :** ce manuel a été traduit automatiquement depuis l'anglais et peut contenir des erreurs ou des tournures maladroites. En cas de différence, c'est la [version anglaise](user-manual.md) qui fait foi. Les textes à l'écran peuvent varier légèrement selon la langue choisie sur la page.

Ce manuel explique toutes les fonctions du tableau de bord météo et comment les utiliser.

Le tableau de bord affiche la météo en direct d'une station météo domestique à Fujisato, préfecture d'Akita (Japon). Il peut aussi afficher une météo estimée pour n'importe quel autre lieu du monde. Tout tient sur une seule page, divisée en cartes.

> **Brouillon.** Ce manuel décrit le site tel qu'il était en décembre 2026. Les images proviennent de la page de la station de Fujisato en décembre 2026 ; la page d'une autre station peut utiliser d'autres cartes, couleurs ou langues. Pour installer le tableau de bord sur votre propre serveur, consultez le [guide d'installation](installation-guide.md) (en anglais).

<img src="images/overview.webp" alt="Le tableau de bord complet sur un grand écran : en-tête, carte Instant, prévision et radar, puis les cartes vent, baromètre, pluie et UV" width="880">

*Le tableau de bord sur un écran d'ordinateur (thème sombre, soirée à Fujisato).*

---

## Sommaire

1. [Se repérer](#1-getting-around)
2. [L'en-tête : réglages et état](#2-the-header-settings-and-status)
3. [Voir la météo d'un autre lieu](#3-seeing-the-weather-for-another-place)
4. [Instant : conditions actuelles](#4-now-current-conditions)
5. [Prévision et radar](#5-forecast-and-radar)
6. [Vent](#6-wind)
7. [Baromètre](#7-barometer)
8. [Pluie et neige](#8-rain-and-snow)
9. [Soleil et UV](#9-sun-and-uv)
10. [Astronomie et espace](#10-astronomy-and-space)
11. [Dernières 24 heures](#11-last-24-hours)
12. [Rose des vents](#12-wind-rose)
13. [Informations sur l'aéroport local](#13-local-airport-information)
14. [Historique et comparaison](#14-history-and-comparison)
15. [Totaux, records et année moyenne](#15-totals-records-and-average-year)
16. [Pied de page : mises à jour, crédits et confidentialité](#16-footer-updates-credits-and-privacy)
17. [Données de la station et données estimées](#17-station-data-and-estimated-data)
18. [Questions et dépannage](#18-questions-and-troubleshooting)

---

<a id="1-getting-around"></a>
## 1. Se repérer

- **La page se met à jour toute seule.** Inutile de la recharger. Les nouvelles mesures arrivent toutes les quelques secondes, et les autres informations (prévisions, alertes, séismes, bulletins d'aéroport) se renouvellent selon leur propre rythme.
- **Les valeurs qui changent clignotent.** Quand une mesure change, elle s'éclaire brièvement puis s'estompe, pour que vous voyiez ce qui vient de changer.
- **Survolez ou touchez pour en savoir plus.** Beaucoup de nombres, libellés et icônes affichent une explication quand vous les survolez avec la souris, ou que vous les touchez sur un téléphone ou une tablette.
- **Utilisable au clavier.** Vous pouvez atteindre chaque commande avec la touche Tab et l'ouvrir avec Entrée. Échap ferme toute fenêtre ouverte.
- **Téléphones et tablettes.** Sur les petits écrans, les cartes s'empilent sur une colonne. Sur les écrans plus larges, elles se placent côte à côte.
- **Sur votre écran d'accueil.** Vous pouvez mettre la page sur l'écran d'accueil du téléphone, ou l'installer sur un ordinateur, et l'ouvrir comme une application : voir [Ajouter la page à l'écran d'accueil](#add-to-home-screen) plus bas.

<img src="images/phone-light.webp" alt="Le tableau de bord sur un téléphone avec le thème clair : les boutons de l'en-tête au-dessus de la carte Instant" width="300">

*Sur un téléphone (thème clair) : les boutons de l'en-tête passent sur plusieurs lignes et les cartes s'empilent.*

<a id="add-to-home-screen"></a>

### Ajouter la page à l'écran d'accueil

La page peut se placer sur votre écran d'accueil (ou dans la liste des applications de l'ordinateur) comme une application. Elle s'ouvre dans sa propre fenêtre sans barre d'adresse et affiche toujours les dernières données ; rien n'est gardé pour une utilisation hors ligne. C'est le navigateur qui l'ajoute, donc les étapes dépendent de l'appareil. Le nom des boutons peut varier un peu selon les versions.

**iPhone et iPad (Safari)**

1. Ouvrez la page météo dans Safari.
2. Touchez le bouton **Partager** : un carré avec une flèche vers le haut. Sous iOS et iPadOS 26, il n'apparaît plus seul : touchez d'abord **⋯** (trois points) à côté de l'adresse, puis **Partager**. Dans les versions plus anciennes, il est dans la barre du bas (iPhone) ou en haut à droite (iPad).
3. Une liste s'ouvre. Faites défiler **vers le bas**, au-delà de la rangée d'applications et des premières actions, jusqu'à **Sur l'écran d'accueil**. Elle est souvent vers la fin. Si la liste est courte, ouvrez le reste avec la flèche vers le bas. Si elle n'y est pas, touchez **Modifier les actions** tout en bas et ajoutez-la.
4. Laissez **Ouvrir en tant qu'app web** activé (iOS et iPadOS 26), vérifiez le nom et touchez **Ajouter** en haut à droite.

L'icône apparaît sur la dernière page de l'écran d'accueil. Chrome, Edge et Firefox sur iPhone ou iPad ont le même **Sur l'écran d'accueil** dans leur propre menu de partage.

L'application sur iPhone ou iPad garde ses propres réglages, séparés de ceux de Safari : vous devrez peut-être y choisir à nouveau la langue, les unités, le thème et les lieux enregistrés.

**Sur un iPhone ou un iPad, la page vous guide.** Sous l'en-tête, la barre **Ouvrez cette page comme une application** a un bouton **Voir comment faire** avec ces étapes. Fermez-la avec **✕** et elle ne revient plus ; la même aide reste dans le pied de page, sous **Sur l'écran d'accueil**. À la toute première visite, la barre de bienvenue passe d'abord et celle-ci apparaît lors d'une visite suivante. Dans l'application elle-même, rien de cela n'est affiché.

**Téléphones et tablettes Android**

1. Ouvrez la page météo dans Chrome.
2. Touchez **⋮** (trois points) en haut à droite.
3. Touchez **Ajouter à l'écran d'accueil** (certaines versions disent **Installer l'application**), puis **Installer**.

Samsung Internet : touchez **≡** en bas à droite, puis **Ajouter la page à**, puis **Écran d'accueil**. Firefox : **⋮**, puis **Ajouter à l'écran d'accueil**.

**Ordinateurs**

- **Chrome :** cliquez sur le bouton d'installation (un écran avec une petite flèche) au bout de la barre d'adresse, ou **⋮** → **Caster, enregistrer et partager** → **Installer la page en tant qu'application**.
- **Edge :** cliquez sur le bouton d'installation dans la barre d'adresse, ou **⋯** → **Applications** → **Installer ce site en tant qu'application**.
- **Safari sur Mac** (macOS Sonoma ou plus récent) : **Fichier** → **Ajouter au Dock**.
- Firefox sur ordinateur ne peut pas installer de pages ; utilisez un favori.

Pour l'enlever, supprimez-la comme n'importe quelle application (sur un téléphone : appui long sur l'icône).

<a id="alerts"></a>

### Notifications sur votre téléphone, tablette ou ordinateur

La page peut envoyer une notification à votre téléphone, tablette ou ordinateur quand il se passe quelque chose dans la météo **de la station**, même quand la page est fermée. Le propriétaire du site décide de le proposer ou non ; s’il n’y a pas de bouton **Notifications** (une cloche) dans l’en-tête, la fonction est désactivée.

Appuyez sur **Notifications**, choisissez ce que vous voulez, appuyez sur **Activer** et autorisez les notifications quand le navigateur le demande. **Envoyer un test** montre à quoi elles ressemblent.

<img src="images/alerts.webp" alt="La fenêtre Notifications et ses choix : alertes officielles, avis, foudre, gel et heures de silence" width="480">

*Les choix du bouton Notifications (en anglais).*

- **Alertes officielles :** quand une nouvelle alerte météo est émise pour la station. **Aussi les avis de moindre gravité** ajoute les moins graves, plus fréquents. Si quelque chose est déjà en vigueur au moment de l’activation, vous recevez une seule notification en une minute environ, qui commence par « Déjà en vigueur », même pendant les heures de silence.
- **Foudre à proximité :** foudre à moins de 25 km (16 mi) de la station, une fois par orage.
- **Gel cette nuit :** à 18:00 quand la nuit doit descendre à 2 °C (36 °F) ou moins. En plein hiver, quand la plupart des nuits sont aussi froides, rien n’est envoyé.
- **Silence la nuit :** désactivé au départ, les notifications arrivent jour et nuit. Si vous l’activez, une alerte officielle émise entre les deux heures choisies (22:00 à 07:00 au départ, heure de la station) vous parvient à la fin de ces heures si elle est encore en vigueur ; celles de foudre ne sont pas envoyées. Les alertes de danger de mort passent toujours aussitôt. Le mode Ne pas déranger de votre appareil peut rendre muette toute notification, mais elle reste en général dans vos notifications. Si vous utilisez les deux, faites finir les heures de silence en dernier.

Un choix que vous ne voyez pas n’est pas disponible pour cette station. Pour modifier quelque chose, appuyez de nouveau sur **Notifications** : les changements sont enregistrés aussitôt. **Désactiver** supprime votre appareil du site.

**Ce qu’il faut pour les notifications :** ouvrir la page à son adresse `https://`, un navigateur à jour et votre autorisation. Les choix affichés dépendent du site : la foudre nécessite une clé Xweather du propriétaire du site, et les alertes officielles un service météo qui couvre la station.

**iPhone et iPad :** Apple n’autorise les notifications que si la page est sur l’écran d’accueil (iOS 16.4 ou plus récent). [Ajoutez-la](#add-to-home-screen), ouvrez-la depuis cet écran et appuyez sur **Notifications**.

**Ne comptez pas uniquement dessus.** Une notification peut arriver en retard ou ne pas arriver : appareil hors ligne ou en économie d’énergie, ou site en panne. Pour votre sécurité, suivez toujours aussi les services officiels.

<a id="2-the-header-settings-and-status"></a>
## 2. L'en-tête : réglages et état

Le haut de la page affiche le nom du lieu et une rangée de petits boutons appelés « puces ».

<img src="images/header.webp" alt="L'en-tête : nom du lieu, bouton Voir la météo près de chez vous, puces d'état et puces de réglage" width="880">

*L'en-tête : nom du lieu et bouton de lieu (en haut à gauche), puces d'état en dessous, puces de réglage à droite.*

### Puces d'état

| Puce | Ce qu'elle affiche |
|---|---|
| **Davis / CumulusMX** | La station météo et le logiciel qui fournissent les mesures. Affichée seulement pour la station principale. Quand la station envoie ses mesures directement au site, seule la station est indiquée. |
| **En direct** | Si les données sont à jour. Le point vert **pulse** uniquement pendant que des mesures en direct arrivent de la station propre à ce site. Il **reste immobile** pour les autres lieux et quand les données sont inaccessibles. **En direct** signifie des mesures récentes de la station. **Estimé** signifie des données de modèle pour un autre lieu. **Données de démonstration** signifie qu'aucune donnée en direct n'a pu être obtenue et que des valeurs d'exemple sont affichées. **Hors ligne** signifie que les données de la station sont lisibles mais n'ont pas changé depuis plus de 10 minutes (survolez la puce pour voir l'heure de la dernière mesure). Le contour de la puce indique la station : **vert** quand une vraie station transmet (la station principale, ou une station proche pour un autre lieu), **rouge** quand cette station est hors ligne, et gris simple quand il n'y a pas de station (estimations du modèle). Le point suit : rouge (et immobile) quand la station est hors ligne, gris quand les données d'un autre lieu sont inaccessibles (**Indisponible**). |
| **Horloge** | L'heure actuelle du lieu affiché, avec son fuseau horaire. Survolez ou sélectionnez l'horloge pour passer de l'affichage 12 heures à 24 heures. |
| **Séismes** | Le dernier séisme proche (magnitude 2,5 ou plus, à moins de 500 km, ces 14 derniers jours) : sa force, sa distance et il y a combien de temps. Survolez-la, touchez-la ou appuyez sur Entrée pour voir la liste des séismes récents. La puce n'apparaît que tant que le dernier séisme date de moins de 7 jours ; quand rien ne s'est passé depuis une semaine, elle disparaît. |

### Puces de réglage

Survolez une puce (ou touchez-la, ou atteignez-la avec Tab) pour afficher ses choix, puis choisissez-en un. Les choix d'une seule puce s'affichent à la fois ; choisir, toucher ailleurs ou appuyer sur Échap les ferme. Vos choix sont mémorisés dans votre navigateur pour la prochaine visite.

<img src="images/header-theme-menu.webp" alt="La puce Thème ouverte, avec Sombre, Clair et Auto" width="880">

*La puce Thème avec ses choix ouverts.*

| Puce | Choix |
|---|---|
| **Température** | °F ou °C. La pluie suit ce réglage : °F l'affiche en pouces, °C en millimètres. |
| **Vent** | mph, km/h ou m/s. Les distances suivent ce réglage : mph les affiche en miles, les autres en kilomètres. |
| **Pression** | inHg ou hPa. |
| **Thème** | Sombre, Clair ou **Auto**. Auto est clair le jour et sombre la nuit : il passe au clair au lever du soleil et au sombre au coucher du soleil au lieu affiché, au même moment où la carte Instant passe de son ciel de jour à son ciel de nuit (survolez Auto pour l'explication). Si vous utilisez la page à ce moment-là, les deux attendent que vous vous arrêtiez un instant (10 minutes au plus), puis passent doucement d'un thème à l'autre en environ 3 secondes au lieu de sauter. Le responsable du site peut désactiver Auto, et peut aussi faire d'Auto le thème de votre première visite (jusqu'à ce que vous choisissiez Clair ou Sombre). Couleurs sombres ou claires : dans le thème clair, la carte Instant affiche un ciel de jour qui suit la météo (bleu par temps clair, gris-bleu par temps couvert, ardoise sous la pluie) ; la nuit, elle devient un ciel nocturne sombre dans les deux thèmes, avec du texte blanc, des étoiles, la lune (avec la vraie phase de ce soir, comme dans la carte Astronomie, à l'envers au sud de l'équateur) et des étoiles filantes, tandis que ses puces et les autres cartes restent claires. Les valeurs qui changent brillent brièvement en bleu. Les deux thèmes respectent la règle de contraste WCAG AA pour le texte, tout reste donc lisible. |
| **Langue** | English, 日本語, Español, Français, Deutsch, Italiano, Nederlands, 繁體中文, 한국어, Ελληνικά. |

**Langues et unités.** Choisir une langue passe aussi aux unités habituellement utilisées là où cette langue est parlée :

| Langue | Température | Vent | Pression |
|---|---|---|---|
| Anglais, navigateur américain | °F | mph | inHg |
| Anglais, navigateur britannique | °C | mph | hPa |
| Anglais, tout autre navigateur | °C | km/h | hPa |
| Japonais, chinois, coréen | °C | m/s | hPa |
| Espagnol, français, allemand, italien, néerlandais, grec | °C | km/h | hPa |

Vous pouvez ensuite changer n'importe quelle unité. Lors de votre première visite, la page choisit la langue et les unités d'après les réglages de votre navigateur.

**Traductions.** Le texte pas encore traduit reste en anglais. Le japonais est en cours de relecture par une locutrice native. Les autres traductions sont des brouillons en attente de relecture. Le chinois est écrit en caractères traditionnels (usage de Taïwan).

### Annonces du responsable de la station

Une courte note apparaît parfois sous l'en-tête, par exemple « Maintenance du site dimanche de 10:00 à 12:00 ». Une note bleue (couleur d'accent) est une information ; une note ambre avec un signe d'avertissement est un avertissement. Appuyez sur **✕** pour la fermer ; votre navigateur s'en souvient, et seule une annonce nouvelle ou modifiée réapparaît. Les annonces avec une heure de fin disparaissent d'elles-mêmes. Elles sont écrites par le responsable et ne sont pas traduites.

<a id="3-seeing-the-weather-for-another-place"></a>
## 3. Voir la météo d'un autre lieu

Vous pouvez afficher le tableau de bord pour n'importe quel endroit du monde.

1. Ouvrez le choix du lieu de l'une de ces façons :
   - cliquez sur le bouton bleu **Voir la météo près de chez vous** en haut de la page (il indique **Changer de lieu** quand un autre lieu est affiché) ;
   - cliquez sur le **nom du lieu** lui-même (le grand titre avec la flèche ▾) ;
   - lors d'une première visite, utilisez la **barre de bienvenue** bleue sous l'en-tête : **Utiliser ma position** ou **Chercher votre ville**. Fermez-la avec ✕ et elle ne réapparaîtra plus ; elle disparaît aussi définitivement une fois un lieu choisi.
2. Choisissez comment trouver le lieu :
   - **Recherche :** tapez le nom d'une ville ou d'un village, dans n'importe quelle langue, et choisissez-le dans la liste.
   - **Utiliser ma position :** votre navigateur demande l'autorisation, puis la page utilise votre position. Votre position exacte n'est jamais envoyée : elle est d'abord arrondie (voir la [section 16](#16-footer-updates-credits-and-privacy)).
   - **Retour à la station de Fujisato :** revenir à la station principale.
   - **Copier le lien :** copier une adresse web qui ouvre le tableau de bord pour ce lieu. Partagez-la ou ajoutez-la à vos favoris.

<img src="images/place-picker.webp" alt="Le choix du lieu ouvert avec les résultats de recherche pour « Lond » : Londres en Angleterre, au Canada et aux États-Unis, et d'autres villes" width="880">

*Rechercher un lieu : tapez une partie du nom et choisissez-le dans la liste.*

### Enregistrer vos lieux favoris

- **Enregistrer :** quand un autre lieu est affiché, appuyez sur l'**étoile** ☆ à côté de son nom. L'étoile se remplit et le lieu rejoint votre liste. Vous pouvez enregistrer jusqu'à **8 lieux**.
- **Ouvrir :** appuyez sur le nom du lieu (ou sur **Changer de lieu**) et choisissez-en un dans **Lieux enregistrés**. La station principale est toujours en tête de liste, et une coche indique le lieu affiché.
- **Changer l'ordre :** faites glisser un lieu vers le haut ou le bas par la **poignée** (six points) à sa gauche, avec la souris ou le doigt. Ou appuyez une fois sur la poignée : deux boutons fléchés apparaissent sur cette ligne pour le déplacer pas à pas ; appuyez de nouveau sur la poignée quand vous avez terminé. Au clavier, utilisez ↑ et ↓ sur la poignée. La station principale reste en tête. Les poignées apparaissent dès que vous avez enregistré deux lieux.
- **Retirer :** appuyez sur l'étoile pleine ★, à côté du nom ou dans la liste. Après un retrait dans la liste, vous pouvez appuyer sur **Annuler**.
- **La station est toujours dans la liste :** quand la station est affichée, son étoile est pleine. Elle ne peut pas être retirée ; appuyer dessus le rappelle simplement.
- **Choisir le lieu sur lequel la page s'ouvre :** appuyez sur l'**épingle** à côté d'un lieu dans **Lieux enregistrés** (la station aussi). La page s'ouvre ensuite sur ce lieu, quel que soit le dernier lieu consulté ; la ligne sous la liste le nomme. Appuyez de nouveau sur l'épingle pour l'enlever. Sans épingle, la page s'ouvre sur le dernier lieu consulté. Un lien partagé ouvre toujours son propre lieu.
- **Si la liste est pleine,** la page vous demande de retirer d'abord un lieu. Rien n'est retiré tout seul.
- **Enregistrés uniquement dans ce navigateur :** aucun compte n'est nécessaire et la liste n'est jamais envoyée au serveur. Elle n'apparaît donc pas sur vos autres appareils, et elle est perdue si vous effacez les données du navigateur ou utilisez une fenêtre privée. Safari peut aussi la supprimer si vous l'utilisez environ 7 jours sans ouvrir ce site.

<img src="images/saved-places.webp" alt="Le choix du lieu avec trois lieux enregistrés sous la station principale et une étoile pleine à côté du nom de Londres ; Londres est épinglé, la page s'ouvre donc sur Londres" width="880">

*Lieux enregistrés : la station d'abord, puis votre liste. L'étoile à côté du nom enregistre ou retire le lieu affiché. L'épingle choisit le lieu sur lequel la page s'ouvre.*

**Ce qui change pour un autre lieu :**

- La page mémorise le lieu et s'y ouvre lors de votre prochaine visite.
- **Un changement en douceur :** le titre indique un instant le chargement, puis toute la page passe en fondu de l'ancien lieu au nouveau, y compris entre un ciel de jour et un ciel de nuit (et entre clair et sombre si votre thème est Auto). Les cartes plus lentes n'affichent que leur titre et apparaissent en fondu à l'arrivée de leurs données. Si votre appareil est réglé pour réduire les animations, la page change sans fondu.
- La puce d'état de l'en-tête indique **Estimé** (ou **En direct** quand une station proche fournit la température) et porte un **ⓘ** ambre. Survolez la puce, touchez-la ou atteignez-la avec Tab pour lire d'où viennent les valeurs. Le ⓘ pulse quelques fois à l'ouverture d'un lieu, puis reste immobile.
- **Aucune commune à cet endroit précis ?** Votre position est arrondie à environ 5 km : près de la côte, elle peut donc tomber dans l'eau. La page affiche alors la commune la plus proche, par exemple « Près de Séné ».
- **Station météo proche :** si quelqu'un exploite une station météo publique (partagée ouvertement sur Windy.com) à moins de 5 km du lieu, à une altitude similaire (pas plus de 150 m au-dessus ou en dessous), avec une mesure des 30 dernières minutes, la carte Instant utilise ses **vraies mesures** pour la température, le ressenti, le point de rosée, l'humidité, le maximum et le minimum du jour (quand la station a transmis depuis minuit) et la variation sur la dernière heure. La puce d'état indique alors **En direct**, et une ligne sous les nombres nomme la station (avec un lien vers sa page sur Windy.com), son exploitant et sa distance, avec un lien pour ajouter votre propre station. Les autres cartes restent sur les estimations du modèle. Là où il n'y a pas de telle station, tout reste estimé : c'est un bonus, pas quelque chose dont la page dépend. Sur un site sans station météo propre, le lieu principal fonctionne de la même façon.
- Quelques éléments propres à la station disparaissent : la puce Davis, la mesure de vent toutes les 2 secondes, la phrase de prévision de la station elle-même, la durée d'ensoleillement et la version du logiciel.

Tout point à moins d'environ 8 km de la station compte comme la station elle-même. Pour savoir en quoi les estimations diffèrent des mesures de la station, voir la [section 17](#17-station-data-and-estimated-data).

<img src="images/place-london.webp" alt="Le tableau de bord affichant Londres : la puce d'état de l'en-tête indique Estimé, avec un signe d'information ambre" width="880">

*Un autre lieu (centre de Londres) : **Estimé** dans l'en-tête ; le ⓘ ambre explique ce que cela signifie.*

<a id="4-now-current-conditions"></a>
## 4. Instant : conditions actuelles

La grande carte en haut à gauche montre le temps qu'il fait maintenant.

<img src="images/now-card.webp" alt="La carte Instant la nuit : une grande température, des puces d'alerte et de tendance, les conditions et les puces Max / Min sur un ciel étoilé et des sapins sombres" width="440"> <img src="images/now-card-light.webp" alt="La carte Instant de jour avec le thème clair : un ciel ensoleillé avec le soleil et un croissant de lune de jour, des sapins et des arbres nus en bas" width="440">

*La carte Instant par une soirée d'hiver dégagée (thème sombre, à gauche) et par une journée ensoleillée (thème clair, à droite).*

- **Température :** en grand au milieu.
- **Animation météo :** le fond de la carte montre le ciel actuel : soleil, nuages, pluie, neige, brouillard, brume sèche, vent ou orage. Elle suit les conditions réelles et l'heure de la journée. Chaque condition a sa propre couleur pour les distinguer d'un coup d'œil : soleil doré sur bleu par temps ensoleillé (dans le thème sombre, un soleil blanc doré éclatant dans un ciel de jour bleu, plus clair près de l'horizon, encore un peu plus lumineux sur les grands écrans), gris par temps couvert, bleu acier sous la pluie, violet pour un orage, bleu-vert pour la grêle, lavande pour la neige, indigo pour la neige mouillée, cyan pour la pluie verglaçante, gris laiteux pour le brouillard (le brouillard passe aussi devant les arbres et s'épaissit au ras du sol, si bien que les arbres s'y fondent), sable pour la brume sèche, ocre pour la poussière, orange pour la chaleur et indigo pour les nuits dégagées. Une ombre douce derrière le côté du texte garde les chiffres lisibles quoi que fasse le ciel. Les nuages, le brouillard, les traînées de vent, la pluie oblique et les pétales ou feuilles qui volent se déplacent dans le sens du vent. La pluie et la neige suivent le vent mesuré, rafales comprises : la neige tombe doucement par temps calme, dérive avec la brise et vole presque à l'horizontale dans les fortes rafales. Quand le vent tourne, ils ralentissent, s'arrêtent et repartent dans l'autre sens en une demi-minute environ, au lieu de basculer d'un coup. Un vent qui hésite autour du nord ou du sud exact ne les fait pas aller et venir.
  - **Soleil et lune :** tous deux suivent leur vraie trajectoire dans la partie droite de la carte : ils se lèvent à gauche à l'heure réelle du lever du soleil ou de la lune, montent en haut du ciel dégagé à leur point le plus haut de la journée (en hiver, cela arrive plus tôt après le lever, car le vrai soleil d'hiver reste bas), et se couchent à droite en s'enfonçant sous la ligne du sol lointain et derrière les arbres, si bien qu'on ne les voit plus une fois couchés (dans l'autre sens au sud de l'équateur, comme le ciel y apparaît). Le soleil est plus pâle et plus orangé près de l'horizon. La lune montre la vraie phase de ce soir, et un fin croissant brille d'un blanc éclatant la nuit ; quand elle est levée en journée, seule sa partie éclairée se voit, comme dans le vrai ciel (dans le thème clair, la partie éclairée est d'un blanc vif et le reste de la lune apparaît comme un cercle gris pâle, pour que la phase se lise facilement sur le ciel pâle ; elle passe derrière les nuages, comme le soleil). Ils passent derrière les puces de la carte Instant, comme derrière un nuage, mais ne se placent jamais derrière une ligne de texte : quand une ligne cacherait un soleil ou une lune bas, ils avancent un peu le long de leur trajectoire, ou juste au-dessus du texte, pour rester visibles et laisser le texte lisible. Le soleil ne se superpose pas non plus à la lune.
  - **Lever et coucher du soleil :** environ une heure avant le coucher, l'horizon derrière les arbres se réchauffe en doré, devient orange rosé quand le soleil le touche, puis violet au crépuscule tandis que les étoiles apparaissent une à une ; le lever est identique à l'envers. Les nuages, le brouillard et les orages cachent les couleurs, comme dans la réalité.
  - **Le paysage en bas :** une scène de forêt d'hiver, affichée toute l'année sous les puces Max / Min : une forêt de sapins dans la brume au loin, un sol vallonné et, en bas à droite, un groupe de grands sapins avec trois petits feuillus à leurs pieds (un cerisier, un érable du Japon et un ginkgo), proportionnés aux sapins et maintenus sous les puces Max / Min pour ne jamais rivaliser avec la météo. Sur les grands écrans, les grands sapins s'élèvent dans la partie droite vide de la carte ; ils restent toujours à l'écart du texte de la carte, quelle que soit la langue ou la taille du texte (sur les téléphones, ils sont petits). Le sol suit la météo : un léger reflet quand il pleut, une bordure argentée par temps de gel.
  - **Les saisons :** la même scène change avec la saison du lieu affiché (inversée au sud de l'équateur ; sous les tropiques, c'est toujours l'été) :
    - **Printemps :** sol vert tendre avec de l'herbe, le cerisier en fleurs de sakura pâles avec ses branches sombres apparentes, l'érable et le ginkgo d'un vert frais, et des pétales qui traversent la carte les jours secs et venteux.
    - **Été :** sol vert profond avec de l'herbe, les petits arbres en plein feuillage, une brume bleu-vert sur la forêt lointaine et, les nuits chaudes, humides et calmes, quelques lucioles qui clignotent au-dessus du sol.
    - **Automne :** sol brun doré, l'érable rouge profond, le ginkgo doré et le cerisier brun orangé, quelques arbres lointains virant à l'ambre et au rouge, et des feuilles qui volent les jours secs et venteux.
    - **Hiver :** sol brun-gris nu et petits arbres dénudés, avec du givre et de la neige quand il y en a.
    Pour voir une saison à tout moment, ajoutez `?season=spring` (ou `summer`, `autumn`, `winter`) à l'adresse de la page ; l'icône de l'onglet du navigateur suit le même réglage. Avec l'option « réduire les animations » activée, il n'y a ni pétales, ni feuilles, ni lucioles. Les puces Max / Min ont un fond opaque pour que les arbres derrière ne gênent jamais la lecture.
  - **Neige au sol** : le sol se couvre de congères blanches, plus hautes quand il y a plus de neige, et des paquets de neige reposent sur les sapins et le long des branches nues des petits arbres. La hauteur exacte figure sur la ligne « Neige au sol ». Les puces de la carte Instant ont alors aussi un fond opaque, pour que la scène derrière ne gêne jamais la lecture. La neige qui tombe est plus dense que la pluie.
  - **Gel :** quand il gèle (givre, neige, pluie verglaçante ou température de 0 °C / 32 °F ou moins), de fins cristaux de glace poussent depuis les bords de la carte, comme le givre sur une vitre : en plaques irrégulières, plus épaisses dans les coins, un peu différentes à chaque ouverture de la page, et jamais sur le texte de la carte.
  - **Aperçu des animations :** cliquez sur le petit bouton **preview** à côté du titre et choisissez un aspect, comme *Forte pluie* ou *Blizzard*. La ligne sous la température indique « (preview) » pendant la lecture. Choisissez **Conditions actuelles** pour revenir à la vraie météo.
- **Conditions actuelles :** une courte description de ce qui se passe maintenant, déduite des mesures, comme « Partiellement ensoleillé · Venteux » ou « Pluie faible · 0.05 in/h ». Elle décrit le présent, pas la prévision ; la phrase de prévision de la station se trouve dans **Prévision et radar**. La neige peut boucher le pluviomètre de la station : la pluie ou la neige comptent donc aussi quand la prévision minute par minute (la pastille « Il neige ») ou, au Japon, les pluviomètres et nivomètres voisins de la JMA indiquent qu'il en tombe ; la quantité par heure est alors omise, car seul le pluviomètre de la station la donne. Par temps froid, pendant quelques secondes après l'ouverture de la page, elle affiche « — » et un ciel couvert le temps de consulter ces sources, pour ne jamais montrer du soleil puis passer à la neige.
- **Ressenti :** la sensation de chaleur ou de froid. Elle utilise le refroidissement éolien quand il fait froid et venteux, et l'indice de chaleur quand il fait chaud et humide.
- **Point de rosée et humidité.**
- **Base des nuages :** une estimation de la hauteur du bas des nuages, calculée à partir de la température et du point de rosée (environ 400 pieds, ou 120 m, de plus pour chaque 1 °C d'écart entre les deux), la même règle que celle du logiciel CumulusMX de la station. Elle est surtout fiable pour les nuages cotonneux de beau temps d'une journée ensoleillée et n'est pas une mesure ; survolez-la pour cette explication. Elle s'affiche en pieds quand le vent est en mph, sinon en mètres.
- **Neige au sol** (seulement quand il y a de la neige) : une petite ligne avec un flocon, par exemple « Neige au sol 42 cm » (en pouces avec °F). Elle provient de la station la plus proche de l'Agence météorologique du Japon (JMA) qui mesure la hauteur de neige ; survolez-la ou touchez-la pour voir quelle station, à quelle distance, la neige fraîche des dernières 24 heures et la hauteur normale pour aujourd'hui. Tant que la neige tient, le paysage en bas de la carte devient blanc, avec des congères plus hautes quand il y a plus de neige (voir l'animation météo plus haut). Hors du Japon, la hauteur vient d'autres sources : voir [Pluie et neige](#8-rain-and-snow).
- **Max, min et tendance :** la température la plus haute et la plus basse du jour, et de combien la température a changé **au cours de la dernière heure** (par exemple −3,0°/h après une chute brutale). Survolez ou touchez la tendance pour cette explication. Un instant après l'ouverture de la page, avant le chargement de l'historique, elle affiche à la place la variation horaire moyenne de la station sur les 3 dernières heures ; l'infobulle l'indique alors.

<img src="images/now-card-snow.webp" alt="La carte Instant avec de la neige au sol : congères blanches, neige sur les sapins et une ligne Neige au sol 42 cm" width="440">

*Avec de la neige au sol (ici l'aperçu `?snowdemo=1`) : la ligne « Neige au sol » et un paysage blanc.*

### Alertes

Les alertes et avis météorologiques officiels apparaissent dans une bande sous la température :
- **Station principale :** les alertes viennent de l'Agence météorologique du Japon (JMA). (Une station installée hors du Japon utilise Xweather à la place.)
- **Autre lieu :** les alertes viennent de Xweather, pour les pays qu'il couvre. Là où il n'y a pas de flux, la bande indique « Pas de flux d'alertes pour ce pays ».
- **Un lieu au Japon :** les alertes viennent là aussi directement de la JMA, avec Xweather en secours. La JMA divise certaines grandes villes, comme Nagano, en secteurs ; une alerte pour un seul secteur indique « uniquement pour … ».
- **États-Unis :** pour une station ou un lieu aux États-Unis ou dans leurs territoires, les alertes viennent directement du National Weather Service et sont vérifiées chaque minute. Xweather sert de secours.
- **Europe :** si le site n'a pas de clé Xweather, ou si Xweather ne répond pas, les alertes viennent de MeteoAlarm, le service commun de 39 services météorologiques européens, et sont vérifiées toutes les quelques minutes. Jaune, orange et rouge sont ses trois niveaux. Le texte officiel est affiché sans modification : dans votre langue si le service la propose, sinon en anglais ou dans la langue du pays.

Survolez la bande pour un résumé rapide. Cliquez sur son bouton pour tous les détails. Cliquez à l'extérieur ou appuyez sur Échap pour les fermer.

Si le service d'alertes ne répond plus, la bande indique depuis quand les alertes ne sont pas confirmées. Elle n'affiche jamais un ancien « aucune alerte » comme s'il était actuel.

#### Alertes urgentes

Quand une alerte mettant la vie en danger est en vigueur au lieu affiché, une bannière rouge apparaît au-dessus des cartes. Elle indique le danger, sa durée et ce qu'il faut faire tout de suite. **Que faire** ouvre d'autres conseils ; **Page officielle** ouvre la page de l'organisme. La flèche dans le coin réduit la bannière à une ligne, mais on ne peut pas la fermer tant que l'alerte est en vigueur. Elle s'ouvre de nouveau pour une alerte nouvelle ou plus grave.

<img src="images/urgent-banner.webp" alt="La bannière rouge d'une alerte à la tornade, avec le temps restant et le conseil de se mettre à l'abri" width="600">

*La bannière urgente (un aperçu, pas une vraie alerte).*

- **Japon :** alertes de niveau 4 et 5.
- **États-Unis :** alertes à la tornade, aux vents extrêmes, au tsunami, à l'ouragan (typhon) et à la submersion marine, et ordres d'évacuation ; crues soudaines et orages violents seulement si le National Weather Service les signale comme particulièrement dangereux.
- **Ailleurs :** alertes marquées « extrême » ou d'urgence. En Europe, ce sont les alertes rouges. Elles arrivent souvent un jour à l'avance : jusqu'au début de l'alerte, le bandeau conseille de se préparer.

Si la bannière devient brune, l'alerte n'a pas pu être confirmée depuis quelques minutes : considérez-la comme toujours en vigueur et consultez les médias locaux. **Cette page n'aide que lorsqu'elle est ouverte et ne peut pas vous réveiller ; ne comptez pas uniquement sur elle :** gardez les alertes d'urgence de votre téléphone activées.

### Puces de tendance

Une rangée de puces donne des tendances à court terme. Elles n'apparaissent que lorsqu'il y a quelque chose à afficher.

| Puce | Ce qu'elle affiche |
|---|---|
| **Feu de forêt** (États-Unis seulement) | Le feu de forêt signalé le plus proche, quand il y en a un près du lieu affiché, par exemple « Feu de forêt à 18 km · 2 400 acres · maîtrisé à 35 % ». Sont comptés les feux d'au moins 100 acres (40 ha) à moins de 50 km, et ceux d'au moins 10 acres (4 ha), ou dont la taille n'est pas encore connue, à moins de 15 km. Cliquez ou touchez pour la liste, avec la direction, le dernier rapport officiel et un lien vers la carte officielle des feux et des fumées. Les petits feux, les brûlages planifiés, les feux entièrement maîtrisés et ceux sans rapport officiel depuis 7 jours n'y figurent pas. La distance va jusqu'au point de départ du feu ; son bord peut être plus proche. La liste peut avoir des heures de retard : suivez toujours les autorités locales. |
| **Pluie** | S'il pleut maintenant, et si de la pluie ou de la neige est attendue dans l'heure ou dans les prochaines heures. Une prévision minute par minute est utilisée quand la pluie est proche. |
| **Qualité de l'air** | L'indice actuel de qualité de l'air et sa catégorie. Cliquez ou touchez-la pour une carte de la zone autour du lieu affiché (environ 240 km de côté), qui tient à l'écran sans défilement (sur grand écran la légende est à côté de la carte ; sur téléphone la légende est plus courte et seule votre catégorie actuelle affiche son conseil) : les couleurs sont l'indice américain de qualité de l'air modélisé, et une légende en dessous explique chaque couleur en mots (Bon, Modéré … Dangereux), avec sa plage de valeurs et ce qu'elle signifie pour les activités en plein air. Votre catégorie est mise en évidence, un point marque le lieu et une barre d'échelle indique 50 km (ou 30 miles). La carte est une estimation de modèle rafraîchie toutes les quelques heures ; chaque couleur est une moyenne sur une large zone, donc l'air juste à côté d'une route fréquentée ou d'un incendie peut être pire qu'indiqué. Pour un lieu autre que la station principale, le chiffre de la puce vient d'Open-Meteo et la carte de Xweather, et la fenêtre le précise car les deux peuvent différer un peu. |
| **Foudre** | L'impact de foudre le plus proche à moins de 50 km (environ 30 miles) au cours des 5 dernières minutes. La distance est affichée en miles ou kilomètres entiers avec la direction, par exemple « Foudre à 13 mi NE » ; à moins de 1 mile (ou 1 km), elle indique « Foudre à moins de 1 mi » (ou « à moins de 1 km »). En l'absence d'impact, la puce indique « Pas de foudre à moins de 50 km », ou « à moins d'environ 30 mi » avec les miles. Avec un impact, elle indique aussi combien il y en a eu pendant ces 5 minutes, par exemple « Foudre à 13 mi NE · 23 en 5 min » (l'infobulle ajoute combien étaient nuage-sol). Elle n'est vérifiée que quand un orage est possible. |
| **Total de foudre** (station principale seulement) | Du premier impact de la journée jusqu'à minuit : « Foudre : 140 dans la dernière heure · 312 aujourd'hui », ou « Foudre aujourd'hui : 312 · dernier à 15:42 » une fois la dernière heure calme. Les impacts à moins de 50 km sont comptés lors de vérifications toutes les 4 à 5 minutes tant qu'un orage est possible (par la page, et par une tâche sur le serveur quand personne n'a la page ouverte). La foudre en dehors de ces moments n'est pas comptée, le nombre réel peut donc être plus élevé ; l'infobulle indique quand le comptage a commencé. Chaque impact est aussi conservé pour une analyse ultérieure. **Cliquez ou touchez cette puce (▾) pour la carte des impacts :** les impacts du jour autour de la station, avec la station au centre, des cercles à 10, 25 et 50 km (5, 15 et 30 mi avec les miles) et N, E, S, O. Chaque point est un impact à sa vraie distance et direction. Les gros points cerclés datent des 15 dernières minutes, les moyens de la dernière heure, les petits points gris de plus tôt dans la journée, pour suivre le déplacement d'un orage. Les points pleins ont touché le sol ; les anneaux creux sont restés dans le nuage. Survolez ou touchez un point (ou utilisez ← → sur la carte) pour voir son heure, sa distance et sa direction. Sous la carte : impacts par heure, une légende et un résumé (total, impact le plus proche, heure la plus active). Fermez-la avec ✕, Échap ou un clic à l'extérieur. **Foudre passée :** les boutons du haut passent de **Aujourd'hui** à **Hier**, **7 jours**, **30 jours** et un **Calendrier**. Le calendrier montre un mois (‹ › pour les autres mois) ; les jours avec de la foudre sont teintés d'orange (plus foncé = plus) et affichent leur nombre d'impacts. Touchez un jour pour voir sa carte (‹ › passe ensuite au jour précédent ou suivant), ou **Voir tout le mois sur la carte**. Pour les périodes passées, les points sont colorés selon l'heure, du bleu-violet (les premiers) au jaune (les derniers) en passant par le cyan et le vert, pour voir dans quelle direction l'orage est allé. Au-delà de 1 500 impacts, la carte passe à une vue de **Densité** : des carrés de 2,5 km (1,5 mi), plus foncés ou plus vifs selon le nombre d'impacts (la légende donne les chiffres) ; **Points \| Densité** permet de revenir quand c'est possible. Survolez ou touchez un carré pour son nombre. **▶ Rejouer** passe la période en environ 20 secondes : chaque impact apparaît en grand puis rétrécit, pour voir l'orage se déplacer ; faites glisser le curseur pour aller à n'importe quel moment. Le résumé ajoute un petit graphique des directions (où étaient la plupart des impacts), combien sont tombés dans chaque cercle et, pour un seul jour, dans quelle direction l'orage s'est déplacé. Une note indique à quel point le journal est complet : avant la mise en place de la tâche qui tourne chaque minute, les impacts n'étaient comptés que quand quelqu'un avait la page ouverte, et la note signale aussi si la tâche ne tournait pas pendant une partie de la période. Le fond de carte montre le littoral (bleu), les limites de préfectures ou d'États (tirets) et les villes, dans votre langue quand OpenStreetMap a le nom (« Données cartographiques © contributeurs OpenStreetMap »). |
| **Routes** | Une prévision de l'état de la chaussée (sèche, mouillée, neige, verglas, etc.). Station principale seulement, et seulement les jours froids ou hivernaux : à 6 °C (43 °F) ou moins, avec neige, neige mouillée ou pluie verglaçante dans les 12 prochaines heures, un avis hivernal de la JMA, ou après qu'une prévision précédente a montré des routes glissantes ou une chaussée à 3 °C ou moins. Les jours doux, la puce n'est pas affichée (et aucune prévision routière n'est demandée, ce qui économise le quota Xweather). Cliquez ou touchez la puce pour les 24 prochaines heures : une bande colorée de l'état de la chaussée heure par heure, la courbe de température de la chaussée avec le point de congélation marqué, et une légende ; survolez la bande (ou touchez-la, ou utilisez les flèches) pour lire n'importe quelle heure. Pour une station au Japon, un lien mène aussi à la carte de hauteur et de chutes de neige de la JMA. Il n'y a pas de carte de l'état des routes : aucun service n'en propose pour le Japon. |
| **Pluie d'étoiles filantes** | La nuit, quand une pluie d'étoiles filantes est active au lieu affiché et visible depuis cet hémisphère, par exemple « Géminides ce soir · ~9/h » ou « … pic ce soir ». Le nombre est un compte approximatif par heure depuis un lieu sombre, plus faible loin de la nuit du pic. Survolez-la pour la luminosité de la lune, la gêne éventuelle des nuages et les conseils propres à cette pluie. Par nuit dégagée, une étoile filante traverse aussi de temps en temps le ciel de la carte. |

<img src="images/air-quality-map.webp" alt="La fenêtre de qualité de l'air : une carte autour de la station colorée selon la qualité de l'air, avec une légende de Bon à Dangereux" width="600">

*La carte de qualité de l'air, ouverte depuis la puce Qualité de l'air.*

<img src="images/road-popup.webp" alt="La fenêtre des routes : une bande colorée selon l'état de la chaussée pour les 24 prochaines heures et une courbe de la température de la chaussée" width="360"> <img src="images/lightning-map.webp" alt="La carte des impacts d'une journée : des points autour de la station selon la distance et la direction, les impacts par heure et un résumé" width="360">

*À gauche : la prévision routière des 24 prochaines heures, depuis la puce Routes. À droite : la carte des impacts d'un jour passé, ouverte depuis le calendrier.*

<a id="5-forecast-and-radar"></a>
## 5. Prévision et radar

- **Prévision de la station :** une phrase issue de la propre prévision de la station météo. Station principale seulement.
- **Par heure / 5 jours / 2 semaines :** le sélecteur en haut à droite (à côté de la phrase de prévision de la station, ou sur la ligne du titre pour un autre lieu) choisit la vue. La page s'ouvre toujours sur **5 jours**.
- **Par heure :** le reste d'aujourd'hui et les deux journées entières suivantes sur un seul graphique (il y a donc toujours trois boutons de jour, même juste après minuit), une journée à la fois sur ordinateur (environ 8 heures à la fois sur téléphone). Le radar est masqué dans cette vue et le graphique utilise sa place.
  - **En haut :** la courbe de température. **Au milieu :** des barres pour la probabilité de pluie ou de neige, seulement quand il y en a une. La **hauteur** de la barre est la probabilité ; son **motif** montre le type (pluie en bleu uni, bruine en pointillés, neige blanche avec de petits flocons au milieu (avec un contour gris dans le thème clair), neige mouillée ou mélange hivernal rayé, pluie verglaçante glacée avec un contour, orage avec un petit éclair, grêle avec des grains) ; sa **teinte** montre la quantité (plus pâle = faible, plus foncé = forte). La légende ne liste que les types visibles. **En bas :** le vent (trait plein) et les rafales (tirets), avec la vitesse et son unité (par exemple « 10 mph ») et une petite flèche toutes les 3 heures qui indique dans quel sens souffle le vent.
  - La nuit est ombrée, et le lever et le coucher du soleil sont marqués avec leurs heures. La première heure est libellée **Instant**.
  - **Se déplacer :** **Aujourd'hui / Demain / …** permettent de sauter à un jour, et le jour que vous regardez reste mis en évidence. Vous pouvez aussi glisser ou faire défiler latéralement.
  - **Lire une heure :** survolez-la (ou touchez-la sur un téléphone) et sa météo, sa température, sa probabilité de pluie, sa quantité et son vent s'affichent en haut à droite. Touchez à nouveau pour la relâcher. Au clavier : cliquez sur le graphique, puis utilisez ← → (Début / Fin pour la première et la dernière heure, Échap pour effacer).
- **Prévision à 5 jours :** une tuile par jour, avec une icône, le maximum et le minimum, et la probabilité de pluie ou de neige.
- **Prévision à 2 semaines :** 14 tuiles sur deux rangées de sept, une semaine par rangée, avec le jour et la date, l'icône, le maximum et le minimum, le temps en mots, la probabilité de pluie ou de neige et la quantité prévue. Le radar est masqué dans cette vue (il montre ce qui se passe maintenant, pas dans deux semaines ; revenez à **5 jours** pour le voir), et les tuiles utilisent sa place, si bien que la carte garde la même taille. Quand vous ouvrez ici les heures d'un jour, la semaine 2 se replie jusqu'à ce que vous les fermiez. Sur téléphone, cela devient une liste, une ligne par jour, avec une barre colorée du minimum au maximum du jour, pour comparer les jours d'un coup d'œil. La deuxième semaine figure sous « Semaine 2 · moins fiable » : les prévisions aussi lointaines changent souvent.
  - Survolez une tuile pour les détails : le temps en mots, la probabilité de précipitations, les quantités et la neige.
  - **Cliquez sur un jour pour voir ses heures** (les trois premiers jours, marqués d'une petite flèche). Un graphique heure par heure de ce jour s'ouvre par-dessus le radar, dans le même style que la vue **Par heure** : température, probabilité de pluie ou de neige, vent avec flèches de direction, ombrage de nuit et lever/coucher du soleil. Survolez (ou touchez) une heure pour lire ses valeurs au-dessus du graphique. Fermez-le avec ✕, en recliquant sur le jour ou avec Échap.
- **Radar :** où il pleut ou neige en ce moment, avec le lieu affiché repéré sur la carte. La pluie est en vert (jaune et rouge si elle est forte), la neige en bleu et un mélange des deux en rose. Une nouvelle image arrive toutes les 10 minutes. Appuyez sur ▶ pour revoir les 2 dernières heures, ou déplacez la barre de temps ; **+** et **−** changent l'étendue de la zone. Les noms de villes sont dans la langue choisie. La carte ne se déplace pas : si vous essayez, un lien vers la même zone sur Windy.com apparaît. Si une carte de Windy.com s'affiche à la place, le site n'a pas de clé Xweather ou a épuisé ses images radar du jour.

<img src="images/forecast-5days.webp" alt="La carte Prévision en vue 5 jours : cinq tuiles de jour au-dessus de la carte radar" width="440"> <img src="images/forecast-hourly.webp" alt="La carte Prévision en vue Par heure : courbe de température, barres de probabilité de pluie ou de neige et vent en bas" width="440">

*À gauche : **5 jours** avec le radar. À droite : **Par heure**.*

<img src="images/forecast-2weeks.webp" alt="La carte Prévision en vue 2 semaines : deux rangées de sept tuiles, la seconde sous Semaine 2 moins fiable" width="440">

***2 semaines** : la deuxième semaine a des contours en tirets car elle est moins fiable.*

<a id="6-wind"></a>
## 6. Vent

La carte du vent propose deux styles de boussole. Utilisez le sélecteur **Moderne** / **Simple** en haut à droite de la carte ; le style choisi est mis en évidence. Votre choix est mémorisé.

<img src="images/wind-modern.webp" alt="La carte Vent en style Moderne : vitesse au centre du cadran, un triangle sur l'anneau, Rafale et Moyen en dessous" width="300"> <img src="images/wind-simple.webp" alt="La carte Vent en style Simple : une aiguille sur le cadran, Instant, Moyen et Rafale en dessous" width="300">

*À gauche : style Moderne. À droite : style Simple.*

Les deux partagent le même cadran : un anneau de graduations (tous les 5°, plus longues tous les 30°, les plus longues aux quatre points cardinaux), avec N (en rouge), E, S et W et, plus petits, NE, SE, SW et NW à l'intérieur de l'anneau. À la station principale, une bande douce sur l'anneau montre de combien la direction du vent a varié au cours des 10 dernières minutes : étroite quand le vent est régulier, large quand il ne cesse de tourner (survolez-la pour la plage exacte). Elle est plus lumineuse là d'où le vent est le plus souvent venu pendant ces 10 minutes et s'estompe vers les deux extrémités, et elle prend la même couleur que la vitesse du vent : bleu pour un vent faible, puis vert, jaune, orange et rouge à mesure qu'il forcit. Elle est masquée par temps calme, et pour les autres lieux, qui n'ont pas cette mesure.

### Style Moderne

- **Centre de la boussole :** la vitesse actuelle du vent en grands chiffres, colorée selon sa force, avec l'unité et la direction du vent en dessous, en point cardinal et en degrés (p. ex. « NW 309° »).
- **Triangle sur l'anneau :** indique dans quel sens souffle le vent, du bord vers le centre. Il se déplace en douceur quand la direction change et laisse une courte traînée qui s'estompe.
- **Sous la boussole :** **Rafale**, **Moyen** et **Refroidissement éolien**.
  - Le refroidissement éolien indique à quel point l'air paraît froid dans le vent.
  - Il n'apparaît que quand l'air est à 10 °C (50 °F) ou moins et qu'il y a un peu de vent (environ 5 km/h / 3 mph ou plus), car c'est seulement alors qu'il a un sens. Sinon, la case est masquée.

### Style Simple

- Une aiguille indique d'où vient le vent, avec un point sur l'anneau.
- Sous la boussole : **Instant** (actualisé toutes les 2 secondes à la station principale), **Moyen** et **Rafale**, plus la direction actuelle du vent en point cardinal et en degrés (p. ex. « NW • 315° »), à côté de la force Beaufort. Les deux styles gardent la carte à la même hauteur, si bien que passer de l'un à l'autre ne fait pas bouger la page.

### Dans les deux styles

- **Couleurs :** les vitesses sont colorées selon leur force : bleu (faible), vert, jaune, orange, rouge (coup de vent ou plus).
- **Rafale max. aujourd'hui :** la rafale la plus forte depuis minuit et l'heure à laquelle elle s'est produite.
- **Parcours du vent aujourd'hui :** la distance que le vent a « parcourue » aujourd'hui (vitesse moyenne × temps).
- **Beaufort :** le degré Beaufort et son nom, comme « 4 · Jolie brise », d'après le vent moyen.

<a id="7-barometer"></a>
## 7. Baromètre

<img src="images/barometer.webp" alt="La carte Baromètre : 995,6 hPa avec un badge jaune En baisse (−6,4 en 3 h), un graphique des 12 dernières heures, le minimum et le maximum sur 12 h et la barre 12 derniers mois de 989,5 (2 mai) à 1034,2 (2 déc.) avec l’amplitude du jour en bleu et un trait « Maintenant 995,6 »" width="300">

*Le baromètre avec son graphique sur 12 heures et la barre des 12 derniers mois, un jour de pression en baisse rapide.*

- **Pression atmosphérique :** la pression actuelle. À côté, un mot de tendance (*En hausse*, *Stable* ou *En baisse*) avec une flèche et, en dessous, de combien la pression a changé au cours des 3 dernières heures, par exemple « +0.04 en 3 h » (les prévisionnistes utilisent cette variation sur 3 heures). Stable signifie moins d'environ 0,5 hPa (0,015 inHg) en 3 heures. La tendance s'affiche dans un badge : teinté de la couleur d'accent quand elle monte, et jaune quand la pression baisse vite (3,6 hPa, environ 0,11 inHg, ou plus en 3 heures), ce qui annonce souvent du mauvais temps.
- **Graphique des 12 dernières heures :** il remplit la carte. Une ligne pointillée marque le moment d'il y a 3 heures, à partir duquel la variation ci-dessus est mesurée.
- **Min et max sur 12 h** sous le graphique.
- **12 derniers mois** (station du site uniquement) : une barre allant de la pression la plus basse à la plus haute des 12 derniers mois, avec *Min* et *Max*, la valeur et la date sous les extrémités. La barre grise est l’amplitude sur 12 mois, la fine bande bleue à l’intérieur l’amplitude du jour et le trait vertical marqué *Maintenant* (avec sa valeur) la pression actuelle : on voit d’un coup d’œil si la pression du jour est inhabituellement haute ou basse. Près d’une extrémité, la bande indique *Proche du maximum* ou *Proche du minimum* ; quand la journée dépasse le maximum ou le minimum sur 12 mois, un badge indique *Nouveau maximum* ou *Nouveau minimum* et la date de cette extrémité devient « Aujourd’hui ». Pointez ou touchez la barre pour une explication. Elle n’apparaît pas pour les autres lieux, car le modèle météo n’a pas d’historique de pression.
- **Ce que cela signifie :** une pression en baisse annonce souvent un temps instable, une pression en hausse une amélioration.

<a id="8-rain-and-snow"></a>
## 8. Pluie et neige

<img src="images/rain.webp" alt="La carte Pluie un jour ordinaire : pluie du jour, intensité, cumuls du mois et de l'année et une barre pour chacun des 7 derniers jours" width="300"> <img src="images/rain-snow.webp" alt="La même carte en hiver, avec le sélecteur Pluie | Neige sur Neige : une note Pluviomètre peut-être bouché par la neige, la hauteur, la neige fraîche et une barre par heure" width="300">

*À gauche : une journée ordinaire, où la carte s'appelle simplement « Pluie ». À droite : en hiver avec de la neige au sol (l'aperçu `?snowdemo=1`).*

- **Aujourd'hui :** la pluie depuis minuit.
- **Intensité :** la force avec laquelle il pleut maintenant, par heure.
- **Intensité max. aujourd'hui :** l'intensité la plus forte de la journée, et à quelle heure.
- **Ce mois-ci et cette année :** cumuls de pluie.
- **7 derniers jours :** une barre pour chacun des sept derniers jours (aujourd'hui à droite, en gras), pour voir d'un coup d'œil si la semaine a été humide ou sèche, avec le cumul de la semaine au-dessus. Un jour sec montre un trait léger. Survolez une barre pour sa date et sa quantité. Sur un écran étroit avec un texte agrandi, les noms des jours se réduisent à une lettre.
- **Pluie | Neige :** tant qu'il y a de la neige, la carte s'appelle « Pluie et neige » et porte ce sélecteur en haut à droite, comme celui de la carte du vent. Elle s'ouvre sur Neige quand il y a de la neige au sol, sinon sur Pluie. Votre choix est retenu dans ce navigateur. La carte garde la même hauteur des deux côtés.
- **Pluviomètre peut-être bouché par la neige** (station principale au Japon) : le pluviomètre d'une station se bouche avec la neige et mesure alors trop peu. Le pluviomètre JMA voisin est chauffé : il fait fondre la neige et continue de compter. Quand il a mesuré aujourd'hui nettement plus que le nôtre (au moins 1 mm, et le nôtre moins de la moitié) alors qu'il neige ou qu'il fait près de zéro, une note ambre le signale et donne le chiffre de la JMA. Survolez-la ou touchez-la pour les deux chiffres. Elle n'affirme jamais avec certitude que le pluviomètre est bouché : une averse locale peut aussi expliquer une différence.
- **Neige** (au Japon, seulement en hiver quand il y a de la neige) : d'après la station JMA la plus proche qui mesure la neige. Pour un autre lieu au Japon, c'est le capteur de neige de la JMA qui convient le mieux : à 25 km au plus et à 300 m au plus au-dessus ou au-dessous. S'il est 50 m ou plus au-dessus ou au-dessous du lieu, la petite ligne le précise, car la hauteur de neige change vite avec l'altitude. S'il n'y en a aucun assez proche, rien n'est affiché. La note sur le pluviomètre, le pluviomètre de la JMA et les totaux de l'hiver n'existent que pour la station principale.
  - **Hauteur au sol :** la hauteur de neige actuelle et sa variation sur 24 heures (▲ plus, ▼ moins).
  - **Neige fraîche, dernières 24 h** et **Maximum aujourd'hui.**
  - **Normale du jour :** la hauteur moyenne à long terme pour cette date, et la hauteur d'aujourd'hui en pourcentage de celle-ci.
  - **Pluviomètre de la JMA aujourd'hui :** la pluie et la neige fondue du jour au pluviomètre chauffé de la JMA. Cette ligne disparaît tant que la note ambre ci-dessus donne déjà ce chiffre.
  - **Neige fraîche par heure :** une barre pour chacune des dernières 24 heures. S'il n'est pas tombé de neige fraîche, les barres montrent la hauteur de neige.
  - La petite ligne en dessous nomme les stations, leur distance et l'heure de la dernière mise à jour de la JMA, ainsi que la plus grande hauteur de neige jamais relevée à la station (jusqu'à l'hiver dernier).
- **La neige dans les autres pays :** la même carte et la même ligne « Neige au sol », avec les lignes que la source fournit.
  - **États-Unis :** la station appropriée la plus proche du service météo, du réseau de neige en montagne ou d'un observateur bénévole. La plupart mesurent une fois par jour, le matin ; la petite ligne en dessous indique donc le jour de la mesure.
  - **Canada :** la station automatique appropriée la plus proche d'Environnement et Changement climatique Canada, mise à jour toutes les heures.
  - **Suisse :** le SLF, l'institut suisse de la neige et des avalanches : des observateurs dans les villages et au-dessus (une fois par jour, vers 7 h) et des stations automatiques en montagne (toutes les heures).
  - **Suède :** le SMHI, le service météo suédois, une fois par jour, le matin.
  - **Finlande :** l'Institut météorologique finlandais, toutes les heures.
  - Dans ces cinq pays, une station compte si elle se trouve à moins de 25 km et au plus 300 m plus haut ou plus bas. La hauteur de neige peut varier beaucoup dans une même ville : considérez-la comme une indication.
  - **Partout ailleurs**, et là où aucune station n'est assez proche : une **estimation** des modèles météo, marquée par **~** (par exemple « ~38 cm »). En terrain accidenté, ou quand les modèles ne sont pas d'accord, aucun chiffre n'est affiché, car un chiffre faux serait pire que rien.
  - L'onglet Neige des dernières 24 heures apparaît là où il y a des valeurs horaires : au Japon, en Finlande, aux stations automatiques suisses et pour les estimations.

<a id="9-sun-and-uv"></a>
## 9. Soleil et UV

<img src="images/sun-uv.webp" alt="La carte Soleil et UV : indice UV avec sa barre colorée, la courbe d'ensoleillement du jour et le soleil du jour" width="300">

*Indice UV, la courbe d'ensoleillement du jour, le rayonnement solaire et le soleil du jour.*

- **Indice UV :** avec une barre colorée selon le niveau (Faible vert, Modéré jaune, Élevé orange, Très élevé rouge, Extrême violet) et le nom du niveau, ainsi que le pic du jour. Le nom du niveau figure dans un badge de la même couleur.
- **Ensoleillement aujourd'hui :** une courbe dorée du rayonnement solaire du jour de minuit à minuit, avec un point à l'instant présent. Une colline lisse signifie une journée claire ; une colline irrégulière ou basse, une journée nuageuse. Survolez-la ou touchez-la pour cette explication.
- **Rayonnement solaire :** en W/m², avec le pic du jour et le **maximum théorique**. C'est le plus fort ensoleillement possible à ce moment par une journée parfaitement claire. Comparer les deux montre combien les nuages masquent le soleil.
- **Soleil aujourd'hui :** en heures et minutes (station principale seulement). À côté, s'il y a eu plus (▲) ou moins (▼) de soleil qu'**hier à la même heure**, si bien qu'une matinée n'est jamais comparée à la journée entière d'hier ; à 5 minutes près, elle indique « À peu près pareil ». Survolez-la ou touchez-la pour voir le total d'hier à cette heure et sur toute la journée.

<a id="10-astronomy-and-space"></a>
## 10. Astronomie et espace

<img src="images/astronomy.webp" alt="La carte Astronomie : le graphique du ciel avec les courbes du soleil et de la lune, lever, coucher et durée du jour, l'image de la lune et des puces" width="600">

*Le graphique du ciel (soleil en jaune, lune en blanc) et la lune.*

- **Graphique du ciel :** montre la hauteur du soleil et de la lune dans le ciel tout au long de la journée, de minuit (à gauche) à minuit (à droite).
  - **Couleurs :** la ligne **jaune** est le soleil et la ligne **blanche** la lune.
  - **Horizon :** la ligne grise continue au milieu est l'horizon. Au-dessus, le soleil ou la lune est levé. En dessous (en tirets, sur la bande plus sombre), il est couché.
  - **Maintenant :** les points montrent où se trouve chacun en ce moment. Un point sous l'horizon est atténué. Tant que le soleil est levé, son point pulse doucement, comme le point En direct ; il s'arrête après le coucher. Le point de la lune ne pulse jamais.
  - **Saisons :** la courbe du soleil est basse en hiver et haute en été.
  - **Aide :** survolez ou touchez le graphique pour un rappel de ce qu'il montre.
  - Les heures de lever et de coucher du soleil sont en dessous, aux deux extrémités. Survolez-les pour des explications.
  - La durée du jour est affichée au milieu, avec sa variation depuis hier. Survolez-la pour l'heure du midi solaire.
  - Près des pôles, où le soleil peut rester levé ou couché toute la journée, la carte affiche **Soleil de minuit** ou **Nuit polaire**, avec la date du prochain coucher ou lever.
- **Lune :**
  - **Image :** la phase actuelle, avec son nom et le pourcentage éclairé. Un fin croissant est dessiné en blanc éclatant avec un bord net, comme il brille dans le vrai ciel nocturne (dans le thème clair, la lune a un fin contour gris, pour que le croissant brillant et la pleine lune se détachent sur la carte blanche). Pour les lieux de l'hémisphère sud, l'image est tournée comme on la voit là-bas.
  - **Heures :** lever et coucher de la lune.
  - **Plus :** survolez la lune pour son âge et la signification de la phase.
- **Marées** (seulement pour un lieu choisi situé à moins d'environ 25 km de la mer ; jamais pour la station principale) :
  - **Titre :** si l'eau monte ou descend, et l'heure et la hauteur de la prochaine pleine ou basse mer, par exemple « Marée montante, pleine mer à 14:32 (1,2 m) ». Les hauteurs sont en pieds quand la température est en °F.
  - **Graphique :** la marée du jour de minuit à minuit (les mêmes heures que le graphique du ciel au-dessus). Chaque pleine et basse mer est marquée avec son heure et sa hauteur ; le point est l'instant présent. Survolez ou touchez le graphique pour une courte explication.
  - **D'où viennent les données**, indiqué sous le graphique : au Japon, la station marégraphique JMA la plus proche (annuaires des marées) ; aux États-Unis, la station marégraphique NOAA la plus proche (prédictions officielles) ; ailleurs, une estimation du modèle océanique d'Open-Meteo, suffisante pour prévoir une promenade sur la plage mais **pas pour la navigation**. Les stations officielles sont utilisées quand il y en a une à moins de 25 km ; le modèle n'atteint que les lieux situés à environ 10 à 25 km de la côte au plus, donc plus à l'intérieur des terres la section reste masquée.
  - **Hauteurs :** pour une station, elles sont mesurées depuis le niveau habituel des basses eaux ; pour le modèle, depuis le niveau moyen de la mer, si bien que les basses mers apparaissent sous zéro.
  - **Vives-eaux et mortes-eaux :** environ 1 à 2 jours après une nouvelle ou une pleine lune, la note « Vives-eaux » signifie un écart plus grand que d'habitude entre pleine et basse mer ; après un quartier de lune, « Mortes-eaux » signifie un écart plus faible.
  - Les lieux où la marée monte ou descend à peine (moins d'environ 10 cm, comme en mer Baltique) n'affichent pas de marées. Le responsable du site peut désactiver les marées dans l'espace d'administration.
- **Puce aurore :** la probabilité de voir des aurores boréales ou australes depuis le lieu affiché, d'après l'activité météorologique spatiale de la NOAA (l'indice Kp, vérifié toutes les 15 minutes). Survolez-la pour des conseils.
- **Puce météores :** les pluies d'étoiles filantes actives ou à venir, et la date de leur pic. Survolez-la pour les détails. Les dates sont approximatives.
- **Éclipses** (pour la station principale et tout lieu choisi) :
  - **Puce éclipse :** quand une éclipse de lune ou de soleil est visible depuis le lieu affiché dans les 12 prochains mois, une puce la nomme, par exemple « Prochaine éclipse : éclipse totale de lune, lun. 1 janv. 2029 » ou « Prochaine éclipse : éclipse partielle de soleil, dim. 2 sept. 2035 (88 %) » (la part du soleil masquée à cet endroit). Survolez-la pour l'horaire en heure locale (début, phase partielle, totalité, maximum, fin), la hauteur de la lune ou du soleil, s'il se lève ou se couche pendant l'éclipse et ce à quoi s'attendre. Dans les deux derniers jours avant l'éclipse, elle indique aussi la nébulosité prévue ce jour-là.
  - Seules les éclipses réellement visibles depuis ce lieu sont listées : la lune ou le soleil doit être au-dessus de l'horizon à ce moment. Les éclipses pénombrales de lune très faibles (quand la lune ne fait qu'effleurer le bord de l'ombre extérieure de la Terre) sont omises car on ne les remarque pas.
  - **Aperçu :** appuyez sur la puce pour voir la prochaine éclipse rejouée en environ 10 secondes dans l'image de la lune, avec l'heure qui défile en dessous. Appuyez à nouveau, sur le bouton Arrêter ou sur Échap pour arrêter.
  - **Pendant une éclipse** (tant que la lune ou le soleil est au-dessus de l'horizon) : un encadré au-dessus de l'image de la lune la nomme (« Éclipse totale de lune ») avec une ligne mise à jour au fil de l'éclipse, par exemple « Totalité jusqu'à 02:27 : la lune luit d'un rouge cuivré » ou « 84 % du soleil masqué · maximum à 10:09 ». L'image montre ce qui se passe : l'ombre de la Terre qui traverse la lune, laquelle devient **rouge cuivré** pendant la totalité (une « lune de sang » ; la vraie teinte change d'une éclipse à l'autre et ne peut être prédite), ou le soleil avec la lune devant, un « anneau de feu » pour une éclipse annulaire, ou la couronne pendant la totalité. Le graphique du ciel marque l'heure de l'éclipse sur la ligne de la lune ou du soleil. **Rejouer** montre à nouveau toute l'éclipse en 10 secondes.
  - **Le ciel de la carte Instant participe :** la lune y rougit aussi et, pendant une éclipse de soleil, le soleil y est entamé de la même façon ; près de la totalité, le ciel s'assombrit et les étoiles apparaissent.
  - **Sécurité :** pendant une éclipse de soleil, l'encadré rappelle toujours de ne jamais regarder le soleil sans lunettes d'éclipse adaptées. Une éclipse de lune s'observe sans danger à l'œil nu.
  - Avec « réduire les animations » activé sur votre appareil, les replays avancent par quelques étapes fixes au lieu d'un mouvement fluide.
  - Les heures sont calculées sur la page à partir des prédictions d'éclipses de la NASA (Fred Espenak, NASA's GSFC) : à la minute pour les éclipses de lune, et à environ une minute près pour le lieu exact pour les éclipses de soleil. Aucun service extérieur n'est interrogé.
  - **Pour voir le rendu à tout moment**, ajoutez `?eclipse=lunar` ou `?eclipse=solar` à l'adresse de la page (ou `?eclipse=2035-09-02` pour la date d'une éclipse précise) : la prochaine éclipse de ce type visible depuis le lieu affiché est jouée comme si elle se produisait maintenant, 60 fois plus vite, dans la carte et dans le ciel de la carte Instant. Retirez-le de l'adresse pour revenir à la normale.

<a id="11-last-24-hours"></a>
## 11. Dernières 24 heures

<img src="images/last-24-hours.webp" alt="La carte Dernières 24 heures : onglets, un graphique de température, et les boutons et la bande de zoom en dessous" width="600">

*La carte Dernières 24 heures avec ses onglets, les boutons de zoom rapide et la bande de zoom.*

Des graphiques linéaires des dernières 24 heures. Utilisez les onglets pour passer de **Temp.** à **Pression**, **Vent**, **Pluie**, **Neige** (seulement quand il y a de la neige), **Rayonnement / UV**, **Humidité** et **Base des nuages** (la base des nuages estimée, calculée à partir de chaque température et humidité enregistrées, comme dans la carte Instant). Déplacez la souris (ou votre doigt) le long d'un graphique pour lire la valeur à n'importe quel moment. Les graphiques à plusieurs lignes ont une petite légende au-dessus.

- **Vent :** les vitesses des rafales (jaune) et du vent moyen (bleu). Les petites flèches blanches en haut montrent la direction principale du vent pour chaque partie du graphique, dans le sens où souffle le vent (une flèche pointant en bas à droite signifie un vent de nord-ouest). Il n'y en a jamais plus de 12, quel que soit le zoom ; les périodes calmes n'ont pas de flèche. La station enregistre une seule direction, donc les flèches valent pour les deux lignes. La lecture nomme aussi la direction, par exemple « Du NW ».
- **Pluie :** la ligne est la pluie tombée jusqu'ici aujourd'hui (elle repart de zéro à minuit) ; la zone ombrée est l'**intensité de la pluie**, la force avec laquelle il pleuvait, en mm/h ou in/h, sur l'échelle de droite.
- **Neige :** la zone ombrée est la hauteur de neige à la station JMA (échelle de gauche) ; la ligne bleue est la neige fraîche par heure (échelle de droite). La JMA donne la neige une fois par heure, donc ce graphique a un point par heure.
- **Rayonnement / UV :** la zone ombrée est la force du soleil (W/m², échelle de gauche) ; la ligne violette est l'**indice UV** (échelle de droite, nombres entiers).

**Zoomer pour plus de détails.** Le grand graphique peut n'afficher qu'une partie de la journée, et son échelle s'ajuste pour rendre visibles les petites variations. Avec un zoom de 6 heures ou moins, chaque mesure enregistrée est marquée d'un point.

- **Zoom rapide :** touchez **24 h**, **12 h**, **6 h**, **3 h** ou **1 h** sous le graphique pour voir les dernières heures. Pour un autre lieu, dont les mesures sont horaires, le plus court est 6 h.
- **Bande de zoom :** la fine bande sous le graphique montre toute la journée en miniature, avec la partie affichée mise en évidence en bleu.
  - Faites glisser la fenêtre bleue pour vous déplacer dans la journée.
  - Faites glisser son bord gauche ou droit pour afficher plus ou moins de temps.
  - Touchez n'importe où sur la bande pour y sauter.
- **Clavier :** cliquez sur la bande, ou atteignez-la avec Tab, puis :
  - ← et → déplacent la fenêtre
  - ↑ zoome, ↓ dézoome
  - Début va au début de la journée, Fin à la dernière mesure
- **Libellé de temps :** le libellé à côté des boutons indique les heures affichées, ou « Toute la journée ».
- **Mises à jour en direct :** tant que la fenêtre inclut la dernière mesure, elle avance à mesure que de nouvelles mesures arrivent. Si vous êtes revenu en arrière dans le temps, elle reste là où vous l'avez placée.

<a id="12-wind-rose"></a>
## 12. Rose des vents

<img src="images/wind-rose.webp" alt="La carte Rose des vents : des branches colorées par classe de vitesse autour de la part de calme au centre, avec des onglets et une légende" width="600">

*La rose des vents : plus une branche est longue, plus le vent est souvent venu de là.*

Une rose des vents montre **d'où le vent a soufflé**, et avec quelle force.

- **Comment la lire :** chaque branche pointe vers une direction. Plus la branche est longue, plus le vent est souvent venu de là. Les couleurs montrent des classes de vitesse ; voir la légende en dessous.
- **Onglets :** **Aujourd'hui**, **7 jours**, **30 jours**, **60 jours**, **90 jours**, **12 mois** et **Période choisie**. Période choisie vous permet de choisir vos propres dates dans un calendrier.
- **Calme :** le nombre au centre est la part du temps sans aucun vent.
- **Aujourd'hui :** comme les autres onglets, Aujourd'hui montre les couleurs de vitesse et la part de calme. À la station, il compte chaque mesure depuis minuit. Pour un autre lieu, il compte les heures du modèle météo écoulées aujourd'hui. Si ces mesures ne peuvent pas être obtenues, Aujourd'hui affiche à la place la rose simple de la station elle-même, sans les vitesses.

<a id="13-local-airport-information"></a>
## 13. Informations sur l'aéroport local

<img src="images/airport.webp" alt="La carte Informations sur l'aéroport local : bulletins METAR et TAF en code et en clair, la tendance des retards et l'estimation de la piste" width="600">

*La carte de l'aéroport avec le bulletin actuel (METAR) et la prévision (TAF).*

Cette carte affiche les bulletins météo aéronautiques d'un aéroport, expliqués en langage clair. L'aéroport principal est **Odate–Noshiro (RJSR)**.

- **METAR (bulletin actuel) et TAF (prévision) :**
  - Tous deux sont affichés sous forme de texte codé d'origine et décodés en mots de tous les jours, avec l'âge de chaque bulletin.
  - **Estimation de la base des nuages :** quand l'aéroport indique la hauteur de ses nuages, une ligne en dessous montre la base des nuages estimée à la station (ou au lieu que vous regardez) à partir de sa température et de son point de rosée, avec la distance jusqu'à l'aéroport, pour pouvoir comparer. Elle est omise quand l'aéroport est à plus de 50 km, car les ciels ne sont pas comparables. Les hauteurs de nuages de l'aéroport sont mesurées ; l'estimation ne l'est pas.
  - **Prévision en langage clair** ouvre une version facile à lire du TAF.
  - Un aéroport qui n'émet pas son propre TAF utilise celui de l'aéroport le plus proche qui en émet un.
- **« La météo peut causer des retards » :**
  - Une tendance *Peu probable*, *Possible* ou *Probable*, fondée uniquement sur la météo (brouillard, nuages bas, fort vent de travers, neige, glace, orages).
  - Ce n'est pas un rapport sur les retards réels des vols.
- **Sens de piste estimé :** dans quel sens les avions atterrissent et décollent probablement, d'après le vent. Ce n'est qu'une estimation ; aucun flux public n'indique la piste en service.
- **Autres aéroports :**
  - Tapez un code OACI (p. ex. *RJTT*), un code IATA (p. ex. *HND*) ou un nom dans le champ de recherche.
  - La page mémorise votre choix. **Retour à RJSR** revient à l'aéroport principal.
  - Quand vous consultez un autre lieu, la carte s'ouvre sur l'aéroport le plus proche qui émet des bulletins.
- **La nuit :**
  - Les petits aéroports cessent d'émettre la nuit. La carte indique alors que l'aéroport est fermé la nuit et quand le prochain bulletin est attendu.
  - Si un bulletin est en retard pendant les heures normales, la carte le signale et propose l'aéroport le plus proche qui émet encore.

<a id="14-history-and-comparison"></a>
## 14. Historique et comparaison

Des graphiques de la météo passée de la station.

<img src="images/history.webp" alt="La carte Historique et comparaison : une barre pour l'écart de température de chaque jour, avec celles de l'an dernier en barres détourées derrière, et le résumé en dessous" width="880">

*Les 30 derniers jours comparés aux mêmes jours de l'an dernier : les barres pleines sont cette année, les barres détourées l'an dernier.*

1. **Choisissez une période :** 30 derniers jours, 60 derniers jours, 90 derniers jours, depuis le début de l'année, 12 derniers mois, 5 dernières années, tout l'historique, ou **Période personnalisée…** avec un calendrier.
2. **Choisissez une comparaison :** aucune, la **même période l'an dernier**, ou les **N jours précédents** (le même nombre de jours juste avant la période : avec « 30 derniers jours » du 4 nov. au 3 déc., c'est du 5 oct. au 3 nov.). Chaque jour est associé à son propre jour de comparaison : le 12 nov. avec le 12 nov. de l'an dernier, ou avec le 13 oct. pour les 30 jours précédents. Notez que la comparaison avec les jours juste avant dépend de la saison (novembre est naturellement plus froid qu'octobre) ; « même période l'an dernier » compare des choses comparables. Aujourd'hui est exclu jusqu'à ce que son résumé quotidien soit enregistré à minuit.
3. **Choisissez ce qu'il faut afficher avec les onglets :**
   - **Écart de temp. :** le minimum et le maximum de chaque jour (ou mois) sous forme de barre. La comparaison est la barre creuse détourée derrière, pour voir d'un coup d'œil si cette période a été plus chaude ou plus froide.
   - **Pluie :** la pluie de chaque jour (ou mois) sous forme de barre, avec le même jour de la comparaison en barre détourée derrière. Survolez un jour pour le lire ; la lecture donne aussi le cumul jusque-là dans les deux périodes.
   - **Rafale max. :** la rafale la plus forte de chaque jour, de la même façon.
   - **Soleil** (station principale seulement) et **Parcours du vent :** comme la pluie : des barres, avec les cumuls dans la lecture.
   - **Pression** (station du site uniquement) : la pression la plus basse à la plus haute de chaque jour (ou mois) en barre, avec la comparaison en barre à contour derrière, comme pour l’amplitude des températures.
4. **Lire n'importe quel jour :** survolez le graphique, touchez-le, ou cliquez dessus et utilisez les flèches (Début et Fin vont aux extrémités, Échap efface). La ligne au-dessus du graphique montre les valeurs de ce jour et celles du jour de comparaison, désigné par sa propre date, par exemple « jeu. 12 nov. · 32.1–50.5 °F · 12 nov. 2025 : 36.7–54.0 °F » ou « … · 13 oct. : 48.7–80.0 °F ». Pour les longues périodes, chaque barre correspond à un mois.

5. **Ouvrir un jour heure par heure :** dans les vues quotidiennes (30, 60 ou 90 derniers jours, ou une période personnalisée jusqu'à environ 200 jours), cliquez ou touchez la barre d'un jour (ou appuyez sur Entrée sur le jour choisi). Le graphique passe à ce jour de minuit à minuit, comparé au jour de comparaison (par exemple la même date l'an dernier) :
   - **Écart de temp. :** la température au fil de la journée ; la ligne continue est le jour choisi et la ligne grise en tirets le jour de comparaison, avec les maximums et minimums des deux jours marqués (points pleins pour le jour choisi, points creux pour le jour de comparaison ; sur téléphone, seuls les chiffres du jour choisi sont écrits sur le graphique, ceux du jour de comparaison sont dans le résumé en dessous).
   - **Pluie, Soleil, Parcours du vent :** comment le total s'est accumulé au fil de la journée, pour voir quand il a plu ou quand le soleil a brillé.
   - **Rafale max. :** les rafales au fil de la journée.
   - **Pression :** la pression au fil de la journée.
   Les boutons **‹ ›** de part et d'autre de la date passent au jour précédent ou suivant (le jour de comparaison suit aussi, et une lecture que vous avez choisie reste à la même heure de la journée) ; Page préc. et Page suiv. font de même au clavier. Ils restent dans la période choisie, et la flèche est grisée à son premier ou dernier jour. **Retour** revient alors à la période, avec le jour où vous vous êtes arrêté marqué.
   Survolez-le ou utilisez les flèches pour lire les deux jours à n'importe quelle heure. Vous pouvez changer d'onglet en restant sur le même jour. Le résumé en dessous compare ce jour au jour de comparaison. Pour revenir, cliquez ou touchez à nouveau le graphique, appuyez sur **Retour à …** ou sur Échap. Avec une souris ou un clavier, le jour regardé reste marqué ; sur un écran tactile, rien ne reste sélectionné, pour pouvoir faire défiler aussitôt. À la station principale, la journée a une mesure toutes les 5 ou 10 minutes ; pour les autres lieux, le modèle en donne une par heure.

<img src="images/history-day.webp" alt="Un jour ouvert heure par heure : le jour choisi en ligne continue et la même date l'an dernier en tirets, avec les maximums et minimums marqués" width="880">

*Un jour ouvert heure par heure, comparé à la même date l'an dernier.*

La légende sous le graphique indique quelles dates couvre chaque couleur ou ligne. L'échelle montre des nombres ronds avec l'unité en haut.

**Résumé :** une liste sous le graphique donne la température moyenne de la période, le maximum, le minimum, le cumul de pluie, le soleil et la rafale max., chacun avec une comparaison simple comme « 1,9° plus chaud », « 27 % plus sec » ou « À peu près pareil » (orange = plus chaud, bleu = plus froid ou plus humide, ambre = plus sec). À la station du site, la liste donne aussi la **pression moyenne** (le milieu entre le maximum et le minimum de chaque jour), par exemple « 2.7 hPa plus haute » ; une pression moyenne plus haute signifie en général un temps plus stable.

### Rapports climatiques

<img src="images/climate-reports.webp" alt="Un rapport climatique : novembre 2026 jour par jour, avec en haut la moyenne, les extrêmes, la pluie, le soleil et la rafale maximale du mois" width="880">

*Un rapport climatique : novembre 2026 jour par jour, avec en haut la moyenne, les extrêmes, la pluie, le soleil et la rafale maximale du mois.*

Le bouton **Rapports climatiques** en haut de cette carte (station d’origine uniquement) ouvre une page avec les relevés de la station sous forme de tableaux :

- **Mois** montre chaque jour : température moyenne, maximale et minimale avec les heures, pluie, soleil, vent et rafale maximale. **Année** montre chaque mois de la même façon ; cliquez sur un mois pour l’ouvrir. Les valeurs extrêmes de la période sont mises en évidence.
- Choisissez avec la liste et **Afficher**, ou avancez avec **‹ ›**. °C/°F et l’unité du vent sont repris de la page météo et peuvent aussi être changés ici.
- Les **degrés-jours** indiquent le besoin de chauffage ou de climatisation : chaque jour ajoute les degrés de sa moyenne en dessous (chauffage) ou au-dessus (climatisation) de 18,3 °C (65 °F).
- **Imprimer** met un mois ou une année sur une feuille A4. **Télécharger en texte** enregistre le résumé climatique classique en texte brut (toujours en anglais), dans la présentation utilisée par de nombreux logiciels météo.
- La journée en cours est ajoutée après minuit.

<a id="15-totals-records-and-average-year"></a>
## 15. Totaux, records et année moyenne

<img src="images/records.webp" alt="La carte Totaux et records : les panneaux Pluie, Soleil et Records côte à côte" width="880">

*Les trois panneaux : Pluie, Soleil et Records.*

Trois panneaux qui résument les relevés à long terme. Le titre indique « Totaux et records » tant qu'aucune année moyenne n'existe, puis « Totaux, records et année moyenne ».

- **Pluie :** pluie de ce mois et de cette année ; **jours de pluie cette année** (jours avec au moins 0,01 in / 0,3 mm) ; **dernière pluie** (« Aujourd'hui », « Hier » ou « Il y a 12 jours », avec la quantité de ce jour) ; et **à la même date l'an dernier**, la pluie des mêmes jours du mois de l'an dernier (par exemple du 1er au 3 déc. de l'an dernier quand on est le 3 déc.), pour comparer le mois en cours. Survolez ou touchez ce libellé pour voir quels jours sont comparés ; il est omis quand l'an dernier n'a pas de relevé complet pour ces jours. En hiver (station principale au Japon), deux lignes s'ajoutent : **Chute de neige cet hiver**, la neige fraîche additionnée heure par heure depuis le début de l'hiver (la JMA compte un hiver à partir du 1er août), et **Hauteur maximale cet hiver** avec sa date. Survolez ou touchez « Chute de neige cet hiver » pour voir la station et le jour où le comptage a commencé ; le site ne compte qu'à partir du jour où il a commencé à tenir le journal de neige. Quand une année moyenne existe, une barre bleue montre la pluie de cette année jusqu'ici en part d'une année moyenne (par exemple « 80 % de la pluie d'une année moyenne »). La petite marque blanche sur la barre montre la part de l'année écoulée : une barre qui dépasse la marque signifie plus humide que d'habitude jusqu'ici, une barre qui ne l'atteint pas plus sec. Survolez ou touchez la barre pour cette explication. En dessous : la pluie de l'année moyenne et son nombre de jours de pluie.
- **Soleil :** ce mois-ci et cette année, la **moyenne quotidienne ce mois-ci** (jours complets seulement, pour que ce matin ne la fasse pas baisser), le **jour le plus ensoleillé** jamais relevé avec sa date, et **à la même date l'an dernier**, plus une barre jaune comme celle de la pluie quand une année moyenne existe (station principale seulement). Le soleil est affiché en heures et minutes (« 61 h 12 min ») ; les totaux annuels en heures entières.
- **Records :** le jour le plus chaud, le plus froid, la plus forte rafale et le jour le plus pluvieux, chacun avec sa date (l'année est ajoutée si ce n'est pas l'année en cours), plus la température moyenne d'une année moyenne. À la station principale, il y a aussi **Le plus d'éclairs** : le jour avec le plus d'impacts de foudre du journal, et combien. Cliquez ou touchez son nom (⚡, souligné) pour ouvrir la carte des impacts de ce jour. La ligne du bas indique quand commencent les records (« Records depuis le … ») et quelles années couvrent les moyennes. À la station du site, il indique aussi la **pression la plus haute et la plus basse** enregistrées, avec leurs dates.
- **Année moyenne :** les moyennes proviennent de chaque année civile complète enregistrée. Tant qu'il n'y en a pas, le panneau indique « Les moyennes apparaissent après la première année civile complète de relevés. » Avec une ou deux années complètes seulement, une « moyenne » ne serait en fait qu'une année, donc la carte compare plutôt avec l'année complète la plus récente en la nommant (« Total en 2026 », « 85 % de la pluie de 2026 », titre « Totaux, records et 2026 ») et indique « Les moyennes commencent une fois 3 années complètes enregistrées. » À partir de trois années complètes, elle affiche la vraie année moyenne.
- Sur téléphone, les trois panneaux sont l'un sous l'autre. Pour un autre lieu (sans données de soleil), les panneaux Pluie et Records se partagent la largeur.
- **Pour un autre lieu,** les records proviennent d'un modèle météo historique. La carte indique jusqu'où ils remontent (« records depuis le … »). D'autres années passées s'ajoutent avec le temps.

<a id="16-footer-updates-credits-and-privacy"></a>
## 16. Pied de page : mises à jour, crédits et confidentialité

- **À propos de cette station :** une ligne qui dit ce que montre la page et où se trouve la station (seulement pour la station principale).
- **Mis à jour :** l'heure d'arrivée de la dernière mesure et la version du logiciel de la station.
- **Envoyer un avis :** ouvre un petit formulaire pour signaler au responsable du site quelque chose qui ne semble pas correct, une idée ou une traduction qui pourrait être meilleure. Choisissez de quoi il s'agit, écrivez votre message (jusqu'à 1 000 caractères) et, seulement si vous souhaitez une réponse, votre adresse e-mail, puis appuyez sur **Envoyer**. Le message ne parvient qu'au responsable du site, qui le lit dans l'espace d'administration ; il n'est envoyé à aucune autre entreprise. Il est accompagné de la langue de la page, du lieu affiché et du nom de votre navigateur, rien d'autre. Vous pouvez envoyer quelques messages par jour. Fermez le formulaire avec ✕, Échap ou un clic à l'extérieur : ce que vous avez tapé reste jusqu'à l'envoi. (Le responsable peut désactiver le formulaire ; le lien disparaît alors.)
- **Sur l'écran d'accueil** (iPhone et iPad uniquement) : les étapes pour [mettre la page sur l'écran d'accueil](#add-to-home-screen).
- **Notifications** (si le propriétaire du site les propose) : la même fenêtre que le bouton **Notifications** de l’en-tête ; voir [Notifications sur votre téléphone, tablette ou ordinateur](#alerts).
- **Crédits des données :** des liens vers toutes les sources de données utilisées par la page :
  - la station Davis et CumulusMX
  - Xweather et Open-Meteo (si le propriétaire du site a choisi un modèle précis pour les prévisions de la station, comme JMA ou ECMWF, le pied de page le nomme)
  - JMA (alertes ; à la station principale au Japon, aussi la hauteur de neige AMeDAS et le pluviomètre chauffé, traités par ce site) et USGS
  - EUMETNET – MeteoAlarm : alertes en Europe
  - National Interagency Fire Center (États-Unis) : feux de forêt aux États-Unis
  - ACIS (centres climatiques régionaux de la NOAA) : hauteur de neige aux États-Unis, et Environnement et Changement climatique Canada : hauteur de neige au Canada (chacun seulement quand sa valeur est affichée)
  - WSL Institut pour l'étude de la neige et des avalanches SLF (Suisse), SMHI (Suède) et Institut météorologique finlandais : hauteur de neige, traitée par ce site (chacun seulement quand sa valeur est affichée)
  - aviationweather.gov et OurAirports
  - NOAA SWPC, Windy.com et OpenStreetMap
- **Confidentialité :**
  - **Tous les détails :** **Confidentialité et vos données**, en bas de la page, indique qui gère le site, ce qui est conservé, pourquoi et combien de temps, et quels sont vos droits.
  - **Aucun pistage :** le site ne dépose aucun cookie et ne fait aucun pistage.
  - **Vos réglages restent dans votre navigateur :** vos unités, votre langue, votre thème, votre style de boussole, le lieu et l'aéroport choisis et vos lieux enregistrés ne sont enregistrés que dans votre propre navigateur, jamais sur le serveur.
  - **Les positions sont arrondies :** toute position est arrondie (à environ 1 à 10 km) avant qu'un service météo soit interrogé, si bien que votre position exacte n'est jamais envoyée ni enregistrée.
  - **Protection contre les abus :** pour prévenir les abus, une forme brouillée de votre adresse internet est conservée un jour.
  - **Comptage anonyme des visites :** le responsable du site voit combien de fois la page a été vue chaque jour, et les totaux quotidiens de quelques choix (langue, unités, thème, téléphone ou ordinateur, le lieu consulté, le pays et le site qui a mené ici). Rien qui vous identifie n'est conservé, et rien du tout n'est compté si votre navigateur demande à ne pas être suivi (Do Not Track ou Global Privacy Control). Si une partie de la page échoue dans votre navigateur, le message d'erreur et le nom du navigateur sont envoyés pour pouvoir corriger le problème.
  - **Avis :** si vous envoyez un avis, votre message (et votre adresse e-mail, si vous l’indiquez) est conservé 12 mois au maximum.
  - **Notifications :** seulement si vous les activez, ce site conserve l’adresse que votre navigateur lui donne à cet effet, deux clés qui les chiffrent, vos choix, et les notifications envoyées et arrivées. Ni nom, ni adresse e-mail, ni position. Les messages passent par le service de l’éditeur de votre navigateur (Apple, Google, Mozilla ou Microsoft), qui ne peut pas les lire. Tout est effacé quand vous les désactivez, ou après un an sans ouvrir la page.
  - **Windy :** si la carte radar vient de Windy.com, un service distinct, elle ne se charge qu’après avoir appuyé sur **Afficher la carte**. Windy voit alors votre adresse internet et peut stocker des données dans votre navigateur.

<a id="17-station-data-and-estimated-data"></a>
## 17. Données de la station et données estimées

| | Station principale (Fujisato) | Tout autre lieu |
|---|---|---|
| Mesures actuelles | Mesurées par une vraie station météo, toutes les quelques secondes | Estimées par un modèle météo (Open-Meteo), mises à jour environ toutes les 10 minutes |
| Vent « Instant » toutes les 2 secondes | Oui (boussole Simple) | Non |
| Historique et records | Relevés propres de la station | Données historiques de modèle (ERA5), plus lisses que les vraies mesures |
| Heures d'ensoleillement | Oui | Non affichées (les modèles les surestiment) |
| Alertes | Agence météorologique du Japon | Xweather, là où c'est disponible ; JMA au Japon ; National Weather Service aux États-Unis ; MeteoAlarm en secours en Europe |
| Température et humidité de la carte Instant | Mesurées par la station | D'une station météo publique proche s'il y en a une assez près (section 3), sinon estimées |
| Puce d'état | **En direct** | **En direct** avec une station proche, sinon **Estimé** |

Les estimations d'un modèle décrivent une zone de quelques kilomètres, pas un point précis. Les collines, les côtes et les villes peuvent rendre les conditions réelles différentes.

<a id="18-questions-and-troubleshooting"></a>
## 18. Questions et dépannage

**La page indique « Données de démonstration ».**

Les données en direct de la station n'ont pas pu être obtenues, des valeurs d'exemple sont donc affichées. La page continue d'essayer et repasse d'elle-même aux données en direct.

**Une carte affiche « -- ».**

Cette valeur n'est pas disponible pour le moment. Par exemple, un capteur ne transmet pas, ou un service extérieur n'a pas répondu. La page réessaie automatiquement.

**Après une mise à jour du site, la page semble périmée ou mal disposée.**

Normalement, votre navigateur charge la nouvelle version tout seul lors de votre prochaine visite. Si quelque chose semble encore anormal, faites un rechargement complet : **Ctrl+F5** sous Windows, **Cmd+Maj+R** sur Mac. Sur un téléphone, fermez l'onglet et rouvrez la page.

**Comment voir à quoi ressemblent les affichages de neige quand il n'y a pas de neige ?**

Ajoutez `?snowdemo=1` à la fin de l'adresse de la page (par exemple `…/pws/?snowdemo=1`) et ouvrez-la. La page affiche alors de la neige fictive : la ligne de neige et le sol enneigé dans la carte Instant, la section Neige dans Pluie et neige, l'onglet Neige dans Dernières 24 heures et les lignes d'hiver dans la carte des records. Cela ne fonctionne que pour la station principale au Japon. Cela ne change rien pour personne d'autre, et ouvrir la page sans `?snowdemo=1` ramène les vraies données.

**« Utiliser ma position » ne fonctionne pas.**

Vérifiez que votre navigateur a l'autorisation de partager votre position avec le site. Vous pouvez toujours rechercher le lieu par son nom.

**Comment réinitialiser tous mes réglages ?**

Effacez les données enregistrées de ce site dans les réglages de votre navigateur. La page repart alors comme lors d'une première visite.

**Certains textes sont encore en anglais.**

Ces textes ne sont pas encore traduits. Les traductions sont ajoutées et vérifiées au fil du temps.

**Y a-t-il une page d'administration ?**

Oui, mais seulement pour le responsable de la station, et seulement depuis son réseau domestique : de partout ailleurs, `/admin/` indique simplement « Non disponible ici ». Elle montre si la station, les bases de données et les tâches planifiées fonctionnent (avec un journal des problèmes et de leur résolution, la batterie et la réception de la console, et si CumulusMX a une mise à jour), et permet au responsable de publier une courte annonce, de choisir quelles cartes apparaissent et dans quel ordre, quelles langues sont proposées, la couleur d'accent, la police et si la page démarre en sombre ou en clair, et de reformuler n'importe quel texte ; la page d'une autre station peut donc paraître un peu différente (ou proposer moins de langues) que celle décrite ici. Sa mise en place est décrite dans le guide d'installation (en anglais).

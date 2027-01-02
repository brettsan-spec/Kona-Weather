# Panel meteorológico: manual de usuario

[English](user-manual.md) · [日本語](user-manual.ja.md) · **Español** · [Français](user-manual.fr.md) · [Deutsch](user-manual.de.md) · [Italiano](user-manual.it.md) · [Nederlands](user-manual.nl.md) · [繁體中文](user-manual.zh.md) · [한국어](user-manual.ko.md) · [Ελληνικά](user-manual.el.md)

> **Traducción automática:** este manual se ha traducido automáticamente del inglés y puede contener errores o expresiones poco naturales. Si hay alguna diferencia, la [versión inglesa](user-manual.md) es la que vale. Los textos en pantalla pueden variar un poco según el idioma elegido en la página.

Este manual explica todas las funciones del panel meteorológico y cómo usarlas.

El panel muestra el tiempo en directo de una estación meteorológica doméstica en Fujisato, Akita (Japón). También puede mostrar el tiempo estimado de cualquier otro lugar del mundo. Todo está en una sola página, dividida en tarjetas.

> **Borrador.** Este manual describe el sitio tal como era en diciembre de 2026. Las imágenes se tomaron de la página de la estación de Fujisato en diciembre de 2026; la página de otra estación puede usar otras tarjetas, colores o idiomas. Para instalar el panel en tu propio servidor, consulta la [guía de instalación](installation-guide.md) (en inglés).

<img src="images/overview.webp" alt="El panel completo en una pantalla ancha: cabecera, tarjeta Ahora, pronóstico y radar, y debajo las tarjetas de viento, barómetro, lluvia y UV" width="880">

*El panel en la pantalla de un ordenador (tema oscuro, tarde en Fujisato).*

---

## Contenido

1. [Cómo moverse](#1-getting-around)
2. [La cabecera: ajustes y estado](#2-the-header-settings-and-status)
3. [Ver el tiempo de otro lugar](#3-seeing-the-weather-for-another-place)
4. [Ahora: condiciones actuales](#4-now-current-conditions)
5. [Pronóstico y radar](#5-forecast-and-radar)
6. [Viento](#6-wind)
7. [Barómetro](#7-barometer)
8. [Lluvia y nieve](#8-rain-and-snow)
9. [Sol y UV](#9-sun-and-uv)
10. [Astronomía y espacio](#10-astronomy-and-space)
11. [Últimas 24 horas](#11-last-24-hours)
12. [Rosa de los vientos](#12-wind-rose)
13. [Información del aeropuerto local](#13-local-airport-information)
14. [Historial y comparación](#14-history-and-comparison)
15. [Totales, récords y año medio](#15-totals-records-and-average-year)
16. [Pie de página: actualizaciones, créditos y privacidad](#16-footer-updates-credits-and-privacy)
17. [Datos de la estación y datos estimados](#17-station-data-and-estimated-data)
18. [Preguntas y solución de problemas](#18-questions-and-troubleshooting)

---

<a id="1-getting-around"></a>
## 1. Cómo moverse

- **La página se actualiza sola.** Nunca hace falta recargarla. Las lecturas nuevas llegan cada pocos segundos, y el resto de la información (pronósticos, avisos, terremotos, informes de aeropuertos) se renueva según su propio horario.
- **Los valores que cambian destellan.** Cuando una lectura cambia, se ilumina un momento y se apaga, para que veas qué acaba de cambiar.
- **Señala o toca para saber más.** Muchos números, etiquetas e iconos muestran una explicación cuando los señalas con el ratón o los tocas en un móvil o tableta.
- **Se puede usar con el teclado.** Puedes llegar a cada control con la tecla Tab y abrirlo con Intro. Esc cierra cualquier ventana emergente.
- **Móviles y tabletas.** En pantallas pequeñas las tarjetas se apilan en una columna. En pantallas más anchas se colocan una al lado de otra.
- **En tu pantalla de inicio.** Puedes poner la página en la pantalla de inicio del móvil, o instalarla en un ordenador, y abrirla como una app: consulta [Añadir la página a la pantalla de inicio](#add-to-home-screen) más abajo.

<img src="images/phone-light.webp" alt="El panel en un móvil con el tema claro: los botones de la cabecera sobre la tarjeta Ahora" width="300">

*En un móvil (tema claro): los botones de la cabecera ocupan varias líneas y las tarjetas se apilan.*

<a id="add-to-home-screen"></a>

### Añadir la página a la pantalla de inicio

La página puede estar en tu pantalla de inicio (o en la lista de aplicaciones del ordenador) como una app. Se abre en su propia ventana sin barra de direcciones y siempre muestra los datos más recientes; no se guarda nada para usar sin conexión. Lo hace el navegador, así que los pasos dependen del dispositivo. Los nombres de los botones pueden variar un poco entre versiones.

**iPhone y iPad (Safari)**

1. Abre la página del tiempo en Safari.
2. Toca el botón **Compartir**: un cuadrado con una flecha hacia arriba. En iOS y iPadOS 26 ya no aparece por sí solo: toca primero **⋯** (tres puntos) junto a la dirección y luego **Compartir**. En versiones anteriores está en la barra de abajo (iPhone) o arriba a la derecha (iPad).
3. Se abre una lista. Desplázate **hacia abajo**, más allá de la fila de apps y las primeras acciones, hasta **Añadir a pantalla de inicio**. Suele estar cerca del final. Si la lista es corta, abre el resto con la flecha hacia abajo. Si no aparece, toca **Editar acciones** al final del todo y añádela.
4. Deja activado **Abrir como app web** (iOS y iPadOS 26), revisa el nombre y toca **Añadir** arriba a la derecha.

El icono aparece en la última página de la pantalla de inicio. Chrome, Edge y Firefox en iPhone o iPad tienen el mismo **Añadir a pantalla de inicio** en su propio menú de compartir.

La app en un iPhone o iPad guarda sus propios ajustes, separados de los de Safari, así que quizá tengas que volver a elegir allí el idioma, las unidades, el tema y los lugares guardados.

**En un iPhone o iPad la propia página te lo explica.** Bajo la cabecera, la barra **Abre esta página como una app** tiene el botón **Ver cómo** con estos pasos. Ciérrala con **✕** y no volverá a salir; la misma ayuda sigue en el pie, en **Añadir a pantalla de inicio**. En tu primera visita sale antes la barra de bienvenida, y esta aparece en una visita posterior. Dentro de la app no se muestra ninguna de las dos cosas.

**Móviles y tabletas Android**

1. Abre la página del tiempo en Chrome.
2. Toca **⋮** (tres puntos) arriba a la derecha.
3. Toca **Añadir a pantalla de inicio** (algunas versiones dicen **Instalar aplicación**) y luego **Instalar**.

Samsung Internet: toca **≡** abajo a la derecha, luego **Añadir página a** y **Pantalla de inicio**. Firefox: **⋮** y luego **Añadir a pantalla de inicio**.

**Ordenadores**

- **Chrome:** haz clic en el botón de instalar (una pantalla con una flechita) al final de la barra de direcciones, o **⋮** → **Enviar, guardar y compartir** → **Instalar página como aplicación**.
- **Edge:** haz clic en el botón de instalar de la barra de direcciones, o **⋯** → **Aplicaciones** → **Instalar este sitio como una aplicación**.
- **Safari en un Mac** (macOS Sonoma o posterior): **Archivo** → **Añadir al Dock**.
- Firefox en un ordenador no puede instalar páginas; usa un marcador.

Para quitarla, bórrala como cualquier otra app (en el móvil: mantén pulsado el icono).

<a id="alerts"></a>

### Avisos en tu teléfono, tableta u ordenador

La página puede enviar una notificación a tu teléfono, tableta u ordenador cuando ocurre algo en el tiempo **de la estación**, incluso con la página cerrada. El responsable del sitio decide si lo ofrece; si no hay un botón **Avisos** (una campana) en la cabecera, está desactivado.

Pulsa **Avisos**, elige lo que quieres, pulsa **Activar** y permite las notificaciones cuando el navegador lo pregunte. **Enviar una prueba** muestra cómo es un aviso.

<img src="images/alerts.webp" alt="La ventana Avisos con sus opciones: avisos oficiales, avisos leves, rayos, helada y horas de silencio" width="480">

*Las opciones del botón Avisos (en inglés).*

- **Avisos oficiales:** cuando se emite un nuevo aviso meteorológico para la estación. **También los avisos leves** añade los menos graves, que son más frecuentes. Si al activarlos ya hay alguno en vigor, recibes un único aviso en un minuto aproximadamente, que empieza por «Ya en vigor», también en las horas de silencio.
- **Rayos cerca:** rayos a menos de 25 km (16 mi) de la estación, una vez por tormenta.
- **Helada esta noche:** a las 18:00 cuando se prevé que la noche baje a 2 °C (36 °F) o menos. En pleno invierno, cuando casi todas las noches son así de frías, no se envía.
- **Silencio por la noche:** al principio está desactivado y los avisos llegan de día y de noche. Si lo activas, un aviso oficial emitido entre las dos horas que elijas (22:00 a 07:00 de entrada, hora de la estación) te llega cuando terminan, si sigue vigente; los de rayos no se envían. Los de peligro para la vida llegan siempre al momento. El modo No molestar de tu dispositivo puede silenciar cualquier aviso, pero normalmente queda en tus notificaciones. Si usas ambos, haz que las horas de silencio terminen las últimas.

Si no ves una opción, no está disponible para esta estación. Para cambiar algo, pulsa **Avisos** otra vez: los cambios se guardan al momento. **Desactivar** elimina tu dispositivo del sitio.

**Qué necesitan los avisos:** abrir la página en su dirección `https://`, un navegador actual y tu permiso para las notificaciones. Las opciones que ves dependen del sitio: los rayos necesitan una clave de Xweather del responsable del sitio, y los avisos oficiales, un servicio meteorológico que cubra la estación.

**iPhone y iPad:** Apple solo permite avisos si la página está en la pantalla de inicio (iOS 16.4 o posterior). [Añádela](#add-to-home-screen), ábrela desde allí y pulsa **Avisos**.

**No dependas solo de esto.** Un aviso puede retrasarse o no llegar: tu dispositivo puede estar sin conexión o ahorrando batería, o este sitio puede estar caído. Por tu seguridad, sigue siempre también los servicios oficiales.

<a id="2-the-header-settings-and-status"></a>
## 2. La cabecera: ajustes y estado

En la parte superior de la página aparecen el nombre del lugar y una fila de pequeños botones llamados «chips».

<img src="images/header.webp" alt="La cabecera: nombre del lugar, botón Ver el tiempo de tu zona, chips de estado y chips de ajustes" width="880">

*La cabecera: nombre del lugar y botón de lugar (arriba a la izquierda), chips de estado debajo y chips de ajustes a la derecha.*

### Chips de estado

| Chip | Qué muestra |
|---|---|
| **Davis / CumulusMX** | La estación meteorológica y el programa que proporcionan las lecturas. Solo aparece en la estación principal. Cuando la estación envía sus lecturas directamente al sitio, solo se muestra la estación. |
| **En directo** | Si los datos están al día. El punto verde **late** solo mientras llegan lecturas en directo de la estación propia de este sitio. **Se queda quieto** en otros lugares y cuando no se puede acceder a los datos. **En directo** significa lecturas recientes de la estación. **Estimado** significa datos de un modelo para otro lugar. **Datos de demostración** significa que no se pudo acceder a datos en directo y se muestran valores de ejemplo. **Sin conexión** significa que los datos de la estación se pueden leer pero no han cambiado en más de 10 minutos (señala el chip para ver cuándo llegó la última lectura). El borde del chip indica la estación: **verde** mientras una estación real está enviando datos (la estación principal, o una estación cercana para otro lugar), **rojo** cuando esa estación está sin conexión y gris normal cuando no hay estación (estimaciones del modelo). El punto coincide: rojo (y quieto) cuando la estación está sin conexión, gris cuando no se puede acceder a los datos de otro lugar (**No disponible**). |
| **Reloj** | La hora actual en el lugar mostrado, con su zona horaria. Señala o enfoca el reloj para cambiar entre el formato de 12 y de 24 horas. |
| **Terremotos** | El terremoto más reciente cercano (magnitud 2,5 o mayor, a menos de 500 km, en los últimos 14 días): su intensidad, distancia y hace cuánto ocurrió. Señálalo, tócalo o pulsa Intro para ver la lista de terremotos recientes. El chip solo aparece mientras el último terremoto tenga menos de 7 días; si no ha pasado nada en una semana, no estorba. |

### Chips de ajustes

Señala un chip (o tócalo, o llega a él con Tab) para ver sus opciones y elige una. Solo se muestran las opciones de un chip a la vez; al elegir una opción, tocar en otro sitio o pulsar Esc, se cierran. Tus elecciones se guardan en tu navegador para la próxima visita.

<img src="images/header-theme-menu.webp" alt="El chip Tema abierto, con Oscuro, Claro y Auto" width="880">

*El chip Tema con sus opciones abiertas.*

| Chip | Opciones |
|---|---|
| **Temperatura** | °F o °C. La lluvia sigue este ajuste: con °F se muestra en pulgadas y con °C en milímetros. |
| **Viento** | mph, km/h o m/s. Las distancias siguen este ajuste: con mph se muestran en millas y con los demás en kilómetros. |
| **Presión** | inHg o hPa. |
| **Tema** | Oscuro, Claro o **Auto**. Auto es claro de día y oscuro de noche: se vuelve claro al amanecer y oscuro al anochecer en el lugar mostrado, en el mismo momento en que la tarjeta Ahora cambia entre su cielo de día y de noche (señala Auto para ver la explicación). Si estás usando la página en ese momento, ambos esperan a que dejes de hacerlo un rato (como mucho 10 minutos) y luego pasan suavemente de un tema al otro en unos 3 segundos en lugar de saltar. El responsable del sitio puede desactivar Auto y también puede hacer que Auto sea lo que veas en tu primera visita (hasta que elijas Claro u Oscuro). Colores oscuros o claros: en el tema claro, la tarjeta Ahora muestra un cielo diurno que sigue el tiempo (azul cuando está despejado, gris azulado cuando está cubierto, pizarra con lluvia); de noche se convierte en un cielo nocturno oscuro en ambos temas, con texto blanco, estrellas, la luna (con la fase real de esta noche, como en la tarjeta de Astronomía, al revés al sur del ecuador) y estrellas fugaces, mientras sus chips y las demás tarjetas siguen claros. Los valores que cambian brillan un momento en azul. Ambos temas cumplen la pauta de contraste WCAG AA para el texto, así que todo sigue siendo legible. |
| **Idioma** | English, 日本語, Español, Français, Deutsch, Italiano, Nederlands, 繁體中文, 한국어, Ελληνικά. |

**Idiomas y unidades.** Al elegir un idioma también se cambian las unidades a las que se usan normalmente donde se habla ese idioma:

| Idioma | Temperatura | Viento | Presión |
|---|---|---|---|
| Inglés, en un navegador de EE. UU. | °F | mph | inHg |
| Inglés, en un navegador del Reino Unido | °C | mph | hPa |
| Inglés, en cualquier otro navegador | °C | km/h | hPa |
| Japonés, chino, coreano | °C | m/s | hPa |
| Español, francés, alemán, italiano, neerlandés, griego | °C | km/h | hPa |

Después puedes cambiar cualquier unidad. En tu primera visita, la página elige idioma y unidades a partir de los ajustes de tu navegador.

**Traducciones.** El texto que aún no se ha traducido sigue en inglés. Una hablante nativa está revisando el japonés. Las demás traducciones son borradores pendientes de revisión. El chino se escribe con caracteres tradicionales (uso de Taiwán).

### Avisos del responsable de la estación

A veces aparece una nota breve bajo la cabecera, por ejemplo «Mantenimiento del sitio el domingo de 10:00 a 12:00». Una nota azul (color de acento) es informativa; una nota ámbar con un símbolo de advertencia es un aviso. Pulsa **✕** para cerrarla; tu navegador lo recuerda y solo vuelve a aparecer un aviso nuevo o modificado. Los avisos con hora de fin desaparecen solos. Los escribe el responsable y no se traducen.

<a id="3-seeing-the-weather-for-another-place"></a>
## 3. Ver el tiempo de otro lugar

Puedes mostrar el panel para cualquier lugar del mundo.

1. Abre el selector de lugar de cualquiera de estas formas:
   - haz clic en el botón azul **Ver el tiempo de tu zona** en la parte superior de la página (dice **Cambiar lugar** mientras se muestra otro lugar);
   - haz clic en el propio **nombre del lugar** (el título grande con la flecha ▾);
   - en una primera visita, usa la **barra de bienvenida** azul bajo la cabecera: **Usar mi ubicación** o **Buscar tu localidad**. Ciérrala con ✕ y no volverá a aparecer; también desaparece para siempre cuando eliges un lugar.
2. Elige cómo encontrar el lugar:
   - **Buscar:** escribe el nombre de un pueblo o ciudad, en cualquier idioma, y elígelo de la lista.
   - **Usar mi ubicación:** tu navegador pide permiso y luego la página usa tu posición. Tu posición exacta nunca se envía: antes se redondea (ver la [sección 16](#16-footer-updates-credits-and-privacy)).
   - **Volver a la estación de Fujisato:** vuelve a la estación principal.
   - **Copiar enlace:** copia una dirección web que abre el panel para este lugar. Compártela o guárdala en favoritos.

<img src="images/place-picker.webp" alt="El selector de lugar abierto con resultados de búsqueda para «Lond»: Londres en Inglaterra, Canadá y EE. UU., y otras localidades" width="880">

*Buscar un lugar: escribe parte del nombre y elígelo de la lista.*

### Guardar tus lugares favoritos

- **Guardar:** mientras se muestra otro lugar, pulsa la **estrella** ☆ junto a su nombre. La estrella se rellena y el lugar pasa a tu lista. Puedes guardar hasta **8 lugares**.
- **Abrir:** pulsa el nombre del lugar (o **Cambiar lugar**) y elige uno en **Lugares guardados**. La estación principal siempre es la primera de la lista, y una marca señala el lugar que estás viendo.
- **Cambiar el orden:** arrastra un lugar hacia arriba o hacia abajo por el **tirador** (seis puntos) de su izquierda, con el ratón o con el dedo. O pulsa el tirador una vez: en esa fila aparecen dos botones de flecha para moverlo paso a paso; pulsa otra vez el tirador al terminar. Con el teclado, usa ↑ y ↓ en el tirador. La estación principal sigue siendo la primera. Los tiradores aparecen cuando has guardado dos o más lugares.
- **Quitar:** pulsa la estrella rellena ★, junto al nombre o en la lista. Después de quitar uno en la lista puedes pulsar **Deshacer**.
- **La estación siempre está en la lista:** mientras se muestra la estación, su estrella aparece rellena. No se puede quitar; al pulsarla solo se explica esto.
- **Elige el lugar con el que se abre la página:** pulsa la **chincheta** junto a un lugar en **Lugares guardados** (también la estación). Desde entonces la página se abre con ese lugar, sea cual sea el último que viste; la línea bajo la lista lo indica. Vuelve a pulsar la chincheta para quitarla. Sin chincheta, la página se abre con el último lugar que viste. Un enlace compartido sigue abriendo su propio lugar.
- **Si la lista está llena,** la página te pide que quites antes un lugar. Nada se quita por sí solo.
- **Se guardan solo en este navegador:** no hace falta ninguna cuenta y la lista nunca se envía al servidor. Por eso no aparece en tus otros dispositivos, y se pierde si borras los datos del navegador o usas una ventana privada. Safari también puede borrarla si lo usas unos 7 días sin abrir este sitio.

<img src="images/saved-places.webp" alt="El selector de lugar con tres lugares guardados bajo la estación principal y una estrella rellena junto al nombre de Londres; Londres tiene la chincheta, así que la página se abre con Londres" width="880">

*Lugares guardados: primero la estación y luego tu lista. La estrella junto al nombre guarda o quita el lugar mostrado. La chincheta elige el lugar con el que se abre la página.*

**Qué cambia en otro lugar:**

- La página recuerda el lugar y se abre allí en tu próxima visita.
- **Un cambio suave:** el título indica por un momento que se está cargando y después toda la página se funde del lugar anterior al nuevo, incluido el paso entre cielo de día y de noche (y entre claro y oscuro, si tu tema es Automático). Las tarjetas que tardan más muestran solo su título y aparecen poco a poco cuando llegan sus datos. Si tu dispositivo está configurado para reducir el movimiento, la página cambia sin el fundido.
- El chip de estado de la cabecera dice **Estimado** (o **En directo** cuando una estación cercana aporta la temperatura) y lleva una **ⓘ** ámbar. Señala el chip, tócalo o llega a él con Tab para leer de dónde salen los datos. La ⓘ late unas pocas veces al abrir un lugar y luego se queda quieta.
- **¿No hay ninguna población en ese punto?** Tu posición se redondea a unos 5 km, así que en la costa puede caer en el agua. La página muestra entonces la población más cercana, por ejemplo «Cerca de Séné».
- **Estación meteorológica cercana:** si alguien tiene una estación meteorológica pública (compartida abiertamente en Windy.com) a menos de 5 km del lugar, a una altura parecida (no más de 150 m más alta o más baja), con una lectura de los últimos 30 minutos, la tarjeta Ahora usa sus **mediciones reales** para la temperatura, la sensación, el punto de rocío, la humedad, la máxima y la mínima de hoy (si la estación ha enviado datos desde medianoche) y el cambio de la última hora. El chip de estado dice entonces **En directo**, y una línea bajo los números nombra la estación (con enlace a su página en Windy.com), su operador y a qué distancia está, con un enlace para añadir tu propia estación. Las demás tarjetas siguen con estimaciones del modelo. Donde no hay una estación así, todo sigue estimado: es un extra, no algo de lo que dependa la página. En un sitio sin estación meteorológica propia, el lugar principal funciona igual.
- Desaparecen algunos elementos propios de la estación: el chip Davis, la lectura de viento cada 2 segundos, la frase de pronóstico de la propia estación, la cifra de sol y la versión del programa.

Cualquier punto a menos de unos 8 km de la estación cuenta como la propia estación. Para ver en qué se diferencian las estimaciones de las lecturas de la estación, consulta la [sección 17](#17-station-data-and-estimated-data).

<img src="images/place-london.webp" alt="El panel mostrando Londres: el chip de estado de la cabecera dice Estimado, con un signo de información ámbar" width="880">

*Otro lugar (centro de Londres): **Estimado** en la cabecera; la ⓘ ámbar explica qué significa.*

<a id="4-now-current-conditions"></a>
## 4. Ahora: condiciones actuales

La tarjeta grande de arriba a la izquierda muestra el tiempo que hace ahora.

<img src="images/now-card.webp" alt="La tarjeta Ahora de noche: una temperatura grande, chips de avisos y de previsión, condiciones y chips Máx. / Mín. sobre un cielo estrellado y abetos oscuros" width="440"> <img src="images/now-card-light.webp" alt="La tarjeta Ahora de día con el tema claro: un cielo soleado con el sol y una luna creciente diurna, abetos y árboles sin hojas abajo" width="440">

*La tarjeta Ahora en una tarde despejada de invierno (tema oscuro, izquierda) y en un día soleado (tema claro, derecha).*

- **Temperatura:** grande, en el centro.
- **Animación del tiempo:** el fondo de la tarjeta muestra el cielo actual: sol, nubes, lluvia, nieve, niebla, calima, viento o tormenta. Sigue las condiciones reales y la hora del día. Cada condición tiene su propio color para distinguirlas de un vistazo: sol dorado sobre azul cuando hace sol (en el tema oscuro, un sol blanco dorado brillante en un cielo diurno azul que es más claro cerca del horizonte, y un poco más brillante aún en pantallas anchas), gris cuando está cubierto, azul acero con lluvia, violeta con tormenta, verde azulado con granizo, lavanda con nieve, índigo con aguanieve, cian con lluvia engelante, gris lechoso con niebla (la niebla también pasa por delante de los árboles y es más densa a ras de suelo, así que los árboles se difuminan en ella), arena con calima, ocre con polvo, naranja con calor e índigo en noches despejadas. Una sombra suave detrás del lado del texto mantiene los números legibles haga lo que haga el cielo. Las nubes, la niebla, las estelas del viento, la lluvia inclinada y los pétalos u hojas que vuelan se mueven en la dirección del viento. La lluvia y la nieve siguen el viento medido, rachas incluidas: la nieve cae suavemente en calma, se desvía con la brisa y vuela casi en horizontal con rachas fuertes. Cuando el viento gira, frenan, se detienen y vuelven a moverse en sentido contrario en aproximadamente medio minuto, en lugar de cambiar de golpe. Un viento que oscila en torno al norte o al sur exactos no los hace ir y venir.
  - **Sol y luna:** ambos siguen su trayectoria real por la parte derecha de la tarjeta: salen por la izquierda a la hora real de la salida del sol o de la luna, suben hasta lo alto del cielo abierto en su punto más alto del día (en invierno llega antes tras el amanecer, porque el sol real de invierno se mantiene bajo) y se ponen por la derecha, hundiéndose bajo la línea del terreno lejano y detrás de los árboles, de modo que no se ve nada de ellos una vez puestos (al revés al sur del ecuador, como se ve allí el cielo). El sol es más tenue y más anaranjado cerca del horizonte. La luna muestra la fase real de esta noche, y una creciente fina brilla en blanco intenso de noche; cuando está en el cielo de día solo se ve su parte iluminada, como en el cielo real (en el tema claro la parte iluminada es de un blanco brillante y el resto de la luna se ve como un círculo gris tenue, así que la fase se distingue bien sobre el cielo pálido; pasa detrás de las nubes, como el sol). Pasan por detrás de los chips de la tarjeta Ahora, como detrás de una nube, pero nunca quedan detrás de una línea de texto: cuando una de ellas taparía un sol o una luna bajos, se desplazan un poco más a lo largo de su trayectoria, o justo por encima del texto, para seguir visibles y que el texto se lea. El sol tampoco se pone delante de la luna.
  - **Amanecer y anochecer:** desde una hora antes de la puesta del sol, el horizonte detrás de los árboles se calienta en tonos dorados, se vuelve rosa anaranjado cuando el sol lo toca y luego violeta en el crepúsculo mientras las estrellas aparecen una a una; el amanecer es igual al revés. Las nubes, la niebla y las tormentas ocultan los colores, como en la vida real.
  - **El paisaje de la parte inferior:** una escena de bosque invernal, que se muestra todo el año bajo los chips Máx. / Mín.: un bosque de abetos con bruma a lo lejos, terreno ondulado y, abajo a la derecha, un grupo de abetos altos con tres pequeños árboles de hoja ancha a sus pies (un cerezo, un arce japonés y un ginkgo), de tamaño proporcionado a los abetos y siempre bajo los chips Máx. / Mín., para que nunca compitan con el tiempo. En pantallas anchas los abetos altos se elevan en la parte derecha vacía de la tarjeta; siempre quedan lejos del texto de la tarjeta, en cualquier idioma o tamaño de letra (en los móviles son pequeños). El suelo sigue el tiempo: un brillo suave cuando llueve y un borde plateado con escarcha.
  - **Las estaciones del año:** la misma escena cambia según la estación del lugar mostrado (al revés al sur del ecuador; en los trópicos siempre parece verano):
    - **Primavera:** suelo verde tierno con hierba, el cerezo con flores de sakura pálidas y sus ramas oscuras asomando, el arce y el ginkgo de verde fresco, y pétalos que cruzan la tarjeta en días secos y con brisa.
    - **Verano:** suelo verde intenso con hierba, los árboles pequeños con todas sus hojas, una bruma verdeazulada sobre el bosque lejano y, en noches cálidas, húmedas y sin viento, unas cuantas luciérnagas parpadeando sobre el suelo.
    - **Otoño:** suelo pardo dorado, el arce rojo intenso, el ginkgo dorado y el cerezo pardo anaranjado, algunos árboles lejanos en tonos ámbar y rojo, y hojas que vuelan en días secos y ventosos.
    - **Invierno:** suelo pardo grisáceo desnudo y los árboles pequeños sin hojas, con escarcha y nieve cuando las hay.
    Para ver cualquier estación en cualquier momento, añade `?season=spring` (o `summer`, `autumn`, `winter`) a la dirección de la página; el icono de la pestaña del navegador sigue el mismo ajuste. Con la opción «reducir movimiento» activada no hay pétalos, hojas ni luciérnagas. Los chips Máx. / Mín. tienen un fondo opaco para que los árboles de detrás nunca dificulten la lectura.
  - **Nieve en el suelo**: el suelo se convierte en ventisqueros blancos, más altos cuanta más nieve hay, y montones de nieve cubren los abetos y las ramas desnudas de los árboles pequeños. La profundidad exacta está en la línea «Nieve en el suelo». Los chips de la tarjeta Ahora también tienen entonces un fondo opaco, para que la escena de detrás nunca dificulte la lectura. La nieve que cae es más densa que la lluvia.
  - **Escarcha:** cuando la temperatura está en el punto de congelación o por debajo (escarcha, nieve, lluvia engelante o 0 °C / 32 °F o menos), finos cristales de hielo crecen desde los bordes de la tarjeta, como la escarcha en una ventana: en manchas irregulares, más densas en las esquinas, un poco distintas cada vez que abres la página y nunca sobre el texto de la tarjeta.
  - **Ver las animaciones de muestra:** haz clic en el pequeño botón **preview** junto al título y elige un aspecto, como *Lluvia fuerte* o *Ventisca*. La línea bajo la temperatura dice «(preview)» mientras se reproduce. Elige **Condiciones actuales** para volver al tiempo real.
- **Condiciones ahora:** una breve descripción de lo que pasa ahora mismo, calculada a partir de las lecturas, como «Parcialmente soleado · Ventoso» o «Lluvia débil · 0.05 in/h». Describe el presente, no el pronóstico; la frase de pronóstico de la estación está en **Pronóstico y radar**. La nieve puede tapar el pluviómetro de la estación, así que también cuenta la lluvia o nieve cuando el pronóstico minuto a minuto (la etiqueta «Nevando ahora») o, en Japón, los pluviómetros y medidores de nieve cercanos de la JMA indican que cae; entonces se omite la cantidad por hora, porque solo la da el pluviómetro de la estación. En un día frío, durante unos segundos después de abrir la página, muestra «—» y un cielo cubierto mientras se consultan esas fuentes, para no mostrar sol primero y luego cambiar a nieve.
- **Sensación:** lo cálido o frío que se siente. Usa la sensación por viento cuando hace frío y viento, y el índice de calor cuando hace calor y humedad.
- **Punto de rocío y humedad.**
- **Base de las nubes:** una estimación de la altura de la parte inferior de las nubes, calculada a partir de la temperatura y el punto de rocío (unos 400 pies, o 120 m, más por cada 1 °C de diferencia), la misma regla que usa el programa CumulusMX de la estación. Es más fiable para las nubes algodonosas de buen tiempo de un día soleado y no es una medición; señálala para ver esta explicación. Se muestra en pies cuando el viento está en mph y en metros en los demás casos.
- **Nieve en el suelo** (solo mientras hay nieve): una pequeña línea con un copo, por ejemplo «Nieve en el suelo 42 cm» (pulgadas con °F). Procede de la estación más cercana de la Agencia Meteorológica de Japón (JMA) que mide el espesor de la nieve; señálala o tócala para ver qué estación es, a qué distancia está, la nieve nueva de las últimas 24 horas y el espesor normal para hoy. Mientras hay nieve, el paisaje de la parte inferior de la tarjeta se vuelve blanco, con ventisqueros más altos cuanta más nieve hay (ver la animación del tiempo más arriba). Fuera de Japón el espesor procede de otras fuentes: consulta [Lluvia y nieve](#8-rain-and-snow).
- **Máxima, mínima y tendencia:** la temperatura más alta y más baja de hoy, y cuánto ha cambiado la temperatura **en la última hora** (por ejemplo −3,0°/h tras un descenso brusco). Señala o toca la tendencia para ver esta explicación. Durante un momento tras abrir la página, antes de que se cargue el historial, muestra en su lugar el cambio medio por hora de la estación en las últimas 3 horas; la descripción emergente lo indica.

<img src="images/now-card-snow.webp" alt="La tarjeta Ahora con nieve en el suelo: ventisqueros blancos, nieve en los abetos y una línea que dice Nieve en el suelo 42 cm" width="440">

*Con nieve en el suelo (aquí la vista previa `?snowdemo=1`): la línea «Nieve en el suelo» y un paisaje blanco.*

### Avisos

Los avisos y advertencias meteorológicos oficiales aparecen como una franja bajo la temperatura:
- **Estación principal:** los avisos proceden de la Agencia Meteorológica de Japón (JMA). (Una estación instalada fuera de Japón usa Xweather.)
- **Otro lugar:** los avisos proceden de Xweather, en los países que cubre. Donde no hay servicio, la franja dice «No hay servicio de avisos para este país».
- **Un lugar en Japón:** los avisos también proceden directamente de la JMA, con Xweather como reserva. La JMA divide algunas ciudades grandes, como Nagano, en zonas; un aviso para una sola zona dice «solo para …».
- **EE. UU.:** para una estación o un lugar en EE. UU. o sus territorios, los avisos vienen directamente del Servicio Meteorológico Nacional de EE. UU. y se comprueban cada minuto. Xweather es la reserva.
- **Europa:** si el sitio no tiene clave de Xweather, o si Xweather no responde, los avisos vienen de MeteoAlarm, el servicio común de 39 servicios meteorológicos europeos, y se comprueban cada pocos minutos. Amarillo, naranja y rojo son sus tres niveles. El texto oficial se muestra sin cambios: en tu idioma si el servicio lo ofrece; si no, en inglés o en el idioma del país.

Señala la franja para ver un resumen rápido. Haz clic en su botón para ver todos los detalles. Haz clic fuera o pulsa Esc para cerrarlos.

Si el servicio de avisos deja de responder, la franja dice desde cuándo no se han confirmado. Nunca muestra un antiguo «sin avisos» como si fuera actual.

#### Avisos urgentes

Cuando hay un aviso con peligro para la vida en el lugar mostrado, aparece un banner rojo encima de las tarjetas. Dice cuál es el peligro, cuánto dura y qué hacer ahora. **Qué hacer** abre más consejos; **Página oficial** abre la página del organismo. La flecha de la esquina reduce el banner a una línea, pero no se puede cerrar mientras el aviso esté en vigor. Vuelve a abrirse con un aviso nuevo o más grave.

<img src="images/urgent-banner.webp" alt="El banner rojo urgente de un aviso de tornado, con el tiempo restante y el consejo de ponerse a cubierto" width="600">

*El banner urgente (vista previa, no es un aviso real).*

- **Japón:** avisos de nivel 4 y 5.
- **EE. UU.:** avisos de tornado, viento extremo, tsunami, huracán (tifón) y marejada ciclónica, y órdenes de evacuación; inundaciones repentinas y tormentas severas solo si el Servicio Meteorológico Nacional las marca como especialmente peligrosas.
- **Otros países:** avisos marcados como «extremo» o de emergencia. En Europa son los avisos rojos. A menudo llegan un día antes: hasta que empieza el aviso, el banner aconseja prepararse.

Si el banner se vuelve marrón, el aviso no se ha podido confirmar desde hace unos minutos: considérelo aún en vigor y consulte los medios locales. **Esta página solo ayuda mientras está abierta y no puede despertarle, así que no dependa solo de ella:** mantenga activadas las alertas de emergencia del teléfono.

### Chips de previsión

Una fila de chips da previsiones a corto plazo. Solo aparecen cuando hay algo que mostrar.

| Chip | Qué muestra |
|---|---|
| **Incendio forestal** (solo EE. UU.) | El incendio forestal comunicado más cercano, cuando hay uno cerca del lugar mostrado, por ejemplo «Incendio forestal a 18 km · 2.400 acres · 35 % contenido». Cuenta los incendios de 100 acres (40 ha) o más a menos de 50 km, y los de 10 acres (4 ha) o más, o aún sin tamaño conocido, a menos de 15 km. Haga clic o toque para ver la lista, con la dirección, el último informe oficial y un enlace al mapa oficial de incendios y humo. No aparecen los incendios pequeños, las quemas planificadas, los totalmente contenidos ni los que no tienen informe oficial en los últimos 7 días. La distancia es hasta donde empezó el incendio; su borde puede estar más cerca. La lista puede llevar horas de retraso: siga siempre a las autoridades locales. |
| **Lluvia** | Si está lloviendo ahora y si se espera lluvia o nieve en la próxima hora o en las próximas horas. Cuando la lluvia está cerca se usa un pronóstico minuto a minuto. |
| **Calidad del aire** | El índice de calidad del aire actual y su categoría. Haz clic o tócalo para ver un mapa de la zona alrededor del lugar mostrado (unos 240 km de lado), que cabe en la pantalla sin desplazarse (en pantallas anchas la leyenda está junto al mapa; en los móviles la leyenda es más corta y solo tu categoría actual muestra su consejo): los colores son el índice de calidad del aire de EE. UU. según un modelo, y una leyenda debajo explica cada color con palabras (Buena, Moderada … Peligrosa), con su rango de valores y lo que significa para estar al aire libre. Tu categoría aparece resaltada, un punto marca el lugar y una barra de escala muestra 50 km (o 30 millas). El mapa es una estimación de un modelo que se actualiza cada pocas horas; cada color es una media sobre una zona amplia, así que el aire junto a una carretera muy transitada o un incendio puede ser peor de lo que se muestra. Para un lugar distinto de la estación principal, el número del chip viene de Open-Meteo y el mapa de Xweather, y la ventana lo indica porque ambos pueden diferir un poco. |
| **Rayos** | El rayo más cercano a menos de 50 km (unas 30 millas) en los últimos 5 minutos. La distancia se muestra en millas o kilómetros enteros con su dirección, por ejemplo «Rayo a 13 mi NE»; a menos de 1 milla (o 1 km) dice «Rayo a menos de 1 mi» (o «a menos de 1 km»). Cuando no hay ninguno, el chip dice «Sin rayos a menos de 50 km», o «a menos de unas 30 mi» con millas seleccionadas. Con un rayo también dice cuántos hubo en esos 5 minutos, por ejemplo «Rayo a 13 mi NE · 23 en 5 min» (la descripción emergente añade cuántos fueron nube-tierra). Solo se comprueba cuando es posible que haya tormenta. |
| **Total de rayos** (solo estación principal) | Desde el primer rayo del día hasta medianoche: «Rayos: 140 en la última hora · 312 hoy», o «Rayos hoy: 312 · el último a las 15:42» cuando la última hora ha estado tranquila. Los rayos a menos de 50 km se cuentan en comprobaciones cada 4–5 minutos mientras es posible que haya tormenta (por la página, y por una tarea en el servidor cuando nadie tiene la página abierta). Los rayos fuera de esos momentos no se cuentan, así que el número real puede ser mayor; la descripción emergente dice cuándo empezó el recuento. Además, cada rayo se guarda para analizarlo más tarde. **Haz clic o toca este chip (▾) para ver el mapa de rayos:** los rayos de hoy alrededor de la estación, con la estación en el centro, círculos a 10, 25 y 50 km (5, 15 y 30 mi con millas) y N, E, S, O. Cada punto es un rayo a su distancia y dirección reales. Los puntos grandes con anillo son de los últimos 15 minutos, los medianos de la última hora y los pequeños grises de antes, hoy, así que puedes ver cómo se mueve una tormenta. Los puntos rellenos cayeron a tierra; los anillos huecos se quedaron en la nube. Señala o toca un punto (o usa ← → en el mapa) para ver su hora, distancia y dirección. Bajo el mapa: rayos por hora, una leyenda y un resumen (total, rayo más cercano, hora con más rayos). Ciérralo con ✕, Esc o un clic fuera. **Rayos pasados:** los botones de arriba cambian entre **Hoy**, **Ayer**, **7 días**, **30 días** y un **Calendario**. El calendario muestra un mes (‹ › para otros meses); los días con rayos aparecen sombreados en naranja (más oscuro = más) y muestran su número de rayos. Toca un día para ver su mapa (‹ › pasa después al día anterior o siguiente), o **Ver el mes entero en el mapa**. En periodos pasados los puntos se colorean según la hora, de azul violeta (los primeros) pasando por cian y verde hasta amarillo (los últimos), para ver hacia dónde fue la tormenta. Con más de 1.500 rayos el mapa pasa a una vista de **Densidad**: cuadrados de 2,5 km (1,5 mi), más oscuros o brillantes cuantos más rayos cayeron allí (la leyenda da las cifras); **Puntos \| Densidad** vuelve atrás cuando es posible. Señala o toca un cuadrado para ver su recuento. **▶ Repetir** reproduce el periodo en unos 20 segundos: cada rayo aparece grande y luego se encoge, así ves moverse la tormenta; arrastra el control deslizante para saltar a cualquier momento. El resumen añade un pequeño gráfico de direcciones (dónde cayeron más rayos), cuántos cayeron dentro de cada círculo y, en un solo día, hacia dónde se movió la tormenta. Una nota indica lo completo que es el registro: antes de configurar la tarea de cada minuto, los rayos solo se contaban mientras alguien tenía la página abierta, y la nota también dice si la tarea no funcionó durante parte del periodo. El fondo del mapa muestra la costa (azul), los límites de prefecturas o estados (discontinuos) y las localidades, en tu idioma cuando OpenStreetMap tiene el nombre («Datos del mapa © colaboradores de OpenStreetMap»). |
| **Carreteras** | Un pronóstico del estado del firme (seco, mojado, nieve, hielo, etc.). Solo en la estación principal y solo en días fríos o invernales: a 6 °C (43 °F) o menos, con nieve, aguanieve o lluvia engelante en las próximas 12 horas, un aviso invernal de la JMA, o después de que el último pronóstico mostrara carreteras resbaladizas o un firme a 3 °C o menos. En días templados el chip no aparece (y no se pide pronóstico de carreteras, lo que ahorra cuota de Xweather). Haz clic o toca el chip para ver las próximas 24 horas: una franja coloreada con el estado del firme hora a hora, la línea de la temperatura del firme con el punto de congelación marcado y una leyenda; señala la franja (o tócala, o usa las flechas) para leer cualquier hora. En una estación de Japón también enlaza con el mapa de espesor de nieve y nevadas de la JMA. No hay mapa del estado de las carreteras: ningún servicio lo ofrece para Japón. |
| **Lluvia de meteoros** | De noche, mientras una lluvia de meteoros está activa en el lugar mostrado y se puede ver desde ese hemisferio, por ejemplo «Gemínidas esta noche · ~9/h» o «… máximo esta noche». El número es un recuento aproximado por hora desde un lugar oscuro, menor lejos de la noche del máximo. Señálalo para ver el brillo de la luna, si las nubes estorban y los consejos para esa lluvia. En noches despejadas, de vez en cuando una estrella fugaz cruza también el cielo de la tarjeta. |

<img src="images/air-quality-map.webp" alt="La ventana de calidad del aire: un mapa alrededor de la estación coloreado según la calidad del aire, con una leyenda de Buena a Peligrosa" width="600">

*El mapa de calidad del aire, abierto desde el chip Calidad del aire.*

<img src="images/road-popup.webp" alt="La ventana de carreteras: una franja coloreada según el firme para las próximas 24 horas y una línea con la temperatura del firme" width="360"> <img src="images/lightning-map.webp" alt="El mapa de rayos de un día: puntos alrededor de la estación según distancia y dirección, rayos por hora y un resumen" width="360">

*Izquierda: el pronóstico de carreteras para las próximas 24 horas, desde el chip Carreteras. Derecha: el mapa de rayos de un día pasado, abierto desde el calendario.*

<a id="5-forecast-and-radar"></a>
## 5. Pronóstico y radar

- **Pronóstico de la estación:** una frase del propio pronóstico de la estación meteorológica. Solo en la estación principal.
- **Por horas / 5 días / 2 semanas:** el selector de arriba a la derecha (junto a la frase de pronóstico de la estación, o en la línea del título para otro lugar) elige la vista. La página siempre se abre en **5 días**.
- **Por horas:** el resto de hoy y los dos días completos siguientes en un solo gráfico (así siempre hay tres botones de día, incluso justo después de medianoche), un día cada vez en un ordenador (unas 8 horas cada vez en un móvil). El radar se oculta en esta vista y el gráfico usa su espacio.
  - **Arriba:** la línea de temperatura. **En medio:** barras con la probabilidad de lluvia o nieve, solo cuando la hay. La **altura** de la barra es la probabilidad; su **dibujo** muestra el tipo (lluvia azul liso, llovizna con puntos, nieve blanca con pequeños copos en el centro (con un borde gris en el tema claro), aguanieve o mezcla invernal a rayas, lluvia engelante helada con borde, tormenta con un pequeño rayo, granizo con bolitas); su **tono** muestra la cantidad (más pálido = débil, más oscuro = fuerte). La leyenda solo incluye los tipos visibles. **Abajo:** viento (línea continua) y rachas (discontinua), con la velocidad y su unidad (por ejemplo «10 mph») y una pequeña flecha cada 3 horas que apunta hacia donde sopla el viento.
  - La noche aparece sombreada y la salida y puesta del sol están marcadas con sus horas. La primera hora se rotula **Ahora**.
  - **Moverse:** **Hoy / Mañana / …** saltan a un día, y el día que estás viendo queda resaltado. También puedes deslizar o desplazarte de lado.
  - **Leer una hora:** señálala (o tócala en un móvil) y su tiempo, temperatura, probabilidad de lluvia, cantidad y viento aparecen arriba a la derecha. Toca de nuevo para soltarla. Con el teclado: haz clic en el gráfico y usa ← → (Inicio / Fin para la primera y la última hora, Esc para borrar).
- **Pronóstico de 5 días:** una tarjeta por día, con un icono, la máxima y la mínima, y la probabilidad de lluvia o nieve.
- **Pronóstico de 2 semanas:** 14 tarjetas en dos filas de siete, una semana por fila, con el día y la fecha, el icono, la máxima y la mínima, el tiempo en palabras, la probabilidad de lluvia o nieve y la cantidad prevista. El radar se oculta en esta vista (muestra lo que pasa ahora, no dentro de dos semanas; vuelve a **5 días** para verlo) y las tarjetas usan su espacio, así que la tarjeta mantiene su tamaño. Si aquí abres las horas de un día, la semana 2 se pliega hasta que las cierres. En un móvil se convierte en una lista, una línea por día, con una barra de color desde la mínima hasta la máxima del día, para comparar días de un vistazo. La segunda semana aparece bajo «Semana 2 · menos fiable»: los pronósticos a tanta distancia cambian a menudo.
  - Señala una tarjeta para ver detalles: el tiempo en palabras, la probabilidad de precipitación, las cantidades y la nieve.
  - **Haz clic en un día para ver sus horas** (los tres primeros días, marcados con una pequeña flecha). Se abre sobre el radar un gráfico hora a hora de ese día, con el mismo estilo que la vista **Por horas**: temperatura, probabilidad de lluvia o nieve, viento con flechas de dirección, sombreado nocturno y salida y puesta del sol. Señala (o toca) una hora para leer sus valores sobre el gráfico. Ciérralo con ✕, volviendo a hacer clic en el día o con Esc.
- **Radar:** dónde llueve o nieva ahora, con el lugar mostrado marcado en el mapa. La lluvia es verde (amarilla y roja si es fuerte), la nieve azul y la mezcla de ambas rosa. Cada 10 minutos llega una imagen nueva. Pulsa ▶ para reproducir las últimas 2 horas o mueve la barra de tiempo; **+** y **−** cambian el tamaño de la zona. Los nombres de las ciudades aparecen en el idioma elegido. El mapa no se puede arrastrar: si lo intentas, aparece un enlace a la misma zona en Windy.com. Si en su lugar se muestra un mapa de Windy.com, el sitio no tiene clave de Xweather o ha agotado sus imágenes de radar del día.

<img src="images/forecast-5days.webp" alt="La tarjeta de pronóstico en la vista 5 días: cinco tarjetas de día sobre el mapa de radar" width="440"> <img src="images/forecast-hourly.webp" alt="La tarjeta de pronóstico en la vista Por horas: línea de temperatura, barras de probabilidad de lluvia o nieve y viento abajo" width="440">

*Izquierda: **5 días** con el radar. Derecha: **Por horas**.*

<img src="images/forecast-2weeks.webp" alt="La tarjeta de pronóstico en la vista 2 semanas: dos filas de siete tarjetas de día, la segunda bajo Semana 2 menos fiable" width="440">

***2 semanas**: la segunda semana tiene el borde discontinuo porque es menos fiable.*

<a id="6-wind"></a>
## 6. Viento

La tarjeta de viento tiene dos estilos de brújula. Usa el interruptor **Moderno** / **Simple** de la esquina superior derecha de la tarjeta para elegir uno; el estilo elegido aparece resaltado. Tu elección se guarda.

<img src="images/wind-modern.webp" alt="La tarjeta de viento en estilo Moderno: velocidad en el centro de la esfera, un triángulo en el anillo, Racha y Media debajo" width="300"> <img src="images/wind-simple.webp" alt="La tarjeta de viento en estilo Simple: una aguja en la esfera, Ahora, Media y Racha debajo" width="300">

*Izquierda: estilo Moderno. Derecha: estilo Simple.*

Ambos comparten la misma esfera: un anillo de marcas (cada 5°, más largas cada 30° y las más largas en los cuatro puntos cardinales), con N (en rojo), E, S y W y, más pequeños, NE, SE, SW y NW dentro del anillo. En la estación principal, una banda suave sobre el anillo muestra cuánto ha oscilado la dirección del viento en los últimos 10 minutos: estrecha cuando el viento es constante, ancha cuando no deja de cambiar (señálala para ver el rango exacto). Es más brillante donde más ha soplado el viento en esos 10 minutos y se desvanece hacia los extremos, y tiene el mismo color que la velocidad del viento: azul con viento flojo, luego verde, amarillo, naranja y rojo a medida que se intensifica. Se oculta con calma y para otros lugares, que no tienen esa lectura.

### Estilo Moderno

- **Centro de la brújula:** la velocidad actual del viento en cifras grandes, coloreada según su fuerza, con la unidad y la dirección del viento debajo, como punto cardinal y en grados (p. ej. «NW 309°»).
- **Triángulo en el anillo:** apunta hacia donde sopla el viento, desde el borde hacia el centro. Se mueve suavemente cuando cambia la dirección y deja una breve estela que se desvanece.
- **Bajo la brújula:** **Racha**, **Media** y **Sensación por viento**.
  - La sensación por viento muestra lo frío que se siente el aire con el viento.
  - Solo aparece cuando el aire está a 10 °C (50 °F) o menos y hay algo de viento (unos 5 km/h / 3 mph o más), porque solo entonces tiene sentido. Si no, el recuadro se oculta.

### Estilo Simple

- Una aguja apunta hacia donde viene el viento, con un punto en el anillo.
- Bajo la brújula: **Ahora** (actualizado cada 2 segundos en la estación principal), **Media** y **Racha**, además de la dirección actual del viento como punto cardinal y en grados (p. ej. «NW • 315°»), junto a la fuerza Beaufort. Ambos estilos mantienen la tarjeta a la misma altura, así que cambiar entre ellos no mueve la página.

### En ambos estilos

- **Colores:** las velocidades se colorean según su fuerza: azul (flojo), verde, amarillo, naranja, rojo (temporal o más).
- **Racha máxima hoy:** la racha más fuerte desde medianoche y la hora en que se produjo.
- **Recorrido del viento hoy:** cuánta distancia ha «recorrido» el viento hoy (velocidad media × tiempo).
- **Beaufort:** el número de fuerza Beaufort y su nombre, como «4 · Bonancible», según el viento medio.

<a id="7-barometer"></a>
## 7. Barómetro

<img src="images/barometer.webp" alt="La tarjeta Barómetro: 995,6 hPa con una insignia amarilla Bajando (−6,4 en 3 h), un gráfico de las últimas 12 horas, la mínima y máxima de 12 h y la barra Últimos 12 meses de 989,5 (2 may) a 1034,2 (2 dic) con el rango de hoy en azul y una línea «Ahora 995,6»" width="300">

*El barómetro con su gráfico de 12 horas y la barra de los últimos 12 meses, en un día de presión que baja rápido.*

- **Presión atmosférica:** la presión actual. A su lado una palabra de tendencia (*Subiendo*, *Estable* o *Bajando*) con una flecha y, debajo, cuánto ha cambiado la presión en las últimas 3 horas, por ejemplo «+0.04 en 3 h» (los meteorólogos usan este cambio de 3 horas). Estable significa menos de unos 0,5 hPa (0,015 inHg) en 3 horas. La tendencia aparece como una insignia: con el color de acento cuando sube, y amarilla cuando la presión baja deprisa (3,6 hPa, unas 0,11 inHg, o más en 3 horas), lo que a menudo anuncia mal tiempo.
- **Gráfico de las últimas 12 horas:** ocupa la tarjeta. Una línea de puntos marca hace 3 horas, desde donde se mide el cambio anterior.
- **Mínima y máxima de 12 h** bajo el gráfico.
- **Últimos 12 meses** (solo la estación propia): una barra desde la presión más baja hasta la más alta de los últimos 12 meses, con *Mín.* y *Máx.*, el valor y la fecha bajo los extremos. La barra gris es el rango de 12 meses y la franja azul fina dentro de ella, el rango de hoy y la línea vertical marcada *Ahora* (con su valor) la presión actual, así se ve de un vistazo si la presión de hoy es inusualmente alta o baja. Cerca de un extremo la franja dice *Cerca del máximo* o *Cerca del mínimo*; cuando hoy supera el máximo o el mínimo de 12 meses dice *Nuevo máximo hoy* o *Nuevo mínimo hoy* en una insignia, y la fecha de ese extremo pasa a ser «Hoy». Señale o toque la barra para ver una explicación. No aparece para otros lugares, porque el modelo meteorológico no tiene historial de presión.
- **Qué significa:** una presión que baja suele anunciar tiempo inestable, y una presión que sube suele indicar que mejora.

<a id="8-rain-and-snow"></a>
## 8. Lluvia y nieve

<img src="images/rain.webp" alt="La tarjeta Lluvia en un día normal: lluvia de hoy, intensidad, totales del mes y del año y una barra para cada uno de los últimos 7 días" width="300"> <img src="images/rain-snow.webp" alt="La misma tarjeta en invierno, con el selector Lluvia | Nieve en Nieve: una nota Pluviómetro quizá bloqueado por la nieve, el espesor, la nieve nueva y una barra por hora" width="300">

*Izquierda: un día normal, cuando la tarjeta se llama solo «Lluvia». Derecha: en invierno con nieve en el suelo (la vista previa `?snowdemo=1`).*

- **Hoy:** la lluvia desde medianoche.
- **Intensidad:** con qué fuerza llueve ahora, por hora.
- **Intensidad máxima hoy:** la intensidad más fuerte de hoy y a qué hora.
- **Este mes y este año:** totales de lluvia.
- **Últimos 7 días:** una barra por cada uno de los últimos siete días (hoy a la derecha, en negrita), para ver de un vistazo si ha sido una semana húmeda o seca, con el total de la semana encima. Un día seco muestra una línea tenue. Señala una barra para ver su fecha y cantidad. En una pantalla estrecha con letra grande, los nombres de los días se acortan a una letra.
- **Lluvia | Nieve:** mientras hay nieve, la tarjeta se llama «Lluvia y nieve» y tiene este selector arriba a la derecha, como el de la tarjeta del viento. Se abre en Nieve mientras hay nieve en el suelo; si no, en Lluvia. Tu elección se recuerda en este navegador. La tarjeta mantiene la misma altura en ambos lados.
- **Pluviómetro quizá bloqueado por la nieve** (estación principal en Japón): el pluviómetro de una estación se obstruye con la nieve y entonces mide de menos. El pluviómetro cercano de la JMA tiene calefacción, así que funde la nieve y sigue contando. Cuando hoy ha medido claramente más que el nuestro (al menos 1 mm, y el nuestro menos de la mitad) mientras nieva o hace casi cero grados, una nota ámbar lo indica y da la cifra de la JMA. Señálala o tócala para ver ambas cifras. Nunca afirma con certeza que el pluviómetro esté bloqueado: un chubasco local también puede causar una diferencia.
- **Nieve** (en Japón, solo en invierno mientras hay nieve): de la estación de la JMA más cercana que mide la nieve. Para otro lugar en Japón se usa el medidor de nieve de la JMA más adecuado: a 25 km como máximo y no más de 300 m más alto o más bajo. Cuando está 50 m o más por encima o por debajo del lugar, la línea pequeña lo indica, porque el espesor de la nieve cambia rápido con la altitud. Si no hay ninguno lo bastante cerca, no se muestra nada. El aviso del pluviómetro, el pluviómetro de la JMA y los totales del invierno son solo para la estación principal.
  - **Espesor en el suelo:** el espesor de nieve actual y cuánto ha cambiado en 24 horas (▲ más, ▼ menos).
  - **Nieve nueva, últimas 24 h** y **Máximo de hoy.**
  - **Normal para hoy:** el espesor medio a largo plazo para esta fecha, y el espesor de hoy como porcentaje de él.
  - **Pluviómetro de la JMA hoy:** la lluvia y la nieve fundida de hoy en el pluviómetro con calefacción de la JMA. Esta línea se omite mientras la nota ámbar de arriba ya da la misma cifra.
  - **Nieve nueva por hora:** una barra por cada una de las últimas 24 horas. Cuando no ha caído nieve nueva, las barras muestran el espesor de la nieve.
  - La pequeña línea de debajo nombra las estaciones, su distancia y cuándo actualizó la JMA por última vez, y el mayor espesor de nieve registrado en la estación (hasta el invierno pasado).
- **Nieve en otros países:** la misma tarjeta y la misma línea «Nieve en el suelo», con las filas que ofrece cada fuente.
  - **EE. UU.:** la estación adecuada más cercana del servicio meteorológico, de la red de nieve de montaña o de un observador voluntario. La mayoría mide una vez al día, por la mañana, por eso la línea de debajo indica el día de la medición.
  - **Canadá:** la estación automática adecuada más cercana de Environment and Climate Change Canada, actualizada cada hora.
  - **Suiza:** el SLF, el instituto suizo de nieve y avalanchas: observadores en los pueblos y por encima de ellos (una vez al día, hacia las 7) y estaciones automáticas en la montaña (cada hora).
  - **Suecia:** el SMHI, el servicio meteorológico sueco, una vez al día por la mañana.
  - **Finlandia:** el Instituto Meteorológico de Finlandia, cada hora.
  - En los cinco países, una estación cuenta si está a menos de 25 km y como máximo 300 m más alta o más baja. El espesor puede variar mucho dentro de una misma ciudad, así que tómalo como orientación.
  - **En los demás países**, y donde no hay ninguna estación cerca: una **estimación** de modelos meteorológicos, marcada con **~** (por ejemplo «~38 cm»). En zonas montañosas, o cuando los modelos no coinciden, no se muestra ninguna cifra, porque una equivocada sería peor que ninguna.
  - La pestaña Nieve de las últimas 24 horas aparece donde hay datos por horas: en Japón, en Finlandia, en las estaciones automáticas suizas y con las estimaciones.

<a id="9-sun-and-uv"></a>
## 9. Sol y UV

<img src="images/sun-uv.webp" alt="La tarjeta Sol y UV: índice UV con su barra de color, la curva de luz solar de hoy y el sol de hoy" width="300">

*Índice UV, la curva de luz solar de hoy, la radiación solar y el sol de hoy.*

- **Índice UV:** con una barra coloreada según el nivel (Bajo verde, Moderado amarillo, Alto naranja, Muy alto rojo, Extremo morado) y el nombre del nivel, además del máximo de hoy. El nombre del nivel aparece en una insignia del mismo color.
- **Luz solar hoy:** una curva dorada de la radiación solar de hoy de medianoche a medianoche, con un punto en el momento actual. Una colina suave significa un día despejado; una irregular o baja, un día nublado. Señálala o tócala para ver esta explicación.
- **Radiación solar:** en W/m², con el máximo de hoy y el **máximo teórico**. Es la mayor radiación posible en este momento en un día perfectamente despejado. Comparar ambos muestra cuánto sol tapan las nubes.
- **Sol hoy:** en horas y minutos (solo estación principal). Al lado, si ha habido más (▲) o menos (▼) sol que **ayer a la misma hora del día**, para que una mañana nunca se compare con el día entero de ayer; con menos de 5 minutos de diferencia dice «Casi igual». Señálalo o tócalo para ver el total de ayer hasta esta hora y el del día entero.

<a id="10-astronomy-and-space"></a>
## 10. Astronomía y espacio

<img src="images/astronomy.webp" alt="La tarjeta de Astronomía: el gráfico del cielo con las curvas del sol y la luna, salida y puesta del sol, duración del día, la imagen de la luna y chips" width="600">

*El gráfico del cielo (sol en amarillo, luna en blanco) y la luna.*

- **Gráfico del cielo:** muestra a qué altura están el sol y la luna a lo largo de hoy, de medianoche (izquierda) a medianoche (derecha).
  - **Colores:** la línea **amarilla** es el sol y la **blanca** es la luna.
  - **Horizonte:** la línea gris continua del centro es el horizonte. Por encima, el sol o la luna han salido. Por debajo (discontinua, sobre la banda más oscura) se han puesto.
  - **Ahora:** los puntos muestran dónde está cada uno en este momento. Un punto bajo el horizonte aparece atenuado. Mientras el sol está arriba, su punto late suavemente, como el punto En directo; se detiene tras la puesta del sol. El punto de la luna nunca late.
  - **Estaciones:** la curva del sol es baja en invierno y alta en verano.
  - **Ayuda:** señala o toca el gráfico para recordar qué muestra.
  - Las horas de salida y puesta del sol están debajo, en los extremos. Señálalas para ver explicaciones.
  - La duración del día aparece en el centro, con cuánto ha cambiado desde ayer. Señálala para ver la hora del mediodía solar.
  - Cerca de los polos, donde el sol puede no ponerse o no salir en todo el día, la tarjeta indica **Sol de medianoche** o **Noche polar**, con la fecha de la próxima puesta o salida.
- **Luna:**
  - **Imagen:** la fase actual, con su nombre y el porcentaje iluminado. Una creciente fina se dibuja en blanco brillante con un borde nítido, tal como brilla en el cielo nocturno real (en el tema claro la luna tiene un fino contorno gris, para que la creciente brillante y la luna llena destaquen sobre la tarjeta blanca). Para lugares del hemisferio sur, la imagen se gira como se ve allí.
  - **Horas:** salida y puesta de la luna.
  - **Más:** señala la luna para ver su edad y qué significa la fase.
- **Mareas** (solo para un lugar que hayas elegido a menos de unos 25 km del mar; nunca para la estación principal):
  - **Titular:** si el agua sube o baja, y la hora y la altura de la próxima pleamar o bajamar, por ejemplo «Subiendo, pleamar a las 14:32 (1,2 m)». Las alturas están en pies cuando la temperatura está en °F.
  - **Gráfico:** la marea de hoy de medianoche a medianoche (las mismas horas que el gráfico del cielo de encima). Cada pleamar y bajamar está marcada con su hora y altura; el punto es ahora. Señala o toca el gráfico para ver una breve explicación.
  - **De dónde vienen los datos**, escrito bajo el gráfico: en Japón, la estación mareográfica de la JMA más cercana (tablas de mareas); en EE. UU., la estación de mareas de la NOAA más cercana (predicciones oficiales); y en cualquier otro lugar, una estimación del modelo oceánico de Open-Meteo, que sirve para planear un paseo por la playa pero **no para navegar**. Se usan estaciones oficiales cuando hay una a menos de 25 km; el modelo solo llega a lugares a unos 10–25 km de la costa como mucho, así que más hacia el interior la sección se oculta.
  - **Alturas:** con una estación se miden desde el nivel habitual de bajamar; con el modelo se miden desde el nivel medio del mar, así que las bajamares aparecen por debajo de cero.
  - **Mareas vivas y muertas:** unos 1–2 días después de la luna nueva o llena, la nota «Mareas vivas» significa una diferencia mayor de lo habitual entre pleamar y bajamar; después de un cuarto de luna, «Mareas muertas» significa una diferencia menor.
  - Los lugares donde la marea apenas sube o baja (menos de unos 10 cm, como en el mar Báltico) no muestran mareas. El responsable del sitio puede desactivar las mareas en el área de administración.
- **Chip de auroras:** la probabilidad de ver auroras boreales o australes desde el lugar mostrado, según la actividad meteorológica espacial de la NOAA (el índice Kp, comprobado cada 15 minutos). Señálalo para ver consejos.
- **Chip de meteoros:** qué lluvias de meteoros están activas o empiezan pronto, y cuándo es su máximo. Señálalo para ver detalles. Las fechas son aproximadas.
- **Eclipses** (para la estación principal y cualquier lugar que hayas elegido):
  - **Chip de eclipse:** cuando un eclipse de luna o de sol se puede ver desde el lugar mostrado en los próximos 12 meses, un chip lo nombra, por ejemplo «Próximo eclipse: eclipse total de luna, lun, 1 ene 2029» o «Próximo eclipse: eclipse parcial de sol, dom, 2 sept 2035 (88 %)» (la parte del sol cubierta allí). Señálalo para ver el horario en hora local (inicio, fase parcial, totalidad, máximo, fin), a qué altura estarán la luna o el sol, si sale o se pone durante el eclipse y qué esperar. En los dos últimos días antes del eclipse también dice qué nubosidad prevé el pronóstico para ese día.
  - Solo se incluyen los eclipses que realmente se pueden ver desde ese lugar: la luna o el sol deben estar sobre el horizonte en ese momento. Los eclipses penumbrales de luna muy tenues (cuando la luna solo roza el borde de la sombra exterior de la Tierra) se omiten porque no se notan.
  - **Vista previa:** pulsa el chip para ver el próximo eclipse reproducido en unos 10 segundos en la imagen de la luna, con la hora avanzando debajo. Púlsalo otra vez, el botón Detener o Esc para pararlo.
  - **Durante un eclipse** (mientras la luna o el sol están sobre el horizonte): un recuadro sobre la imagen de la luna lo nombra («Eclipse total de luna») con una línea que se actualiza a medida que avanza, por ejemplo «Totalidad hasta las 02:27: la luna brilla de color rojo cobrizo» o «84 % del sol cubierto · máximo a las 10:09». La imagen muestra lo que pasa: la sombra de la Tierra avanzando sobre la luna, que se vuelve **rojo cobrizo** durante la totalidad (una «luna de sangre»; el tono real cambia de un eclipse a otro y no se puede predecir), o el sol con la luna delante, un «anillo de fuego» en un eclipse anular o la corona durante la totalidad. El gráfico del cielo marca la hora del eclipse en la línea de la luna o del sol. **Repetir** muestra de nuevo todo el eclipse en 10 segundos.
  - **El cielo de la tarjeta Ahora también participa:** allí la luna también se vuelve roja y, durante un eclipse de sol, el sol tiene el mismo mordisco; cerca de la totalidad el cielo se oscurece y salen las estrellas.
  - **Seguridad:** durante un eclipse de sol, el recuadro siempre recuerda que nunca hay que mirar al sol sin gafas de eclipse adecuadas. Un eclipse de luna se puede ver a simple vista sin peligro.
  - Con «reducir movimiento» activado en tu dispositivo, las repeticiones avanzan en unos pocos pasos fijos en lugar de con suavidad.
  - Las horas se calculan en la página a partir de las predicciones de eclipses de la NASA (Fred Espenak, NASA's GSFC): las de los eclipses de luna al minuto y las de los eclipses de sol para el lugar exacto con un margen de un minuto aproximadamente. No se consulta ningún servicio externo.
  - **Para ver cómo se ve en cualquier momento**, añade `?eclipse=lunar` o `?eclipse=solar` a la dirección de la página (o `?eclipse=2035-09-02` para la fecha de un eclipse concreto): el próximo eclipse de ese tipo visible desde el lugar mostrado se reproduce como si estuviera ocurriendo ahora, 60 veces más rápido, en la tarjeta y en el cielo de la tarjeta Ahora. Quítalo de la dirección para volver a la normalidad.

<a id="11-last-24-hours"></a>
## 11. Últimas 24 horas

<img src="images/last-24-hours.webp" alt="La tarjeta Últimas 24 horas: pestañas, un gráfico de temperatura y los botones y la franja de zoom debajo" width="600">

*La tarjeta Últimas 24 horas con sus pestañas, los botones de zoom rápido y la franja de zoom.*

Gráficos de líneas de las últimas 24 horas. Usa las pestañas para cambiar entre **Temp.**, **Presión**, **Viento**, **Lluvia**, **Nieve** (solo mientras hay nieve), **Radiación solar / UV**, **Humedad** y **Base de las nubes** (la base de las nubes estimada, calculada a partir de cada temperatura y humedad registradas, como en la tarjeta Ahora). Mueve el ratón (o el dedo) sobre un gráfico para leer el valor en cualquier momento. Los gráficos con más de una línea tienen una pequeña leyenda encima.

- **Viento:** las velocidades de racha (amarillo) y media (azul). Las pequeñas flechas blancas de arriba muestran la dirección principal del viento en cada parte del gráfico, apuntando hacia donde sopla el viento (una flecha que apunta abajo a la derecha significa viento del noroeste). Nunca hay más de 12, por mucho que amplíes; los periodos de calma no tienen flecha. La estación registra una sola dirección, así que las flechas valen para ambas líneas. La lectura también nombra la dirección, por ejemplo «Del NW».
- **Lluvia:** la línea es la lluvia caída hasta ahora hoy (vuelve a empezar a medianoche); la zona sombreada es la **intensidad de la lluvia**, con qué fuerza llovía, en mm/h o in/h, en la escala de la derecha.
- **Nieve:** la zona sombreada es el espesor de nieve en la estación de la JMA (escala izquierda); la línea azul es la nieve nueva por hora (escala derecha). La JMA informa de la nieve una vez por hora, así que este gráfico tiene un punto por hora.
- **Radiación solar / UV:** la zona sombreada es la intensidad del sol (W/m², escala izquierda); la línea morada es el **índice UV** (escala derecha, números enteros).

**Ampliar para ver más detalle.** El gráfico grande puede mostrar solo una parte del día, y su escala se ajusta para que los cambios pequeños sean visibles. Al ampliar a 6 horas o menos, cada lectura registrada se marca con un punto.

- **Zoom rápido:** toca **24 h**, **12 h**, **6 h**, **3 h** o **1 h** bajo el gráfico para ver las últimas horas. Para otro lugar, cuyas lecturas son por horas, el más corto es 6 h.
- **Franja de zoom:** la franja fina bajo el gráfico muestra el día entero en miniatura, con la parte mostrada resaltada en azul.
  - Arrastra la ventana azul para moverte por el día.
  - Arrastra su borde izquierdo o derecho para mostrar más o menos tiempo.
  - Toca en cualquier punto de la franja para saltar allí.
- **Teclado:** haz clic en la franja, o llega a ella con Tab, y luego:
  - ← y → mueven la ventana
  - ↑ amplía, ↓ reduce
  - Inicio va al principio del día, Fin a la última lectura
- **Etiqueta de tiempo:** la etiqueta junto a los botones muestra las horas que se ven, o «Todo el día».
- **Actualizaciones en directo:** mientras la ventana incluye la última lectura, avanza a medida que llegan lecturas nuevas. Si te has movido hacia atrás en el tiempo, se queda donde la pusiste.

<a id="12-wind-rose"></a>
## 12. Rosa de los vientos

<img src="images/wind-rose.webp" alt="La tarjeta Rosa de los vientos: radios coloreados por franja de velocidad alrededor de la proporción de calma en el centro, con pestañas y una leyenda" width="600">

*La rosa de los vientos: los radios más largos indican que el viento vino de allí más a menudo.*

Una rosa de los vientos muestra **de dónde ha soplado el viento** y con qué fuerza.

- **Cómo leerla:** cada radio apunta a una dirección. Cuanto más largo es el radio, más a menudo vino el viento de allí. Los colores muestran franjas de velocidad; consulta la leyenda de debajo.
- **Pestañas:** **Hoy**, **7 días**, **30 días**, **60 días**, **90 días**, **12 meses** y **Periodo elegido**. Periodo elegido te permite escoger tus propias fechas en un calendario.
- **Calma:** el número del centro es la proporción del tiempo en que no hubo nada de viento.
- **Hoy:** como las demás pestañas, Hoy muestra los colores de velocidad y la proporción de calma. En la estación cuenta cada lectura desde medianoche. Para otro lugar cuenta las horas del modelo meteorológico transcurridas hoy. Si no se pueden obtener esas lecturas, Hoy muestra en su lugar la rosa sencilla de la propia estación, sin velocidades.

<a id="13-local-airport-information"></a>
## 13. Información del aeropuerto local

<img src="images/airport.webp" alt="La tarjeta Información del aeropuerto local: informes METAR y TAF en código y en lenguaje sencillo, la previsión de retrasos y la estimación de pista" width="600">

*La tarjeta del aeropuerto con el informe actual (METAR) y el pronóstico (TAF).*

Esta tarjeta muestra los informes meteorológicos aeronáuticos de un aeropuerto, explicados en lenguaje sencillo. El aeropuerto principal es **Odate–Noshiro (RJSR)**.

- **METAR (informe actual) y TAF (pronóstico):**
  - Ambos se muestran como el texto codificado original y descifrados en palabras cotidianas, con la antigüedad de cada informe.
  - **Estimación de la base de las nubes:** cuando el aeropuerto informa de la altura de sus nubes, una línea debajo muestra la base de las nubes estimada en la estación (o en el lugar que estás viendo) a partir de su temperatura y punto de rocío, con la distancia al aeropuerto, para que puedas comparar ambas. Se omite cuando el aeropuerto está a más de 50 km, porque los cielos no son comparables. Las alturas de nubes del aeropuerto son medidas; la estimación no.
  - **Pronóstico en lenguaje sencillo** abre una versión fácil de leer del TAF.
  - Un aeropuerto que no emite TAF propio usa el del aeropuerto más cercano que sí lo hace.
- **«El tiempo puede causar retrasos»:**
  - Una previsión de *Improbable*, *Posible* o *Probable*, basada solo en el tiempo (niebla, nubes bajas, viento cruzado fuerte, nieve, hielo, tormentas).
  - No es un informe de retrasos reales de vuelos.
- **Dirección estimada de la pista:** en qué sentido probablemente aterrizan y despegan los aviones, según el viento. Es solo una estimación; ningún servicio público indica la pista en uso.
- **Otros aeropuertos:**
  - Escribe un código OACI (p. ej. *RJTT*), un código IATA (p. ej. *HND*) o un nombre en el cuadro de búsqueda.
  - La página recuerda tu elección. **Volver a RJSR** regresa al aeropuerto principal.
  - Cuando ves otro lugar, la tarjeta se abre en el aeropuerto más cercano que emite informes.
- **De noche:**
  - Los aeropuertos pequeños dejan de informar por la noche. La tarjeta dice entonces que el aeropuerto está cerrado por la noche y cuándo se espera el próximo informe.
  - Si un informe se retrasa en horario normal, la tarjeta lo dice y ofrece el aeropuerto más cercano que sigue informando.

<a id="14-history-and-comparison"></a>
## 14. Historial y comparación

Gráficos del tiempo pasado en la estación.

<img src="images/history.webp" alt="La tarjeta Historial y comparación: una barra con el rango de temperatura de cada día, las del año pasado como barras con contorno detrás, y el resumen debajo" width="880">

*Últimos 30 días comparados con los mismos días del año pasado: las barras rellenas son de este año, las de contorno del año pasado.*

1. **Elige un periodo:** últimos 30 días, últimos 60 días, últimos 90 días, en lo que va de año, últimos 12 meses, últimos 5 años, todo el historial o **Rango personalizado…** con un calendario.
2. **Elige una comparación:** ninguna, el **mismo periodo del año pasado** o los **N días anteriores** (el mismo número de días justo antes del periodo: con «Últimos 30 días» del 4 nov al 3 dic, son del 5 oct al 3 nov). Cada día se empareja con su propio día de comparación: el 12 nov con el 12 nov del año pasado, o con el 13 oct para los 30 días anteriores. Ten en cuenta que comparar con los días justo anteriores está afectado por la estación (noviembre es naturalmente más frío que octubre); «mismo periodo del año pasado» compara cosas equivalentes. Hoy se omite hasta que su resumen diario se guarda a medianoche.
3. **Elige qué mostrar con las pestañas:**
   - **Rango de temp.:** la mínima y la máxima de cada día (o mes) como una barra. La comparación es la barra hueca con contorno de detrás, para ver de un vistazo si este periodo fue más cálido o más frío.
   - **Lluvia:** la lluvia de cada día (o mes) como una barra, con el mismo día de la comparación como barra con contorno detrás. Señala un día para leerlo; la lectura también da el total acumulado hasta ese momento en ambos periodos.
   - **Racha máxima:** la racha más fuerte de cada día, del mismo modo.
   - **Sol** (solo estación principal) y **Recorrido del viento:** igual que la lluvia: barras, con los totales acumulados en la lectura.
   - **Presión** (solo la estación propia): la presión más baja a la más alta de cada día (o mes) como barra, con la comparación como barra con contorno detrás, igual que Rango de temp.
4. **Leer cualquier día:** señala el gráfico, tócalo o haz clic en él y usa las flechas (Inicio y Fin saltan a los extremos, Esc borra). La línea sobre el gráfico muestra los valores de ese día y los del día de comparación, nombrado por su propia fecha, por ejemplo «jue 12 nov · 32.1–50.5 °F · 12 nov 2025: 36.7–54.0 °F» o «… · 13 oct: 48.7–80.0 °F». En periodos largos cada barra es un mes.

5. **Abrir un día hora a hora:** en las vistas diarias (últimos 30, 60 o 90 días, o un rango personalizado de hasta unos 200 días), haz clic o toca la barra de un día (o pulsa Intro en el día elegido). El gráfico pasa a mostrar ese día de medianoche a medianoche, comparado con el día de comparación (por ejemplo la misma fecha del año pasado):
   - **Rango de temp.:** la temperatura a lo largo del día; la línea continua es el día elegido y la gris discontinua el día de comparación, con las máximas y mínimas de ambos días marcadas (puntos rellenos para el día elegido, huecos para el de comparación; en los móviles solo se escriben en el gráfico las cifras del día elegido, y las del día de comparación están en el resumen de debajo).
   - **Lluvia, Sol, Recorrido del viento:** cómo se fue acumulando el total a lo largo del día, para ver cuándo llovió o hizo sol.
   - **Racha máxima:** las rachas a lo largo del día.
   - **Presión:** la presión a lo largo del día.
   Los botones **‹ ›** a ambos lados de la fecha pasan al día anterior o siguiente (el día de comparación también avanza, y una lectura que hayas elegido se mantiene a la misma hora del día); Re Pág y Av Pág hacen lo mismo desde el teclado. Se quedan dentro del periodo elegido, y la flecha aparece en gris en su primer o último día. **Volver** regresa entonces al periodo con el día en que terminaste marcado.
   Señálalo o usa las flechas para leer ambos días a cualquier hora. Puedes cambiar de pestaña y seguir en el mismo día. El resumen de debajo compara ese día con el de comparación. Para volver, haz clic o toca el gráfico otra vez, pulsa **Volver a …** o pulsa Esc. Con ratón o teclado, el día que miraste queda marcado; en una pantalla táctil no queda nada seleccionado, para que puedas desplazarte enseguida. En la estación principal el día tiene una lectura cada 5 o 10 minutos; para otros lugares el modelo da una por hora.

<img src="images/history-day.webp" alt="Un día abierto hora a hora: el día elegido como línea continua y la misma fecha del año pasado como línea discontinua, con las máximas y mínimas marcadas" width="880">

*Un día abierto hora a hora, comparado con la misma fecha del año pasado.*

La leyenda bajo el gráfico indica qué fechas cubre cada color o línea. La escala muestra números redondos con la unidad arriba.

**Resumen:** una lista bajo el gráfico da la temperatura media del periodo, la más alta, la más baja, el total de lluvia, el sol y la racha máxima, cada uno con una comparación sencilla como «1,9° más cálido», «27 % más seco» o «Casi igual» (naranja = más cálido, azul = más frío o más húmedo, ámbar = más seco). En la estación propia la lista también da la **presión media** (el punto medio entre la máxima y la mínima de cada día), por ejemplo «2.7 hPa más alta»; una presión media más alta suele significar un tiempo más estable.

### Informes climáticos

<img src="images/climate-reports.webp" alt="Un informe climático: noviembre de 2026 día a día, con la media, los extremos, la lluvia, el sol y la racha máxima del mes arriba" width="880">

*Un informe climático: noviembre de 2026 día a día, con la media, los extremos, la lluvia, el sol y la racha máxima del mes arriba.*

El botón **Informes climáticos** de la parte superior de esta tarjeta (solo la estación propia) abre una página con los registros de la estación en tablas:

- **Mes** muestra cada día: temperatura media, máxima y mínima con sus horas, lluvia, sol, viento y la racha máxima. **Año** muestra cada mes de la misma forma; haz clic en un mes para abrirlo. Los valores extremos del período están resaltados.
- Elige con la lista y **Mostrar**, o avanza con **‹ ›**. °C/°F y la unidad del viento son las de la página del tiempo y también se pueden cambiar aquí.
- Los **grados día** indican cuánta calefacción o refrigeración pedía el tiempo: cada día suma los grados que su media estuvo por debajo (calefacción) o por encima (refrigeración) de 18,3 °C (65 °F).
- **Imprimir** pone un mes o un año en una hoja A4. **Descargar como texto** guarda el resumen climático clásico en texto sin formato (siempre en inglés), con la disposición que usan muchos programas meteorológicos.
- El día de hoy se añade después de medianoche.

<a id="15-totals-records-and-average-year"></a>
## 15. Totales, récords y año medio

<img src="images/records.webp" alt="La tarjeta Totales y récords: paneles de Lluvia, Sol y Récords uno al lado del otro" width="880">

*Los tres paneles: Lluvia, Sol y Récords.*

Tres paneles que resumen el registro a largo plazo. El título dice «Totales y récords» hasta que existe un año medio, y luego «Totales, récords y año medio».

- **Lluvia:** lluvia de este mes y de este año; **días de lluvia este año** (días con al menos 0,01 in / 0,3 mm); **última lluvia** («Hoy», «Ayer» o «Hace 12 días», con la cantidad de ese día); y **a esta fecha el año pasado**, la lluvia de los mismos días del mes del año pasado (por ejemplo del 1 al 3 dic del año pasado si hoy es 3 dic), para comparar lo que va de mes. Señala o toca esa etiqueta para ver qué días se comparan; se omite si el año pasado no tiene registro completo de esos días. En invierno (estación principal en Japón) aparecen dos filas más: **Nevada de este invierno**, la nieve nueva sumada hora a hora desde que empezó el invierno (la JMA cuenta un invierno desde el 1 de agosto), y **Máximo espesor de este invierno** con su fecha. Señala o toca «Nevada de este invierno» para ver la estación y el día en que empezó el recuento; el sitio solo cuenta desde el día en que empezó a guardar el registro de nieve. Cuando existe un año medio, una barra azul muestra la lluvia de este año hasta ahora como proporción de la de un año medio (por ejemplo «80 % de la lluvia de un año medio»). La pequeña marca blanca en la barra muestra cuánto del año ha pasado: una barra que supera la marca significa más lluvia de lo habitual hasta ahora; una que no llega, menos. Señala o toca la barra para ver esta explicación. Debajo: la lluvia del año medio y su número de días de lluvia.
- **Sol:** este mes y este año, la **media diaria este mes** (solo días completos, para que esta mañana no la reduzca), el **día más soleado** registrado con su fecha y **a esta fecha el año pasado**, además de una barra amarilla como la de la lluvia cuando existe un año medio (solo estación principal). El sol se muestra en horas y minutos («61 h 12 min»); los totales anuales en horas enteras.
- **Récords:** el día más cálido, el más frío, la racha más fuerte y el día más lluvioso, cada uno con su fecha (se añade el año si no es el actual), además de la temperatura media de un año medio. En la estación principal también está **Más rayos en un día**: el día con más rayos del registro y cuántos. Haz clic o toca su nombre (⚡, subrayado) para abrir el mapa de rayos de ese día. La línea de abajo dice cuándo empiezan los récords («Récords desde el …») y qué años cubren las medias. En la estación propia también figuran la **presión más alta y más baja** registradas, con sus fechas.
- **Año medio:** las medias salen de cada año natural completo registrado. Hasta que haya uno, el panel dice «Las medias aparecen tras el primer año natural completo de registros». Con solo uno o dos años completos, una «media» sería en realidad un solo año, así que la tarjeta compara con el año completo más reciente nombrándolo («Total en 2026», «85 % de la lluvia de 2026», título «Totales, récords y 2026») y dice «Las medias empiezan cuando haya 3 años completos registrados». A partir de tres años completos muestra el año medio real.
- En un móvil los tres paneles se colocan uno debajo de otro. Para otro lugar (sin datos de sol), los paneles de Lluvia y Récords comparten el ancho.
- **Para otro lugar,** los récords proceden de un modelo meteorológico histórico. La tarjeta indica desde cuándo hay datos («récords desde …»). Con el tiempo se añaden más años pasados.

<a id="16-footer-updates-credits-and-privacy"></a>
## 16. Pie de página: actualizaciones, créditos y privacidad

- **Sobre esta estación:** una línea que dice qué muestra la página y dónde está la estación (solo en la estación principal).
- **Actualizado:** cuándo llegó la última lectura y la versión del programa de la estación.
- **Enviar comentarios:** abre un pequeño formulario para avisar al responsable del sitio de algo que no parece correcto, una idea o una traducción que podría mejorar. Elige de qué se trata, escribe tu mensaje (hasta 1.000 caracteres) y, solo si quieres una respuesta, tu correo electrónico, y pulsa **Enviar**. El mensaje solo llega al responsable del sitio, que lo lee en el área de administración; no se envía a ninguna otra empresa. Con él van el idioma de la página, el lugar mostrado y el nombre de tu navegador, nada más. Puedes enviar unos pocos mensajes al día. Cierra el formulario con ✕, Esc o un clic fuera: lo que escribiste se conserva hasta que se envíe. (El responsable puede desactivar el formulario; entonces el enlace desaparece.)
- **Añadir a pantalla de inicio** (solo iPhone y iPad): los pasos para [poner la página en la pantalla de inicio](#add-to-home-screen).
- **Avisos** (si el responsable del sitio los ofrece): la misma ventana que el botón **Avisos** de la cabecera; véase [Avisos en tu teléfono, tableta u ordenador](#alerts).
- **Créditos de datos:** enlaces a todas las fuentes de datos que usa la página:
  - la estación Davis y CumulusMX
  - Xweather y Open-Meteo (si el dueño del sitio ha elegido un modelo concreto para el pronóstico de la estación, como JMA o ECMWF, el pie de página lo nombra)
  - JMA (avisos; en la estación principal en Japón también el espesor de nieve de AMeDAS y el pluviómetro con calefacción, procesados por este sitio) y USGS
  - EUMETNET – MeteoAlarm: avisos en Europa
  - Centro Nacional Interagencial de Incendios de EE. UU.: incendios forestales en EE. UU.
  - ACIS (centros climáticos regionales de la NOAA): espesor de nieve en EE. UU., y Environment and Climate Change Canada: espesor de nieve en Canadá (cada uno solo mientras se muestra su dato)
  - WSL Institute for Snow and Avalanche Research SLF (Suiza), SMHI (Suecia) e Instituto Meteorológico de Finlandia: espesor de nieve, procesado por este sitio (cada uno solo mientras se muestra su dato)
  - aviationweather.gov y OurAirports
  - NOAA SWPC, Windy.com y OpenStreetMap
- **Privacidad:**
  - **Todos los detalles:** **Privacidad y tus datos**, al final de la página, explica quién gestiona el sitio, qué se guarda, por qué y cuánto tiempo, y qué derechos tienes.
  - **Sin seguimiento:** el sitio no usa cookies ni hace seguimiento.
  - **Tus ajustes se quedan en tu navegador:** tus unidades, idioma, tema, estilo de brújula, lugar elegido, lugares guardados y aeropuerto elegido se guardan solo en tu propio navegador, nunca en el servidor.
  - **Las ubicaciones se redondean:** cualquier ubicación se redondea (a unos 1–10 km) antes de consultar a un servicio meteorológico, así que tu posición exacta nunca se envía ni se guarda.
  - **Protección contra abusos:** para evitar abusos, se guarda durante un día una forma codificada de tu dirección de internet.
  - **Recuento anónimo de visitas:** el responsable del sitio ve cuántas veces se vio la página cada día y los totales diarios de algunas opciones (idioma, unidades, tema, móvil u ordenador, el lugar consultado, el país y el sitio que enlazó aquí). No se guarda nada que te identifique, y no se cuenta nada si tu navegador pide no ser rastreado (Do Not Track o Global Privacy Control). Si una parte de la página falla en tu navegador, se envían el mensaje de error y el nombre del navegador para poder corregirlo.
  - **Comentarios:** si envías comentarios, tu mensaje (y tu correo electrónico, si lo das) se guarda 12 meses como máximo.
  - **Avisos:** solo si los activas, este sitio guarda la dirección que tu navegador le da para las notificaciones, dos claves que las cifran, tus opciones, y qué avisos se enviaron y llegaron. Ni nombre, ni correo, ni posición. Los mensajes pasan por el servicio de notificaciones del fabricante de tu navegador (Apple, Google, Mozilla o Microsoft), que no puede leerlos. Todo se borra al desactivar los avisos o tras un año sin abrir la página.
  - **Windy:** si el mapa de radar es de Windy.com, un servicio aparte, solo se carga cuando pulsas **Mostrar el mapa**. Entonces Windy ve tu dirección de internet y puede guardar datos en tu navegador.

<a id="17-station-data-and-estimated-data"></a>
## 17. Datos de la estación y datos estimados

| | Estación principal (Fujisato) | Cualquier otro lugar |
|---|---|---|
| Lecturas actuales | Medidas por una estación meteorológica real, cada pocos segundos | Estimadas por un modelo meteorológico (Open-Meteo), actualizadas cada 10 minutos aproximadamente |
| Viento «Ahora» cada 2 segundos | Sí (brújula Simple) | No |
| Historial y récords | Registros propios de la estación | Datos históricos de un modelo (ERA5), más suaves que las mediciones reales |
| Horas de sol | Sí | No se muestran (los modelos las sobrestiman) |
| Avisos | Agencia Meteorológica de Japón | Xweather, donde esté disponible; en Japón, la JMA; en EE. UU., el Servicio Meteorológico Nacional; en Europa, MeteoAlarm como reserva |
| Temperatura y humedad de la tarjeta Ahora | Medidas por la estación | De una estación meteorológica pública cercana si hay una lo bastante cerca (sección 3); si no, estimadas |
| Chip de estado | **En directo** | **En directo** con una estación cercana; si no, **Estimado** |

Las estimaciones de un modelo describen una zona de unos pocos kilómetros, no un punto exacto. Las colinas, las costas y las ciudades pueden hacer que las condiciones reales sean distintas.

<a id="18-questions-and-troubleshooting"></a>
## 18. Preguntas y solución de problemas

**La página dice «Datos de demostración».**

No se pudo acceder a los datos en directo de la estación, así que se muestran valores de ejemplo. La página sigue intentándolo y vuelve sola a los datos en directo.

**Una tarjeta muestra «--».**

Ese valor no está disponible ahora mismo. Por ejemplo, un sensor no está enviando datos o un servicio externo no ha respondido. La página lo vuelve a intentar automáticamente.

**Tras una actualización del sitio, la página parece anticuada o está mal colocada.**

Normalmente tu navegador carga la nueva versión por sí solo en tu siguiente visita. Si algo sigue viéndose mal, haz una recarga completa: **Ctrl+F5** en Windows, **Cmd+Mayús+R** en un Mac. En un móvil, cierra la pestaña y vuelve a abrir la página.

**¿Cómo puedo ver cómo son las indicaciones de nieve cuando no hay nieve?**

Añade `?snowdemo=1` al final de la dirección de la página (por ejemplo `…/pws/?snowdemo=1`) y ábrela. La página muestra entonces nieve inventada: la línea de nieve y el suelo nevado en la tarjeta Ahora, la sección Nieve en Lluvia y nieve, la pestaña Nieve en Últimas 24 horas y las filas de invierno en la tarjeta de récords. Solo funciona para la estación principal en Japón. No cambia nada para nadie más, y abrir la página sin `?snowdemo=1` devuelve los datos reales.

**«Usar mi ubicación» no funciona.**

Comprueba que tu navegador tiene permiso para compartir tu ubicación con el sitio. Siempre puedes buscar el lugar por su nombre.

**¿Cómo restablezco todos mis ajustes?**

Borra los datos guardados de este sitio en los ajustes de tu navegador. La página empieza de nuevo como en una primera visita.

**Algunos textos siguen en inglés.**

Esos textos aún no se han traducido. Las traducciones se van añadiendo y revisando con el tiempo.

**¿Hay una página de administración?**

Sí, pero solo para el responsable de la estación y solo desde su red doméstica: desde cualquier otro sitio `/admin/` solo dice «No disponible aquí». Muestra si la estación, las bases de datos y las tareas programadas funcionan (con un registro de problemas y de cuándo se resolvieron, la batería y la recepción de la consola, y si CumulusMX tiene una actualización), y permite al responsable publicar un aviso breve, elegir qué tarjetas aparecen y en qué orden, qué idiomas se ofrecen, el color de acento, la fuente y si la página empieza en oscuro o en claro, y cambiar la redacción de cualquier texto, así que la página de otra estación puede verse un poco distinta (u ofrecer menos idiomas) de la que se describe aquí. Su configuración se explica en la guía de instalación (en inglés).

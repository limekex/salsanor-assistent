# Tekster til «Om nivået»

Forberedt 7. desember og utvidet 8. desember 2026 fra ni offentlige RegiNor-nivåsider. De seks første ble funnet via [kursoversikten](https://www.salsanor.no/kurs/); Litt øvet, Øvet og Avansert er lagt til fra de oppgitte nivålenkene. Hvert nivå har tekster på norsk, engelsk og spansk: 27 tekster totalt. Norsk er bearbeidet og forkortet fra kildene; engelsk og spansk er nye oversettelser av utkastene. Dette er et redaksjonelt tekstgrunnlag, ikke publisert innhold.

## Slik brukes tekstene

Legg teksten for hvert språk i **Innstillinger → SalsaNor-assistent → Kursnivåer → Kort nivåbeskrivelse** på riktig nivå. Hvert avsnitt under språkoverskriftene er hele feltteksten. Alle tekstene er under feltgrensen på 700 tegn.

Behold **Forkunnskaper og forventninger** uendret. Når feltet er tomt, henter assistenten de konkrete forkunnskapene fra det aktuelle kurset i RegiNor. Eksisterende redaksjonelle tilpasninger skal ikke slettes ved innlegging av disse beskrivelsene.

[JSON-utgaven](course-level-texts.json) inneholder de samme tekstene, bare for `description`. Den er et strukturert tekstgrunnlag for senere innlegging, ikke en direkte import av plugininnstillinger. Nivå-ID-ene er ikke hentet fra offentlig HTML og står derfor som `null`; de må kobles mot faktiske RegiNor-ID-er i backend. Kildeslug og navn er kun hjelp til denne kontrollen. Ingen kode, innstillinger eller nivånavn er endret av dette tekstutkastet.

## Avklaringer fra kildekontrollen

- **Intro:** Nivåsiden omtaler Salsa Intro på 2,5 timer. [Rueda Intro](https://www.salsanor.no/kursrekke/introkurs-2027/rueda-intro/) varer to timer og krever salsagrunnlag og kontroll på dile que no. [Salsa Intro](https://www.salsanor.no/kursrekke/introkurs-2027/salsa-intro/) krever ingen forkunnskaper. Felles nivåtekst oppgir derfor verken fast varighet eller at alle introkurs er uten forkunnskapskrav.
- **Nybegynner:** Den generelle nivåbeskrivelsen lover ingen forkunnskapskrav. [Rueda Nybegynner](https://www.salsanor.no/kursrekke/januar-februar-2027/rueda-nybegynner/) krever likevel minst grunnkurs i salsa og trygghet i dile que no og guapea. Utkastet beskriver en nybegynner i den aktuelle dansestilen og lar det konkrete kurset forklare opptakskravene.
- **Litt øvet:** Beskriver en rolig overgang etter litt danseerfaring eller en pause, med repetisjon og tid til å bygge trygghet. Det er ikke lagt til krav om et bestemt fullført kurs.
- **Øvet:** Beholdes som et eget nivå med trygghet i grunntrinnene etter nybegynnerkurs. Det er ikke slått sammen med Øvet 1 eller Øvet 2. Sosialdans er en anbefaling, ikke et nytt opptakskrav.
- **Øvet 1 og Øvet 2:** Progresjonen i kilden beholdes. Øvet 2 krever Øvet 1 eller et tilsvarende kurs; det er ikke lagt til krav om bestemte antall måneder, kursperioder eller instruktørgodkjenning.
- **Videregående:** Kilden beskriver erfaring fra flere kurs og trygghet på dansegulvet. Det er ikke gjort om til et nytt, formelt krav om et bestemt foregående kurs.
- **Avansert:** Kildens målgruppe er erfarne dansere med flere kurs og jevnlig sosialdans. Utkastet beholder fordypning i presisjon, musikalitet, fotarbeid og improvisasjon uten å legge til krav om audition eller instruktørgodkjenning.
- **Åpent:** Tilpasning til deltakerne beholdes, sammen med forbeholdet om at det enkelte kurset kan ha egne forkunnskapskrav.
- De fungerende kildeadressene bruker `/kursrekke/niva/<nivå>/`. `/kursrekke/niva` svarte 404 ved kontroll; `%nivaslug%` er en plassholder, ikke en konkret nivåside.

Engelsk og spansk beholder «Øvet 1/2» med en forklaring i parentes ved henvisning til et annet nivå, slik at brukeren kan kjenne igjen navnene i kursoversikten. Henvisningen fra Øvet 2 til «Videregående» beholder selve nivånavnet på engelsk og spansk, slik at den ikke forveksles med det egne nivået «Avansert». Oversettelsene endrer ikke RegiNors nivånavn.

## Felttekster

### Intro

Kilde: [Intro hos SalsaNor](https://www.salsanor.no/kursrekke/niva/intro/).

**Norsk bokmål**

En kort introduksjon for deg som vil prøve dansen før du velger et lengre kurs. Du blir kjent med grunnleggende trinn, rytme og samspill med partner, og får et utgangspunkt for å fortsette på nybegynnernivå. Krav til forkunnskaper varierer mellom dansestilene; se hva som gjelder for dette kurset.

**English**

A short introduction for anyone who wants to try the dance before choosing a longer course. You explore basic steps, rhythm and partner work, giving you a starting point for a beginner course. Prior experience requirements vary between dance styles; check what is needed for this course.

**Español**

Una breve introducción para probar el baile antes de elegir un curso más largo. Conocerás pasos básicos, ritmo y trabajo en pareja, como punto de partida para continuar en un curso de principiantes. Los conocimientos previos necesarios varían según el estilo de baile; consulta los requisitos de este curso.

### Nybegynner

Kilde: [Nybegynner hos SalsaNor](https://www.salsanor.no/kursrekke/niva/nybegynner/).

**Norsk bokmål**

For deg som er ny i dansestilen eller vil friske opp grunnlaget. Vi tar oss tid til grunntrinn, rytme, enkle figurer og grunnleggende føring og følging. Målet er å bli tryggere i samspillet med en partner og på dansegulvet. Eventuelle krav til erfaring fra andre dansestiler står i kursets forkunnskaper.

**English**

For anyone new to the dance style or wanting to refresh the basics. We take time to work on basic steps, rhythm, simple figures and the foundations of leading and following. The aim is to build confidence with a partner and on the dance floor. Any required experience in other dance styles is listed in the course prerequisites.

**Español**

Para quienes se inician en este estilo de baile o quieren repasar las bases. Trabajamos con calma los pasos básicos, el ritmo, las figuras sencillas y las bases para guiar y seguir. El objetivo es ganar confianza en pareja y en la pista. Si se necesita experiencia en otros estilos, se indica en los requisitos del curso.

### Litt øvet

Kilde: [Litt øvet hos SalsaNor](https://www.salsanor.no/kursrekke/niva/litt-ovet/).

**Norsk bokmål**

For deg som har danset litt og vil bli tryggere før du går videre, eller som ønsker en rolig oppstart etter en pause. Vi repeterer grunntrinn, basisfigurer og føring og følging, og introduserer nye elementer som gir bedre flyt og musikalitet. Tempoet gir deg tid til å styrke teknikken og bygge trygghet mellom nybegynner og øvet nivå.

**English**

For anyone with some dance experience who wants more confidence before moving on, or a gentle return after a break. We revisit basic steps, figures, leading and following, and introduce new elements to improve flow and musicality. The pace gives you time to strengthen your technique and bridge the gap between beginner and intermediate levels.

**Español**

Para quienes ya han bailado un poco y quieren ganar confianza antes de avanzar, o retomar el baile con calma tras una pausa. Repasamos pasos y figuras básicas, cómo guiar y seguir, e incorporamos elementos para mejorar la fluidez y la musicalidad. El ritmo de aprendizaje permite afianzar la técnica en la transición de principiante a intermedio.

### Øvet

Kilde: [Øvet hos SalsaNor](https://www.salsanor.no/kursrekke/niva/ovet/).

**Norsk bokmål**

For deg som har fullført et nybegynnerkurs og er trygg på grunntrinnene. Vi bygger videre med nye figurer og kombinasjoner, bedre flyt og rytmisk variasjon. Føring, følging, improvisasjon og enkle stiluttrykk gir deg mer trygghet og frihet i samspillet med partneren. Sosialdans ved siden av kurset anbefales for å øve på det du lærer.

**English**

For dancers who have completed a beginner course and feel confident with the basic steps. We build on this with new figures and combinations, better flow and rhythmic variety. Leading, following, improvisation and simple styling develop confidence and freedom with your partner. Social dancing alongside the course is recommended to practise what you learn.

**Español**

Para quienes han completado un curso de principiantes y dominan los pasos básicos. Avanzamos con nuevas figuras y combinaciones, mayor fluidez y variedad rítmica. Guiar, seguir, improvisar y añadir detalles de estilo te ayudan a bailar con más confianza y libertad en pareja. Se recomienda practicar también en encuentros de baile social.

### Øvet 1

Kilde: [Øvet 1 hos SalsaNor](https://www.salsanor.no/kursrekke/niva/ovet-1/).

**Norsk bokmål**

For deg som har fullført et nybegynnerkurs eller et kurs på litt øvet nivå og vil bygge videre. Vi styrker grunnteknikken med nye figurer og kombinasjoner, tydeligere føring og følging og mer musikalitet. Du øver på å danse friere og tryggere sosialt, og bygger et godt grunnlag for Øvet 2.

**English**

For dancers who have completed a beginner or early improver course and want to build on it. We strengthen your technique through new figures and combinations, clearer leading and following, and greater musicality. You practise dancing more freely and confidently in social settings, building a foundation for Øvet 2 (Intermediate 2).

**Español**

Para quienes han completado un curso de principiantes o de iniciación al nivel intermedio y quieren seguir avanzando. Reforzamos la técnica con nuevas figuras y combinaciones, más claridad al guiar y seguir, y mayor musicalidad. Practicarás un baile social más libre y seguro, creando una base para Øvet 2 (Intermedio 2).

### Øvet 2

Kilde: [Øvet 2 hos SalsaNor](https://www.salsanor.no/kursrekke/niva/ovet-2/).

**Norsk bokmål**

Du må ha gjennomført Øvet 1 eller et tilsvarende kurs. Her bygger vi videre med mer sammensatte kombinasjoner, presis føring og følging og større rytmisk variasjon. Du utvikler improvisasjon, styling og evnen til å tilpasse dansen til ulike partnere, som forberedelse til videregående nivå.

**English**

You must have completed Øvet 1 (Intermediate 1) or an equivalent course. We build on those skills with more complex combinations, precise leading and following, and greater rhythmic variety. You develop improvisation, styling and the ability to adapt to different partners, preparing you for the Videregående level.

**Español**

Debes haber completado Øvet 1 (Intermedio 1) o un curso equivalente. Partimos de esa base para trabajar combinaciones más complejas, precisión al guiar y seguir, y mayor variedad rítmica. Desarrollarás la improvisación, el estilo personal y la adaptación a distintas parejas como preparación para el nivel Videregående.

### Videregående

Kilde: [Videregående hos SalsaNor](https://www.salsanor.no/kursrekke/niva/videregaende/).

**Norsk bokmål**

For deg som har gått flere kurs og er komfortabel på dansegulvet. Vi arbeider med avanserte kombinasjoner, presisjon, dynamikk og dypere musikalsk forståelse. Styling, kroppskontroll og tydelig samspill hjelper deg å utvikle ditt eget uttrykk og tilpasse dansen til ulike partnere og musikk.

**English**

For dancers who have taken several courses and feel comfortable on the dance floor. We work on advanced combinations, precision, dynamics and a deeper understanding of the music. Styling, body control and clear partner communication help you develop your own expression and adapt to different partners and music.

**Español**

Para quienes han realizado varios cursos y se sienten cómodos en la pista. Trabajamos combinaciones avanzadas, precisión, dinámica y una comprensión más profunda de la música. El estilo personal, el control corporal y una comunicación clara en pareja te ayudan a desarrollar tu propia expresión y adaptarte a distintas parejas y tipos de música.

### Avansert

Kilde: [Avansert hos SalsaNor](https://www.salsanor.no/kursrekke/niva/avansert/).

**Norsk bokmål**

For erfarne dansere som har gått flere kurs og danser sosialt jevnlig. Vi finpusser føring, følging og presisjon, og går i dybden på musikalitet, avanserte kombinasjoner og improvisasjon. Fotarbeid, kroppsbevegelser, raske vendinger og rytmevariasjoner utfordrer deg til å danse mer kreativt, utvikle ditt eget uttrykk og tilpasse deg ulike partnere.

**English**

For experienced dancers who have taken several courses and dance socially on a regular basis. We refine leading, following and precision, and explore musicality, advanced combinations and improvisation in depth. Footwork, body movement, fast turns and rhythmic variations challenge you to dance more creatively, develop your own expression and adapt to different partners.

**Español**

Para bailarines con experiencia que han realizado varios cursos y bailan socialmente con regularidad. Afinamos la precisión al guiar y seguir, y profundizamos en musicalidad, combinaciones avanzadas e improvisación. El trabajo de pies, el movimiento corporal, los giros rápidos y las variaciones rítmicas te retan a desarrollar tu creatividad y expresión, y a adaptarte a distintas parejas.

### Åpent

Kilde: [Åpent hos SalsaNor](https://www.salsanor.no/kursrekke/niva/apent/).

**Norsk bokmål**

Et kurs uten fast nivåinndeling, med rom for både nye og erfarne dansere. Instruktøren tilpasser innholdet til deltakerne, slik at alle kan lære, øve og ha glede av dansen. Eventuelle særskilte forkunnskaper står i kursbeskrivelsen.

**English**

An open-level course for both new and experienced dancers. The instructor adapts the content to the participants so everyone can learn, practise and enjoy dancing. Any specific prerequisites are stated in the course description.

**Español**

Un curso de nivel abierto para personas nuevas en el baile y bailarines con experiencia. El profesorado adapta el contenido al grupo para que todos puedan aprender, practicar y disfrutar. Si hay requisitos específicos, se indican en la descripción del curso.

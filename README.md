# SalsaNor-assistent

WordPress-utvidelse for salsanor.no. Leveranse A gir besøkende kurs med RegiNor-status, ordinært medlemskap og UNG, samt kontakt til Norge, Oslo og Trondheim. Leveranse B legger til publiserte FAQ-svar, emnevalg og kalender med konkrete arrangementsdatoer. Leveranse C legger til Beats egen spiller, bedre søk, justerbar størrelse og gjenbruk av snarveimenyen. Panelet vises på bokmål, engelsk eller spansk. Alle seks inngangene peker direkte til de publiserte sidene når JavaScript er av.

Videre utvikling er beskrevet i [roadmap D–G](docs/ROADMAP.md), med [samlet fremdrift i GitHub](https://github.com/limekex/salsanor-assistent/issues/14). Grunnlaget for sidekontekst er implementert i 0.9.0. Sidebevisste handlinger og spørsmål er implementert i 0.10.0. Invitasjoner er implementert i 0.12.3; kursveiledning, rytmeøvelser og kildebasert AI følger i egne oppgaver.

## Sidebevisste invitasjoner (#6)

Testkandidat **0.12.4** viser automatiske små snakkebobler med et vink ved assistenten. Innstillingene styrer pilotmål, kilder, språk, tidsrom og hvor ofte invitasjoner kan vises ved gjentatte besøk. Kurs kan bruke faktisk oppstart/nedtelling og fersk påmeldingslenke. Besøkende kan avvise eller slå av tips og pause figurens bevegelser. Piloten er av som standard. Se [oppsett, kontroller og åpne avvik](docs/INVITATIONS.md). Ingen produksjonsinstallasjon er utført.

## Nytt i 0.12.4: vektet fordeling

Invitasjoner bytter på etter visningsvekt. Verdiene 100/50/25 gir omtrent 4/2/1 visninger når alle er tilgjengelige. Budskap i gjentakelsespause slipper andre til. Rotasjonen følger nettleseren på tvers av besøk, med variert start for nye besøkende. Forhåndsvisningen viser alle gyldige budskap og deres beregnede andeler. Se [endring og testpakke](docs/releases/0.12.4.md).

## Review og release 0.12.3

Infobokser beholder tastaturfokus og følger infoikonet ved scrolling. Et klikk i hjelpeteksten lukker ikke lenger boksen før den er lest. Escape, Tab og klikk utenfor fungerer fortsatt. Se [review, kontroller og release](docs/releases/0.12.3.md). Piloten er av som standard, og manuell staging-/mobil-/skjermleserakseptanse følges fortsatt i #6.

## Nytt i 0.12.2

Ventetiden kan settes ned til ett sekund. Boblen ligger som standard litt over figurens midtpunkt og har egen høydeinnstilling i prosent. Seksjoner og felt på invitasjonsfanen har forklarende infoikoner for hover, tastatur og trykk, på norsk, engelsk og spansk. Se [endring og testpakke](docs/releases/0.12.2.md).

## Review i 0.12.1

Rettet utløp etter maskinhvile, fokus under lenkekontroll, bekreftelser inne i dialogen og kontroll av lagrede brukerpreferanser. Skjermlesertekst har egen stil uavhengig av temaet. Se [review og testpakke](docs/releases/0.12.1.md).

## Nytt i 0.11.1

Kodegjennomgang før visuell testing: fokus beholdes når en vurdering fjernes, retur til sidehjelp telles separat fra nettsøk, mislykkede nye FAQ-utkast ryddes opp og FAQ-koblinger bekreftes først etter kontroll av lagrede verdier. Se [review og testpakke](docs/releases/0.11.1.md).

## Nytt i 0.11.0

Valgfri lokal bruksstatistikk teller synlige sideforslag, panelåpninger, handlingsklikk og svarvurderinger per sidetype og språk. Rapporten skiller klikk fra bekreftet påmelding. En redaksjonell arbeidsliste lar administrator koble gjenkjente fraser til offentlig FAQ eller åpne et upublisert utkast. Eksisterende statistikkvalg, persondatafilter og 30-dagers lagring beholdes. Se [funksjon og dataskjema](docs/CONTEXT-INSIGHTS.md) og [leveransekontroll](docs/releases/0.11.0.md).

## Nytt i 0.10.8

Reviewrettinger: kontekstfeltet tømmes ved utløp og avpublisering også etter visningsbytte. Langsom oppfriskning kan hente ny sidehjelp uten å beholde gammel sidetittel. Eldre cached HTML får en meningsfull svaroverskrift og gjentar ikke søkeområdet to ganger. Se [review og kontroll](docs/releases/0.10.8.md).

## Nytt i 0.10.7

Sidekontekst har ett felles felt i full bredde under topplinjen på alle relevante sidetyper og i alle panelvisninger. Eldre HTML fra sidecache oppgraderes til samme felt. Sidetittelen gjentas ikke som en løs overskrift i sidesvar; egne svaroverskrifter og kursnivå beholdes. Se [endring og kontroll](docs/releases/0.10.7.md).

## Nytt i 0.10.6

Reviewrettinger: nivåtekster beholdes også ved førstegangslagring, et fjernet tomt nivå blokkerer ikke andre redigeringer, og lange sidetitler kan leses helt fra starten. Søkeikonet annonseres som en handling uten misvisende av/på-status. Se [review og kontroll](docs/releases/0.10.6.md).

## Nytt i 0.10.5

«Om nivået» forklarer nå nivået og forventede forkunnskaper fra RegiNor. Under **Kursnivåer** samles alle nivåene etter ID, med kildetekst og kursvise varianter som grunnlag. Korte beskrivelser kan tilpasses på norsk, engelsk og spansk. Tomme felt bruker gjeldende kildetekst, og lagring endrer bare assistenten. Kontekststripen er felles for alle relevante sidetyper, med et tilgjengelig søkeikon til høyre. Se [nivåbeskrivelser og kontroll](docs/releases/0.10.5.md).

## Nytt i 0.10.4

Reviewrettinger før merge: søk om neste oppstart beholder tidsfilteret når brukeren spør om et annet kurs, kildefeil fjerner også delvise overskrifter/status/lenker, og feil i en sidehandling beholder tastaturfokus i dialogen. Se [review og kontroll](docs/releases/0.10.4.md).

## Nytt i 0.10.3

Sidehjelpen får hovedplassen i assistenten. «Du ser på» vises i full bredde under topplinjen, mens faste valg tones ned. Konkrete svar vises uten søkefelt eller trekkspill; «Spør om noe annet» åpner søket igjen. Kurskortet samler navn/nivå, periode, påmeldingsfrist, neste kurskveld og sted, med «Meld meg på nå» som hovedknapp når påmelding er åpen. Se [endringer og kontroll](docs/releases/0.10.3.md).

## Nytt i 0.10.2

Sidekontekst viser bare felt som valgt sidetype bruker. RegiNors offentlige kursside, for eksempel `/kurs/`, gjenkjennes på samme måte som kursarkivet, også når omvendt URL-oppslag svikter. Koblinger på en overordnet side erstatter ikke lenger konkrete kurs eller arrangementsdatoer. Vanlige sider kan få FAQ-koblinger, feil i RegiNor skjuler ikke uavhengig WordPress-hjelp, og sideforslag starter med riktige filtre. Se [review, rettinger og kontroll](docs/releases/0.10.2.md).

## Nytt i 0.10.1

Lagrede sidekoblinger og landingssider gjenkjennes direkte gjennom offentlig ID, språk og kanonisk adresse, også når WordPress ikke klarer å slå opp adressen baklengs. Arrangementsider viser nå koblet FAQ og rytme. Den ordinære arrangementshandlingen finnes fortsatt under tid/sted. Se [retting og kontroll](docs/releases/0.10.1.md).

## Nytt i 0.10.0

Assistenten tilbyr to–tre valg som passer til siden når brukeren selv åpner panelet. På kursdetaljer vises tid/sted, nivå og aktuell påmeldingshandling; på arrangementer brukes den konkrete datoen. «Når starter dette kurset?» og «Hvor er denne konserten?» bruker samme validerte sidekontekst. Navngitte andre kurs/arrangementer overstyrer siden, og «Søk på hele nettstedet» fjerner sideavgrensningen.

FAQ/artikler kan knyttes til et offentlig oppfølgingsspørsmål og en bestemt Beat-rytme under **Sidekontekst**. Nivået hentes fra RegiNor; redaksjonelle nivåforklaringer kan kobles som FAQ. Medlemskap følger konfigurerte produkter og medlemsår. Alle vanlige innganger beholdes. Ingen automatisk åpning, lydstart eller AI er lagt til. Se [funksjon og kontrollmatrise](docs/CONTEXTUAL-HELP.md).

## Nytt i 0.9.2

Review av sidekonteksten: «Vis flere treff» gjør alle søkeresultater tilgjengelige, også når mange kurs eller arrangementsdatoer har samme navn. Lagrede navn hentes ferdig selv om man klikker et annet sted. Kontekst- og feltoppslag får tidsavbrudd etter ti sekunder; konteksten prøves automatisk igjen. Se [review og kontroller](docs/releases/0.9.2.md).

## Nytt i 0.9.1

Alle ID-feltene under **Sidekontekst** har dynamisk søk på ID og navn. Side-/innholdssøk fungerer uansett valgt sidetype og viser innholdstype og språk. RegiNor-grupper viser tilhørende periode; gruppevalg fyller perioden, og periodebytte tømmer gruppevalget. TEC-valg viser konkret forekomst-ID og dato. Lagrede valg får navn ved gjenåpning. Søkefeltene har tastaturbetjening, skjermleserstatus og venteindikator inne i feltet. Se [testleveransen](docs/releases/0.9.1.md).

## Nytt i 0.9.0

Assistenten får en servervalidert modell for den offentlige siden: forside, kursoversikt, kursdetalj, konkret arrangementsforekomst, FAQ, artikkel eller medlemskap. Kurs identifiseres med periode og gruppe; ugyldige, private, slettede eller tvetydige objekter gir generell hjelp. Konteksten fornyes ved side-/språkbytte, retur fra sidecache og utløp. Ingen sideinnhold eller skjemafelt sendes.

Under **Innstillinger → SalsaNor-assistent → Sidekontekst** kan administrator overstyre/utelate sider og forhåndsvise offentlige referanser på tre språk, også før lagring. Dagens meny og søk er uendret; sidebevisste svar og handlinger kommer i #4. TEC-adapterens språk-/forekomstfiltre brukes nå på lesespørringen. Se [kontrakt og testmatrise](docs/PAGE-CONTEXT.md) og [leveranserapport](docs/releases/0.9.0.md). Kontroller med ekte WPML, RegiNor og TEC Pro på staging gjenstår for den nye integrasjonen.

## Nytt i 0.8.7

Kompakte kurs- og arrangementstreff, hamburgerikon ved Lukk og søkeknapper inne i søke-/filterfeltene. Kurssorteringens forklaring ligger i en tastaturbetjent popover. Venteindikatoren erstatter søkeikonet inne i feltet, uten ny rad; «Vis flere» får indikator i knappen. De ryddes ved feil/avbrudd. Rive v1.18 er beholdt. Se [release og brukerens rapporterte staginggodkjenning](docs/releases/0.8.7.md).

## Nytt i 0.8.6

Rettet en fullskjermfeil ved rask avbrytelse: knappen låses ikke lenger, og et forsinket nettlesersvar kan ikke åpne fullskjerm igjen etter Escape. Orkesterdialogene har unike ID-er slik at skjermleseren får riktig navn også ved flere visninger på samme side. Rive v1.18 med de tydelige runde ansiktsuttrykkene er beholdt.

Releasebygget utelater nå også innhold i skjulte mapper, slik at `.git`-metadata ikke kommer med i installasjonsfilen. Versjonssjekker hindrer blanding av gamle moduladresser og nye assets. Samme kilder gir samme ZIP-kontrollsum. Se [releasegjennomgangen](docs/releases/0.8.6.md).

## Nytt i 0.8.5

Reaksjonen nær orkestrets stoppknapp er tydeligere: runde, åpne øyne og O-munn på alle 13 ansiktene. Blink og blikkfølging fortsetter, og mikrofonens nye munn følger fortsatt tellingen. Uttrykket glir tilbake når pekeren fjernes eller musikken stoppes. Rive-eksporten er v1.18; props og spillebevegelser er bevart.

## Nytt i 0.8.4

Alle ti i orkestret følger musepekeren med øynene. Når pekeren nærmer seg stoppknappen under spilling, får de et svakt bekymret uttrykk som glir tilbake når pekeren flyttes bort eller musikken stoppes. Begge ansikter på de doble instrumentene er med; mikrofonens tellemunn beholder lydtimingen. Berøring utløser ikke hoverreaksjonen, og bevegelsespause/redusert bevegelse stopper også ansikts- og blikkbevegelsene. Rive-eksporten er v1.17.

Avstanden mellom figuren og «Hjelp»-pillen kan justeres under **Assistent → Størrelse på assistenten → Avstand mellom figur og Hjelp-pille (px)**. Feltet gjelder mobil og datamaskin og tillater −80 til 120 px. Standard 0 beholder dagens avstand; positive verdier gir mer luft, negative trekker pillen nærmere. Overlapp begrenses til 40 % av figurhøyden på små figurer. Innstillingen oppdateres også gjennom den eksisterende oppfriskningen av utseendet.

## Nytt i 0.8.3

Orkestret kan åpnes i fullskjerm fra ikonet øverst til høyre. På nettlesere uten denne støtten fyller det nettleservinduet. Scenen tilpasses både tilgjengelig bredde og høyde, og bevarer lyd, instrumentvalg, volum og sesong ved formatbytte. Escape går først ut av fullskjerm; lukkeknappen avslutter hele orkestret.

Start/stopp, bevegelsespause og volum er samlet i scenefoten. Det lille infoikonet åpner forklaringen inne i scenen. Kontrollene har tilgjengelige navn på norsk, engelsk og spansk, synlig tastaturfokus og minst 44 px trykkflate. Rive v1.16 gjør den opprinnelige transportbakgrunnen skjulbar for pluginens kontrollfelt; figurer, props og animasjoner er bevart.

## Nytt i 0.8.2

«Vis snarveier» har et tydelig felt for CSS-trigger under **Innstillinger → SalsaNor-assistent → Assistent → Eksisterende snarveimeny**. Bruk samme selektor som Avadas «Element Selector», normalt `.AppMenu`. En enkel klasse legges direkte på knappens opprinnelige HTML, slik at Avada kan registrere triggeren uten en separat gammel knapp. Eksisterende verdier beholdes; også `#ID` og sammensatte selektorer til eksisterende åpnere støttes. Koblingen unngår doble åpninger og sjekker native/lazy åpning før den rapporterer feil. Ugyldig CSS markeres i innstillingene. AppMenu må være publisert og lastet på de aktuelle sidene for alle besøkende.

## Nytt i 0.8.1

Orkestret har nå rytmisk kroppssvai, myke sidesteg med fotløft for Güiro, små knebøy/hopp for Campana og elastiske hopp for Sving. Mikrofon dirigerer med armene også når tellelyden er dempet. Bevegelsene følger lydklokken, fader inn/ut ved start, stopp og demping, og respekterer bevegelsespause og redusert bevegelse. Rive v1.15 beholder manuelle props og alle tidligere anslagstidslinjer.

## Nytt i 0.8.0

Easter-egget har en adaptiv konsertscene med alle ti assistenter. Klikk på figurene for å ta dem inn og ut; lyd og spillebevegelser følger én felles lydklokke også etter demping og skjermrotasjon. Mikrofonen starter dempet. Orkestret har start/stopp, volum og en egen pause for bevegelser, med norsk, engelsk og spansk tekst og tilgjengelige tastaturkontroller. Alle ti er også valgbare som hjørneassistent, med brukerens siste props og Rueda Congress-stjerner. Rive-eksporten er v1.14, med svakt bevegelige lyskastere og tepper, uregelmessig gløding i scenekantlysene og høyttalerpulser under spilling. Alle effekter følger bevegelsespause og redusert bevegelse. Reservebilder med alle ti sesonger er rendret fra samme eksport. Orkestret bruker fast 120 BPM; den separate Beat-widgeten beholder tempojusteringen.

## Installering

Krever WordPress 6.8 og PHP 8.2 eller nyere. Last opp pakkens `salsanor-assistent-v0.12.4.zip` under **Utvidelser → Legg til ny → Last opp utvidelse**. Ved oppgradering velger du å erstatte den installerte versjonen. Utvidelsen leser eksisterende innstillinger fra samme alternativ i WordPress. Ved bruk av sidecache/CDN, følg [oppgraderings- og cacheveiledningen](CACHE.md).

RegiNor Lite leverer kursresultatene. Ved feil kan besøkende gå videre til kursoversikten eller kontakt. Testversjonen av RegiNor Lite er 0.1.34, commit `206d103f210a82f3a49fff743422e5e818049aa9`.

## Spørsmål og kalender i 0.5.0

FAQ-adapteren leser publiserte, ikke-passordbeskyttede `avada_faq` med emner fra `faq_category`. Innholdet redigeres fortsatt i Avada. Assistenten viser bare tillatt HTML, kjører ingen kortkoder og lenker til enkeltspørsmålet. Eksakt tittel eller et unikt godkjent synonym kan gi svar straks. Andre treff gir opptil tre spørsmål å velge mellom. Norsk reserveinnhold merkes i engelsk og spansk visning. Pris og gyldighet rutes til aktuelle kurs eller medlemsprodukter.

Kalenderen leser The Events Calendars PHP-repository, uten egen kalendercache. Besøkende kan velge i dag, helgen, neste 30 dager eller et datointervall på høyst 90 dager. Hver side har inntil ti forekomster. Avlyste datoer utelates fra forslag; pågående arrangementer tas med, heldager vises uten klokkeslett og utenlandske arrangementer får lokal tidssone. RegiNors kursperioder får egen knapp til periodens kurs. Billettlenker gjettes ikke: vanlige kort bruker forekomstens detaljside.

Fritekst sendes i JSON-kroppen til `POST /wp-json/salsanor-assistent/v1/ask` som `query` (maks 200 tegn), med `lang` i URL-en. Spørsmål lagres ikke som standard. Valgfri lokal søkestatistikk i 0.7.0 teller søk og beholder gjenkjente fraser i inntil 30 dager; se [søkestatistikk](SEARCH-STATISTICS.md). Dynamiske svar har `no-store`, også ved REST-valideringsfeil. `GET /faqs`, `GET /faqs/{id}`, `GET /events` og `GET /events/{id}` ligger under samme REST-prefiks. FAQ-listen støtter `topic` og `page`; kalenderen støtter `window`, `from`, `to`, `category` og `page`. API-parameteren `to` er eksklusiv; brukerfeltet «Til og med dato» konverteres av panelet.

FAQ-indeksen inneholder høyst 500 poster per språk, med fem minutters levetid og versjonsnøkkel som endres ved lagring, sletting, emne- og språkendringer. Synlighet sjekkes på nytt før levering. Kalenderlesingen er begrenset til 1000 kildeforekomster per vindu; ved større datamengder vises beskjed og kalenderlenke. Feil i én kilde stenger ikke de andre inngangene.

## Nytt i 0.6.0

Søket rangerer relevante FAQ-spørsmål før brede kursord. Eksakte titler og godkjente synonymer gir fortsatt redaksjonelle svar; øvrige treff gir spørsmål med korte utdrag. Nærliggende treff og enkelte skrivefeil merkes «Mente du …». Publiserte, ikke-passordbeskyttede artikler i aktivt språk vises som lenkeforslag. Det genereres ingen nye svar med en språkmodell.

«Prøv en rytme» bruker SalsaNor Beats eksisterende widget inne i panelet. Velg salsa/merengue, instrument, program og 60–200 BPM, trykk «Åpne spiller», deretter widgetens «Spill». Katalogen hentes fra Beats to XML-filer, oppdateres daglig og kan beholdes i inntil sju dager ved kildefeil. Valgt program kontrolleres mot fersk XML før avspilling. Skript og lyd lastes først når spilleren åpnes. Lydkonteksten lukkes og spilleren fjernes ved lukk, bytte av visning eller valg, og når nettleserfanen skjules. Ved feil finnes lenken til Beat. `GET /rhythms` leverer katalogen under samme REST-prefiks.

«Vis snarveier» åpner den eksisterende Avada off-canvas-menyen. Standardkoblingen er `AppMenu` og støtter både klasse og ID. Menyen må allerede være lastet på den aktuelle siden etter Avadas visningsregler. Når snarveifunksjonen er aktivert, vises knappen for alle som ser assistenten, også uten oppdaget meny. Den gamle åpneren kan skjules automatisk når menyen er koblet til. Assistentens modal lukkes før Avada-menyen åpnes. Fra 0.6.1 lukkes AppMenu også ved klikk utenfor selve menyen eller nytt klikk på assistenten. Dette klikket åpner ikke hjelpepanelet samtidig; neste klikk åpner hjelp som vanlig. Assistenten holdes klikkbar over menyens overlay. Klikk inne i menyen og andre off-canvas-menyer beholder sin vanlige oppførsel. Innstillingen er under **Assistent → Eksisterende snarveimeny**.

I 0.6.0 ble rytmeorkesteret beholdt som easter egg med Rive v1.10. Fra 0.8.0 brukes den utvidede scenen beskrevet over.

## Rettelse i 0.6.2

Kalenderen tåler kategorilister med bevarte indeksnøkler etter WordPress-filtrering. Slike lister ble tidligere sendt som JSON-objekter og utløste «Arrangementene kunne ikke hentes» i visningen, selv om arrangementene ble returnert korrekt. API-et sender nå alltid en liste, og frontend håndterer også det eldre formatet.

## Nytt i 0.6.3

«Hva trenger du hjelp med» viser opptil tre relevante kurstreff øverst, med FAQ- og artikkelforslag under. Søket bruker kursnavn, nivå og dansestil fra RegiNor. «Nybegynner», «nybegynnerkurs», «nybegynnere» og Intro kan gi samme gruppe relevante treff; et eksakt nivåtreff prioriteres foran et synonym. Vanlige hjelpeord fjernes, slik at «Jeg vil finne kurs for nybegynnere» også gir kurstreff. Nivånavn, datoer, status og påmeldingslenker vises fra kilden. «Se alle kurstreff» åpner hele kurslisten med samme søk. Et eksakt FAQ-spørsmål eller godkjent synonym gir fortsatt det direkte redaksjonelle svaret. Dette er ord- og synonymbasert søk, ikke generell språkforståelse.

Live-data hentes med POST og svar som ber nettleser/CDN om å ikke lagre dem. GET-rutene beholdes for kompatibilitet. LiteSpeed får automatisk tømmesignal ved pluginoppgradering og ved lagring av assistentinnstillinger. Kjent utløpt sesongtilbehør fjernes også ved nettverksfeil, og et forsinket svar kan ikke sette det tilbake etter at utløpet er registrert. Kurskort i søkeresultatene fjernes før oppdatering ved datagrensen, slik at feil under oppdatering ikke lar gamle påmeldingslenker bli stående. Se [cacheveiledningen](CACHE.md) for det som må håndteres i Cloudflare og ved første oppgradering.

## Nytt i 0.7.0

«Vis snarveier» er alltid tilgjengelig når funksjonen er aktivert, uavhengig av innlogging og om menyen oppdages. AppMenu må fortsatt leveres av Avada på siden; en beskjed vises dersom den ikke kan åpnes. En separat synlig Avada-knapp er ikke nødvendig.

Spansk er lagt til i grensesnitt, sidevalg, medlemsvilkår, FAQ-synonymer og søk. «Når er neste nybegynnerkurs?» viser nærmeste kjente fremtidige kursstart fra RegiNor, med kildekort og dato. En neste kveld i et kurs som allerede har startet regnes ikke som en ny kursstart. Tilsvarende spørsmål støttes på engelsk og spansk. Andre hvem/hva/hvordan-spørsmål bruker fortsatt publiserte FAQ-svar og redaktørgodkjente synonymer; dette er ikke generell språkforståelse.

Søkefeltet har to linjer og en innebygd papirflyknapp med tilgjengelig navn. En kort informasjonstekst erstatter samtykkeboksen: «Søk brukes til å forbedre svarene. Unngå personopplysninger.» Teksten vises når lokal statistikk er aktivert; ellers vises bare påminnelsen om personopplysninger. [Søkestatistikk](SEARCH-STATISTICS.md) beskriver lagring, sletting og kobling til Analytics.

Noten ligger i modalens nedre høyre hjørne uten egen rad. Ved lite tilgjengelig plass mens mobiltastaturet er åpent skjules noten midlertidig så den ikke dekker søkefeltet. Dialogen følger høyde og forskyvning i det synlige vinduet, reduserer figuren ved tastaturvisning og holder det fokuserte feltet synlig. Ikonknapper, etiketter, statusmeldinger og fokusretur er kontrollert på alle tre språk. Faktisk iOS/Android-tastatur og VoiceOver/NVDA må fortsatt prøves på staging.

## Nytt i 0.7.1

Kursvisningen har valget «Vis kurs som går nå», av som standard. Uten hake rangeres kommende kursstarter foran pågående rekker. Med hake rangeres pågående rekker først. Begge valg beholder de øvrige offentlige katalogtreffene lenger ned. Endring av avkrysningen oppdaterer treffene med en gang, beholder tastaturfokus og nullstiller pagineringen. Valget beholdes når brukeren går frem og tilbake mellom visninger i samme side.

Pågående kurs merkes «Pågår» (engelsk: «Ongoing», spansk: «En curso»). Merkingen bygger på kursrekkens første start og siste slutt, ikke på påmeldingsstatus eller datoen for neste time. Dermed kan også fulle, stengte og drop-in-kurs være pågående, uten at påmeldingshandlingene endres. Avlyste og avsluttede rekker merkes ikke. Merkingen og sorteringen oppdateres ved datogrensene. Det felles spørsmålsøket prioriterer også nye oppstarter; eksplisitte spørsmål om «neste kurs» viser fortsatt bare fremtidige oppstarter.

## Innstillinger

Åpne **Innstillinger → SalsaNor-assistent**. Hver fane har sin egen lagreknapp.

| Fane | Hva du kan endre |
|---|---|
| Assistent | Slå assistenten av eller på, velg hvem som ser den, og velg mellom alle ti figurer: Güiro, Sving, Conga, Campana, Piano, Kontrabass, Timbales, Bongos, Maracas og Mikrofon. Sett datointervaller for ti sesonger og anledninger, inkludert Halloween, nyttår, påske, vinter, Rueda Congress og 17. mai. Juster størrelse separat for datamaskin og mobil (50–220 %), avstanden til Hjelp-pillen (−80–120 px), og koble til den eksisterende snarveimenyen. Velg ett av fire hjørner og avstand i piksler fra begge kanter. |
| Sider og språk | Velg norsk, engelsk og spansk side for kurs, medlemskap, kontakt, FAQ og kalender. «Automatisk» bruker WPML-oversettelsen av en konfigurert side hvis den finnes. |
| Mottakere | Endre e-postadresse og rekkefølge for Norge, Oslo og Trondheim. |
| Spørsmål og kalender | Legg inn godkjente synonymer koblet til publiserte FAQ-ID-er, test fraser og se siste vellykkede kildeinnlesing. |
| Søkestatistikk | Aktiver lokal måling, se antall, gjenkjente søkefraser og resultattyper, eller slett statistikken. Av som standard. |
| Medlemsprodukter | Angi skjemalenke, gyldighet, salgsperiode og bekreftelsesdato per produkt. Ordinært medlemskap viser år. UNG har egen regel. Sluttdato er første stengte dag i Oslo-tid. |

Standard for nye installasjoner er Güiro nederst til høyre, 16 px fra begge kanter, synlig for alle. Ved oppgradering beholdes tidligere valg. Du kan begrense synligheten til innloggede eller til administratorer med rettigheten `manage_options`. Ved begrenset synlighet får sider som viser assistenten private svar med `no-store`. Tøm sidecache etter innstillingsendringer og kontroller at eventuell CDN omgår cache for innloggede.

Figuren og teksten «Hjelp» utgjør én klikkbar kontroll. Plasseringen gjelder både mobil og datamaskin. Åpneren tar hensyn til skjermutskjæringer og WordPress-verktøylinjen og begrenser store avstander på små skjermer. Juster særlig den vertikale avstanden hvis nettstedet bruker en fast meny eller et samtykkebanner. Utvidelsen skriver åpneren én gang via `wp_footer` eller kortkoden `[salsanor_assistent]`.

Figuren er større fra 0.4.1 og vokser med nettleservinduets bredde. Ved vanlig tekststørrelse er lerretet 144–256 CSS-piksler høyt på datamaskin og 112 på mobil. Korte vinduer begrenser høyden ytterligere. Størrelsesinnstillingene skalerer denne grunnstørrelsen. I en åpen modal på liten skjerm begrenses figuren til høyst 120 px slik at det blir plass til innholdet. Rive tegnes med opptil dobbel pikseltetthet for skarpe kanter på høyoppløste skjermer.

Panelet åpnes som en snakkeboble ved figuren. Figuren ligger i samme dialoglag som boblen og er dermed synlig over bakgrunnsoverlegget. På smale skjermer ligger boblen over eller under figuren etter valgt hjørne. Med JavaScript aktivert bruker utvidelsen nettleserens `<dialog>` og flytter fokus til første hovedvalg. «Lukk», Escape og trykk på bakgrunnen lukker modalen og gir fokus tilbake til figuren. Uten JavaScript åpner en vanlig fragmentlenke en meny med de samme seks destinasjonene og en lukkelenke. Hjelp-teksten er også tilgjengelig ved bildefeil.

### WPML

Assistenten følger aktivt besøksspråk på bokmål, engelsk og spansk, inkludert WPML-koder som `no`, `nb`, `en-gb` og `es-ES`. Når WPML er deaktivert brukes WordPress-språket. Valgte sider slås opp med `wpml_object_id` og `wpml_permalink`. Hvis en engelsk eller spansk oversettelse mangler, kan den valgte norske siden brukes med språkmerke. Spanske nettadresser gjettes ikke. Uten valgte sider brukes de publiserte SalsaNor-adressene. REST-kall bruker samme nettsted som siden og sender den aktive språkkoden til WordPress og RegiNor.

Åpne innstillingssiden etter aktivering av **WPML String Translation**. Da registreres grensesnitttekstene under **SalsaNor-assistent**. Norske produktvilkår registreres også ved lagring. For engelsk og spansk brukes først et utfylt felt på dette språket i medlemsproduktet, deretter en oversettelse i String Translation. En norsk reservetekst merkes «In Norwegian». Endre e-post og påmeldingsadresse under riktig innstillingsfane.

### Kursdata og klikk

`src/courses.php` leser RegiNors offentlige katalog én gang per REST-kall. Detaljlenkene bruker RegiNors offentlige ruter eller den konfigurerte kursoversikten med gruppe-ID. Status og registreringsmål kommer fra kilden. Beregnede grenser utløser ny lesing i et åpent panel. Registreringslenker som RegiNor merker som LetsReg får eksisterende `data-rnl-letsreg`-attributt, slik at RegiNors eventuelle samtykkestyrte klikkmåling kan håndtere dem.

`GET /wp-json/salsanor-assistent/v1/courses` gir kort og filtervalg. Søkefrasen `q` sendes i JSON-kroppen til `POST` på samme rute, sammen med språk og eventuelle filtre i URL-en. `GET /wp-json/salsanor-assistent/v1/navigation` gir besøkernavigasjon og aktive medlemsprodukter. Begge svarene bruker `Cache-Control: no-store`.

## Rive-assistentene

Versjon 0.8.7 bruker Rive-eksport v1.18 i den lokale `assets/rive/SalsaNor-Assistants.riv`, med ti figurartboards og to sceneartboards. Valget under **Innstillinger → SalsaNor-assistent → Assistent** styrer hvilken som lastes. Runtime 2.55.1 og WASM følger pluginen; figuren trenger ingen ekstern CDN.

Alle ti figurer har ti sesongvalg med de manuelt justerte plasseringene fra Rive. PNG-grunnbilder og komplette WebP-sesongbilder følger de samme plasseringene.

Svings klavearm har fått sammenhengende rotasjonsnøkler og avrundede albueskjøter i 0.4.2. Den utilsiktede omdreiningen mellom slagene er fjernet; treffposisjoner og lydtiming er beholdt.

Assistenten animeres også mens Hjelp-panelet er lukket. Den blinker, følger pekeren og skifter tyngde; Sving svever siden den ikke har bein. Hvilesyklusen inneholder et vink og en kort spillefrase. Güiro bruker skraperen, Conga slår vekselvis på trommeskinnet, Campana bruker køllen, og Sving spiller på to clavepinner. Klikk på figuren utløser en stilisert piruett på 1,5 sekunder. Hjelp-knappen åpner fortsatt panelet. Figuren i panelhodet kan aktiveres med Enter eller mellomrom.

Ved redusert bevegelse brukes stillbildet med aktivt sesongtilbehør. Det samme bildet blir liggende til Rive er klar og vises ved lastefeil. Lukking stopper en eksternt startet spillebevegelse, men lar hvileanimasjonen fortsette. Animasjonen stanser når siden er skjult; ved navigering ryddes lerret, lyttere og Rive-instans bort. Den vanlige assistenten er stille. Lyd startes eksplisitt i rytmeorkesteret.

### Rytmeorkesteret

Orkestermodalen viser alle ti på en konsertscene med to nivåer i bredformat og tre nivåer på mobil. Den bruker Güiro Son, Son Clave (Sving), Tumbao (Conga), Complex Cowbell (Campana), Piano Montuno, Kontrabass Tumbao, Timbales Cáscara, Bongos Martillo, Maracas og Mikrofonens «1–2–3, 5–6–7». Mikrofonen starter dempet. Åpne den på én av disse måtene:

- Hold på figuren i omtrent ett sekund.
- Klikk fem ganger raskt på figuren.
- Bruk den diskrete noten ♪ nederst til høyre i hjelpepanelet. Den har tydelig tastaturfokus og større trykkfelt på berøringsskjerm.
- Tastatur: fokuser en kontroll i assistenten og trykk Alt + Shift + M.

Vanlig klikk på selve figuren behandles etter 350 ms uten nytt klikk, slik at den ikke flyttes midt i en serie på fem klikk. Hjelp-teksten åpner fortsatt panelet umiddelbart. Lukkeknappen og trykk på bakgrunnen lukker orkesteret og gir fokus tilbake. Escape lukker forklaringen først når den har fokus, ellers går det ut av fullskjerm eller lukker den vanlige modalen. Nettleseren kan prioritere Escape for å avslutte native fullskjerm.

Lyden starter først med «Spill sammen». Alle spiller fire sekunder / åtte slag ved 120 BPM. Hvert instrument kan dempes og tas med igjen uten å miste takten. Bevegelsen følger Web Audios utgangsklokke. Aktivt sesongtilbehør følger med inn i orkesteret. Lukking rydder bort lydkilder, AudioContext, lerreter og Rive-instanser. Skjult fane stopper lyd; ved retur starter den ikke automatisk. Redusert bevegelse gir stillestående figurer, mens besøkende fortsatt kan velge lyd.

`assets/orchestra/ensemble.json` definerer medlemmene, lydfilene og mønstrene. Modalen bygger innholdet fra denne listen, slik at flere figurer senere kan legges til med et kompatibelt artboard, plass i begge sceneoppsett og layoutmanifestet, reservebilder og en sløyfe med samme lengde/tempo. Lydene og Rive-runtime følger pluginen lokalt.

### Sesongtilbehør

Ti valg er tilgjengelige: vårblomst, solbriller, høstskjerf, nisselue, Halloween-hatt, nyttårshatt, påskeører, vinterlue, Rueda Congress-deltakermerke og 17. mai-rosett. Plassering og størrelse er tilpasset hver figur. Hender og instrumenter tegnes foran tilbehøret under spilling. De samme plasseringene finnes i de komplette WebP-sesongbildene, rendret fra samme Rive-eksport.

I 0.4.1 er hodeplagg og pryd forstørret og flyttet. Güiros hodeplagg sitter over håret; artboard og reservebilde har fått mer plass øverst slik at pynten ikke klippes. Congas hodeplagg står fortsatt til siden for spilleflaten.

Tilbehøret kan flyttes og skaleres i Rives Design-modus. Behold navn, hierarki og opacity-koblinger. Se [veiledningen for egne justeringer](../design/rive/README.md#redigere-props-selv-i-rive); ny eksport og rendering av reservebildene trengs før endringene vises i pluginen.

Hver sesong har avkryssing, startdato og sluttdato. Startdatoen er inkludert; sluttdatoen er første dag **uten** tilbehøret. Datoene gjelder fra midnatt i `Europe/Oslo`, inkluderer år og gjentas ikke automatisk. Eksempel: nisselue fra `2026-12-01` til `2027-01-07`. Ingen perioder er aktivert som standard. Aktive perioder kan ikke overlappe; ved feil beholdes tidligere sesonginnstillinger.

`GET` og `POST /wp-json/salsanor-assistent/v1/appearance` svarer med `enabled`, `figure`, `season`, størrelsene, `now` og neste `expires_at`, med `Cache-Control: no-store`. Nettleseren bruker POST og oppdaterer ved neste datogrense, senest hvert femte minutt og når en skjult side vises igjen. Dette korrigerer også gammelt figurvalg og størrelse i sidecache. En egen lokal tidsgrense fjerner kjent utløpt tilbehør selv når API-et ikke svarer. Ny sesong krever et vellykket svar. Global deaktivering kan skjule en allerede lastet assistent ved neste lesing; endret publikum eller aktivering på en side uten assistent krever fersk HTML. Uten JavaScript følger stillbildet datoen da HTML-en ble laget; sidecache må derfor utløpe eller tømmes ved sesongbytte for disse besøkende.

### Hendelser og videre integrasjon

Alle artboards har tilstandsmaskinen `Assistant` og ViewModel `SalsaNorAssistant`. Adapteren bruker data binding, ikke eldre state-machine-inputs. Full kontrakt og Rive-oppsett ligger i [design/rive/README.md](../design/rive/README.md) og [runtime-contract.json](../design/rive/runtime-contract.json).

Panelet sender `CustomEvent` på `#salsanor-assistent`:

| Hendelse | Virkning på figuren |
|---|---|
| `panel_opened` | Kort hilsen; figuren flyttes til panelhodet |
| `panel_closed` | Stopper eksternt aktivert spilling; figuren flyttes tilbake |
| `answer_shown` | Beholdt som integrasjonspunkt; ingen egen animasjon |
| `rhythm_started` | `playing = true`; kan sendes når en fremtidig Beat-spiller faktisk har startet lyd |
| `rhythm_stopped` | `playing = false` |

`rhythm_started` kan ha `{ instrument, program, bpm }`. For den vanlige, frittstående assistenten brukes bare start/stopp. Orkestermodalen har sin egen synkroniserte lydavspiller og sender ikke disse hendelsene til hjørnefiguren. Beat-avspilleren må selv stoppe egne lydkilder ved lukking, feil eller programbytte. Maskoten sender ikke påmeldinger eller meldinger.

## Verifisering

Releasen kan bygges direkte fra dette repoet med `npm ci` og `npm run build:release`. ZIP og SHA-256-fil legges i `dist/`. `npm run test:release-regressions` prøver fullskjermavbrytelse og dialognavn i en egen lokal testserver; `npm run test:release-build` kontrollerer pakkeutelatelser, versjonssperrer og reproduksjon i en midlertidig kopi. Se [gjennomgangen for 0.8.7](docs/releases/0.8.7.md) for testomfang, manuell godkjenning og begrensninger. Rive v1.18 kan redigeres videre fra `design/rive/SalsaNor-Orchestra-v1.18.rev`.

Fra repoets rot: `npm ci`, `npm run build:rive`, `npm run test:seasons` og `npm run test:rive`. Nettlesertesten starter sin egen lokale HTTP-server. Orkestertesten kjøres med `node tools/verify-orchestra.cjs` fra repoets rot, med forhåndsvisningsserveren på port 9417. Den dekker alle ti sesonger, 44 anslag, demping, alle åpnemåter, normal hjelp, fokus, lukking, mobil og redusert bevegelse. Kontaktgeometrien kontrolleres separat med `python3 tools/verify-audio-contact.py` via Rive MCP. Den bruker Chrome på macOS; sett `CHROMIUM` til en annen installert Chromium-binær ved behov. Testene krever ikke WordPress og endrer ingen nettside.

Rive-filen, data binding, musefølge, sesongbytter, figurvalg, redusert bevegelse, opprydding og lastefeil er prøvd i lokal Chrome. PHP-syntaks og dato-/overlappsregler er kontrollert. `node tools/verify-responsive.cjs` kontrollerer den faktiske åpneren ved sju vindusstørrelser fra 320 til 3840 CSS-piksler, pikseltetthet 1 og 2, alle hjørner, store kantavstander og notens tastatur-/berøringsbruk. Versjon 0.5.0 er prøvd i en isolert lokal WordPress-installasjon og er ikke installert på produksjon. Leveranse B har automatiserte PHP- og nettlesertester. Brukerens manuelle godkjenning av integrasjonene er dokumentert 4. desember 2026 i [stagingrapporten](docs/releases/0.8.7.md#manuell-godkjenning-rapportert-av-bruker). De eksisterende WordPress-testene nedenfor beholdes for denne kontrollen.


Kjør i en ny, lokal WordPress-installasjon med RegiNor Lite og aktivert assistent. `wp eval-file tests/seed.php` oppretter syntetiske kurs og skriver ut ID-en for en side med to forekomster av kortkoden. Sett testmiljøets språk til norsk. For gjentakbare grenser kan en midlertidig MU-plugin bruke følgende filtre i det lokale testmiljøet. Fjern den etter testen.

```php
add_filter('salsanor_assistent_now', static fn ($now) =>
    new DateTimeImmutable($_SERVER['HTTP_X_SA_TEST_CLOCK'] ?? '2026-12-01T12:00:00+01:00'));
add_filter('wpml_current_language', static fn ($lang) =>
    $_SERVER['HTTP_X_SA_TEST_LANG'] ?? 'nb');
```

Kjør `SALSA_SITE=http://127.0.0.1:9401 node tests/acceptance.cjs` fra pluginens katalog med `playwright-core` tilgjengelig via Node og Chromium på `/usr/bin/chromium` eller `CHROMIUM`. WordPress' emoji-CDN kan deaktiveres i den lokale testinstallasjonen for å isolere nettverksprøven. Testen utfører ingen påmeldinger.

`wp eval-file tests/wpml.php` prøver WPMLs kontrakter i den lokale installasjonen med simulerte språk, oversettelser og domener. Prøven dekker sidevelgere, manglende oversettelse, String Translation og språkbytte i begge REST-rutene. `tests/settings.cjs` logger inn i det lokale testmiljøet og prøver faner, lagring, alle fire hjørner og tilgang for gjest, abonnent og administrator. Kjør den på samme måte som nettlesertesten, med `SALSA_ADMIN_USER`, `SALSA_ADMIN_PASSWORD`, `SALSA_MEMBER_USER` og `SALSA_MEMBER_PASSWORD` for testkontoene. Sett `SALSA_TEST_SHORTCODE` til side-ID-en fra seed-skriptet for å teste gjentatt kortkode.

På staging prøver utvikler tre direkte lenker med og uten JavaScript, aktuelle kurstyper og RegiNors installerte rute- og statuskontrakt. Kontroller WordPress cache, Avada og WPML, dynamiske REST-svar, mobilmeny og samtykkebanner, og at eventuell klikkmåling respekterer samtykke. På norsk og engelsk bekrefter redaktør landingssider, mottakere, UNG-vilkår, salgsperioden for årsproduktet og gjeldende pris i innmeldingsskjemaet.

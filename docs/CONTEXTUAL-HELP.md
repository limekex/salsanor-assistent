# Sidebevisste handlinger og svar – 0.10.8

Implementerer [#4](https://github.com/limekex/salsanor-assistent/issues/4) på grunnlaget fra [#3](PAGE-CONTEXT.md). Dette er deterministisk hjelp med offentlige kilder, uten AI eller automatiske invitasjoner.

## Opplevelse

Når brukeren åpner assistenten, får inntil tre sidespesifikke valg hovedplassen. «Du ser på» med sidens emne ligger i en stripe i full bredde rett under topplinjen. De seks vanlige inngangene beholdes som mindre lenker under «Mer hjelp». Hjemmesøket skjules når relevant sidehjelp finnes, men en sen respons skjuler ikke et felt brukeren allerede skriver i.

Kontekststripen er felles for kursoversikt, kursdetalj, arrangement, FAQ, artikkel, medlemskap og relevant forsidehjelp. Den ligger i full bredde under topplinjen, utenfor den rullbare svardelen, også på mobil. Ukjent eller utelatt side viser ingen misvisende sidetittel. Søkeikonet til høyre åpner søk på hele nettstedet; i generell modus byttes det til et side-/tilbakeikon som gjenoppretter sidehjelpen. Begge har oversatt tilgjengelig navn, hjelpetekst og minst 44 × 44 px trykkflate. Ikonet beskriver neste handling og bruker ikke av/på-status. Lange sidetitler starter øverst i den rullbare stripen, slik at de første linjene ikke klippes bort.

Fra 0.10.7 normaliseres feltet ved oppstart også når eldre cached HTML plasserer «Om: …» inne i svardelen eller mangler prefiks og hjelpeelementer. Det samme feltet beholdes ved bytte mellom kurs, medlemskap, kontakt, FAQ, arrangementer og rytmespiller. Sidetittelen gjentas ikke som en løs overskrift i sidesvar. Et eget svar eller et kursnavn med nivå kan fortsatt ha en innholdsoverskrift som skiller seg fra sidekonteksten.

Fra 0.10.8 tømmes også det felles feltet når gyldigheten utløper etter et visningsbytte, eller når en ny kontekstkontroll bekrefter at siden ikke lenger er tilgjengelig. Den åpne visningen beholdes. På hjemvisningen kan en langsom oppfriskning hente nye valg etter utløp uten å beholde gammel sidetittel. Eldre oversettelser bruker en meningsfull reserveoverskrift for sidesvar og gjentar ikke søkeområdet i begge tekstlinjer.

Et konkret kurs-, arrangements- eller FAQ-svar vises uten søkefelt, emnevelger og generelle bunnlenker. Svartypen er en liten overskrift, mens emnet og fakta får størst plass. Ingen trekkspill brukes. «Spør om noe annet» åpner søk og flytter fokus dit; «Søk på hele nettstedet» åpner søk uten sideavgrensning. «Bruk denne siden» går tilbake til sidevalgene. Søkeområdet beholdes ved lukk/åpne på samme side og nullstilles ved side-/språkbytte.

Kurskortet viser faktisk kursnavn/nivå, periodens fra–til-datoer, påmeldingsfrist under perioden, neste/siste kurskveld og sted. Fristen følger den offentlige periodens `sales_until`, med en eventuell tidligere `effective_registration_until` fra kurset. Manglende datoer eller frist gjettes ikke. «Meld meg på nå» er hovedknapp ved åpen påmelding; venteliste beholder egen tekst. Stengt/fullt/avlyst/utløpt kurs får ingen påmeldingsknapp. Kildelenken er sekundær.

Ingen meny åpnes og intet fokus flyttes ved sideinnlasting. Etter et valgt spørsmål flyttes fokus til svarets overskrift. Lasteindikatoren bruker valgt knapp og en tilgjengelig statusmelding også når søk er skjult. Utløpte svar fjerner fakta og handlingslenker, men beholder muligheten til å spørre på nytt. Lyd krever fortsatt brukerens handling.

| Side | Valg og kilder |
|---|---|
| Kursoversikt | Finn mitt kurs / velg nivå åpner eksisterende kursfilter og nivåfelt. Nybegynnerkurs filtrerer den offentlige katalogen. Dette er ikke den kommende kursveilederen i #7. |
| Kursdetalj | Kursnavn/nivå, periode, frist, faktisk neste/siste kurskveld, sted/rom/adresse og påmeldingsstatus fra RegiNor. Påmelding eller venteliste vises bare når kilden tillater det; stengt, fullt, avlyst eller utløpt kurs får ingen slik handling. |
| Arrangement | Tid/sted for konkret TEC-forekomst. Avlyste/utløpte datoer får status og kildelenke, men ingen billettinvitasjon. Gjeldende handling leder til leverandørens forekomstside, eller RegiNors periodeside når TEC eies av den. Ingen billettadresse konstrueres. Redaksjonelt koblet FAQ/rytme prioriteres over den generelle kalenderknappen; ved begge koblinger finnes billettlenken under tid/sted. |
| FAQ/artikkel | Eksplisitt koblet oppfølgingsspørsmål og Beat-rytme. FAQ uten eksplisitt spørsmål kan bruke andre publiserte spørsmål i samme redaksjonelle emne. Ellers tilbys FAQ-søk på sidetittelen. |
| Medlemskap | Aktive konfigurerte produkter, deres faktiske medlemsår og godkjente vilkår. Norsk reservevilkår merkes med norsk språk. Datoen på datamaskinen brukes aldri som medlemsår. |
| Forside | Kommende kursoppstarter og kommende arrangementer gjennom de eksisterende ferske kurs-/kalenderfiltrene. |
| Ukjent/utelatt | Alle generelle innganger beholdes; ingen spesifikk identitet gjettes. |

«Når starter dette kurset?», «When does this course start?» og «¿Cuándo empieza este curso?» knyttes til offentlig periode + gruppe. Tilsvarende stedspørsmål om denne konserten bruker forekomsten. Manglende eller feil sidetype gir et kort valg av kurs/arrangement. Navn/nivå som står eksplisitt i spørsmålet går til søk på det emnet i stedet; flere treff presenteres som valg. Ved emnebytte beholdes «neste»-filteret, slik at pågående kurs ikke blir foreslått som neste oppstart. Språkreglene er avgrensede mønstre, ikke generell språkforståelse. Andre spørsmål bruker eksisterende FAQ-/kurs-/artikkelsøk.

## Nivåbeskrivelser

Under **Innstillinger → SalsaNor-assistent → Kursnivåer** samles nivåene fra RegiNor med stabil nivå-ID. Administrasjonen leser også redigerbare nivåer uten aktive offentlige kurs gjennom RegiNors rettighetskontrollerte repository. Gjeldende nivåbeskrivelse og dedupliserte kursvise forkunnskaper vises som redaksjonelt grunnlag, per språk. Ulike kurskrav slås ikke sammen til én automatisk tekst.

Hvert nivå har to valgfrie felt på norsk, engelsk og spansk: **Kort nivåbeskrivelse** og **Forkunnskaper og forventninger**, inntil 700 tegn hver. Lagrede tekster endrer bare assistenten. Tom beskrivelse bruker RegiNors `level_help`; tomme forkunnskaper bruker det aktuelle kursets `level`. En tekst på ett språk brukes ikke som redaksjonell reserve på et annet; kildetekst følger RegiNors egen WPML-oversettelse/reserve.

[Forberedte nivåtekster på nb/en/es](editorial/course-level-texts.md) bygger på SalsaNors offentlige RegiNor-nivåsider, kontrollert 7.–8. desember 2026. Utkastene gjelder beskrivelsesfeltet og bevarer kursvise forkunnskaper; de er ikke lagt inn eller aktivert automatisk.

«Om nivået» og nivåspørsmål om denne siden viser disse tekstene. Identiske tekster vises bare én gang. Ingen beskrivelse eller forkunnskaper gjettes ut fra nivånavnet. Manglende tekst gir en kort beskjed med vei til kursinformasjon. Lange kildetekster avkortes til maksimalt 1200 tegn per del, med ellipsis og beholdt kildelenke; HTML og kortkoder kjøres ikke. Påmeldingsstatus og knapper følger fortsatt den offentlige kilden.

Lagrede tilpasninger beholdes ved kildefeil, avpublisering og deaktivering av RegiNor. De eksponeres bare på et ferskt offentlig kurs med samme nivå-ID. Et annet nivå med likt navn arver aldri teksten. Manglende/trunkert skjemainnsending beholder tidligere tekster. Førstegangslagring tåler WordPress sin doble validering. En urørt tom rad som er fjernet fra RegiNor siden skjemaet ble åpnet, ignoreres uten å blokkere andre redigeringer. Nye tekster til en ukjent nivå-ID avvises fortsatt. Ingen lagrede kildekopier eller ny offentlig administrasjonsrute innføres.

## Redaksjonelle koblinger

Under **Innstillinger → SalsaNor-assistent → Sidekontekst** vises bare relevante felt:

| Sidetype | Felt etter sidetype og side-/innholds-ID |
|---|---|
| Forside, kursoversikt, medlemskap, kun generell hjelp | Ingen ekstra felt |
| Kursdetalj | Periode, gruppe, valgfritt FAQ-spørsmål og rytme. De to siste vises under «Om nivået». |
| Arrangementsforekomst | Konkret forekomst, valgfritt FAQ-spørsmål og rytme |
| FAQ, artikkel | Valgfritt FAQ-spørsmål og rytme |

Skjulte felt er deaktivert og utelates fra lagring/forhåndsvisning. Bytte frem og tilbake før lagring beholder verdiene i skjemaet; ved lagring fjernes verdier som den valgte typen ikke bruker. ID-søk viser fortsatt offentlige sider og innhold på tvers av innholdstyper.

En kobling kan få:

- **Koblet oppfølgingsspørsmål:** dynamisk søk på offentlig FAQ-ID/navn, også på kurskoblinger for nivåforklaring. Riktig oversettelse slås opp ved bruk; private/avpubliserte eller feil språk skjules.
- **Koblet rytme:** velges fra lokal Beat-katalog med maskin, instrument og programnøkkel. Åpne «Prøv en rytme» hvis katalogen ennå ikke er hentet. Ingen rytme gjettes fra artikkelteksten. Et utgått program erstattes ikke automatisk med et annet.

Koblinger arves etter samme oversettelsesregler som sidekonteksten. En vanlig publisert WordPress-side kan også settes til FAQ. Fra 0.10.1 kontrolleres konfigurerte ID-er direkte mot offentlig, språkspesifikk kanonisk adresse før det generelle URL-oppslaget. Dermed er de ikke avhengige av at temaets eller språkpluginens omvendte URL-oppslag fungerer. Ingen koblinger er valgt automatisk. Rytmen velges i widgetskjemaet; brukeren må selv åpne spilleren og starte lyden. Widgeten kontrollerer programmet mot aktuell XML ved åpning.

RegiNors konfigurerte offentlige WordPress-side og kursarkivet tilbyr samme kursvalg. Konkrete periode-/gruppeadresser beholder sin identitet selv med en kobling på oversiktssiden. Det samme gjelder daterte TEC-forekomster under en koblet hovedpost. «Kun generell hjelp» gjelder fortsatt også underliggende ruter. Kurs-/kalenderforslag starter med handlingens egne filtre, uten gamle søk, ukedager eller kategorier.

## API, levetid og personvern

`POST /context/help` under `salsanor-assistent/v1` tar JSON med `url`, `lang` og valgfritt `intent`: `overview`, `details`, `level`, `registration` eller `membership`. Andre felt avvises. Svaret inneholder validert `context`, `subject`, `facts`, `actions`, valgfri `headline`/`answer_title`/`status`/`source`/`message` samt `now`/`expires_at`. Meny/handlingsknapp og spørsmål revaliderer URL-en gjennom `resolve_page_context` og leser kildene igjen. Ingen innsendt gruppe-/forekomst-ID brukes som adgangsbillett.

`POST /ask` kan i generell søkemodus ta `context_url` i JSON-kroppen. FAQ-avgrenset søk ignorerer dette. Navngitte andre emner merkes `context_override`; visningen skifter da til søk på hele nettstedet. Statistikken følger eksisterende innstilling og filtrering. Bare søk måles, ikke automatiske menyoppslag; sideadresse, fakta og referanser lagres ikke i statistikken.

Alle REST-svar bruker eksisterende `no-store`-headere. Fakta lever i maksimalt 60 sekunder, kortere ved kildegrense, påmeldingsfrist, kurskveld eller arrangementsstart/-slutt. Utløpte fakta/lenker fjernes. Side-/språkbytte, skjult fane og bfcache forkaster gammel visning; sent nettverkssvar kan ikke gjeninnføre den. Oppslag har tidsavbrudd etter ti sekunder. Kilde-/formatfeil forkaster også delvis beregnet overskrift, status og kildelenke. Feil lar de vanlige inngangene stå tilgjengelige; fjernes en fokusert sidehandling, flyttes fokus til feilmeldingen. Ingen ny lagring i nettleseren.

## Innføring og kontroll

Versjon 0.10.6 bygges som installérbar ZIP med kontrollsum. Ingen Rive-/lydendring eller databasemigrering. For å utelate en side: bruk «Kun generell hjelp» i Sidekontekst. Tilbakeføring til 0.9.2 fjerner sidehjelpen, men beholder eksisterende innstillinger; følg cacheprosedyren i [CACHE.md](../CACHE.md).

Lokale tester dekker offentlige kilder, tre språk, eksplisitte andre kurs/arrangementer, kildefeil, null treff, utløp, avpublisering, tastatur, redusert bevegelse, stillfigur, mobil geometri og axe. Testene bruker faktisk isolert WordPress/TEC, med RegiNor/WPML-kontrakt-fixtures. Detaljmodellene i den brede nettlesertesten kommer fra PHP-testene. En separat test i 0.10.1 bruker ekte REST-svar for artikler på tre språk, inkludert brutt omvendt URL-oppslag og avpublisering; dette er ikke en påstand om ende-til-ende-kontroll mot ekte RegiNor.

Før bred aktivering gjenstår de åpne integrasjonskontrollene i #3, pluss disse nye forløpene på staging: gjest/innlogget bak LiteSpeed/Cloudflare, ekte RegiNor/TEC Pro og WPML-ruter, redaktørgodkjente koblinger, fysisk iOS/Android-tastatur og manuell VoiceOver/NVDA. Ikke kryss av disse ut fra fixture- eller axe-resultater alene.

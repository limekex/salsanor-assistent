# Sidebevisste invitasjoner – arbeidsplan for #6

Arbeid åpnet 11. desember 2026 på `feat/context-invitations`, fra merget 0.11.1 / `7927bc8092e63412b5b5d1e55c8edae1d3b7e62c`. [Issue #6](https://github.com/limekex/salsanor-assistent/issues/6) og [draft-PR #22](https://github.com/limekex/salsanor-assistent/pull/22) er fortsatt åpne. Innstillinger, servervalg og administratorforhåndsvisning er implementert på arbeidsgrenen. Besøksøkter, boble, undertrykking, bevegelsesvalg og invitasjonsmåling er ikke implementert. Ingen invitasjoner vises til besøkende, og ingen produksjonsinstallasjon eller ny release er utført.

## Implementert i første del

Under **Innstillinger → SalsaNor-assistent → Invitasjoner** finnes søkbare pilotmål, kondisjonelle kildefelt og tre budskapstyper. **Hjelp på siden** åpner sidehjelp når besøksdelen er implementert. **Visste du at …?** peker til en offentlig side. **Kommende aktivitet** henter start fra en RegiNor-gruppe/-periode eller en konkret TEC-forekomst og peker til gjeldende kildeside. Dette er en planlagt handling som vises som tekst i forhåndsvisningen; forhåndsvisningen åpner ikke et besøkspanel eller måler klikk.

| Regel | Nåværende kontrakt |
|---|---|
| Pilot | Av som standard. Hver side-ID og hver oversettelse må velges eksplisitt. Sidetype alene aktiverer aldri hele nettstedet. Ukjent/utelatt kontekst avvises. |
| Ventetid og frekvens | 45–3600 synlige sekunder; 1–3 invitasjoner per økt, standard 1. Verdiene valideres og returneres; økthåndtering gjenstår. |
| Omfang | Maksimalt 50 pilotsider og 30 budskap. 240 tegn per budskap, 60 på handlingsknappen. Ren tekst uten HTML. |
| Språk | Egen tekst og knappetekst per budskap på norsk, engelsk eller spansk. Ingen automatisk norsk reserve. En koblet WordPress-side kan bruke en eksplisitt WPML-oversettelse. |
| Tid | Påkrevd start/slutt i `Europe/Oslo`, inklusiv start og eksklusiv slutt. Ugyldig dato, manglende time om våren og gjentatt time om høsten avvises. År 2000–2099. |
| Overlapp | Tillatt. Høyeste prioritet 0–100 velges; stabil ID avgjør lik prioritet. Manglende kilde avvises før en annen godkjent melding vurderes. |
| Maler | Bare aktivitetsbudskap kan bruke `{date}` og `{days}`. Startdato og kalenderdager kommer fra kilden og beregnes i Oslo, også over midnatt/sommertid. Aktivitetsnavnet skrives redaksjonelt på valgt språk. Ingen automatisk oversettelse av RegiNor-titler. |
| Kilder | Leses på nytt ved hvert servervalg. Private/passordbeskyttede, avpubliserte, avlyste, utsatte, startet aktivitet og utløpt katalog gir ingen aktivitetsinvitasjon. Tilbakevendende TEC-serie uten konkret forekomst avvises. |
| Gyldighet | Maksimalt 60 sekunder, ytterligere begrenset av kontekst, kildens frist, planlagt grense, aktivitetsstart og neste Oslo-midnatt. Dette er et servergrunnlag; besøksklienten må fortsatt håndheve fristen og kontrollere ved handling. |
| Lagring | Én seksjon om gangen. Hele invitasjonsseksjonen beholdes ved valideringsfeil. Andre assistentinnstillinger endres ikke. |

`src/invitations.php` inneholder validering, utvelger med injisert klokke/kildeleser og adapterne. `src/invitation-settings.php` og `assets/invitation-settings.js` gir redigering og forhåndsvisning. `POST /invitations/preview` krever `manage_options` og WordPress REST-autentisering/nonce ved cookiebruk, godtar bare kjente felt og sender `no-store` for nettleser/CDN. Det finnes ingen offentlig invitasjonsrute eller besøksklient i denne delen.

Forhåndsvisningen bruker ulagrede budskap og valgt dato/side/språk, men gjeldende publiserte kilder og lagret sidekontekst. Alle kildeadaptere ser samme klokke; den gjenopprettes også ved feil. Innstillinger og statistikk endres ikke. Den forklarer avslag og konkurrerende budskap; den simulerer ikke besøksteller, tastatur, AppMenu eller orkester. Et gammelt forhåndsvisningssvar forkastes når redaktøren endrer feltene.

## Verifisering av første del – 11. desember 2026

- 89 PHP-kontroller i en disponibel WordPress-installasjon: standarder, ugyldige felt, stabil prioritering, start/slutt, begge sommertidsovergangene, midnatt, tre språk, sideutelatelse, avpublisering/passord, avlysning/utsettelse, kildefeil/utløp, seksjonslagring, REST-tilgang, cache-headere og forhåndsvisning uten måling/lagring.
- Chrome: faktisk Settings API-lagring, stabile ID-er, søkbare valg med piltaster/Enter, kondisjonelle kildefelt, tre språk, noncekrav, forkasting av forsinkede svar og fokus etter sletting. To axe-kontroller, på 1280 og 390 CSS-piksler, uten registrerte brudd. Ingen JavaScript-feil. Axe oppgir uavklarte `color-contrast`-punkter; ingen manuell kontrast-/skjermlesergodkjenning er gitt.
- 23 PHP-filer og den nye JavaScript-filen er syntakskontrollert; 41 eksisterende sesongkontroller er bestått.
- WordPress og TEC er faktiske lokale installasjoner. RegiNor/WPML bruker syntetiske kontrakter i serverprøven. Ekte RegiNor/WPML/TEC Pro, produksjonscache, fysisk mobil og VoiceOver/NVDA er ikke godkjent gjennom disse prøvene. Automatisk axe er ikke manuell tilgjengelighetsgodkjenning.

Tester: `tests/invitations.php`, `tests/invitations.cjs` og den gjenopprettbare `tests/invitations-fixture.php`. Kjør bare mot `/tmp/salsanor-phase-b-wp` med `tests/phase-b-fixture.php` midlertidig som MU-plugin. Nettlesertesten krever testkontoen i `/tmp/sa-phase-b-account.json`, lokal server på port 9418 og `php tests/invitations-fixture.php setup` før kjøring. Avslutt alltid med `php tests/invitations-fixture.php cleanup` og fjern MU-fixturen. Maskinlesbare resultater skrives under `verification/invitations/` (ikke versjonert). Denne kjøringens resultater er også samlet i [kontrollrapporten](invitations-checks.json).

## Første leveranse

Redaktøren skal kunne lage tre typer invitasjon: hjelp på siden, «Visste du at …?» og en kommende aktivitet knyttet til en offentlig kursgruppe, kursperiode eller konkret TEC-forekomst. Pilot er av som standard og krever eksplisitt valg av sider. Norsk, engelsk og spansk skal være likeverdige valg. Manglende oversettelse skal kunne forhåndsvises og må ikke kamufleres som innhold på valgt språk.

Besøkende får maksimalt én prioritert, avvisbar boble om gangen. Utgangspunktet er minst 45 sekunder med synlig side og én invitasjon per besøksøkt. Verken ventetid eller inaktivitet skal omtales som bevis på hjelpebehov. «Ikke nå» stopper flere invitasjoner i økten. «Slå av tips» lagrer et eksplisitt lokalt brukerønske og skal ha en synlig måte å slås på igjen.

Ingen automatisk lyd, modalåpning eller fokusflytting. Fokus i tekstfelt, pågående skjema, åpent assistentpanel, AppMenu eller orkester, skjult fane og utelatt side skal stoppe visning. Brukeren skal ha en egen kontroll for bevegelse og tips, også uten operativsystemets valg for redusert bevegelse.

## Kartlagt gjenbruk og nødvendige endringer

| Grunnlag | Gjenbruk / konkret endring |
|---|---|
| `src/context.php` | `resolve_page_context()` og `context_public_post()` er grunnlaget for offentlig kilde og sideidentitet. Utelatte/ukjente sider gir ingen invitasjon. |
| `src/context-help.php` | Gjenbruk validerte kurs-/arrangementsreferanser og handlingsmål; ikke hent dato eller påmeldingslenke fra gammel HTML. |
| `src/context-lookup.php`, `assets/context-lookup.js` | Bruk søkbare ID-/navnefelt og kondisjonelle felt som resten av administrasjonen. |
| `src/settings.php`, `src/navigation.php` | Egen innstillingsseksjon med av/på, pilotmål, budskap, språk, tidsrom, prioritet og frekvens. Lagre bare den aktuelle seksjonen. |
| `src/seasons.php`, `src/cache.php` | Gjenbruk Oslo-klokke og prinsippet om inklusiv start/eksklusiv slutt. Invitasjoner trenger egen overlapp/prioritering, ikke sesongenes generelle forbud mot overlapp. REST-svar må unntas cache og ha frist for gyldighet. |
| `assets/context.js`, `assets/bubble.js` | Følg rute, språk, gyldighet og synlig skjermareal. Invitasjonen er en egen liten visning ved figuren; den må ikke forveksles med hjelpemodalen. |
| `assets/shortcuts.js` | Dagens `sa-shortcuts-open` beskriver kjent AppMenu-status. Kontroller også at en meny åpnet utenfor assistenten undertrykker invitasjoner. |
| `assets/orchestra/modal.js` | Gjenbruk `orchestra_opened` / `orchestra_closed`. Åpning stopper en synlig eller ventende invitasjon. |
| `assets/mascot.js` | Automatisk pause ved skjult fane og redusert bevegelse finnes. En eksplisitt brukerinnstilling for pause må kobles til både oppstart og hendelser. |
| `assets/insights.js`, `src/insights.php` | Kategoriene for invitasjon finnes, men dagens klient krever åpen hjelpemodal. Legg til en avgrenset måleflyt for faktisk synlig invitasjon; ikke fjern synlighetskravet for alle hendelser. Adminforhåndsvisning må aldri måles. |

## Implementeringsrekkefølge

1. **Innstillinger og servervalg – implementert lokalt.** Valider budskapstyper, språk, tidsrom, mål og nødvendige kilde-ID-er. Utvelgeren prøves med styrt klokke: av/på, pilotmål, overlapp, prioritet og gyldig offentlig kilde.
2. **Forhåndsvisning – implementert lokalt.** Administrator velger side, språk og Oslo-tid og får enten den valgte invitasjonen eller en forståelig grunn til at den ikke kan vises. Tilgang og nonce kontrolleres. Ingen endring av besøksøkt, frekvens eller statistikk.
3. **Besøksøkt og undertrykking.** Definer og dokumenter øktens varighet og oppførsel på tvers av navigering, faner og bfcache. Lagre bare frekvens/avvisning/preferanser, uten analyseidentifikator. Samtidige faner må reservere visning konsistent. Hvis lagring eller koordinering ikke kan brukes pålitelig, skal automatiske invitasjoner utebli.
4. **Boble og handling.** Telleverket går bare mens siden er synlig og visning er tillatt. Hent ferskt servervalg rett før visning og valider kilden igjen ved handling. Stopp på utløp, avpublisering, avlysning, manglende kilde og endret rute/språk. Ikke bytt til et oppdiktet reservebudskap.
5. **Tilgjengelighet og måling.** Legg til tastaturbetjening, rolig annonsering, eksplisitt pause/skjul og gjenopptakelse. Visning/åpning/avvisning telles gjennom de avgrensede hendelsene fra #5, bare når statistikk er aktivert.

Nedtelling og lørdagsdato skal beregnes fra den faktiske kilden i Oslo-tid. Strukturerte fakta må holdes adskilt fra godkjent tekst, slik at feil/utløp ikke etterlater en tilsynelatende gyldig annonse. Maksimal frekvens og tidsgrenser valideres både i administrasjonen og ved visning.

## Kontroller før klar PR

- Styrt klokke ved start/slutt, Oslo-midnatt og begge sommertidsovergangene; avlysning/avpublisering og kildefeil mellom valg, visning og klikk.
- To faner, ny side, tilbake fra bfcache, skjult fane, avvist lagring og gjenstart: ingen gjentakelse etter «Ikke nå» og ingen gjenaktivering av «Slå av tips».
- Aktivt tekstfelt, pågående skjema, faktisk AppMenu og orkester undertrykker visning. Brukeren mister ikke fokus eller skjemainnhold.
- Tre språk, pilotavgrensning, overlapp og adminforhåndsvisning uten statistikk eller endret besøksøkt.
- Ekte mobiltastatur, stående/liggende visning, tastatur, VoiceOver og NVDA. Axe alene er ikke full godkjenning.
- Deaktivering, utløpt HTML bak cache og tilbakeføring dokumenteres. Ny ZIP skal ha kildekontroll, versjon og SHA-256.

Manuelle integrasjonsavvik fra #3 og leveransen av #5 beholdes synlige. Merge av #21 er godkjenning av kodeleveransen, ikke bevis på at de tidligere uutførte kontrollene er gjennomført. Ingen sjekk markeres bestått uten kontroll.

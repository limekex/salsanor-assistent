# Sidebevisste invitasjoner – #6

Testkandidat **0.12.4**, 11. desember 2026, på `feat/weighted-invitations`, endrer prioritet til vektet rotasjon. Release 0.12.3 er tidligere levert gjennom [PR #22](https://github.com/limekex/salsanor-assistent/pull/22). [Issue #6](https://github.com/limekex/salsanor-assistent/issues/6) beholder åpne manuelle akseptansepunkter. Denne testkandidaten er ikke merget, publisert som GitHub-release eller installert live.

## Oppførsel for besøkende

En liten snakkeboble vises ved figuren etter den valgte ventetiden. Figuren vinker én gang når boblen vises. Boblen har tre ikonknapper: ekstern lenke for påmelding/kildelenke (snakkeboble for hjelp), slumremåne for **Ikke nå** og overstrøket bjelle for **Slå av tips**. Knappene har skjermlesernavn, forklarende tittel, synlig fokus og minst 44 × 44 CSS-piksler trykkflate. Den åpner ikke hjelpemodalen, flytter ikke fokus og spiller ikke lyd automatisk. Vanlig klikk på assistenten åpner fortsatt hjelpen. Bruk av hjelpen eller orkesteret stopper videre invitasjoner på dokumentet og i besøksøkten.

Boblen bruker en rolig statusannonsering, vanlige tastaturbetjente knapper og synlig fokus. Escape gir samme pause som «Ikke nå». Når en fokusert boble lukkes eller utløper, går fokus tilbake til assistentknappen dersom siden er aktiv og ingen annen dialog/meny overtar. Påmeldingsknappen beholder tastaturfokus under kontrollen; gjentatte aktiveringer ignoreres mens den venter. Bekreftelser for brukerpreferanser ligger inne i hjelpedialogen. Pause/gjenoppta **figurens** bevegelser og slå tips på/av finnes i hjelpedialogens startvisning. Orkesteret beholder sin egen bevegelsespause. Operativsystemets reduserte bevegelse overstyrer vinkingen. En forsinket Rive-innlasting kan ikke vinke for en boble som allerede er borte.

Fokus i tekstfelt, redigert skjema, åpen dialog/AppMenu/orkester, skjult eller ufokusert fane og utelatt side hindrer visning. Ventetiden starter på nytt etter slike hindringer. Inaktivitet tolkes ikke som bevis på hjelpebehov.

## Innstillinger og anbefalte startverdier

Alle grensene gjelder samtidig og kan finjusteres i **Innstillinger → SalsaNor-assistent → Invitasjoner**.

| Innstilling | Standard | Tillatt |
|---|---:|---:|
| Synlig ventetid | 45 sekunder | 1–3600 |
| Maksimum per økt | 1 | 1–3 |
| Mellom invitasjoner, også nye besøk | 24 timer | 1–720 |
| Maksimum i rullerende sju dager | 2 | 1–7 |
| Før samme budskap kan gjentas | 30 dager | 1–180 |
| Pause etter «Ikke nå» | 7 dager | 1–180 |
| Automatisk lukking | 20 sekunder | 10–60 |
| Boblehøyde på assistenten | 60 % | 0–100 % |

Boblehøyden måles oppover fra bunnen av selve figuren: 0 % er nederst, 50 % er midten og 100 % er toppen. Standard 60 % plasserer boblesenteret litt over midten. Hjelp-pillen inngår ikke i målingen. Boblen holdes innenfor synlig skjerm og flyttes over/under figuren når det er for smalt til sideplassering.

Ventetiden kan for eksempel settes til 10 sekunder. Klienten henter ferskt innhold ved den valgte fristen, uten å vente på neste ordinære pollingintervall. Åpne menyer/skjemaer og besøksgrenser gjelder fortsatt.

Seksjoner og felt har infoikon med forklaring på norsk, engelsk og spansk. Hjelpen vises ved hover, tastaturfokus eller trykk. Pekeren kan flyttes inn over teksten, og et klikk i forklaringen holder den åpen. Ved scrolling følger boksen sitt infoikon så lenge ikonet er synlig. Escape, nytt trykk, Tab videre eller klikk utenfor lukker. Skjermlesere får forklaringen knyttet til feltet. Trykkflater er minst 44 px på berøringsskjermer.

Økten utløper etter 30 minutter uten at en tillatt, aktiv side vedlikeholder den. «Ikke nå» avslutter også invitasjoner i økten. «Slå av tips» varer til besøkende eksplisitt slår dem på igjen. Gjenaktivering nullstiller ikke avvisning eller frekvensgrenser. Automatisk lukking pauses ved hover/fokus, men offentlig kildes gyldighetsfrist gjelder fortsatt.

Bare budskap-ID, lokale visningstidspunkter, rotasjonsvekter/-poeng, tellere, avvisning og preferanser lagres i nettleseren; ingen besøksidentifikator, URL, søkefrase eller språkprofil. Samme origin deler historikk på tvers av sider og faner. `localStorage` og Web Locks brukes til atomisk reservasjon før visning. Hvis lagring eller koordinering svikter, vises ingen automatiske tips. Visningshistorikken begrenses og slettes etter maksimalt 180 dager ved neste bruk. Rotasjonstilstanden har høyst 30 budskap og erstattes når utvalget/vektene endres; den nullstilles ved sletting av nettleserdata. Preferanser varer til de endres/slettes. Andre enheter, nettlesere og separate språkdomener deler ikke grensene; slettet nettleserlagring nullstiller dem.

## Redaksjonelt oppsett

Piloten er **av som standard**. Velg hver pilotside og oversettelse eksplisitt. Lag maksimalt 30 budskap og 50 pilotmål. Feltene er søkbare etter ID/navn og viser bare relevante kildevalg.

- **Hjelp på siden:** åpner sidehjelpen når besøkende trykker handlingen.
- **Visste du at …?:** godkjent tekst med lenke til en offentlig side.
- **Kommende aktivitet:** dato fra en offentlig RegiNor-gruppe/-periode eller konkret TEC-forekomst. For en kursgruppe velges kursinfo eller direkte påmelding. Direkte påmelding vises bare ved åpen påmelding og gyldig HTTPS-lenke; full/stengt/venteliste gir ingen slik invitasjon. En periode åpner periodeoversikten, hvor brukeren velger kurs.

Eksempel på aktivitetsbudskap: **«Visste du at ny kursrekke starter om bare {days} dager?»** med **«Meld deg på nå»** som knappetekst. Velg riktig kursgruppe og handlingen **Meld meg på** for direkte påmelding. `{date}` gir kildens dato; `{days}` gir kalenderdager til oppstart i Oslo. Navnet på aktiviteten skrives av redaktøren. Ikke lov påmelding i teksten hvis valgt handling bare viser generell informasjon.

Hvert budskap har stabil ID, eget språk (norsk/engelsk/spansk), ren tekst på maks. 240 tegn, knappetekst på maks. 60 tegn, mål, Oslo-tidsrom og prioritet 0–100. Prioritet er visningsvekt: alle gyldige budskap deltar. Verdiene 100, 50 og 25 gir omtrent fire, to og én visning per sju visninger når de samme budskapene er tilgjengelige hele tiden. Lik vekt gir lik andel. Null behandles som minstevekt 1; avkryssingen deaktiverer budskapet. Ingen automatisk oversettelse eller norsk reserve. Start er inklusiv, slutt eksklusiv. Ikke-eksisterende eller tvetydige klokkeslett ved sommertid avvises. Bare aktivitetsbudskap kan bruke `{date}`/`{days}`.

Før utvalg fjernes budskap som er vist i økten eller fortsatt er i gjentakelsespause. De øvrige bruker jevn vektet rotasjon. Startpunktet varieres, slik at også nye nettlesere får førstevisninger fordelt etter vekt. Rotasjon, besøkskvote og synlig budskap reserveres atomisk under samme lås og lagres lokalt før visning. Forespørsler som avbrytes før visning flytter ikke rotasjonen. Endret kandidatsett eller vekt starter en tilpasset rotasjon; rekkefølgen i serversvaret gjør ikke det.

Alle eksisterende pauser gjelder først. En lang gjentakelsespause, for eksempel standard 30 dager, kan gjøre fordelingen per besøkende jevnere enn vektene tilsier. Vektene øker ikke totalantallet invitasjoner. Dette er fordeling per nettleser med vektet førstevalg på tvers av nye besøkende, uten noen sentral besøksidentifikator.

Administrator kan forhåndsvise ulagrede budskap mot publiserte kilder, valgt side, språk og klokke. Forhåndsvisningen viser alle gyldige budskap med vekt og prosentandel når alle kan vises. Den lagrer ikke innstillinger, besøksdata eller måling og simulerer ikke besøkshistorikken. Hele seksjonen beholdes ved ugyldig lagring.

## Kilder, cache og handlinger

Offentlig `POST /invitations` godtar bare URL, språk og eventuelt budskap-ID. Serveren bestemmer tid, publisert kilde, mål og tekst, og returnerer alle gyldige alternativer med effektive vekter. Klienten fordeler bare blant disse. Det eldre enkeltfeltet beholdes for kompatibilitet; ved handling avgrenses listen til den valgte ID-en. Ingen klienthistorikk eller klientvalgt konfigurasjon godtas. Svar har `no-store` for nettleser/CDN og høyst 60 sekunders gyldighet, kortere ved kildefrist, planlagt grense, oppstart eller Oslo-midnatt. Gyldigheten måles med både monoton klokke og veggklokke, slik at maskinhvile ikke forlenger en gammel frist. Klienten henter et ferskt svar før visning og kontrollerer samme ID og innholdsrevisjon igjen ved handling. Endret eller avpublisert kilde, avlyst/utsatt/startet aktivitet, utløpt katalog eller feil gir ingen gammel handling.

Invitasjonsmåling følger eksisterende valg for søkestatistikk: synlig boble, åpning og avvisningskategori. Målingen sender ikke budskapstekst, budskap-ID eller besøks-ID. Serveren kontrollerer offentlig side og aktiv pilot. Adminforhåndsvisning måles aldri.

## Verifisering og gjenstående akseptanse

Se [kontroll av vektet rotasjon i 0.12.4](invitations-weighted-checks.json), [releasekontroll og review i 0.12.3](invitations-release-checks.json), [kontroller av timing, plassering og hjelpetekster i 0.12.2](invitations-ui-checks.json), [grunnkontrollene fra 0.12.0](invitations-checks.json) og [review med før/etter-kontroll i 0.12.1](invitations-review-checks.json) for utførte kontroller og presise begrensninger. Testene dekker servervalg, tidsgrenser, publisering, påmelding, lagring, besøksgrenser, lokalt WordPress-admin og besøksklienten i Chrome. Rive-hendelser og runtime-kilder er modellert i klientprøven. En separat lokal prøve med faktisk WordPress-kilde og Rive-fil viste boblen med én aktiv figur og lukket hjelpemodal, uten JavaScript-feil; kontrollbildet er inspisert. Automatisk axe og en smal nettleserbredde er ikke manuell skjermleser-/mobilgodkjenning.

Åpne kontroller: faktisk RegiNor/WPML/Avada/TEC Pro på staging, LiteSpeed/Cloudflare, ekte AppMenu, fysisk iOS/Android med skjermtastatur, faktisk bfcache og VoiceOver/NVDA. Visuell Rive-kontroll av vink ved automatisk boble gjenstår. Tidligere uutførte kontroller fra #3/#5 videreføres; ingen markeres bestått uten kontroll.

Kjør bare mot disponibel `/tmp/salsanor-phase-b-wp`, med `tests/phase-b-fixture.php` midlertidig som MU-plugin. `tests/invitations.php` bruker faktisk WordPress/TEC og modellerte RegiNor/WPML-kontrakter. `node tests/invitation-history.mjs` trenger ingen WordPress. For nettleserprøvene: `php tests/invitations-fixture.php setup`, så `node tests/invitations.cjs` og `node tests/invitations-runtime.cjs` i rekkefølge. Avslutt med `php tests/invitations-fixture.php cleanup` og fjern MU-fixturen. Ikke kjør tester som endrer WordPress-innstillinger samtidig med nettleserprøver. Testkonto fra `/tmp/sa-phase-b-account.json`; port 9418. Den isolerte nettleserprøven `node tests/invitations-review.cjs` trenger ikke WordPress og dekker feilene rettet i 0.12.1.

## Deaktivering og tilbakeføring

Slå av invitasjonspiloten og lagre. Ingen nye tips velges; en allerede synlig boble forsvinner senest ved sin gyldighetsfrist, og handlingen kontrolleres på nytt. Deaktivering av hele assistenten stopper klienten når den mottar fersk utseendestatus; allerede lastet HTML kan ellers ligge igjen til neste sjekk/sidevisning. Tøm sidecache ved pluginbytte som beskrevet i [cacheveiledningen](../CACHE.md).

Tilbakeføring: ta vare på eksisterende innstillinger og forrige ZIP, slå av piloten, installer forrige **0.11.1** og tøm LiteSpeed/Cloudflare. Ny funksjon er bak egen av/på og krever ingen databasemigrasjon. Lokale preferanser/frekvensdata kan bli liggende uten å brukes av den gamle versjonen. Ny test-ZIP er versjonert og har separat SHA-256-fil; bygging er ikke produksjonsinstallasjon.

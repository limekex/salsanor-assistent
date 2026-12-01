# SalsaNor-assistent

WordPress-utvidelse for salsanor.no. Leveranse A gir besøkende kurs med RegiNor-status, ordinært medlemskap og UNG, samt kontakt til Norge, Oslo og Trondheim. Panelet vises på bokmål eller engelsk. De tre inngangene peker direkte til de publiserte sidene når JavaScript er av.

## Installering

Krever WordPress 6.8 og PHP 8.2 eller nyere. Last opp utgivelsens `salsanor-assistent-v0.2.0.zip` under **Utvidelser → Legg til ny → Last opp utvidelse**. Ved oppgradering velger du å erstatte den installerte versjonen. Utvidelsen leser eksisterende innstillinger fra samme alternativ i WordPress.

RegiNor Lite leverer kursresultatene. Ved feil kan besøkende gå videre til kursoversikten eller kontakt. Testversjonen av RegiNor Lite er 0.1.34, commit `206d103f210a82f3a49fff743422e5e818049aa9`.

## Innstillinger

Åpne **Innstillinger → SalsaNor-assistent**. Hver fane har sin egen lagreknapp.

| Fane | Hva du kan endre |
|---|---|
| Assistent | Slå assistenten av eller på, velg hvem som ser den, og velg Güiro, Sving, Conga eller Campana. Velg ett av fire hjørner og avstand i piksler fra begge kanter. |
| Sider og språk | Velg norsk og engelsk side for kurs, medlemskap og kontakt. «Automatisk» bruker WPML-oversettelsen av siden i den andre kolonnen hvis den finnes. |
| Mottakere | Endre e-postadresse og rekkefølge for Norge, Oslo og Trondheim. |
| Medlemsprodukter | Angi skjemalenke, gyldighet, salgsperiode og bekreftelsesdato per produkt. Ordinært medlemskap viser år. UNG har egen regel. Sluttdato er første stengte dag i Oslo-tid. |

Standard for nye installasjoner er Güiro nederst til høyre, 16 px fra begge kanter, synlig for alle. Ved oppgradering beholdes tidligere valg. Du kan begrense synligheten til innloggede eller til administratorer med rettigheten `manage_options`. Ved begrenset synlighet får sider som viser assistenten private svar med `no-store`. Tøm sidecache etter innstillingsendringer og kontroller at eventuell CDN omgår cache for innloggede.

Figuren og teksten «Hjelp» utgjør én klikkbar kontroll. Plasseringen gjelder både mobil og datamaskin. Åpneren tar hensyn til skjermutskjæringer og WordPress-verktøylinjen og begrenser store avstander på små skjermer. Juster særlig den vertikale avstanden hvis nettstedet bruker en fast meny eller et samtykkebanner. Utvidelsen skriver åpneren én gang via `wp_footer` eller kortkoden `[salsanor_assistent]`.

På mobil åpnes en modal nederst på skjermen. På større skjermer ligger den midtstilt. Med JavaScript aktivert bruker utvidelsen nettleserens `<dialog>` og flytter fokus til første hovedvalg. «Lukk», Escape og trykk på bakgrunnen lukker modalen og gir fokus tilbake til figuren. Uten JavaScript åpner en vanlig fragmentlenke en meny med de samme tre destinasjonene og en lukkelenke. Hjelp-teksten er også tilgjengelig ved bildefeil.

### WPML

Assistenten følger aktivt besøksspråk på bokmål og engelsk, inkludert WPML-koder som `no`, `nb` og `en-gb`. Når WPML er deaktivert brukes WordPress-språket. Valgte sider slås opp med `wpml_object_id` og `wpml_permalink`. Hvis en engelsk oversettelse mangler, kan den valgte norske siden brukes med merket «In Norwegian». Uten valgte sider brukes de publiserte SalsaNor-adressene. REST-kall bruker samme nettsted som siden og sender den aktive språkkoden til WordPress og RegiNor.

Åpne innstillingssiden etter aktivering av **WPML String Translation**. Da registreres grensesnitttekstene under **SalsaNor-assistent**. Norske produktvilkår registreres også ved lagring. For engelsk brukes først et utfylt engelsk felt i medlemsproduktet, deretter en oversettelse i String Translation. En norsk reservetekst merkes «In Norwegian». Endre e-post og påmeldingsadresse under riktig innstillingsfane.

### Kursdata og klikk

`src/courses.php` leser RegiNors offentlige katalog én gang per REST-kall. Detaljlenkene bruker RegiNors offentlige ruter eller den konfigurerte kursoversikten med gruppe-ID. Status og registreringsmål kommer fra kilden. Beregnede grenser utløser ny lesing i et åpent panel. Registreringslenker som RegiNor merker som LetsReg får eksisterende `data-rnl-letsreg`-attributt, slik at RegiNors eventuelle samtykkestyrte klikkmåling kan håndtere dem.

`GET /wp-json/salsanor-assistent/v1/courses` gir kort og filtervalg. Søkefrasen `q` sendes i JSON-kroppen til `POST` på samme rute, sammen med språk og eventuelle filtre i URL-en. `GET /wp-json/salsanor-assistent/v1/navigation` gir besøkernavigasjon og aktive medlemsprodukter. Begge svarene bruker `Cache-Control: no-store`.

## Koble til en Rive-figur

1. Legg riggen i **`assets/rive/Guiro.riv`** og adapteren i **`assets/rive/adapter.js`**. Bruk `new URL('./Guiro.riv', import.meta.url)` inne i adapteren. Adapterens `host.dataset.figure` er én av `Guiro`, `Sving`, `Conga` og `Campana`. Koble hver figur til sin egen lokale fil etter hvert.
2. Sett **`loadAnimatedAdapter` øverst i `assets/mascot.js`** til `() => import('./rive/adapter.js')`. Rive-runtime, WASM og rigg lastes av adapteren etter åpning. Ved redusert bevegelse hoppes innlastingen over. Stillbildet ligger under adapteren til riggen er klar og vises ved feil.
3. Eksporter `async function mount(host, { signal, sound })`. Legg inn et lerret ved siden av bildet og returner `{ handle(type, detail), destroy(), setSound(enabled) }` når riggen er klar. `setSound` er valgfri. `sound` starter som `false` for hver åpning. Bekreft at aktuell rigg er ferdig lastet før funksjonen returnerer. Rydd opp og avvis hvis riggen feiler eller `signal` avbrytes under innlasting.
4. Koble `handle` til riggens faktiske tilstandsmaskin. Bruk en hilsen-utløser for `panel_opened`, en eventuell kort reaksjon for `answer_shown` og én boolsk inngang for rytmebevegelse. Sett inngangen til `true` ved `rhythm_started` og `false` ved `rhythm_stopped`. La `setSound(false)` stoppe maskotens aktive lyder og eventuelle planlagte lyder. Kun maskotens egne lydobjekter eller lydkanal skal styres av denne knappen.
5. Gjør `destroy()` synkron og trygg å kalle flere ganger. Avregistrer lyttere og tidtakere, sett rytmeinngangen til `false`, stopp animasjonen, kjør Rive-objektets opprydding, stopp og koble fra maskotens lydkilder og fjern lerretet. `assets/mascot.js` avbryter innlasting og kaller `destroy()` ved lukking eller når redusert bevegelse aktiveres.

Den samme figuren flyttes fra Hjelp-knappen til modalens toppfelt ved åpning og tilbake etter opprydding ved lukking. Panelet sender `CustomEvent` på `#salsanor-assistent`. Bruk lyttere på det elementet. Lenker og svar oppdateres uten å vente på adapteren.

| Hendelse | Når den sendes | `detail` |
|---|---|---|
| `panel_opened` | Panelet åpnes | `{}` |
| `answer_shown` | Innhold i en visning er presentert | `{ view }` |
| `panel_closed` | Panelet lukkes, også med Escape | `{}` |
| `rhythm_started` | Senere Beat-integrasjon har bekreftet at lyden spiller | `{ instrument, program, bpm }` |
| `rhythm_stopped` | Senere Beat-integrasjon har stoppet en aktiv rytme | `{}` |

I Beat-integrasjonen sender avspilleren `rhythm_started` fra bekreftet avspilling (for eksempel etter at lyden har startet i spillerens egen Play-flyt). Klikk, valg av program og åpning av spiller er egne handlinger. Ved Stopp, bytte, feil eller lukking må Beat stoppe egne kilder eller fjerne spillerens iframe og rapportere stopp dersom en rytme var aktiv. Maskotens lydvalg påvirker kun maskoten. Første versjon har fire lokale PNG-er og bruker Güiro som standard. Güiro-PNG er eksportert fra den vedlagte vektorgrafikken.

## Verifisering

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

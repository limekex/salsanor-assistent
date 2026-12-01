# SalsaNor-assistent

WordPress-utvidelse for salsanor.no. Leveranse A gir besøkende kurs med RegiNor-status, ordinært medlemskap og UNG, samt kontakt til Norge, Oslo og Trondheim. Panelet vises på bokmål eller engelsk. De tre inngangene peker direkte til de publiserte sidene når JavaScript er av.

## Installering

Krever WordPress 6.8 og PHP 8.2. Legg katalogen `salsanor-assistent` under `wp-content/plugins/` og aktiver utvidelsen. RegiNor Lite sørger for kursresultatene. Ved fravær eller feil vises kursoversikten og kontakt som reservevalg. Den inspiserte RegiNor-versjonen er 0.1.34, commit `206d103f210a82f3a49fff743422e5e818049aa9`.

Under **Innstillinger → SalsaNor-assistent** kan administrator velge landingssider, figur, salgsperioder og kontaktmottakere. La engelsk side stå på Standard for automatisk WPML-oppslag fra en valgt norsk side. Dersom oppslaget mangler og den norske siden brukes, merkes lenken «In Norwegian». Hovedlenkene bruker stabile publiserte sider. Medlemsmål hentes ved åpning av medlemsvisningen, med eksklusiv sluttdato i Oslo-tid og synlig år for ordinære produkter. Redaktør vedlikeholder UNG-vilkårene og bekreftelsesdatoen separat. Gjeldende pris vises i registreringsskjemaet.

Panelet kommer fra `wp_footer`. Plasser `[salsanor_assistent]` i Avada for å styre plasseringen i dokumentet. På mobil ligger åpneren i sideflyten, så en kortkode kan plassere den høyere på siden.

Under **Assistent og synlighet** velger du aktiv figur og hvem som ser panelet. Valgene er alle besøkende, kun innloggede brukere og kun administratorer (WordPress-rettigheten `manage_options`). Av/på-bryteren styrer begge plasseringene. Ved begrenset synlighet får sider som viser panelet private svar med `no-store`. Sørg for at eventuell sidecache og CDN omgås for innloggede, og tøm cachede sider når du endrer synlighet, aktiv figur, plassering, språk eller hovedlenker.

### Kursdata og klikk

`src/courses.php` leser RegiNors offentlige katalog én gang per REST-kall. Detaljlenkene bruker RegiNors offentlige ruter eller den konfigurerte kursoversikten med gruppe-ID. Status og registreringsmål kommer fra kilden. Beregnede grenser utløser ny lesing i et åpent panel. Registreringslenker som RegiNor merker som LetsReg får eksisterende `data-rnl-letsreg`-attributt, slik at RegiNors eventuelle samtykkestyrte klikkmåling kan håndtere dem.

`GET /wp-json/salsanor-assistent/v1/courses` gir kort og filtervalg. Søkefrasen `q` sendes i JSON-kroppen til `POST` på samme rute, sammen med språk og eventuelle filtre i URL-en. `GET /wp-json/salsanor-assistent/v1/navigation` gir besøkernavigasjon og aktive medlemsprodukter. Begge svarene bruker `Cache-Control: no-store`.

## Koble til en Rive-figur

1. Legg riggen i **`assets/rive/Guiro.riv`** og adapteren i **`assets/rive/adapter.js`**. Bruk `new URL('./Guiro.riv', import.meta.url)` inne i adapteren. Adapterens `host.dataset.figure` er én av `Guiro`, `Sving`, `Conga` og `Campana`. Koble hver figur til sin egen lokale fil etter hvert.
2. Sett **`loadAnimatedAdapter` øverst i `assets/mascot.js`** til `() => import('./rive/adapter.js')`. Rive-runtime, WASM og rigg lastes av adapteren etter åpning. Ved redusert bevegelse hoppes innlastingen over. Stillbildet ligger under adapteren til riggen er klar og vises ved feil.
3. Eksporter `async function mount(host, { signal, sound })`. Legg inn et lerret ved siden av bildet og returner `{ handle(type, detail), destroy(), setSound(enabled) }` når riggen er klar. `setSound` er valgfri. `sound` starter som `false` for hver åpning. Bekreft at aktuell rigg er ferdig lastet før funksjonen returnerer. Rydd opp og avvis hvis riggen feiler eller `signal` avbrytes under innlasting.
4. Koble `handle` til riggens faktiske tilstandsmaskin. Bruk en hilsen-utløser for `panel_opened`, en eventuell kort reaksjon for `answer_shown` og én boolsk inngang for rytmebevegelse. Sett inngangen til `true` ved `rhythm_started` og `false` ved `rhythm_stopped`. La `setSound(false)` stoppe maskotens aktive lyder og eventuelle planlagte lyder. Kun maskotens egne lydobjekter eller lydkanal skal styres av denne knappen.
5. Gjør `destroy()` synkron og trygg å kalle flere ganger. Avregistrer lyttere og tidtakere, sett rytmeinngangen til `false`, stopp animasjonen, kjør Rive-objektets opprydding, stopp og koble fra maskotens lydkilder og fjern lerretet. `assets/mascot.js` avbryter innlasting og kaller `destroy()` ved lukking eller når redusert bevegelse aktiveres.

Panelet sender `CustomEvent` på `#salsanor-assistent`. Bruk lyttere på det elementet. Lenker og svar oppdateres uten å vente på adapteren.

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

På staging prøver utvikler tre direkte lenker med og uten JavaScript, aktuelle kurstyper og RegiNors installerte rute- og statuskontrakt. Kontroller WordPress cache, Avada og WPML, dynamiske REST-svar, mobilmeny og samtykkebanner, og at eventuell klikkmåling respekterer samtykke. På norsk og engelsk bekrefter redaktør landingssider, mottakere, UNG-vilkår, salgsperioden for årsproduktet og gjeldende pris i innmeldingsskjemaet.

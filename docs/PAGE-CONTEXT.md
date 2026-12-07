# Offentlig sidekontekst – kontrakt 1

Implementert i testversjon 0.9.0 for [#3](https://github.com/limekex/salsanor-assistent/issues/3). Dette er identitetsgrunnlaget for #4. Fra 0.10.0 brukes det av [sidehjelpen](CONTEXTUAL-HELP.md), som revaliderer kildene før menyvalg og svar. Det brukes ingen AI.

## Oppslag og tillitsgrense

`POST /wp-json/salsanor-assistent/v1/context` tar bare JSON med `url` (maks 2048 tegn) og `lang` (nb/no, en eller es, eventuelt installasjonens språkvariant). Ingen klientreferanser, kurs-ID-er utenfor URL-en eller ferdig kontekst aksepteres i kroppen. Oppslaget er offentlig og svarer kun med publiserte referanser. Administrators innlogging gir ikke tilgang til private objekter her.

```json
{"url":"https://www.example.org/kurs/?rnl_period=22&rnl_course=202","lang":"nb"}
```

Serveren bytter til WPMLs aktuelle språk, validerer samme språkdomene/protokoll/port og slår opp offentlige objekter. Den henter ingen vilkårlig nettadresse. Kurs går via RegiNors offentlige `Catalog` med gjeldende klokke; pene ruter via `PublicRoutes::url/resolve` og `PublicSite::pageId`. Detaljer krever én entydig gruppe i riktig publisert periode. Like titler påvirker ikke identiteten.

TEC bruker `Tribe__Events__Rewrite::parse_request` og repository med `where_args`, språk, publisert/ikke-skjult og eventuell konkret `eventDate`. Forekomstens kanoniske permalink må samsvare med adressen. Dekorerte forekomster beholder både virtuell forekomst-ID og normalisert WordPress-event-ID. Et gjentakende hovedobjekt godtas ikke som en manuelt konfigurert forekomst. Tvetydige eller manglende treff gir `unknown`.

FAQ er offentlige `avada_faq`, artikler offentlige `post`; vanlige sider kan kobles eksplisitt. Passord, ikke-offentlig posttype/status, feil språk, kildefeil, avpublisering og utløpt katalog gir generell hjelp. Ingen norsk reserveartikkel fremstilles som engelsk/spansk kontekst. Forside kan være statisk eller bloggoversikt.

Fra 0.10.2 inngår også RegiNors egen offentlige side-ID i det direkte oppslaget. Dette gir samme hjelp på for eksempel `/kurs/` som på `/kursrekke/`, uten en ekstra sidekobling. Konkrete kurs-/forekomstadresser beholder sin egen identitet selv med en kobling på den overordnede siden; en eksplisitt utelatelse gjelder fortsatt på underliggende ruter.

Fra 0.10.1 valideres konfigurerte side-ID-er og landingssider direkte mot sin kanoniske offentlige adresse før `url_to_postid`. Språk, status, passord og eksplisitte utelatelser kontrolleres fortsatt. Flere offentlige objekter på samme adresse gir `unknown`.

**Modellen er ingen adgangsbillett eller faktacache.** #4 og senere svar-/handlingsendepunkter må kalle `resolve_page_context` på nytt i aktuell språk-kontekst og deretter lese fakta fra eksisterende adaptere. De må aldri stole på en `reference` innsendt av nettleseren, eller bruke et tidligere arrangementstidspunkt/pris fra en lagret modell. Sidehjelpen i 0.10.0 gjør dette gjennom `context_help` og aksepterer kun en avgrenset URL, aldri en klientreferanse.

## Svarskjema

Eksempelverdiene er syntetiske:

```json
{
  "schema": 1,
  "type": "course",
  "language": "nb",
  "site_language": "nb",
  "source": "automatic",
  "reference": {"source":"reginor","period_id":22,"group_id":202},
  "page": {"id":123,"post_type":"page","title":"Kurs","url":"https://www.example.org/kurs/"},
  "now": 1796209200,
  "expires_at": 1796209260
}
```

| Felt | Kontrakt |
|---|---|
| `schema` | Heltall `1`. Uforenlige endringer krever ny kontraktversjon. |
| `type` | `home`, `courses`, `course`, `event`, `faq`, `article`, `membership`, `unknown`. |
| `language` / `site_language` | Normalisert panelspråk og konkret WPML-kode. |
| `source` | `automatic`, `override` eller `excluded`. |
| `reference` | Kun offentlig identitet, etter tabellen nedenfor. `null` ved generell hjelp. |
| `page` | Offentlig WordPress-side med ID, posttype, teksttittel og kanonisk URL. `null` ved ukjent side eller blogg-forside uten et sideobjekt. Ved kursrute peker den på kurslandingssiden; ved overstyring på siden som er koblet. |
| `now` / `expires_at` | Unix-sekunder fra serveren, maks fem minutters levetid. Kursdetalj kan utløpe tidligere ved kataloggrensen. Ingen persistens. |

| Type/kilde | `reference` |
|---|---|
| Vanlig WordPress-side | `source: wordpress`, `post_id`. Blogg-forside uten sideobjekt har bare kilde. |
| Kursperiodeoversikt | `source: reginor`, `period_id`. Den generelle kursoversikten har WordPress-referanse. |
| Kursdetalj | `source: reginor`, `period_id`, `group_id`. Begge ID-er er påkrevd i resultatet, også når leverandørens URL bare inneholder gruppe-ID. |
| Arrangement | `source: tec`, `event_id`, `occurrence_id`, `occurrence_key`, `url`. Nøkkelen er `event_id:start_timestamp`. `url` er forekomstens egen permalink og kan avvike fra `page.url` for hovedposten. |

`unknown` har `reference: null` og `page: null`. Feil-/private objekt-ID-er og årsaker sendes ikke tilbake. En eksplisitt utelatelse har `source: excluded`. Ikke-gyldig REST-kropp gir 400; gyldig forespørsel uten offentlig kontekst gir 200 med `unknown`. Alle svar, også feil, bruker eksisterende `no-store`-headere for nettleser, LiteSpeed og CDN.

## Avgrenset URL og nettleserlivsløp

Tillatte ruteparametre: `p`, `page_id`, `post_type`, `avada_faq`, `tribe_events`, `eventDate`, `rnl_course`, `rnl_period`, `lang`. Doble nøkler, arrays, ugyldige positive ID-er, feil språk eller dato avvises. `p` + `page_id` avvises. Preview, RegiNor dashboard/station og REST-ruter avvises. Andre selektorer, eksempelvis `s` eller `cat`, gir generell hjelp slik at en søkeside ikke feilaktig blir forside.

Fragment, UTM-sporing, gclid/fbclid/msclkid/_gl og RegiNors visningsfiltre (`rnl_day`, `rnl_level`, `rnl_view`, `rnl_combine`, `rnl_main`) tas bort før forespørselen. De brukes ikke til identitet. Ingen DOM-skraping, rå HTML, skjemafelt, nettleserhistorikk, localStorage eller søkestatistikk brukes. Klienten leser gjeldende URL, panel-språk og kontekst-endepunkt.

`assets/context.js` eksponerer et fryst objekt på `document.querySelector('#salsanor-assistent').salsanorContext`:

```js
const context = panel.salsanorContext.current(); // umiddelbar, gyldig modell eller unknown
const fresh = await panel.salsanorContext.refresh(); // nytt serveroppslag
panel.addEventListener('assistant_context_changed', event => { /* event.detail */ });
// Ved eksternt behov for nytt oppslag:
panel.dispatchEvent(new CustomEvent('assistant_context_refresh'));
```

Alle modeller er rekursivt fryst. `current()` kontrollerer URL, språk, synlighet og utløp ved hvert kall; et gammelt event-snapshot skal ikke lagres som gjeldende kontekst. Lokale `unknown`-modeller under venting/feil har ingen serverklokke. Levetid beregnes med monoton nettleserklokke, redusert med nettverkstid og begrenset til fem minutter. Forespørsler får tidsavbrudd etter ti sekunder, også hvis fetch-wrapperen ignorerer abort. Feil prøves igjen etter 30 sekunder. Gamle svar kan ikke overstyre en nyere generasjon.

`popstate`, språk-attributter, synlig fane og `pageshow.persisted` utløser nye oppslag. URL-endringer fra `pushState/replaceState` oppdages innen ett sekund; `current()` returnerer allerede generell hjelp før det nye oppslaget. `pagehide`/skjult fane forkaster gammel modell. `assistant_disabled` eller `dispose()` rydder forespørsel, intervall, observatør og lyttere. Fallback er dagens generelle hjelp.

## Innstillinger og forhåndsvisning

Åpne **Innstillinger → SalsaNor-assistent → Sidekontekst**. Hver kobling har offentlig WordPress-ID og sidetype. Kursdetalj krever RegiNor periode-ID + gruppe-ID; arrangement krever konkret TEC forekomst-ID. «Kun generell hjelp» utelater siden. Inntil 100 koblinger, uten dupliserte side-ID-er. Ugyldig lagring beholder forrige gyldige konfigurasjon. Alle andre innstillinger beholdes.

Fra 0.9.1 er alle fire ID-felt søkbare på ID og navn. Side-/innholdsfeltet søker på tvers av sidetyper og språk, uansett valgt sidetype. Treff viser ID, navn og innholdstype/språk; kurstreff viser periode, og arrangementer viser konkret forekomstdato og tidssone. Kun relevante tilleggsfelt vises, men alle har samme søkebetjening. Velg med piltaster + Enter eller klikk; Escape, Tab og klikk utenfor lukker listen. Uvalgt søketekst kan ikke lagres som et tidligere ID-valg. Lagrede ID-er får navn ved åpning, mens en midlertidig utilgjengelig kilde ikke sletter lagret konfigurasjon. Uten JavaScript er numerisk inntasting fortsatt tilgjengelig.

RegiNor-gruppesøk avgrenses til valgt periode. Velges en gruppe først, fylles perioden automatisk. Endring i periode tømmer gruppevalget. ID-en lagres som før, ikke visningsteksten. Fra 0.10.2 er også FAQ- og rytmefeltene betinget av sidetype; se [feltmatrisen](CONTEXTUAL-HELP.md#redaksjonelle-koblinger). Søket bruker `POST /context/lookup` med `field` (`page_id`, `period_id`, `group_id`, `occurrence_id`), `query` (maks 100 tegn), eventuelt `id` for eksakt gjenoppslag og `period_id` for gruppefilter. Fra 0.9.2 angir `page` (1–1000, standard 1) hvilken side som skal hentes. Det krever `manage_options` og REST-nonce, returnerer bare offentlige objekter og lagrer ingen søkestatistikk. Resultatet har `items` med `id`, `title`, `description` og eventuelt gruppens `period`; maksimalt 20 treff per side og `more: true` når flere treff kan hentes. «Vis flere treff» ligger i nedtrekkslisten, nås med Tab og aktiveres med Enter. Lastede treff beholdes ved sidefeil, og samme side prøves igjen. Søketekst fra sideinnhold brukes ikke, bare titler og ID-er. Integrasjonsfeil eller ti sekunders venting gir en feilmelding og lar brukeren prøve igjen. Klikk utenfor lukker søket, men avbryter ikke navneoppslaget for en uendret lagret ID.

En eksakt sidekobling har prioritet; oversettelsen arver ellers en entydig kobling via WPML. En egen oversatt kobling/utelatelse vinner. En regel for RegiNors kurslandingsside gjelder også dens verifiserte ruter; en eksplisitt overstyring vinner over automatisk rutetolkning. Bruk vanlig automatikk for detaljruter hvis disse skal følge det valgte kurset.

Forhåndsvisningen bruker valgt URL, språk og **ulagrede** koblinger. Den lagrer ingenting. `POST /context/preview` krever `manage_options` og WordPress REST-nonce i nettleseren. Resultatet viser sidetype, offentlig tittel/lenke og referanse, aldri privat innhold. Manglende RegiNor/TEC påvirker bare oppslag som trenger den integrasjonen. Fra 0.10.2 får også forhåndsvisningen tidsavbrudd etter ti sekunder, og sene svar ignoreres.

## Verifisering og åpne kontroller

| Område | Gjennomført lokalt | Gjenstår |
|---|---|---|
| Åtte sidetyper, tre språk, periode+gruppe, like titler | PHP-fixture mot isolert WordPress; offentlig katalogkontrakt | Faktisk RegiNor-installasjon og aktuelle publiseringsregler på staging |
| Oversatte slugger, statisk/blogg-forside og språkdomener | Reelle WordPress-rewriteoppslag; modellerte WPML-hooks på nb/en/es-domener | Kommersiell WPML med faktisk domene-/oversettelsesoppsett |
| Konkret TEC-forekomst | Faktisk TEC 6.18.5; separate offentlige event-ID-er og repository-filtre | TEC Pro-serier, flyttet/slettet enkeltforekomst og oversatte forekomstlenker |
| Virtuell forekomst | Dekorert Pro-lignende objekt: forekomst-ID + normalisert ID og endret tidsnøkkel | Ekte Pro-adapter hele veien fra URL til forekomst |
| Privat, passord, slettet, tvetydig, utløp/kildefeil | PHP-matrise og invalid admin-preview | Staging-avpublisering og installasjonens cacheoppsett |
| Navigasjon/retur/utløp | Chrome: faktisk bfcache, tilbake/frem, språkmutasjon, ut-av-rekkefølge-svar, utløp og skjult fane | Safari/iOS og Android med den nye konteksten |
| Innstillinger | Faktisk Settings API/nonce, lagring/sletting/feil, tastaturfokus, 320/1280 px og axe | Manuell VoiceOver/NVDA-kontroll av den nye fanen |

Testene er `tests/context.php`, `tests/context-fixture.php`, `tests/context.cjs` og `tests/context-settings.cjs`. PHP-/admin-testene krever den isolerte lokale WordPress-fixturen; de må ikke kjøres mot produksjon. Browserkontrakttesten starter egen lokal server. Resultater ligger i `verification/context/` i arbeidsområdet og oppsummeres i leveranserapporten.

Den tidligere brukerakseptansen for #2 godkjenner ikke automatisk denne integrasjonen. #3 holdes åpen til de relevante stagingavvikene er kontrollert. Ingen ukontrollerte punkter skal merkes bestått.

## Drift og tilbakeføring

Ingen databasemigrering. `context_rules` legges til eksisterende plugininnstillinger med tom standard. Fjern koblingene for å gå tilbake til automatikk, eller velg generell hjelp for en bestemt side. Pluginens vanlige aktivering/synlighet gjelder fortsatt. Tilbakeføring til 0.8.7 bruker samme prosedyre som [forrige release](releases/0.8.7.md#drift-og-tilbakeføring): erstatt ZIP uten å avinstallere, tøm relevante HTML-/CDN-cacher og last åpne faner på nytt. Gamle versjoner bruker ikke kontekstreglene. Rive v1.18 og alle props er uendret.

# Nyttemåling og redaksjonell arbeidsliste – 0.11.1

Implementerer [issue #5](https://github.com/limekex/salsanor-assistent/issues/5), merget i [PR #21](https://github.com/limekex/salsanor-assistent/pull/21) 11. desember 2026 etter brukerens beskjed. Ikke installert i produksjon av oss. Automatiske invitasjoner (#6) og veilederen (#7) er fortsatt egne funksjoner.

## Bruk

**Innstillinger → SalsaNor-assistent → Søkestatistikk → Aktiver søke- og bruksstatistikk** styrer både eksisterende frasestatistikk og nye bruksmålinger. Valget er av som standard; et eksisterende aktivt statistikkvalg videreføres. Siden viser separate rapporter for bruk og søk, samt en redaksjonell arbeidsliste. Svar i assistenten får små «Nyttig / Ikke nyttig»-knapper når måling er aktivert.

Rapporten teller hendelser, ikke unike personer. Et klikk på påmeldingslenken er et klikk; pluginen har ingen bekreftelse på bestilling, betaling eller påmelding. Veilederfullføring betyr bare at veilederen er fullført. Tallene er retningsgivende og ikke botfiltrerte.

## Hendelser og API

`POST /salsanor-assistent/v1/insights` tar JSON, maksimalt 3072 byte:

```json
{"schema":1,"event":"action_selected","value":"registration","lang":"nb","context_url":"https://www.salsanor.no/kurs/"}
```

`context_url` er valgfri og maksimalt 2048 tegn. URL-en brukes bare til et nytt offentlig kontekstoppslag; den lagres ikke i statistikken og returneres ikke i målehendelsen. Klienten kan ikke sende sidetype eller innholds-ID som et bekreftet kildegrunnlag. Ukjent, utelatt, avpublisert eller utilgjengelig kilde gir `unknown`. En ukjent side telles ikke som et vist sidespesifikt forslag. Bare `nb`, `en` og `es` godtas som målespråk.

| Hendelse | Tillatte verdier | Produsent |
|---|---|---|
| `panel_opened` | tom streng | Manuell panelåpning. |
| `context_shown` | tom streng | Sideforslag faktisk vist i åpent panel. |
| `action_selected` | `courses`, `details`, `level`, `registration`, `membership`, `contact`, `faq`, `events`, `rhythm`, `search`, `context`, `source` | Valg i panel/sidehjelp og lenker videre. `search` åpner nettsøk; `context` går tilbake til sidehjelp. |
| `answer_rated` | `helpful`, `unhelpful` | Brukerens eksplisitte svarvurdering. |
| `invitation_shown`, `invitation_opened` | tom streng | Reservert for #6; ingen automatiske hendelser i denne leveransen. |
| `invitation_dismissed` | `not_now`, `disabled` | Reservert for #6. |
| `guide_completed` | `courses` | Reservert for #7. |
| `search_result` | `courses`, `answer`, `choices`, `actions`, `no_match`, `contextual`, `error` | Kun intern servermåling etter eksplisitt søk; avvises på hendelsesendepunktet. |

Ukjente felter, kategorier, språk og feil typer avvises. Serverens gjeldende innstilling er avgjørende, også når klienten har eldre cached HTML. Avslått måling returnerer `accepted: false`. Gyldige tellere som faktisk økes returnerer `accepted: true` med kun `schema`, `event`, `value`, `language` og `page_type` som måledata. Kilde-/statistikkfeil skal ikke hindre brukerens handling.

`/ask` beholder frasestatistikken. Når `measure: true`, kan `measurement_context_url` oppgi sidens adresse for statistikk uavhengig av søkets avgrensning. Et skifte til nettstedssøk endrer dermed ikke svaret tilbake til sidekontekst. Adresse og forespørselstekst lagres ikke i hendelsestabellen. `search_measured` er sann bare når den filtrerte søketellingen lyktes.

## Lagring, avvisning og levetid

- Eksisterende `sa_search_stats` med ordliste/persondatafilter og 1000 oppføringer beholdes uten skjemamigrering. Ukjente fraser telles uten tekst og rekonstrueres aldri.
- Nye `sa_help_stats` samler dag, språk, sidetype, hendelse, tillatt verdikategori og antall. Ingen IP, bruker-ID, besøks-ID, henviser, URL, innholds-ID, fritekst eller nøyaktig hendelsestid lagres der. Nye buckets avvises ved 5000 rader; samtidige forespørsler kan gi et lite overslag. Hver teller stopper på 99 999.
- Begge lagre beholder inneværende dag og foregående 29 dager i Oslo. Cron, nye målinger og rapportlesing rydder utløpte data. Avslått måling stanser nye rader; tidligere data beholdes til utløp eller manuell sletting.
- «Slett alle bruksmålinger» tømmer hendelsestabellen. «Slett all statistikk» tømmer begge tabeller. Enkeltfraser kan fortsatt slettes. Rettighet `manage_options` og WordPress-nonce kreves.
- Automatisk oppfriskning av samme åpne visning gir ikke ny eksponering. I én visning telles en hendelses-/handlingskategori én gang, og ett konkret svar kan vurderes én gang. Ny visning, reell panelåpning, rute-/språkbytte eller bfcache-retur starter ny deduplisering. Identiteten holdes bare i minnet; ingen cookie eller besøks-ID opprettes. Bakgrunnsfaner sender ikke nye målinger.
- Nettverksfeil forsøkes ikke automatisk på nytt. Dette er bevisst best-effort-måling; lenker må virke selv når måling feiler. UI viser om en svarvurdering ikke kunne lagres.

Svarvurderingen ligger i den eksisterende bunnlinjen, til venstre for orkesternoten. «Var dette nyttig?», grønn tommel opp og rød tommel ned står på samme linje. Ikonene har egne skjermlesernavn og 44 px trykkflater. Etter lagret vurdering erstattes teksten og begge ikonene med «Takk for tilbakemeldingen». Tastaturfokus følger bekreftelsen. Feltet fjernes ved visningsbytte, nytt søk, utløp og lukking; det legges ingen vurderingsrad inn i selve svaret.

Server-/sikkerhetsverktøy kan ha egen logging av forespørselskropper; pluginens statistikk kontrollerer ikke slik ekstern logging. Dette er samme avgrensning som for eksisterende søke- og kontekstendepunkter.

## Redaksjonell arbeidsliste

Arbeidslisten samler de 50 hyppigste kombinasjonene av gjenkjent frase/språk fra «Ingen treff» og «Forslag». Kildefeil vises i søkerapporten og fremstilles ikke som sikkert innholdsbehov. Et forslag er et mulig forbedringsbehov, ikke bevis på et dårlig svar. Fraser med en gyldig, publisert FAQ-kobling på riktig språk skjules fra arbeidslisten; historiske søketall beholdes.

Administrator velger en offentlig FAQ gjennom eksisterende ID-/navnesøk. Lagreknappen validerer språk, synlighet og redigeringsrettighet på nytt og lagrer et godkjent synonym. Eksisterende synonymer bevares; en motstridende kobling erstattes ikke automatisk. Den kan redigeres eksplisitt under «Spørsmål og kalender». Maksimum 200 synonymer gjelder fortsatt.

«Opprett eller åpne utkast» oppretter et ekte Avada FAQ-utkast med bare den gjenkjente frasen som spørsmål og tomt svar. Gjentatt innsending åpner samme utkast, også når språkfiltre ellers skjuler det. Et utkast i papirkurven erstattes ikke automatisk. Utløpte/slettede søkerader kan ikke brukes fra et gammelt skjema. WPML setter språk når tilgjengelig; hvis riktig språk ikke kan bekreftes, leveres ikke et feilmerket utkast. Fra 0.11.1 ryddes et nytt, urørt utkast også opp når språktilordningen kaster en feil. Eksisterende eller endret innhold slettes ikke. FAQ-koblingen leses tilbake etter lagring, så avviste endringer ikke bekreftes som lagret.

Ingen tekst publiseres, ingen FAQ endres og intet synonym opprettes uten eksplisitt redaktørhandling. Rettigheter og nonce kontrolleres. En kort serverlås beskytter gjentatte samtidige innsendinger; denne er ikke en besøksidentifikator. Manuelt opprettede FAQ-utkast og godkjente synonymer er redaksjonelt innhold og slettes ikke når statistikken utløper.

## Ekstern analyse

Lokal statistikk fungerer uten Google. `assistant_usage_measured` bobler som DOM-hendelse først etter serverens aksept, med bare kategoriene beskrevet over. Eksisterende `assistant_search_measured` beholder språk, resultatkategori og treffantall; nye skript krever nå serverens `search_measured: true`. Gamle interne `answer_shown`-hendelser kan inneholde FAQ-ID og skal ikke kobles ukritisk til ekstern analyse.

Ingen Google-tag installeres eller aktiveres. En eventuell GA4/GTM-kobling følger nettstedets analysevalg. Se [eksemplet og datagrensene](../SEARCH-STATISTICS.md).

## Kontroll og videreføring

[Leveransekontrollen](releases/0.11.0.md) og [reviewrettingene](releases/0.11.1.md) skiller lokale API-/nettlesertester fra fysiske mobiler, manuell skjermleser og faktiske kommersielle integrasjoner. #5 avsluttes som kodeleveranse etter godkjent merge. Dokumenterte, uutførte manuelle kontroller er fortsatt ikke godkjent. Ingen produksjonsinnstilling er endret av arbeidet. `tests/insights-review.php` og `tests/insights-review.cjs` dekker de reproduserte feilene fra kodegjennomgangen.

Regresjonene ligger i `tests/insights.php` og `tests/insights.cjs`. De krever den eksisterende, isolerte WordPress-fixturen `/tmp/salsanor-phase-b-wp` på port 9418, med `tests/phase-b-fixture.php` som midlertidig MU-plugin. PHP-testen tømmer teststatistikk og må bare brukes i denne engangsinstallasjonen. Nettlesertesten bruker de genererte `verification/context-help/samples.json` fra `tests/context-help.php` og den lokale admin-testkontoen i `/tmp/sa-phase-b-account.json`.

Kjør PHP-testen fra pluginmappen. Kjør deretter `php tests/insights-fixture.php` for kontrollerte FAQ-er/innstillinger, og `node salsanor-assistent/tests/insights.cjs` fra den overordnede arbeidsmappen. Avslutt med `php tests/insights-fixture.php restore` fra pluginmappen og fjern den midlertidige MU-pluginen. Oppsettet er det samme som i leveransekontrollen; testkontoens passord skal ikke legges i repoet. Byggetesten `python3 tests/build-release.py` krever ikke WordPress.

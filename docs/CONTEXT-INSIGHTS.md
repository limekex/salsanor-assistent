# Nyttemåling og redaksjonell arbeidsliste – issue #5

Arbeid åpnet 9. desember 2026 fra 0.10.8 (`40c5c06a7be40216962b6115e0870d182f76c5d1`). [Issue #5](https://github.com/limekex/salsanor-assistent/issues/5) følger etter brukerens avslutning av #4 og leverer grunnlaget for invitasjonspiloten i #6.

**Status:** kartlegging og implementeringsplan. Dette dokumentet beskriver planlagt arbeid. Ingen ny måling, arbeidsliste eller brukerfunksjon er implementert eller aktivert av denne endringen.

## Kontrollert kodegrunnlag

| Grunnlag | Finnes nå | Arbeid i #5 |
|---|---|---|
| `src/statistics.php` | Valgfri lokal søkestatistikk, begrenset ordliste, daglige aggregater på språk/resultat, 30 dagers lagring, sletting og størrelsesgrenser. | Hendelser fordelt på sidetype, felles opprydding/sletting og rapport. |
| `src/questions.php` | `/ask` måler bare når forespørselen ber om det; `record_search` kontrollerer serverinnstillingen. | Bevare dette skillet og knytte gyldig sidetype til eksplisitte søk uten å lagre sideadresse eller innholdsreferanser. |
| `assets/knowledge.js` | `assistant_search_measured` med språk, resultatkategori og antall treff. Ingen søkefrase i DOM-hendelsen. | Tillatt hendelsesskjema, deduplisering og eventuelle vurderingskontroller. |
| `assets/panel.js` | Interne panel-/svarhendelser; enkelte eksisterende detaljer inneholder FAQ-ID. | Egen filtrert målekanal. Interne hendelsesdetaljer skal ikke videresendes ukritisk til analyse. |
| `assets/context-help.js`, `assets/context.js` | Fersk offentlig sidekontekst, synlige sidehandlinger, utløp og generell modus. | Måle faktisk synlig hjelp og valgte handlinger uten å telle bakgrunnsoppfriskning som nye visninger. |
| `src/settings.php`, `src/faq.php` | Godkjente FAQ-synonymer, kontroll av publiserte FAQ-ID-er og frasetest uten måling. | Gjenbruke valideringen i en redaksjonell arbeidsliste med eksplisitte lagringshandlinger. |

[Eksisterende søkestatistikk](../SEARCH-STATISTICS.md) er fortsatt beskrivelsen av funksjonen som faktisk er levert.

## Foreslått hendelsesskjema

Én intern måleadapter skal godta et begrenset skjema: skjemaversjon, hendelsesnavn, `nb/en/es`, validert sidetype og eventuelle forhåndsdefinerte handlings-/resultatkategorier. Den skal ikke sende DOM-tekst, søkefrase, rå URL, kurs-/FAQ-/forekomst-ID, skjemaverdier eller besøksidentifikatorer til eksterne analyseverktøy. Lokal frasestatistikk forblir i eksisterende filtrerte søkelager.

| Hendelse | Hva den betyr | Leveranse |
|---|---|---|
| `context_shown` | Relevante sidevalg er faktisk synlige i et åpent panel. | #5 |
| `panel_opened` | Brukeren åpner assistentpanelet. | #5; skill målekanalen fra eksisterende intern hendelse. |
| `action_selected` | En bestemt kategori handling velges, som kursinfo, påmeldingslenke eller rytme. | #5; dette er et klikk, aldri bekreftet påmelding eller kjøp. |
| `answer_rated` | Brukeren gir eksplisitt nyttig/ikke nyttig-vurdering. | #5; små tilgjengelige knapper på svaret, uten ekstra fritekst. |
| `invitation_shown`, `invitation_opened`, `invitation_dismissed` | En ekte invitasjon vises, velges eller avvises. | Kontrakt i #5; produsent i #6. Ingen konstruerte hendelser før funksjonen finnes. |
| `guide_completed` | Brukeren fullfører veilederens spørsmål. | Kontrakt i #5; produsent i #7. Betyr ikke at et kurs er bestilt. |

Søk beholder de eksisterende resultatkategoriene og den eksterne hendelsen `assistant_search_measured`. Ingen dobbel telling innføres ved samtidig bruk av gammel og ny målekanal.

Deduplisering skal skje i minnet for samme synlige visning, handling og gjeldende svar. Automatisk oppfriskning, dobbeltklikk og ny rendering av samme svar gir ikke nye visninger. En faktisk ny åpning eller ny navigasjon må ha eksplisitt definert levetid. Tilbake/frem, skjult fane, språkbytte og utløpt kontekst skal inngå i testene. Ingen varig besøks-ID opprettes for å deduplisere. Rapporten er aggregert bruk, ikke unike personer eller botfiltrert konverteringsmåling.

## Arbeidspakker

- [ ] **Lagring og grenser:** utvid lokal statistikk uten å miste eksisterende oppføringer. Bruk dag, språk, sidetype, hendelse og tillatte kategorier som aggregater. Sett eksplisitte grenser for kategoriantall, radantall, forespørselsstørrelse og tellere. Serverens statistikkvalg avgjør om data lagres, også med gammel cached HTML.
- [ ] **Levetid og sletting:** behold inneværende dag pluss 29 dager, opprydding via Cron/lesing/skriving og eksplisitt sletting. Deaktivering stopper nye målinger. Statistikkfeil må aldri blokkere hjelp, lenker eller lyd.
- [ ] **Frontend:** legg til én måleadapter med tillatte felter og deduplisering. Koble den til synlig sidehjelp, eksplisitte valg og svarvurdering. Visning må ikke ta fokus, og vurderinger må ha norske, engelske og spanske tilgjengelige navn og rolige statusmeldinger.
- [ ] **Rapport:** vis separate tall for eksponering, åpning, klikk, vurdering, manglende treff og kildefeil. Ukjent sidetype merkes eksplisitt. Ikke beregn påmeldingsrate uten bekreftelse fra påmeldingssystemet.
- [ ] **Arbeidsliste:** prioriter lagrede, gjenkjente fraser uten gode treff. Skill manglende treff fra teknisk kildefeil; forslag er mulige forbedringsbehov, ikke sikkert feil svar. Utelatt fritekst skal ikke rekonstrueres eller bli grunnlag for et tekstutkast.
- [ ] **Redaksjonelle handlinger:** tilby søkbar kobling til offentlig FAQ på riktig språk med eksplisitt lagring av synonym, eller opprettelse av et redigerbart FAQ-utkast. Bruk WordPress-rettigheter og nonce, bevar eksisterende synonymer, og håndter avpublisering, språkbytte, kapasitet og gjentatt innsending. Ingen automatisk publisering, synonymendring eller AI-generering.
- [ ] **Ekstern analyse:** dokumenter en valgfri bro til nettstedets eksisterende GA4/GTM-oppsett med bare tillatte kategorier. Lokal rapport skal fungere alene. Pluginen aktiverer ingen Google-tag eller overstyrer nettstedets analysevalg.

## Kontroller før review og release

| Kontroll | Forventet bevis |
|---|---|
| Måling av, inkludert gammel cached klient | Ingen nye søke- eller hendelsesoppføringer; ingen nye eksterne målehendelser. |
| Filtrering og feltavvisning | Personopplysninger og ukjente ord beholdes ikke som fraser; nye målefelter avviser fritekst/identifikatorer. |
| Deduplisering og tilbake/frem | Samme visning telles én gang; reell ny interaksjon telles etter dokumentert levetid. |
| Datoer, grenser og sletting | Kontrollert 30-dagers vindu i Oslo, sommertid, atomiske tellere, størrelsesgrenser og sletting av begge datatyper. |
| Kilder og rettigheter | Utløpt/ukjent side får ikke gammel sidetype; ugyldig/private/feilspråklig FAQ kan ikke kobles; uautorisert redigering avvises. |
| Redaksjonell flyt | Manuell kobling/utkast er sporbar og idempotent; eksisterende synonymer bevares; ingen publisering uten redaktørhandling. |
| Måltall | Påmeldingsklikk og veilederfullføring kan ikke bli registrert som kjøp eller bekreftet påmelding. |
| UI og språk | Tastatur, fokus, nb/en/es, mobil geometri og axe; fysisk mobil og manuell skjermleser rapporteres separat. |
| Pakke | Review, relevante regresjoner, versjonert ZIP og SHA-256 ved kodeleveranse. |

Første implementeringstrinn er hendelsesvalidering og lokal lagring med tester for måling av, dataminimering, utløp, sletting og duplikater. Deretter kobles frontend og rapport, før redaksjonelle handlinger legges til. #5 holdes åpen til leveransen er implementert og verifisert. #3s separate kontrollhistorikk og tidligere dokumenterte begrensninger endres ikke av arbeidsåpningen.

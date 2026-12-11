# Roadmap for SalsaNor-assistenten

**Oppdatert 11. desember 2026.** Release 0.12.4 bygger på PR #22, legger til vektet rotasjon i PR #23 og beholder Rive v1.18. Sidekontekst-grunnlaget i #3 er implementert og gjennomgått, med søkbare ID-/navnefelt; [kontrakt og åpne stagingkontroller](PAGE-CONTEXT.md) følger leveransen. #3 beholder sin egen status og dokumenterte begrensninger. Sidebevisste handlinger og svar i #4 er levert gjennom 0.10.8 og saken er lukket etter brukerens uttrykkelige beskjed. Nyttemåling og redaksjonell arbeidsliste i #5 er kodegjennomgått, rettet og merget i [PR #21](https://github.com/limekex/salsanor-assistent/pull/21) etter brukerens beskjed; se [funksjon](CONTEXT-INSIGHTS.md) og [review](releases/0.11.1.md). #6 har implementerte [innstillinger, servervalg og administratorforhåndsvisning](INVITATIONS.md). Release 0.12.3 har også automatiske snakkebobler med vink, besøksgrenser på tvers av faner/besøk, brukerpreferanser og avgrenset måling. Piloten er av som standard; manuelle staging-/mobil-/AT-kontroller gjenstår. Ingen produksjonsinstallasjon er utført av oss.

Målet er en SalsaNor-vert som hjelper besøkende fra nysgjerrighet til kursvalg og den første dansekvelden, og deretter gir dem flere måter å oppleve musikken og miljøet på.

Samlet fremdrift følges i [roadmap-issue #14](https://github.com/limekex/salsanor-assistent/issues/14). GitHub-issuene er kilden til oppgavestatus. De har avgrenset omfang, avhengigheter, akseptansekriterier og verifisering. Ingen ansvarlige eller lanseringsdatoer er tildelt.

## Utgangspunkt

Den opprinnelige A–C-planen dekker navigasjon, RegiNor-kurs, FAQ/kalender og Beat. Koden er levert, og senere arbeid har lagt til ti assistenter, sesongprops, et adaptivt orkester, tre språk, størrelsesvalg og søkestatistikk. Se [README](../README.md) og [releasegjennomgangen for 0.8.6](releases/0.8.6.md).

Brukeren har godkjent stagingkontrollene i [#2](https://github.com/limekex/salsanor-assistent/issues/2). [Rapporten fra 4. desember 2026](releases/0.8.7.md) skiller brukerens manuelle godkjenning fra lokale tester av de siste UI-justeringene og oppgir dokumentasjonsbegrensningene. Nye funksjoner må fortsatt oppfylle egne akseptansekriterier før bred aktivering.

## Milepæler

| Milepæl | Resultat for brukeren | Arbeid | Ferdig når |
|---|---|---|---|
| [D – Sidebevisst vert](https://github.com/limekex/salsanor-assistent/milestone/1) | Hjelp som passer til siden, med valgfrie små invitasjoner. | Sidekontekst, relevante handlinger, grunnmåling, redaksjonelle budskap og stagingkontroll. | Alle D-kriterier er oppfylt; pilot på utvalgte sider har riktige kilder, stabil tilgjengelighet, fungerende avvisning og dokumentert måling. |
| [E – Finn kurs og bli trygg](https://github.com/limekex/salsanor-assistent/milestone/2) | Kort veiledning til passende kurs og praktisk hjelp før første kveld. | «Finn mitt kurs» og «Min første kveld». | Redaktørgodkjente kursvalg og praktiske svar fungerer på tre språk, også ved manglende treff og kildefeil. |
| [F – Rytme og læring](https://github.com/limekex/salsanor-assistent/milestone/3) | Frivillige, korte øvelser med det eksisterende orkestret. | Instrumentintroduksjon og «Bygg rytmen». | Begge øvelser er teknisk testet og faglig godkjent; synkronisering, stopp og tilgjengelige alternativer fungerer. |
| [G – Kunnskap og personlig planlegging](https://github.com/limekex/salsanor-assistent/milestone/4) | Kildebaserte AI-svar og en delbar plan for kurs/arrangementer. | Avgrenset AI-pilot og «Min danseuke». | Kilde-/feiltester, budsjettgrenser, kalenderdata og deling er dokumentert. Eksisterende søk fungerer uten AI. |

Rekkefølgen er D → E. F kan starte etter D, og G når D/E-forutsetningene er klare. F og G kan deretter utvikles parallelt; AI er ikke avhengig av at rytmeøvelsene er ferdige.

**Prioritet:** P1 er først i den aktuelle milepælen; P2 følger når grunnlaget er klart; P3 er senere utforskning. Avhengigheter bestemmer gjennomføringsrekkefølgen foran prioritet alene. Milepælene er ikke løfter om versjonsnummer eller dato.

## Sidebevisst hjelp

Sidebevissthet er et felles grunnlag for menyforslag, søk, invitasjoner og senere AI. Første leveranse skal fungere uten AI.

| Hvor brukeren er | Hjelp ved åpning av assistenten | Eksempel på frivillig invitasjon | Grunnlag |
|---|---|---|---|
| Kursoversikt | Relevante nivå-/kursvalg; senere «Finn mitt kurs» i E. | «Usikker på hvilket nivå som passer?» | Konfigurert kursside og offentlig RegiNor-katalog. |
| Et bestemt kurs | Tid/sted, nivåinformasjon og riktig handling for påmeldingsstatus. «Når starter dette kurset?» knyttes til den viste gruppen. | «Vil du se hva dette kurset passer for?» | Periode + gruppe-ID, aktuell kurskveld og godkjent nivåinformasjon. |
| En bestemt konsert eller et arrangement | Praktisk informasjon for akkurat denne forekomsten og gjeldende lenke videre. Kalenderfil kommer i G. | «Lurer du på hvor eller når denne kvelden starter?» | Offentlig TEC-forekomst, ikke bare serien eller tittelen. |
| FAQ eller artikkel | Relevante oppfølgingsspørsmål og en redaksjonelt koblet Beat-rytme. Nye øvelser kommer i F. | «Vil du høre rytmen som omtales her?» | Publisert innhold og eksplisitt redaksjonell kobling. |
| Medlemsside | Riktig medlemsprodukt, medlemsår og gjeldende innmeldingsmål. | «Vil du se hvilket medlemskap som passer?» | Konfigurerte medlemsprodukter og godkjent innhold. |
| Forside | Aktuelle kommende kurs og arrangementer, i tillegg til vanlige hovedvalg. | «Om {antall dager} starter neste kursperiode.» | Ferskt og aktivt kildeobjekt; ingen hardkodet dato. |
| Ukjent eller utelatt side | Generell hjelp der assistenten er tillatt. | Ingen spesifikk invitasjon. | Eksisterende generelle innganger og synlighetsregler. |

Eksemplene er forslag til produkttekst, ikke annonseringer av faktiske kommende hendelser.

Konteksten skal komme fra WordPress og de eksisterende integrasjonenes offentlige referanser. Den skal kunne overstyres/utelates i administrasjonen og forhåndsvises per side og språk. Den omfatter sidetype, språk og offentlig innholdsreferanse; personlige skjemafelt, rå side-HTML, vilkårlige URL-parametre og nettleserhistorikk inngår ikke.

Assistenten viser tydelig når den svarer om den aktuelle siden, og brukeren kan gå tilbake til søk på hele nettstedet. Et eksplisitt valg i brukerens spørsmål kan overstyre sidekonteksten. Uklarhet gir et avklaringsvalg. Kurs- og arrangementsreferanser valideres på nytt før fakta eller handlinger leveres; en ID fra nettleseren gir aldri tilgang alene.

## Små annonseringer og invitasjoner

[#6](https://github.com/limekex/salsanor-assistent/issues/6) leverer én redaksjonell funksjon med tre budskapstyper:

- **Hjelp på siden:** for eksempel hjelp til nivåvalg på kurssiden.
- **Visste du at:** godkjent tekst med lenke til FAQ, artikkel eller rytme.
- **Kommende aktivitet:** en mal knyttet til et kurs, en kursperiode eller en konkret arrangementsforekomst.

Redaktør styrer språk, relevante sider/sidetyper, tidsrom, prioritet, handling og frekvens. Budskap kan forhåndsvises med valgt side, språk og klokkeslett. Manglende eller utløpt kilde gjør at tidskritiske budskap ikke vises.

Første pilot foreslås med minst **45 sekunder på synlig side** og **maksimalt én invitasjon per besøksøkt**. Dette er justerbare produktstandarder som vurderes etter pilot. Økt og avvisning må håndteres konsekvent ved navigering, flere faner og tilbake fra sidecache. Inaktivitet betyr ikke nødvendigvis at en bruker er usikker; den kan bety at personen leser.

«Ikke nå» hindrer gjentakelse i økten. «Slå av tips» er et uttrykkelig, lokalt brukerønske. Ingen invitasjon åpner modal, starter lyd eller tar fokus. Aktivt tekstfelt, skjema, AppMenu, assistentpanel, orkester og skjult fane undertrykker invitasjoner. Brukeren skal kunne pause/skjule bevegelse og tips uten å endre operativsystemets innstillinger.

## Oppgaver og avhengigheter

| Issue | Prioritet | Milepæl | Avhenger av |
|---|---|---|---|
| [#2 Staginggodkjenning](https://github.com/limekex/salsanor-assistent/issues/2) | P1 | D | Kan gå parallelt; gate for bred aktivering. |
| [#3 Validert sidekontekst](https://github.com/limekex/salsanor-assistent/issues/3) | P1 | D | Dagens offentlige integrasjoner. |
| [#4 Sidebevisste handlinger og svar](https://github.com/limekex/salsanor-assistent/issues/4) | P1 | D | #3 |
| [#5 Nyttemåling og redaksjonell arbeidsliste](https://github.com/limekex/salsanor-assistent/issues/5) | P2 | D | #3; grunnmålingen må være klar før invitasjonspilot. |
| [#6 Redaksjonelle invitasjoner](https://github.com/limekex/salsanor-assistent/issues/6) | P1 | D | #3, #4, #5 |
| [#7 Finn mitt kurs](https://github.com/limekex/salsanor-assistent/issues/7) | P1 | E | #3, #4 |
| [#8 Min første kveld](https://github.com/limekex/salsanor-assistent/issues/8) | P1 | E | #3, #4 |
| [#9 Korte rytmeøvelser](https://github.com/limekex/salsanor-assistent/issues/9) | P1 | F | #4 og det eksisterende orkestret. |
| [#10 AI-assisterte svar med kilder](https://github.com/limekex/salsanor-assistent/issues/10) | P2 | G | #3, #4, #5, #7 |
| [#11 Danseuke, kalender og deling](https://github.com/limekex/salsanor-assistent/issues/11) | P2 | G | #3, #4, #7; trenger ikke AI. |
| [#12 Figurpersonlighet og gjesteopptredener](https://github.com/limekex/salsanor-assistent/issues/12) | P3 | Senere | #4, #9 |
| [#13 QR-vert og undervisningsvisning](https://github.com/limekex/salsanor-assistent/issues/13) | P3 | Senere | #3, #4, #8, #9 |

Start med **#3 → #4 → grunnmålingen i #5 → #6**, med brukerens staginggodkjenning i #2 som dokumentert utgangspunkt. Dette gir en nyttig første pilot før kursveileder, nye animasjoner eller språkmodell er nødvendig.

**Vektet fordeling:** Release 0.12.4 i [PR #23](https://github.com/limekex/salsanor-assistent/pull/23) lar gyldige invitasjoner bytte på etter visningsvekt, med uendrede besøksgrenser. Se [oppsett](INVITATIONS.md) og [review](releases/0.12.4.md).

**Aktuelt arbeid:** #5 er levert og merget. #6 leveres i 0.12.3 gjennom [PR #22](https://github.com/limekex/salsanor-assistent/pull/22): innstillinger, servervalg med styrt klokke og administratorforhåndsvisning er implementert. Versjonen har besøksøkter, undertrykking, snakkeboble med vink og avgrenset måling. Manuell staging-, mobil- og AT-akseptanse gjenstår. Tidligere uutførte manuelle kontroller registreres ikke som bestått ved merge.

## Felles ferdigkrav

Disse gjelder alle brukerrettede oppgaver, i tillegg til sakens egne kriterier:

1. **Tilgjengelighet:** semantiske HTML-kontroller, riktige tilgjengelige navn/tilstander, tastaturbetjening, synlig fokus, forutsigbar fokusretur og rolige statusmeldinger. Test skjermleser og ekte mobil i tillegg til axe. Rive er ikke eneste måte å forstå eller betjene funksjonen på. Bevegelse kan pauses, og redusert bevegelse/stillbilde fungerer.
2. **Språk:** norsk, engelsk og spansk, med samme WPML- og fallbackregler som resten av pluginen. Manglende oversettelse må ikke fremstilles som oversatt innhold.
3. **Ferske kilder:** RegiNor, TEC, offentlig FAQ/artikkel og konfigurerte medlemsprodukter er faktagrunnlaget. Dato, medlemsår, status, pris og handlingsmål gjettes ikke. Oslo-tidsgrenser, sommertid, cache, avpublisering og kildefeil testes.
4. **Avgrenset data:** offentlig kontekst valideres på serveren. Valgfri måling følger eksisterende statistikkvalg, filtrering, lagring og sletting. Ingen rå fritekst eller identifiserende side-/skjemadata sendes til ekstern analyse. AI-leverandør og dataflyt dokumenteres før pilot.
5. **Robusthet:** sidehjelp virker med statisk figur og uten AI. Manglende integrasjon påvirker bare den relevante funksjonen. Fallback, avsluttet lyd og opprydding ved lukk/bytte er kontrollert.
6. **Redaksjonell kontroll:** nye forslag og utkast publiseres ikke automatisk. Redaktør bekrefter nivåregler, praktiske instruksjoner, kildekoblinger og oversettelser. Ingen påmelding, betaling eller melding utføres uten brukerens uttrykkelige handling i riktig tjeneste.
7. **Trygg innføring:** nye proaktive funksjoner og AI er av som standard og kan aktiveres per pilotområde. Dokumenter hvordan de slås av igjen. Mål nyttige handlinger, svarvurderinger, manglende treff, avvisninger og feil; et klikk på påmelding er ikke en bekreftet påmelding.
8. **Leveransebevis:** relevante tester, observerte begrensninger og manuelle kontroller følger saken. Ved kodeleveranse: korrekt versjon, pakkekontroll, ZIP og SHA-256. Ved Rive-endring: redigerbar eksport, runtime-kontrakt, kildehash og kontroll av manuelle props/timing.

Tilgjengelighetsgrunnlag for automatiske tips og bevegelse: [W3C – Pause, Stop, Hide](https://www.w3.org/WAI/WCAG22/Understanding/pause-stop-hide.html) og [W3C – Interruptions](https://www.w3.org/WAI/WCAG22/Understanding/interruptions.html). Dette er produktets ferdigkrav, ikke en påstand om at automatisk testing alene dokumenterer full WCAG-samsvar.

## Oppfølging av planen

Issue-status og faktiske observasjoner oppdateres i GitHub. Roadmapen oppdateres når rekkefølge, omfang eller milepæler endres. Evaluer første pilot før frekvensen på invitasjoner økes eller flere sidetyper aktiveres. Leverandørvalg, kostnadsramme for AI og nye omfattende Rive-roller avgjøres i de respektive sakene; de er ikke forhåndsbestemt her.

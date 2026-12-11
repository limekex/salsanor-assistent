# Sidebevisste invitasjoner – arbeidsplan for #6

Arbeid åpnet 11. desember 2026 på `feat/context-invitations`, fra merget 0.11.1 / `7927bc8092e63412b5b5d1e55c8edae1d3b7e62c`. Dette dokumentet klargjør implementeringen av [issue #6](https://github.com/limekex/salsanor-assistent/issues/6). Ingen invitasjoner eller nye innstillinger er implementert eller aktivert av denne endringen.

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

1. **Innstillinger og servervalg.** Valider budskapstyper, språk, tidsrom, mål og nødvendige kilde-ID-er. Første testbare del er en ren utvelger med styrt klokke: av/på, pilotmål, overlapp, prioritet og gyldig offentlig kilde. Ingen frontendvisning aktiveres før dette virker.
2. **Forhåndsvisning.** Administrator velger side, språk og Oslo-tid og får enten den valgte invitasjonen eller en forståelig grunn til at den ikke kan vises. Tilgang og nonce kontrolleres. Ingen endring av besøksøkt, frekvens eller statistikk.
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

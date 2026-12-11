# Søke- og bruksstatistikk – 0.11.0

Aktiver under **Innstillinger → SalsaNor-assistent → Søkestatistikk**. Funksjonen er av som standard. Fra 0.11.0 styrer samme valg også lokal telling av panelåpninger, synlige sideforslag, handlingsklikk og svarvurderinger; se [skjema, arbeidsliste og grenser](docs/CONTEXT-INSIGHTS.md). Tøm sidecache etter aktivering slik at gjester får riktig informasjonstekst og måleinnstilling.

Under søkefeltet vises «Søk brukes til å forbedre svarene. Unngå personopplysninger.» Det er ingen samtykkeboks. Engelsk og spansk har tilsvarende tekst. Når målingen er av, vises bare påminnelsen om å unngå personopplysninger.

## Hva som lagres

Pluginen teller eksplisitt innsendte søk, med språk og resultatkategori: kurstreff, FAQ-svar, forslag, handling, ingen treff eller kildefeil. Bakgrunnsoppdateringer og administratorens frasetester teller ikke. Statistikken har ingen IP-adresse, bruker-ID, informasjonskapsel, besøks-ID, henviser eller nøyaktig tidspunkt. Like fraser samles per dag, språk og resultatkategori.

Før lagring blir teksten normalisert til små bokstaver uten aksenter og tegnsetting. Bare fraser der alle ord finnes i en begrenset ordliste for kurs, dans, medlemskap og vanlige spørsmål kan lagres. Kontaktopplysninger, URL-er, lange tallrekker og formuleringer som «jeg heter» avvises. Et søk som «Når er neste nybegynnerkurs?» lagres som `nar er neste nybegynnerkurs`. Ukjente ord, eksempelvis navn, gir kun en telling merket «Spørsmålstekst ikke lagret»; hele frasen utelates.

Dette innebærer også at enkelte nyttige, nye faguttrykk ikke beholdes. Ordlisten reduserer risikoen ved fritekst; den er ikke generell gjenkjenning av personopplysninger. Rå fritekst beholdes aldri i statistikken. Søkefrasen sendes fortsatt til WordPress i JSON-kroppen for å finne svar. Pluginen styrer ikke eventuell separat logging av forespørselskropper i server, sikkerhetsverktøy eller annen programvare.

Oppføringer beholdes i inneværende dag og de foregående 29 dagene, med opprydding ved daglig WordPress Cron, nye målinger og åpning av rapporten. Rapporten viser de 100 mest brukte oppføringene. Databasen begrenses til 1000 oppføringer og 99 999 treff per oppføring. Dette er retningsgivende søkestatistikk, ikke unike personer eller botfiltrert besøksstatistikk.

Administratorer med `manage_options` kan slette enkeltoppføringer eller hele statistikken. «Slett all statistikk» tømmer både søk og bruksmålinger, mens «Slett alle bruksmålinger» beholder søkefrasene. Skjemaene bruker WordPress-nonce. Deaktivering stanser ny lagring, men eksisterende oppføringer beholdes til utløp eller sletting. Tabellnavnet er nettstedets tabellprefiks etterfulgt av `sa_search_stats`.

## Analytics og Search Console

Den lokale rapporten fungerer uten Google-konto. Ingen søketekst eller statistikk sendes automatisk til Google i denne versjonen.

Etter et målt søk med vellykket svar sender frontend DOM-hendelsen `assistant_search_measured`. Den inneholder bare `language`, `outcome` og `result_count`. Den kan kobles til nettstedets eksisterende GA4/GTM-oppsett. Resultattallet gjelder treff som vises i assistenten. Fra 0.11.0 krever de nye skriptene at serveren bekrefter at søketellingen lyktes, slik at en gammel aktiv måleinnstilling i sidecache ikke alene utløser hendelsen. Den inneholder ingen fritekst.

Eksempel for et nettsted som allerede har WordPress Consent API og Google Tag Manager:

```js
document.addEventListener('assistant_search_measured', (event) => {
    if (typeof window.wp_has_consent !== 'function'
        || window.wp_has_consent('statistics') !== true) return;
    const {language, outcome, result_count} = event.detail;
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({
        event: 'assistant_search',
        assistant_language: language,
        assistant_outcome: outcome,
        assistant_result_count: result_count,
    });
});
```

Dette eksemplet er dokumentasjon og lastes ikke av pluginen. GTM-taggen må opprettes i nettstedets container og følge nettstedets eksisterende innstillinger for Analytics. Ikke les fritekst fra søkefeltet i taggen. Selve frasene finnes bare i den lokale rapporten.

[GA4s hendelser](https://developers.google.com/analytics/devguides/collection/ga4/reference/events) kan brukes til intern søkemåling. [Search Console](https://support.google.com/webmasters/answer/7576553?hl=en) rapporterer søk i Google som fører til nettstedet, og tar ikke imot assistentens interne søk.

## Bruk målingen til bedre svar

Se særlig på kjente fraser med «Ingen treff» eller «Forslag». Rediger et offentlig Avada FAQ-svar og koble aktuelle formuleringer til FAQ-ID-en under **Spørsmål og kalender**. Test frasene der uten å øke statistikken. Kurstider og påmeldingsstatus skal fortsatt komme fra RegiNor, ikke fra en statisk FAQ med dato som blir gammel.

## Valgfri kobling av brukshendelser

Dette er kun et eksempel for et nettsted som allerede har Consent API og GTM; pluginen laster det ikke. Ingen rå hendelsesobjekter videresendes. Påmeldingsklikk skal ikke mappes til `purchase` eller en bekreftet påmelding.

```js
document.addEventListener('assistant_usage_measured', ({detail}) => {
    if (typeof window.wp_has_consent !== 'function'
        || window.wp_has_consent('statistics') !== true) return;
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({
        event: 'assistant_usage',
        assistant_event: detail.event,
        assistant_action: detail.value,
        assistant_language: detail.language,
        assistant_page_type: detail.page_type,
    });
});
```

Invitasjons- og veilederhendelser er definert i skjemaet, men får først automatiske produsenter i #6 og #7.

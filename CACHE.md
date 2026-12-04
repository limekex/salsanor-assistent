# Cache og oppgradering

Gjelder fra versjon 0.6.3. Pluginen kan oppdatere innhold i en lastet assistent, men kan ikke erstatte gammel HTML eller JavaScript som leveres før WordPress blir kjørt. Innloggede administratorer og anonyme besøkende kan derfor se ulike versjoner når sidecache eller CDN har gamle kopier.

## Ved installering av 0.8.7

1. Installer den versjonerte ZIP-filen og besøk innstillingssiden. Pluginen ber LiteSpeed tømme nettstedets cache én gang når versjonen endres. Dette omfatter også LiteSpeeds genererte CSS/JS. Kontroller at tømmingen gjennomføres; ved behov bruk LiteSpeeds egen tømming av sidecache og optimaliserte filer.
2. Tøm Cloudflares cache for sidene som inneholder assistenten, samt eventuelle optimaliserte assistentfiler. Dette gjøres i Cloudflare eller nettstedets eksisterende integrasjon. Pluginen har ingen Cloudflare-nøkkel og utfører ikke en egen Cloudflare-tømming.
3. Lag eller kontroller en Cloudflare-regel som omgår cache for `/wp-json/salsanor-assistent/v1/` og underliggende ruter. Hvis nettstedet bruker vanlig WordPress REST-URL med `?rest_route=/salsanor-assistent/v1/...`, må den formen også omfattes. Kontroller regelrekkefølgen, slik at en generell regel for HTML/API ikke overstyrer unntaket.
4. Behold versjonsparametrene `ver` og `v` i cache-nøkkelen for pluginens JS, CSS, Rive og bilder. Respekter originens cache-headere for REST-svar. Kontroller at eventuell utsettelse eller sammenslåing av JavaScript ikke forsinker eller bryter modulene.
5. Prøv forsiden, kurs og FAQ i et privat vindu. Hent ny side; en allerede åpen fane beholder lastet programkode til den lastes på nytt. Kontroller at rot-elementet `#salsanor-assistent` har `data-version="0.8.7"`. Et REST-svar skal vise `X-SalsaNor-Assistant-Version: 0.8.7` og `no-store`, og skal ikke være en CDN-cachetreffrespons.

Det er normalt at statiske versjonerte filer er cachet. Hele nettstedets cache trenger ikke slås av.

## Hva pluginen gjør

| Lag | Oppførsel |
|---|---|
| HTML og programkode | Versjon i ressurs-URL-er. Automatisk LiteSpeed-tømming ved versjonsendring, aktivering og deaktivering. Offentlige sider merkes med en cache-tag som tømmes ved lagring av assistentinnstillinger, også når assistenten var deaktivert. |
| Live-data | Nettleseren bruker POST og `cache: no-store`. REST-svar, inkludert valideringsfeil, får `Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0`, `CDN-Cache-Control: no-store` og `Cloudflare-CDN-Cache-Control: no-store`. LiteSpeed får i tillegg et eksplisitt no-cache-signal. |
| Utseende | Figur, størrelse og aktiv sesong leses ved oppstart, ved retur til siden, ved neste datogrense og senest hvert femte minutt. Utløpt prop fjernes lokalt selv ved feil eller et ventende svar. Forsinkede svar kan ikke gjeninnføre en sesong hvis den oppgitte grensen allerede er passert. |
| Kurs | Data og registreringsmål leses fra RegiNor per kall. Beregnede datagrenser utløser oppdatering. Kurstreff i fritekstsøket fjernes før oppdateringen; ved feil blir utdaterte påmeldingslenker ikke stående. |
| FAQ og artikler | Kun publisert og offentlig innhold. FAQ-indeksen har inntil fem minutters intern levetid og endrer nøkkel ved relevante redaksjonelle endringer. Dette er separat fra sidecache/CDN. |
| Kalender | Ny lesing fra The Events Calendar uten egen kalendercache, også ved retur til et åpent kalenderpanel. |
| Beat | Katalogen oppdateres daglig og kan beholdes inntil sju dager ved kildefeil. Valgt program kontrolleres mot kilden før avspilling. |

## Begrensninger

- En tvungen cache-regel, proxy eller service worker kan ignorere headerne. POST reduserer risikoen fra vanlig sidecache, men erstatter ikke korrekt infrastrukturkonfigurasjon.
- En eksisterende gammel HTML-kopi kan vise gammelt utseende før JavaScript starter. Uten JavaScript brukes utseendet fra tidspunktet HTML-en ble laget. For korrekt sesong også da må HTML-cache utløpe eller tømmes ved sesonggrensen. Denne versjonen endrer ikke nettstedets generelle HTML-TTL eller setter opp tidsstyrt CDN-tømming.
- En ny sesong vises først etter et vellykket live-kall. Ved nettverksfeil fjernes kjent utløpt pynt, mens figuren beholdes. Før første vellykkede klokkesynkronisering brukes nettleserens klokke for datoen i HTML-en.
- Endret publikum, navigasjonsinnstillinger, aktivering og ny kode krever fersk HTML. Innloggede sider må fortsatt omgå offentlig cache etter nettstedets vanlige regler.
- Pluginen kan ikke gjøre kildedata ferskere enn RegiNor, Avada, The Events Calendar eller deres eventuelle egne cachelag.

## Verifisert lokalt

PHP-testen `tests/cache.php` kontrollerer REST-metoder, headere og LiteSpeed-hookene i den isolerte WordPress-installasjonen. `tests/cache.cjs` kontrollerer sesongutløp under ventende svar, feil, foreldede svar, gjenopptak av siden og global deaktivering. Dette verifiserer ikke den faktiske LiteSpeed- eller Cloudflare-konfigurasjonen i produksjon.

Offisielle referanser: [LiteSpeed API](https://docs.litespeedtech.com/lscache/lscwp/api/), [Cloudflares standardregler](https://developers.cloudflare.com/cache/concepts/default-cache-behavior/) og [cache-regler som kan overstyre origin](https://developers.cloudflare.com/cache/troubleshooting/investigating-uncached-responses/).

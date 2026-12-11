<?php

declare(strict_types=1);

namespace SalsaNor\Assistant;

require_once __DIR__ . '/spanish.php';
const LANGUAGES = ['nb' => 'Norwegian', 'en' => 'English', 'es' => 'Spanish'];

// The English source also identifies the string in WPML String Translation.
const STRING_CONTEXT = 'SalsaNor-assistent';
const BOKMAL = [
    'Eligible invitations share impressions according to their weights.' => 'Gyldige invitasjoner fordeler visninger etter vektene sine.',
    'Weight {weight}: approximately {share} when all shown invitations are eligible. Visitor cooldowns may change this distribution.' => 'Vekt {weight}: omtrent {share} når alle invitasjonene nedenfor kan vises. Besøkspauser kan endre fordelingen.',
    'Allow automatic tips on the selected pilot pages. The assistant still opens normal help when clicked.' => 'Tillat automatiske tips på de valgte pilotsidene. Klikk på assistenten åpner fortsatt vanlig hjelp.',
    'Wait 1–3600 seconds while the page is visible and active. Forms, open menus and dialogs block invitations. Other frequency limits still apply. Default: 45 seconds.' => 'Vent 1–3600 sekunder mens siden er synlig og aktiv. Skjemaer, åpne menyer og dialoger blokkerer invitasjoner. Andre frekvensgrenser gjelder fortsatt. Standard: 45 sekunder.',
    'Upper limit for one visit. A session ends after 30 minutes without an active page. The same invitation appears at most once per session.' => 'Øvre grense for ett besøk. Økten avsluttes etter 30 minutter uten en aktiv side. Samme invitasjon vises høyst én gang per økt.',
    'Minimum time since any invitation was shown, including on earlier visits. A new session does not reset this pause.' => 'Minstetid siden en hvilken som helst invitasjon ble vist, også ved tidligere besøk. En ny økt nullstiller ikke denne pausen.',
    'Maximum number shown during the previous seven days, including today. This is a rolling limit, not a calendar week.' => 'Maksimalt antall vist de siste sju dagene, inkludert i dag. Grensen er rullerende og følger ikke kalenderuken.',
    'Minimum days before the same message may appear again. Other messages still follow the overall limits.' => 'Minste antall dager før samme budskap kan vises igjen. Andre budskap følger fortsatt de samlede grensene.',
    'How long all invitations pause after the visitor chooses Not now or presses Escape. Turn off tips has no automatic expiry.' => 'Hvor lenge alle invitasjoner pauses etter at besøkende velger «Ikke nå» eller trykker Escape. «Slå av tips» utløper ikke automatisk.',
    'How long the bubble remains visible. Hover or keyboard focus pauses automatic closing, but an expired source still closes it.' => 'Hvor lenge boblen er synlig. Pekeren over boblen eller tastaturfokus pauser automatisk lukking, men en utløpt kilde lukker den fortsatt.',
    'The bubble follows the assistant and stays inside the visible screen. On narrow screens it moves above or below the figure.' => 'Boblen følger assistenten og holdes innenfor den synlige skjermen. På smale skjermer flyttes den over eller under figuren.',
    'Height measured upwards from the bottom of the figure: 0 is the bottom, 50 is the middle and 100 is the top. Default: 60, slightly above the middle. Screen edges may limit placement.' => 'Høyde målt oppover fra bunnen av figuren: 0 er nederst, 50 er midten og 100 er toppen. Standard: 60, litt over midten. Skjermkantene kan begrense plasseringen.',
    'Search by page name or ID and choose a result. Only these pages can display automatic invitations; add translated pages separately.' => 'Søk på sidenavn eller ID og velg et treff. Bare disse sidene kan vise automatiske invitasjoner. Legg til oversatte sider separat.',
    'Configure one approved message, its language, target and publication interval. Only eligible messages on the selected pilot pages can appear.' => 'Sett opp ett godkjent budskap med språk, mål og publiseringsperiode. Bare gyldige budskap på valgte pilotsider kan vises.',
    'Enable this message within its publication interval. The invitation pilot must also be enabled.' => 'Aktiver dette budskapet innenfor publiseringsperioden. Invitasjonspiloten må også være aktivert.',
    'Page help opens the assistant. Did you know links to a public page. Upcoming activity uses dates from RegiNor or an event occurrence.' => 'Sidehjelp åpner assistenten. «Visste du at …?» lenker til en offentlig side. «Kommende aktivitet» bruker datoer fra RegiNor eller en arrangementsforekomst.',
    'Show this message only in the selected site language. Add a separate message for each translation; missing translations are not replaced.' => 'Vis budskapet bare på valgt sidespråk. Opprett ett budskap per oversettelse. Manglende oversettelser erstattes ikke.',
    'Restrict the message to this kind of page within the pilot. Any validated page type includes every eligible pilot page.' => 'Begrens budskapet til denne sidetypen innenfor piloten. «Alle validerte sidetyper» inkluderer alle gyldige pilotsider.',
    'Optionally restrict this message to one of the pilot pages. Leave empty to use all pilot pages that match the selected page type.' => 'Begrens eventuelt budskapet til én av pilotsidene. La feltet stå tomt for å bruke alle pilotsider som passer valgt sidetype.',
    'The text visitors see, up to 240 characters. For activities only, use {date} for the start date and {days} for calendar days until it in Oslo time. Write the activity name yourself in the selected language.' => 'Teksten besøkende ser, inntil 240 tegn. Bare for aktiviteter: bruk {date} for startdato og {days} for kalenderdager til oppstart i Oslo-tid. Skriv aktivitetsnavnet selv på valgt språk.',
    'Describe the icon action in the selected language, up to 60 characters. Used as the accessible name and hover title, for example Register now or Read more.' => 'Beskriv ikonets handling på valgt språk, inntil 60 tegn. Brukes som skjermlesernavn og tittel ved hover, for eksempel «Meld deg på nå» eller «Les mer».',
    'Choose 0–100. Values 100, 50 and 25 give about 4, 2 and 1 impressions when all messages are eligible. Zero has the minimum weight of 1; use the checkbox to disable a message. Visitor cooldowns apply first.' => 'Velg 0–100. Verdiene 100, 50 og 25 gir omtrent 4, 2 og 1 visninger når alle budskap kan vises. Null får minstevekt 1; bruk avkryssingen for å deaktivere et budskap. Besøkspauser gjelder først.',
    'The message becomes eligible at this date and time in Oslo. Invalid or ambiguous times during daylight-saving changes are rejected.' => 'Budskapet kan vises fra denne datoen og klokkeslettet i Oslo. Ugyldige eller tvetydige tider ved sommertid avvises.',
    'The message stops at this date and time in Oslo. The end must be after the start. An activity may stop earlier when it starts or becomes unavailable.' => 'Budskapet stopper ved denne datoen og klokkeslettet i Oslo. Slutt må være etter start. En aktivitet kan stoppe tidligere når den starter eller blir utilgjengelig.',
    'Choose a RegiNor course group, course period or a specific event occurrence. Dates and availability are checked against the public source.' => 'Velg en kursgruppe eller kursperiode fra RegiNor, eller en konkret arrangementsforekomst. Datoer og tilgjengelighet kontrolleres mot den offentlige kilden.',
    'Course details opens the course page. Register opens its registration link and only appears while registration is open. Full courses and waiting lists do not show direct registration invitations.' => 'Kursinfo åpner kurssiden. Påmelding åpner påmeldingslenken og vises bare mens påmeldingen er åpen. Fulle kurs og ventelister gir ingen direkte påmeldingsinvitasjon.',
    'Choose the published page opened by the tip. If it becomes unavailable, the invitation is hidden.' => 'Velg den publiserte siden tipset skal åpne. Hvis den blir utilgjengelig, skjules invitasjonen.',
    'Choose the course period that provides dates. For a course invitation, also choose a group belonging to this period.' => 'Velg kursperioden som gir datoene. For en kursinvitasjon må du også velge en gruppe som tilhører denne perioden.',
    'Choose the course group within the selected period. Its start and registration status determine whether the invitation can appear.' => 'Velg kursgruppen innenfor valgt periode. Oppstart og påmeldingsstatus avgjør om invitasjonen kan vises.',
    'Choose a specific event date, including for recurring events. Cancelled, postponed, started or unavailable occurrences do not produce invitations.' => 'Velg en konkret arrangementsdato, også for gjentakende arrangementer. Avlyste, utsatte, påbegynte eller utilgjengelige forekomster gir ingen invitasjon.',
    'Enter the full public URL of a selected pilot page. The preview resolves its page context and checks eligible messages.' => 'Oppgi hele den offentlige nettadressen til en valgt pilotside. Forhåndsvisningen finner sidekonteksten og kontrollerer hvilke budskap som passer.',
    'Simulate this site language. The pilot page and message must match that language.' => 'Simuler dette sidespråket. Pilotsiden og budskapet må passe til språket.',
    'Test which message would be selected at this date and time in Oslo. Source publication and availability are checked against current data.' => 'Prøv hvilket budskap som ville blitt valgt på denne datoen og klokkeslettet i Oslo. Kildens publisering og tilgjengelighet kontrolleres mot dagens data.',
    'Timing and frequency' => 'Tid og frekvens',
    'Bubble placement' => 'Plassering av boblen',
    'Bubble height on the assistant (%)' => 'Boblehøyde på assistenten (%)',
    'Pilot pages' => 'Pilotsider',
    'Browser storage' => 'Lagring i nettleseren',
    'Preview language' => 'Språk for forhåndsvisning',
    'Invitations appear only on selected pilot pages. Frequency limits also apply on later visits in the same browser.' => 'Invitasjoner vises bare på valgte pilotsider. Frekvensgrensene gjelder også ved senere besøk i samme nettleser.',
    'Enable invitation pilot' => 'Aktiver invitasjonspilot',
    'Hours between invitations across visits' => 'Timer mellom invitasjoner på tvers av besøk',
    'Course invitation action' => 'Handling for kursinvitasjon',
    'Registration invitations appear only while the selected course has an open registration link.' => 'Påmeldingsinvitasjoner vises bare mens den valgte kursrekken har en åpen påmeldingslenke.',
    'Maximum invitations in seven days' => 'Maksimalt antall invitasjoner på sju dager',
    'Days before repeating the same invitation' => 'Dager før samme invitasjon kan gjentas',
    'Days without invitations after Not now' => 'Dager uten invitasjoner etter «Ikke nå»',
    'Seconds before an invitation closes automatically' => 'Sekunder før en invitasjon lukkes automatisk',
    'All limits apply together. A session ends after 30 minutes without an active page. Not now also ends invitations for that session; Turn off tips lasts until the visitor enables them again.' => 'Alle grensene gjelder samtidig. En økt avsluttes etter 30 minutter uten en aktiv side. «Ikke nå» stopper også flere invitasjoner i økten. «Slå av tips» gjelder til besøkende selv aktiverer dem igjen.',
    'Limits are stored locally without a visitor identifier. They are shared across tabs on this origin, not across browsers, devices or language domains. Clearing browser storage resets them. If reliable storage is unavailable, invitations stay off.' => 'Grensene lagres lokalt uten besøks-ID og deles mellom faner på samme domene. De deles ikke mellom nettlesere, enheter eller språkdomener. Sletting av nettleserdata nullstiller dem. Uten pålitelig lagring vises ingen invitasjoner.',
    'Invitations' => 'Invitasjoner',
    'Invitation' => 'Invitasjon',
    'Help on this page' => 'Hjelp på denne siden',
    'Did you know?' => 'Visste du at …?',
    'Upcoming activity' => 'Kommende aktivitet',
    'Public page' => 'Offentlig side',
    'An invitation was selected.' => 'En invitasjon ble valgt.',
    'The invitation pilot is off.' => 'Invitasjonspiloten er avslått.',
    'The assistant is disabled.' => 'Assistenten er deaktivert.',
    'This page is excluded or has no validated page context.' => 'Siden er utelatt eller mangler validert sidekontekst.',
    'This page is outside the selected pilot pages.' => 'Siden er ikke blant de valgte pilotsidene.',
    'This invitation is disabled.' => 'Denne invitasjonen er deaktivert.',
    'No invitation text is configured for this language.' => 'Det finnes ingen invitasjonstekst for dette språket.',
    'The page does not match this invitation.' => 'Siden samsvarer ikke med denne invitasjonen.',
    'The invitation has not started.' => 'Invitasjonens tidsrom har ikke startet.',
    'The invitation has expired.' => 'Invitasjonen har utløpt.',
    'The public source is missing, unavailable, cancelled or already started.' => 'Den offentlige kilden mangler, er utilgjengelig, avlyst eller allerede startet.',
    'Eligible for weighted rotation.' => 'Kan vises i vektet rotasjon.',
    'No invitation matches this page, language and time.' => 'Ingen invitasjon passer til siden, språket og tidspunktet.',
    'Check invitation fields, pilot pages and Oslo times. Previous invitations were kept.' => 'Kontroller invitasjonsfeltene, pilotsidene og Oslo-tidene. Tidligere invitasjoner er beholdt.',
    'Pilot page' => 'Pilotside',
    'Remove pilot page' => 'Fjern pilotside',
    'Include this invitation' => 'Ta med denne invitasjonen',
    'Message type' => 'Budskapstype',
    'Target page type' => 'Vis på sidetype',
    'Any validated page type' => 'Alle validerte sidetyper',
    'Only this pilot page (optional)' => 'Bare denne pilotsiden (valgfritt)',
    'Approved message' => 'Godkjent budskap',
    'Use {date} for the source start date and {days} for calendar days until it, in Oslo time. Write the activity name in the selected language.' => 'Bruk {date} for kildens startdato og {days} for antall kalenderdager til start, i Oslo-tid. Skriv aktivitetsnavnet på valgt språk.',
    'Action label' => 'Tekst på handlingsknapp',
    'Priority (display weight)' => 'Prioritet (visningsvekt)',
    'Starts at (Oslo)' => 'Starter (Oslo)',
    'Ends before (Oslo)' => 'Slutter før (Oslo)',
    'Activity source' => 'Aktivitetskilde',
    'The action opens help for the current page.' => 'Handlingen åpner hjelp for gjeldende side.',
    'The action opens the current public source page.' => 'Handlingen åpner den gjeldende offentlige kildesiden.',
    'Remove invitation' => 'Fjern invitasjon',
    'Setup and preview only. Invitations are not shown to visitors in this version.' => 'Kun oppsett og forhåndsvisning. Invitasjoner vises ikke til besøkende i denne versjonen.',
    'Invitation pilot' => 'Invitasjonspilot',
    'Enable the pilot in preview' => 'Aktiver piloten i forhåndsvisning',
    'Visible seconds before invitation' => 'Synlige sekunder før invitasjon',
    'Maximum invitations per session' => 'Maksimalt antall invitasjoner per økt',
    'Choose each pilot page explicitly, including each translation. A page type alone never enables invitations across the site.' => 'Velg hver pilotside eksplisitt, inkludert hver oversettelse. En sidetype alene aktiverer aldri invitasjoner på hele nettstedet.',
    'Add pilot page' => 'Legg til pilotside',
    'Eligible messages take turns according to their weights. Messages in a repeat pause let others through. The rotation is stored in this browser; the initial position varies for new visitors. Missing language text is never replaced automatically.' => 'Gyldige budskap bytter på etter visningsvekt. Budskap i gjentakelsespause slipper andre til. Rotasjonen lagres i denne nettleseren; startpunktet varierer for nye besøkende. Manglende språk erstattes aldri automatisk.',
    'Start is inclusive and end is exclusive. Invalid or repeated Oslo times at daylight-saving transitions are rejected; choose a time outside the repeated hour.' => 'Starttidspunktet er inkludert, sluttidspunktet er ikke. Ugyldige eller gjentatte Oslo-tider ved sommertidsskifte avvises; velg et tidspunkt utenfor den gjentatte timen.',
    'Add invitation' => 'Legg til invitasjon',
    'Preview invitation' => 'Forhåndsvis invitasjon',
    'Shows all eligible messages and their relative shares using unsaved settings and current public sources. Saves no settings or statistics. Visitor cooldowns and browsing activity are not simulated.' => 'Viser alle gyldige budskap og deres relative andeler med ulagrede innstillinger og gjeldende offentlige kilder. Lagrer ingen innstillinger eller statistikk. Besøkspauser og aktivitet i nettleseren simuleres ikke.',
    'Preview time (Oslo)' => 'Tidspunkt for forhåndsvisning (Oslo)',
    'Could not preview. Check the page URL, invitation fields and Oslo times, then try again.' => 'Kunne ikke forhåndsvise. Kontroller sideadressen, invitasjonsfeltene og Oslo-tidene, og prøv igjen.',
    'Enable search and usage statistics' => 'Aktiver søke- og bruksstatistikk',
    'Includes page suggestions, action clicks and answer ratings. No visitor identifiers are stored.' => 'Omfatter sideforslag, handlingsklikk og svarvurderinger. Ingen besøksidentifikatorer lagres.',
    'Was this helpful?' => 'Var dette nyttig?',
    'Helpful' => 'Nyttig',
    'Not helpful' => 'Ikke nyttig',
    'Thanks for your feedback.' => 'Takk for tilbakemeldingen.',
    'The rating could not be recorded.' => 'Vurderingen kunne ikke lagres.',
    'Panel openings' => 'Panelåpninger',
    'Page suggestions shown' => 'Sideforslag vist',
    'Action clicks' => 'Handlingsklikk',
    'Answer ratings' => 'Svarvurderinger',
    'Invitations shown' => 'Invitasjoner vist',
    'Invitations opened' => 'Invitasjoner åpnet',
    'Invitations dismissed' => 'Invitasjoner avvist',
    'Guides completed' => 'Veiledere fullført',
    'Search result' => 'Søkeresultat',
    'Registration link clicked' => 'Påmeldingslenke klikket',
    'Not now' => 'Ikke nå',
    'Tips disabled' => 'Tips slått av',
    'Help usage in the last 30 days' => 'Bruk av hjelpen siste 30 dager',
    'Views, clicks and ratings are separate counts, not unique visitors or confirmed registrations.' => 'Visninger, klikk og vurderinger telles hver for seg, ikke som unike besøkende eller bekreftede påmeldinger.',
    'No measurements yet.' => 'Ingen målinger ennå.',
    'Measurement' => 'Måling',
    'Delete all usage measurements' => 'Slett alle bruksmålinger',
    'Delete all statistics' => 'Slett all statistikk',
    'Editorial worklist' => 'Redaksjonell arbeidsliste',
    'Recognized phrases with no match or suggestions. Source errors remain in the search report. Linking a published FAQ saves a synonym; a draft contains only the question and must be edited before publication.' => 'Gjenkjente fraser uten treff eller med forslag. Kildefeil vises i søkerapporten. Kobling til en publisert FAQ lagrer et synonym; et utkast inneholder bare spørsmålet og må redigeres før publisering.',
    'FAQ link saved.' => 'FAQ-koblingen er lagret.',
    'Could not save. Check the language, permissions, existing synonym and whether the search is still retained.' => 'Kunne ikke lagre. Kontroller språk, rettigheter, eksisterende synonym og om søket fortsatt er lagret.',
    'No recognized phrases need review yet.' => 'Ingen gjenkjente fraser trenger gjennomgang ennå.',
    'Published FAQ in the same language' => 'Publisert FAQ på samme språk',
    'Link FAQ' => 'Koble til FAQ',
    'Create or open draft' => 'Opprett eller åpne utkast',
    'Course levels' => 'Kursnivåer',
    'Short level description' => 'Kort nivåbeskrivelse',
    'Prior experience and expectations' => 'Forkunnskaper og forventninger',
    'A level description is not available yet. Check the course details or contact us about prior experience.' => 'Nivåbeskrivelse mangler foreløpig. Se kursinformasjonen eller kontakt oss om forkunnskaper.',
    'Check the level texts. Previous descriptions were kept.' => 'Kontroller nivåtekstene. Tidligere beskrivelser er beholdt.',
    'Levels are collected from RegiNor by ID. Write a short description and explain the expected experience. These texts are used by About the level.' => 'Nivåene hentes fra RegiNor og samles etter ID. Skriv en kort beskrivelse og forklar hvilken erfaring som forventes. Tekstene brukes under «Om nivået».',
    'Leave fields empty to use current RegiNor text. Course-specific prerequisites are kept unless you replace them here. Each language is independent. Saving only changes the assistant.' => 'La felt stå tomme for å bruke gjeldende tekst fra RegiNor. Kursets egne forkunnskaper beholdes med mindre du erstatter dem her. Hvert språk redigeres separat. Lagring endrer bare assistenten.',
    'Some RegiNor level data could not be loaded. Saved descriptions are kept. Reload to try again.' => 'Noen nivådata fra RegiNor kunne ikke hentes. Lagrede beskrivelser er beholdt. Last siden på nytt for å prøve igjen.',
    'No course levels found in RegiNor yet.' => 'Ingen kursnivåer funnet i RegiNor ennå.',
    'This level is currently unavailable. Saved text is only used if RegiNor supplies this level on a public course again.' => 'Nivået er ikke tilgjengelig nå. Lagret tekst brukes først hvis RegiNor igjen leverer nivået på et offentlig kurs.',
    'RegiNor level description' => 'Nivåbeskrivelse fra RegiNor',
    'No description in the source.' => 'Ingen beskrivelse i kilden.',
    'Course-specific prerequisites in RegiNor' => 'Kursvise forkunnskaper i RegiNor',
    'You are viewing' => 'Du ser på',
    'Search scope' => 'Søkeområde',
    'About this page' => 'Om denne siden',
    'Ask about something else' => 'Spør om noe annet',
    'Registration deadline' => 'Påmeldingsfrist',
    'Course period' => 'Kursperiode',
    'Sign up now' => 'Meld meg på nå',
    'About: %s' => 'Om: %s',
    'Search the whole site' => 'Søk på hele nettstedet',
    'Use this page' => 'Bruk denne siden',
    'This page' => 'Denne siden',
    'Choose what you mean' => 'Velg hva du mener',
    'The information has expired. Ask again for current details.' => 'Informasjonen er utløpt. Spør på nytt for oppdaterte opplysninger.',
    'Page help is unavailable. You can still search the whole site.' => 'Sidehjelpen er utilgjengelig. Du kan fortsatt søke på hele nettstedet.',
    'Help with this page' => 'Hjelp med denne siden',
    'Choose a course' => 'Velg et kurs',
    'Choose an event' => 'Velg et arrangement',
    'Which course or event do you mean?' => 'Hvilket kurs eller arrangement mener du?',
    'Try the linked rhythm' => 'Prøv rytmen fra siden',
    'Course starts' => 'Kursstart',
    'Next session' => 'Neste kurskveld',
    'Last session' => 'Siste kurskveld',
    'Venue' => 'Sted',
    'Check the source for details.' => 'Se kilden for flere opplysninger.',
    'Registration' => 'Påmelding',
    'Time and venue' => 'Tid og sted',
    'About the level' => 'Om nivået',
    'Time' => 'Tid',
    'Event details and tickets' => 'Om arrangementet og billetter',
    'Other upcoming events' => 'Andre kommende arrangementer',
    'Find my course / choose a level' => 'Finn mitt kurs / velg nivå',
    'Beginner courses' => 'Nybegynnerkurs',
    'Upcoming at SalsaNor' => 'Kommende hos SalsaNor',
    'Upcoming courses' => 'Kommende kurs',
    'Upcoming events' => 'Kommende arrangementer',
    'Linked follow-up question (optional)' => 'Koblet oppfølgingsspørsmål (valgfritt)',
    'Linked rhythm (optional)' => 'Koblet rytme (valgfritt)',
    'Linked questions and rhythms appear under About the level.' => 'Koblede spørsmål og rytmer vises under «Om nivået».',
    'No linked rhythm' => 'Ingen koblet rytme',
    'Saved rhythm is currently unavailable' => 'Lagret rytme er for øyeblikket utilgjengelig',
    'Optional links are editorial choices. Rhythm choices come from the Beat catalogue; unavailable sources are hidden from visitors.' => 'Valgfrie koblinger bestemmes redaksjonelt. Rytmevalgene hentes fra Beat-katalogen; utilgjengelige kilder skjules for besøkende.',

    'Show more results' => 'Vis flere treff',
    'Search by ID or name' => 'Søk på ID eller navn',
    'Could not load choices. Try again.' => 'Kunne ikke hente valg. Prøv igjen.',
    'Choose a result or clear the field.' => 'Velg et treff eller tøm feltet.',
    '{count} results. Use arrow keys and Enter to choose.' => '{count} treff. Bruk piltastene og Enter for å velge.',
    'First 20 results. Refine your search.' => 'De første 20 treffene vises. Presiser søket.',
    'Saved ID is currently unavailable.' => 'Lagret ID er ikke tilgjengelig akkurat nå.',
    'Page context' => 'Sidekontekst',
    'Home' => 'Forside',
    'Course listing' => 'Kursoversikt',
    'Course detail' => 'Kursdetalj',
    'Event occurrence' => 'Arrangementsforekomst',
    'Article' => 'Artikkel',
    'General help only' => 'Kun generell hjelp',
    'Page mapping' => 'Sidekobling',
    'Page or content ID' => 'Side- eller innholds-ID',
    'RegiNor period ID' => 'RegiNor periode-ID',
    'RegiNor group ID' => 'RegiNor gruppe-ID',
    'TEC occurrence ID' => 'TEC forekomst-ID',
    'Page type' => 'Sidetype',
    'Remove mapping' => 'Fjern kobling',
    'Add page mapping' => 'Legg til sidekobling',
    'Public pages are detected automatically. Add a mapping to override a page or use general help there. Translations inherit the mapping unless they have their own.' => 'Offentlige sider oppdages automatisk. Legg til en kobling for å overstyre en side eller bruke generell hjelp der. Oversettelser arver koblingen hvis de ikke har sin egen.',
    'Course details require both period and group. Events require a concrete occurrence, not a recurring parent. Unpublished or unavailable sources always give general help.' => 'Kursdetaljer krever både periode og gruppe. Arrangementer krever en konkret forekomst, ikke en gjentakende hovedpost. Avpubliserte eller utilgjengelige kilder gir alltid generell hjelp.',
    'Preview page context' => 'Forhåndsvis sidekontekst',
    'Preview uses the mappings above, including unsaved changes. It reads public references only and does not save anything.' => 'Forhåndsvisningen bruker koblingene ovenfor, også ulagrede endringer. Den leser kun offentlige referanser og lagrer ingenting.',
    'The preview could not be loaded. Check the URL and mappings.' => 'Forhåndsvisningen kunne ikke hentes. Kontroller adressen og koblingene.',
    'Public page URL' => 'Adresse til offentlig side',
    'Public reference' => 'Offentlig referanse',
    'Preview' => 'Forhåndsvis',
    'Check page mappings and required IDs. Previous mappings were kept.' => 'Kontroller sidekoblinger og nødvendige ID-er. Tidligere koblinger er beholdt.',

    'About course sorting' => 'Om sortering av kurs',
    'Show courses running now' => 'Vis kurs som går nå',
    'Unchecked: upcoming starts first. Checked: ongoing courses first.' => 'Uten hake: kommende oppstarter først. Med hake: pågående kurs først.',
    'Ongoing' => 'Pågår',
    'Searches help improve the answers. Avoid personal information.'=>'Søk brukes til å forbedre svarene. Unngå personopplysninger.',
    'Enable search statistics'=>'Aktiver søkestatistikk',
    'Counts and recognized search phrases are stored locally for 30 days. Unknown words and possible personal information are counted without the phrase. No visitor identifiers or raw text are sent to Google.'=>'Antall og gjenkjente søkefraser lagres lokalt i 30 dager. Ukjente ord og mulige personopplysninger telles uten spørsmålsteksten. Ingen besøksidentifikatorer eller rå fritekst sendes til Google.',
    'Search text not stored'=>'Spørsmålstekst ikke lagret',
    'FAQ answer'=>'FAQ-svar', 'Suggestions'=>'Forslag', 'Suggested action'=>'Foreslått handling', 'No results'=>'Ingen treff', 'Source unavailable'=>'Kilden utilgjengelig',
    'The next matching course starts on %d: %s.' => 'Neste kurs som passer søket starter %d: %s.',
    'Please do not include names, email addresses or other personal information.' => 'Unngå navn, e-post og andre personopplysninger.',
    'Search statistics' => 'Søkestatistikk',
    'Searches in the last 30 days' => 'Søk de siste 30 dagene',
    'No searches yet.' => 'Ingen søk ennå.',
    'Result' => 'Resultat', 'Count' => 'Antall', 'Date' => 'Dato', 'Delete' => 'Slett',
    'Delete all search statistics' => 'Slett all søkestatistikk',
    'Spanish' => 'Spansk',
    'Validity in Spanish' => 'Gyldighet på spansk',
    'Close shortcuts' => 'Lukk snarveier',
    'The shortcut menu is not available on this page yet. Please try again shortly.' => 'Snarveimenyen er ikke tilgjengelig på denne siden ennå. Prøv igjen om litt.',
    'One line per synonym: language | published FAQ ID | phrase. Languages: nb, en or es. Up to 200 lines.' => 'Én linje per synonym: språk | publisert FAQ-ID | frase. Språk: nb, en eller es. Inntil 200 linjer.',
    'Matching courses' => 'Kurstreff',
    'Related questions' => 'Relaterte spørsmål',
    'Search results' => 'Søkeresultater',
    'Search courses, questions and articles' => 'Søk i kurs, spørsmål og artikler',
    'See all matching courses' => 'Se alle kurstreff',
    'Assistant size' => 'Størrelse på assistenten',
    '100% keeps the current responsive size. Small screens still limit the figure to the available space.' => '100 % beholder dagens responsive størrelse. På små skjermer begrenses figuren fortsatt av tilgjengelig plass.',
    'Desktop size (%)' => 'Størrelse på datamaskin (%)',
    'Mobile size (%)' => 'Størrelse på mobil (%)',
    'Distance between figure and Help pill (px)' => 'Avstand mellom figur og Hjelp-pille (px)',
    '0 keeps the current spacing. Positive values add space; negative values bring the pill closer. Applies to mobile and desktop. Overlap is limited for small figures.' => '0 beholder dagens avstand. Positive verdier gir mer luft; negative verdier trekker pillen nærmere. Gjelder mobil og datamaskin. Overlapp begrenses for små figurer.',
    'Existing shortcut menu' => 'Eksisterende snarveimeny',
    'The assistant can open your existing shortcut menu. It does not create a second menu.' => 'Assistenten kan åpne den eksisterende snarveimenyen. Menyen beholdes som før.',
    'Show a shortcuts button in the assistant' => 'Vis en snarveiknapp i assistenten',
    'Existing menu button selector (optional)' => 'CSS-selector for eksisterende meny',
    'AppMenu connects to the existing Avada off-canvas menu. You can also enter a different CSS class or #ID for an existing menu button.' => 'AppMenu kobler til Avadas off-canvas-meny. Du kan også oppgi en annen CSS-klasse eller #ID til en eksisterende menyknapp.',
    'Hide the old opener when the menu is connected' => 'Skjul den gamle åpneren når menyen er koblet til',
    'CSS selector for Show shortcuts' => 'CSS-selektor for «Vis snarveier»',
    'Enter a valid CSS selector, for example .AppMenu or #menu-button.' => 'Skriv en gyldig CSS-selektor, for eksempel .AppMenu eller #menu-button.',
    'Use the same selector as Avada Off Canvas → Triggers → On Click → Element Selector, for example .AppMenu. A simple class is added to Show shortcuts, so no separate Avada button is needed. An existing opener can also be selected with #menu-button or .header .menu-button.' => 'Bruk samme selektor som i Avada Off Canvas → Triggers → On Click → Element Selector, for eksempel .AppMenu. En enkel klasse legges på «Vis snarveier», slik at en egen Avada-knapp ikke trengs. Du kan også velge en eksisterende åpner med #menu-button eller .header .menu-button.',
    'The off-canvas menu must still be published and loaded on the relevant pages for all visitors.' => 'Off-canvas-menyen må fortsatt være publisert og lastet på de aktuelle sidene for alle besøkende.',
    'The shortcut menu could not be opened on this page.' => 'Snarveimenyen kunne ikke åpnes på denne siden.',
    'Show shortcuts' => 'Vis snarveier',
    'I did not find an exact answer. Did you mean one of these?' => 'Fant ikke et helt presist svar. Mente du et av disse spørsmålene?',
    'Related articles' => 'Relevante artikler',
    'You can also' => 'Du kan også',
    'Choose an instrument and rhythm, then open the player.' => 'Velg instrument og rytme, og åpne spilleren.',
    'Press Play in the widget to start the sound.' => 'Trykk Spill i widgeten for å starte lyden.',
    'The rhythm player could not load. Open SalsaNor Beat using the link below.' => 'Rytmespilleren kunne ikke lastes. Åpne SalsaNor Beat med lenken nedenfor.',
    'Showing the last available rhythm list. The program is checked again when you open the player.' => 'Viser sist tilgjengelige rytmeliste. Programmet kontrolleres på nytt når du åpner spilleren.',
    'Music style' => 'Musikkstil',
    'Instrument' => 'Instrument',
    'Rhythm' => 'Rytme',
    'Tempo (BPM)' => 'Tempo (BPM)',
    'Open player' => 'Åpne spiller',
    'Open SalsaNor Beat' => 'Åpne SalsaNor Beat',
    'Questions and answers' => 'Spørsmål og svar',
    'Questions and calendar' => 'Spørsmål og kalender',
    'Calendar' => 'Kalender',
    'Find an event' => 'Finn et arrangement',
    'Try a rhythm' => 'Prøv en rytme',
    'Questions about membership' => 'Spørsmål om medlemskap',
    'Questions could not be loaded. Use the FAQ archive or contact us.' => 'Spørsmålene kunne ikke hentes. Bruk FAQ-oversikten eller kontakt oss.',
    'No matching question. Try another phrase or contact us.' => 'Fant ikke et passende spørsmål. Prøv andre ord eller kontakt oss.',
    'Choose a question' => 'Velg et spørsmål',
    'Read the original answer' => 'Les svaret på nettsiden',
    'All topics' => 'Alle emner',
    'Topic' => 'Emne',
    'Search questions' => 'Søk i spørsmål',
    'See all questions' => 'Se alle spørsmål',
    'Show more questions' => 'Vis flere spørsmål',
    'Events could not be loaded. Use the calendar or contact us.' => 'Arrangementene kunne ikke hentes. Bruk kalenderen eller kontakt oss.',
    'No events in this date range.' => 'Ingen arrangementer i dette tidsrommet.',
    'Choose a date range of up to 90 days.' => 'Velg et tidsrom på inntil 90 dager.',
    'See event' => 'Se arrangement',
    'See courses in this term' => 'Se kurs i perioden',
    'Course term' => 'Kursperiode',
    'All day' => 'Hele dagen',
    'See calendar' => 'Se kalenderen',
    'Show more events' => 'Vis flere arrangementer',
    'All categories' => 'Alle kategorier',
    'Category' => 'Kategori',
    'Date range' => 'Tidsrom',
    'Next 30 days' => 'Neste 30 dager',
    'Today' => 'I dag',
    'This weekend' => 'Denne helgen',
    'Custom dates' => 'Velg datoer',
    'From date' => 'Fra dato',
    'Through date' => 'Til og med dato',
    'More results are available in the source archive.' => 'Flere treff finnes i kildeoversikten.',
    'Approved FAQ synonyms' => 'Godkjente FAQ-synonymer',
    'One line per synonym: language | published FAQ ID | phrase. Languages: nb or en. Up to 200 lines.' => 'Én linje per synonym: språk | publisert FAQ-ID | frase. Språk: nb eller en. Inntil 200 linjer.',
    'Check the synonym format and published FAQ IDs. Previous synonyms were kept.' => 'Kontroller synonymformat og publiserte FAQ-ID-er. Tidligere synonymer ble beholdt.',
    'Last successful source read' => 'Siste vellykkede innlesing',
    'Not read yet' => 'Ikke lest ennå',
    'Test a phrase' => 'Test en frase',
    'Uses saved synonyms and public sources. The phrase is not stored.' => 'Bruker lagrede synonymer og offentlige kilder. Frasen lagres ikke.',
    'Language' => 'Språk',
    'Question' => 'Spørsmål',
    'Choose an action' => 'Velg en handling',
    'More help' => 'Mer hjelp',
    'Animate assistant' => 'La assistenten ta en piruett',
    'Seasonal accessories' => 'Sesongtilbehør',
    'Spring flower' => 'Vårblomst',
    'Summer sunglasses' => 'Solbriller',
    'Autumn scarf' => 'Høstskjerf',
    'Christmas hat' => 'Nisselue',
    'Halloween' => 'Halloween',
    'New Year' => 'Nyttår',
    'Easter' => 'Påske',
    'Winter' => 'Vinter',
    'Rueda Congress' => 'Rueda Congress',
    'Norwegian Constitution Day' => '17. mai',
    'Open the rhythm orchestra' => 'Åpne rytmeorkesteret',
    'Enable accessory' => 'Aktiver tilbehøret',
    'First day with accessory' => 'Første dag med tilbehøret',
    'First day without accessory' => 'Første dag uten tilbehøret',
    'Periods use Oslo time. The end date is the first day without the accessory. Dates include the year; periods do not repeat automatically.' => 'Periodene bruker Oslo-tid. Sluttdato er første dag uten tilbehøret. Datoene inkluderer årstall; periodene gjentas ikke automatisk.',
    'Each enabled season needs a start date and a later end date.' => 'Hver aktiv sesong må ha en startdato og en senere sluttdato.',
    'Season periods cannot overlap. Previous season settings were kept.' => 'Sesongperioder kan ikke overlappe. Tidligere sesonginnstillinger ble beholdt.',
    'Active assistant' => 'Aktiv assistent',
    'Administrators only' => 'Kun administratorer',
    'All dance styles' => 'Alle dansestiler',
    'All days' => 'Alle dager',
    'All levels' => 'Alle nivåer',
    'All terms' => 'Alle perioder',
    'All visitors' => 'Alle besøkende',
    'Assistant' => 'Assistent',
    'Automatic' => 'Automatisk',
    'Back' => 'Tilbake',
    'Become a member' => 'Bli medlem',
    'Bottom left' => 'Nederst til venstre',
    'Bottom right' => 'Nederst til høyre',
    'Cancelled' => 'Avlyst',
    'Check the membership year, dates and HTTPS address before saving this product.' => 'Kontroller medlemsår, datoer og HTTPS-adresse før du lagrer produktet.',
    'Choose a page for each destination. WPML can find its translation automatically.' => 'Velg en side for hvert mål. WPML kan finne oversettelsen automatisk.',
    'Choose courses, membership or contact above.' => 'Velg kurs, medlemskap eller kontakt ovenfor.',
    'Close' => 'Lukk',
    'Complete beginner' => 'Helt ny',
    'Contact' => 'Kontakt',
    'Contact us' => 'Kontakt oss',
    'Copy' => 'Kopier',
    'Copy %s' => 'Kopier %s',
    'Corner' => 'Hjørne',
    'Course details' => 'Se kursinfo',
    'Courses' => 'Kurs',
    'Courses could not be loaded. Visit the course listing or contact us.' => 'Kursene kunne ikke hentes. Følg lenken til kursoversikten eller kontakt oss.',
    'Courses in Oslo' => 'Kurs i Oslo',
    'Courses in Trondheim (In Norwegian)' => 'Kurs i Trondheim',
    'Dance style' => 'Dansestil',
    'Day of the week' => 'Ukedag',
    'Distance from side (px)' => 'Avstand fra sidekant (px)',
    'Distance from top or bottom (px)' => 'Avstand fra topp eller bunn (px)',
    'Drop-in only' => 'Kun drop-in',
    'Email address' => 'E-postadresse',
    'Email address copied.' => 'Adressen er kopiert.',
    'Enable assistant' => 'Aktiver assistenten',
    'English' => 'Engelsk',
    'Filters' => 'Filtre',
    'Find a course and register' => 'Finn kurs og meld deg på',
    'Find help' => 'Finn hjelp',
    'Finished' => 'Avsluttet',
    'First closed day' => 'Første stengte dag',
    'First sales day' => 'Første salgsdag',
    'Friday' => 'Fredag',
    'Full' => 'Fullt',
    'Go to the contact form' => 'Gå til kontaktskjemaet',
    'Help' => 'Hjelp',
    'In Norwegian' => 'På norsk',
    'Join the waiting list' => 'Sett meg på venteliste',
    'Last verified' => 'Sist bekreftet',
    'Level' => 'Nivå',
    'Loading …' => 'Henter …',
    'Logged-in users only' => 'Kun innloggede brukere',
    'Mascot sound' => 'Maskotlyd',
    'Membership' => 'Medlemskap',
    'Membership products' => 'Medlemsprodukter',
    'Membership year' => 'Medlemsår',
    'Monday' => 'Mandag',
    'New product' => 'Nytt produkt',
    'No results. Try fewer filters or check the course listing for the next term.' => 'Ingen treff. Prøv færre filtre eller se neste periode i kursoversikten.',
    'Norway' => 'Norge',
    'Norway · general enquiries' => 'Norge · generelle henvendelser',
    'Norwegian' => 'Norsk',
    'Oslo courses' => 'Kurs i Oslo',
    'Oslo · courses' => 'Oslo · kurs',
    'Pages and languages' => 'Sider og språk',
    'Position in list' => 'Plass i listen',
    'Position on screen' => 'Plassering på skjermen',
    'Product type' => 'Produkttype',
    'Unavailable page (#%d)' => 'Utilgjengelig side (nr. %d)',
    'Recipients' => 'Mottakere',
    'Register' => 'Meld meg på',
    'Registration closed' => 'Påmeldingen er stengt',
    'Registration form URL' => 'Lenke til innmeldingsskjema',
    'Registration has not opened' => 'Påmeldingen har ikke åpnet',
    'Registration open' => 'Åpen påmelding',
    'Registration opens' => 'Påmeldingen åpner',
    'Registration status to be confirmed' => 'Påmelding må avklares',
    'Regular' => 'Ordinært',
    'Regular membership %d' => 'Ordinært medlemskap %d',
    'Results: %d' => 'Antall treff: %d',
    'SalsaNor assistant settings' => 'Innstillinger for SalsaNor-assistent',
    'SalsaNor help' => 'Hjelp med SalsaNor',
    'Saturday' => 'Lørdag',
    'Save changes' => 'Lagre endringer',
    'Search' => 'Søk',
    'Search by course or date' => 'Søk etter kurs eller dato',
    'See all courses' => 'Se hele kursoversikten',
    'See the registration form for the current price.' => 'Se gjeldende pris i innmeldingen.',
    'See time and venue' => 'Se tid og oppmøtested',
    'Show more courses' => 'Vis flere kurs',
    'Sunday' => 'Søndag',
    'Term' => 'Periode',
    'The address is selected. Copy it using the keyboard or copy menu.' => 'Adressen er markert. Kopier den med tastaturet eller kopieringsmenyen.',
    'The course has started' => 'Kurset har startet',
    'The end date is the first closed day, in Oslo time. Clear the form URL to remove a product.' => 'Sluttdatoen er første stengte dag i Oslo-tid. Fjern skjemalenken for å slette et produkt.',
    'The offsets apply to the selected corner on mobile and desktop.' => 'Avstandene gjelder det valgte hjørnet på mobil og datamaskin.',
    'Thursday' => 'Torsdag',
    'Top left' => 'Øverst til venstre',
    'Top right' => 'Øverst til høyre',
    'Trondheim' => 'Trondheim',
    'Trondheim · local branch' => 'Trondheim · lokallag',
    'Tuesday' => 'Tirsdag',
    'Validity in English' => 'Gyldighet på engelsk',
    'Validity in Norwegian' => 'Gyldighet på norsk',
    'Visibility' => 'Synlighet',
    'Visit the membership page' => 'Se medlemssiden',
    'Visit the membership page for current registration.' => 'Se medlemssiden for gjeldende innmelding.',
    'Waiting list' => 'Venteliste',
    'Wednesday' => 'Onsdag',
    'What do you need help with?' => 'Hva trenger du hjelp med?',
    'Who can see the assistant?' => 'Hvem kan se assistenten?',
];

function supported_language(string $code): ?string
{
    $base = strtolower(explode('-', str_replace('_', '-', $code), 2)[0]);
    return match ($base) {
        'en' => 'en',
        'es' => 'es',
        'nb', 'no' => 'nb',
        default => null,
    };
}

function language(): string
{
    return supported_language((string) (apply_filters('wpml_current_language', null) ?: determine_locale())) ?? 'nb';
}

/** WPML may configure Bokmål as no or nb, or give English a regional code. */
function site_language(string $lang, ?string $requested = null): string
{
    $current = apply_filters('wpml_current_language', null);
    $default = apply_filters('wpml_default_language', null);
    $configured = array_filter([$current, $default], 'is_string');
    foreach ($configured as $code) {
        if (supported_language($code) === $lang && ($requested === null || strcasecmp($requested, $code) === 0)) {
            return $code;
        }
    }

    // The language-switcher filter needs the main query. Admin and REST have no main query.
    global $sitepress;
    $active = did_action('wp') ? apply_filters('wpml_active_languages', [], ['skip_missing' => 0]) : [];
    if (!$active && is_callable([$sitepress, 'get_active_languages'])) {
        $active = $sitepress->get_active_languages();
    }
    $codes = array_merge($configured, array_keys((array) $active));
    if ($requested !== null) {
        foreach ($codes as $code) {
            if (strcasecmp(str_replace('_', '-', $requested), str_replace('_', '-', $code)) === 0) {
                return $code;
            }
        }
    }
    foreach ($codes as $code) {
        if (supported_language($code) === $lang) {
            return $code;
        }
    }
    return $lang;
}

function with_site_language(string $code, callable $work): mixed
{
    $previous = apply_filters('wpml_current_language', null);
    if (!$previous || $previous === $code) {
        return $work();
    }
    do_action('wpml_switch_language', $code);
    try {
        return $work();
    } finally {
        do_action('wpml_switch_language', $previous);
    }
}

function label(string $lang, string $english): string
{
    $fallback = match ($lang) { 'nb' => BOKMAL[$english] ?? $english, 'es' => SPANISH[$english] ?? $english, default => $english };
    if (supported_language(determine_locale()) === $lang) {
        $localized = translate($english, 'salsanor-assistent');
        if ($localized !== $english) {
            $fallback = $localized;
        }
    }
    if (!has_filter('wpml_translate_single_string')) {
        return $fallback;
    }
    $value = apply_filters('wpml_translate_single_string', $english, STRING_CONTEXT, $english, site_language($lang));
    return is_string($value) && $value !== $english ? $value : $fallback;
}

function rule_name(array $product): string
{
    return 'membership.' . $product['type'] . '.' . $product['year'] . '.' . substr(sha1($product['url']), 0, 12);
}

function register_wpml_strings(): void
{
    if (!has_action('wpml_register_single_string')) {
        return;
    }
    $rules = [];
    foreach (options()['memberships'] as $product) {
        if ($product['rule_nb'] !== '') {
            $rules[rule_name($product)] = $product['rule_nb'];
        }
    }
    $source = site_language('nb');
    $englishCode = site_language('en');
    $revision = md5(serialize([BOKMAL, $source, $englishCode, $rules]));
    if (get_option('salsanor_assistent_strings_revision') === $revision) {
        return;
    }
    foreach (array_keys(BOKMAL) as $english) {
        do_action('wpml_register_single_string', STRING_CONTEXT, $english, $english, false, $englishCode);
    }
    foreach ($rules as $name => $rule) {
        do_action('wpml_register_single_string', STRING_CONTEXT, $name, $rule, false, $source);
    }
    update_option('salsanor_assistent_strings_revision', $revision, false);
}

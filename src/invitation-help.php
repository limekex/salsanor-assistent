<?php

declare(strict_types=1);
namespace SalsaNor\Assistant;

const INVITATION_HELP = [
    'Invitation pilot' => 'Invitations appear only on selected pilot pages. Frequency limits also apply on later visits in the same browser.',
    'Enable invitation pilot' => 'Allow automatic tips on the selected pilot pages. The assistant still opens normal help when clicked.',
    'Timing and frequency' => 'All limits apply together. A session ends after 30 minutes without an active page. Not now also ends invitations for that session; Turn off tips lasts until the visitor enables them again.',
    'Visible seconds before invitation' => 'Wait 1–3600 seconds while the page is visible and active. Forms, open menus and dialogs block invitations. Other frequency limits still apply. Default: 45 seconds.',
    'Maximum invitations per session' => 'Upper limit for one visit. A session ends after 30 minutes without an active page. The same invitation appears at most once per session.',
    'Hours between invitations across visits' => 'Minimum time since any invitation was shown, including on earlier visits. A new session does not reset this pause.',
    'Maximum invitations in seven days' => 'Maximum number shown during the previous seven days, including today. This is a rolling limit, not a calendar week.',
    'Days before repeating the same invitation' => 'Minimum days before the same message may appear again. Other messages still follow the overall limits.',
    'Days without invitations after Not now' => 'How long all invitations pause after the visitor chooses Not now or presses Escape. Turn off tips has no automatic expiry.',
    'Seconds before an invitation closes automatically' => 'How long the bubble remains visible. Hover or keyboard focus pauses automatic closing, but an expired source still closes it.',
    'Bubble placement' => 'The bubble follows the assistant and stays inside the visible screen. On narrow screens it moves above or below the figure.',
    'Bubble height on the assistant (%)' => 'Height measured upwards from the bottom of the figure: 0 is the bottom, 50 is the middle and 100 is the top. Default: 60, slightly above the middle. Screen edges may limit placement.',
    'Pilot pages' => 'Choose each pilot page explicitly, including each translation. A page type alone never enables invitations across the site.',
    'Pilot page' => 'Search by page name or ID and choose a result. Only these pages can display automatic invitations; add translated pages separately.',
    'Browser storage' => 'Limits are stored locally without a visitor identifier. They are shared across tabs on this origin, not across browsers, devices or language domains. Clearing browser storage resets them. If reliable storage is unavailable, invitations stay off.',
    'Invitations' => 'Eligible messages take turns according to their weights. Messages in a repeat pause let others through. The rotation is stored in this browser; the initial position varies for new visitors. Missing language text is never replaced automatically.',
    'Invitation' => 'Configure one approved message, its language, target and publication interval. Only eligible messages on the selected pilot pages can appear.',
    'Include this invitation' => 'Enable this message within its publication interval. The invitation pilot must also be enabled.',
    'Message type' => 'Page help opens the assistant. Did you know links to a public page. Upcoming activity uses dates from RegiNor or an event occurrence.',
    'Language' => 'Show this message only in the selected site language. Add a separate message for each translation; missing translations are not replaced.',
    'Target page type' => 'Restrict the message to this kind of page within the pilot. Any validated page type includes every eligible pilot page.',
    'Only this pilot page (optional)' => 'Optionally restrict this message to one of the pilot pages. Leave empty to use all pilot pages that match the selected page type.',
    'Approved message' => 'The text visitors see, up to 240 characters. For activities only, use {date} for the start date and {days} for calendar days until it in Oslo time. Write the activity name yourself in the selected language.',
    'Action label' => 'Describe the icon action in the selected language, up to 60 characters. Used as the accessible name and hover title, for example Register now or Read more.',
    'Priority (display weight)' => 'Choose 0–100. Values 100, 50 and 25 give about 4, 2 and 1 impressions when all messages are eligible. Zero has the minimum weight of 1; use the checkbox to disable a message. Visitor cooldowns apply first.',
    'Starts at (Oslo)' => 'The message becomes eligible at this date and time in Oslo. Invalid or ambiguous times during daylight-saving changes are rejected.',
    'Ends before (Oslo)' => 'The message stops at this date and time in Oslo. The end must be after the start. An activity may stop earlier when it starts or becomes unavailable.',
    'Activity source' => 'Choose a RegiNor course group, course period or a specific event occurrence. Dates and availability are checked against the public source.',
    'Course invitation action' => 'Course details opens the course page. Register opens its registration link and only appears while registration is open. Full courses and waiting lists do not show direct registration invitations.',
    'Public page' => 'Choose the published page opened by the tip. If it becomes unavailable, the invitation is hidden.',
    'RegiNor period ID' => 'Choose the course period that provides dates. For a course invitation, also choose a group belonging to this period.',
    'RegiNor group ID' => 'Choose the course group within the selected period. Its start and registration status determine whether the invitation can appear.',
    'TEC occurrence ID' => 'Choose a specific event date, including for recurring events. Cancelled, postponed, started or unavailable occurrences do not produce invitations.',
    'Preview invitation' => 'Shows all eligible messages and their relative shares using unsaved settings and current public sources. Saves no settings or statistics. Visitor cooldowns and browsing activity are not simulated.',
    'Public page URL' => 'Enter the full public URL of a selected pilot page. The preview resolves its page context and checks eligible messages.',
    'Preview language' => 'Simulate this site language. The pilot page and message must match that language.',
    'Preview time (Oslo)' => 'Test which message would be selected at this date and time in Oslo. Source publication and availability are checked against current data.',
];

function invitation_help(string $lang, string $title): void
{
    ?><span class="sa-settings-help" data-settings-help>
        <button type="button" class="sa-help-toggle" aria-label="<?= esc_attr(label($lang, 'Help') . ': ' . label($lang, $title)) ?>" aria-expanded="false"><span aria-hidden="true">i</span></button>
        <span class="sa-help-content" role="tooltip" hidden><?= esc_html(label($lang, INVITATION_HELP[$title])) ?></span>
    </span><?php
}

function invitation_field_label(string $lang, string $title, string $id, string $help = ''): void
{
    ?><span class="sa-field-heading"><label for="<?= esc_attr($id) ?>"><?= esc_html(label($lang, $title)) ?></label><?php invitation_help($lang, $help ?: $title); ?></span><?php
}

// Local frequency control only: no visitor identifier, URL, phrase or analytics key.
import {nextInvitation, validRotation, validWeightedItems} from './invitation-rotation.js?v=0.12.4';
export const HISTORY_KEY = 'salsanor.invitation-history.v1';
export const PREFERENCES_KEY = 'salsanor.assistant-preferences.v1';
const HOUR = 3600000, DAY = 24 * HOUR, SESSION = 30 * 60000, RETENTION = 180 * DAY;
const validTime = n => Number.isSafeInteger(n) && n >= 0;
const validId = id => typeof id === 'string' && /^[a-zA-Z0-9_-]{1,64}$/.test(id);
export function validPolicy(p) {
    return !!p && (p.bubble_height_percent === undefined || (Number.isInteger(p.bubble_height_percent) && p.bubble_height_percent >= 0 && p.bubble_height_percent <= 100))
        && Object.entries({delay_seconds:[1,3600],max_per_session:[1,3],cooldown_hours:[1,720],max_per_week:[1,7],repeat_days:[1,180],dismiss_days:[1,180],display_seconds:[10,60]})
        .every(([key,[min,max]]) => Number.isInteger(p[key]) && p[key] >= min && p[key] <= max);
}
export function historyState(raw, now) {
    let state = raw === null ? {v:1,lastActive:0,count:0,dismissed:false,sessionIds:[],shown:[],snoozeUntil:0} : JSON.parse(raw);
    if (!state || state.v !== 1 || !validTime(state.lastActive) || state.lastActive > now || !validTime(state.snoozeUntil)
        || !Number.isInteger(state.count) || state.count < 0 || state.count > 3 || typeof state.dismissed !== 'boolean'
        || !Array.isArray(state.sessionIds) || state.sessionIds.length > 3 || !state.sessionIds.every(validId)
        || !Array.isArray(state.shown) || state.shown.length > 512 || !state.shown.every(item => validId(item.id) && validTime(item.at) && item.at <= now)
        || (state.rotation !== undefined && !validRotation(state.rotation))) throw Error('Invalid local invitation history');
    state.shown = state.shown.filter(item => now - item.at < RETENTION);
    if (!state.lastActive || now - state.lastActive >= SESSION) state = {...state,count:0,dismissed:false,sessionIds:[]};
    return state;
}
export function invitationAllowed(state, policy, now, id = '') {
    if (!validPolicy(policy) || (id && !validId(id)) || state.dismissed || state.count >= policy.max_per_session || state.snoozeUntil > now || state.shown.length >= 512) return false;
    if (id && state.sessionIds.includes(id)) return false;
    if (state.shown.some(item => now - item.at < policy.cooldown_hours * HOUR)) return false;
    if (state.shown.filter(item => now - item.at < 7 * DAY).length >= policy.max_per_week) return false;
    return !id || !state.shown.some(item => item.id === id && now - item.at < policy.repeat_days * DAY);
}

/** Atomic check + reservation + synchronous display, shared by all same-origin tabs. */
export function invitationHistory({storage, locks, clock = Date.now, disabled = () => false, random = Math.random}) {
    let failed = false;
    function write(state) {
        const raw = JSON.stringify(state); storage.setItem(HISTORY_KEY, raw);
        if (storage.getItem(HISTORY_KEY) !== raw) throw Error('Invitation storage did not persist');
    }
    async function transaction(work, exclusive = false) {
        if (failed || !storage || !locks?.request) return false;
        try {
            return await locks.request(HISTORY_KEY, exclusive ? {} : {ifAvailable:true}, lock => {
                if (!lock || failed) return false;
                const now = clock(), state = historyState(storage.getItem(HISTORY_KEY), now);
                return work(state, now);
            });
        } catch { failed = true; return false; }
    }
    const claimFrom = (policy, invitations, guard, display) => transaction((state, now) => {
        if (disabled() || !guard() || !validWeightedItems(invitations) || !invitationAllowed(state, policy, now)) return false;
        const eligible = invitations.filter(item => invitationAllowed(state, policy, now, item.id));
        if (!eligible.length) return false;
        const {invitation, rotation} = nextInvitation(eligible, state.rotation, random);
        state.rotation = rotation; state.lastActive = now; state.count++; state.sessionIds.push(invitation.id); state.shown.push({id:invitation.id, at:now});
        write(state); // Selection, reservation and rotation advance together, before anything becomes visible.
        display(invitation); return true;
    });
    return Object.freeze({
        touch: () => transaction((state, now) => {state.lastActive=now;write(state);return true;}),
        allowed: (policy, id = '') => transaction((state, now) => !disabled() && invitationAllowed(state, policy, now, id)),
        claimFrom,
        claim: (policy, id, guard, display) => claimFrom(policy, [{id,weight:1}], guard, display),
        dismiss: policy => transaction((state, now) => {
            if (!validPolicy(policy)) return false;
            state.lastActive=now;state.dismissed=true;state.snoozeUntil=Math.max(state.snoozeUntil,now + policy.dismiss_days * DAY);
            write(state);return true;
        }, true),
        quietSession: () => transaction((state, now) => {state.lastActive=now;state.dismissed=true;write(state);return true;}, true),
        available: () => !failed && !!storage && !!locks?.request,
    });
}

export function connectPreferences(panel) {
    let memory = {v:1,tipsDisabled:false,motionPaused:false}, volatile;
    function current() {
        if(volatile)return volatile;
        try {
            const raw = localStorage.getItem(PREFERENCES_KEY); if (raw === null) return memory;
            const stored = JSON.parse(raw);
            if (!stored || stored.v !== 1 || typeof stored.tipsDisabled !== 'boolean' || typeof stored.motionPaused !== 'boolean') throw Error('Invalid preferences');
            return memory = stored;
        } catch { return memory = {...memory,tipsDisabled:true}; }
    }
    function publish() {
        const value = current(); panel.dataset.motionPaused = String(value.motionPaused);
        panel.dispatchEvent(new CustomEvent('assistant_preferences_changed',{detail:{...value}})); return value;
    }
    function set(key, value) {
        if (!['tipsDisabled','motionPaused'].includes(key) || typeof value !== 'boolean') return false;
        const next = {...current(),[key]:value}; let saved = true;
        try {
            const raw=JSON.stringify(next);localStorage.setItem(PREFERENCES_KEY,raw);
            if(localStorage.getItem(PREFERENCES_KEY)!==raw)throw Error('Preferences did not persist');
            volatile=undefined;
        } catch {saved=false;volatile=next;}
        memory=next; panel.dataset.motionPaused=String(next.motionPaused);
        panel.dispatchEvent(new CustomEvent('assistant_preferences_changed',{detail:{...next}}));return saved;
    }
    window.addEventListener('storage', event => {if(event.key===PREFERENCES_KEY || event.key===null)publish();});
    window.addEventListener('pageshow', publish); publish();
    return Object.freeze({current,set});
}

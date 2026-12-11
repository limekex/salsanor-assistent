const validId = id => typeof id === 'string' && /^[a-zA-Z0-9_-]{1,64}$/.test(id);
export function validWeightedItems(items) {
    return Array.isArray(items) && items.length <= 30 && new Set(items.map(item => item?.id)).size === items.length
        && items.every(item => validId(item?.id) && Number.isInteger(item.weight) && item.weight >= 1 && item.weight <= 100);
}
export function validRotation(rotation) {
    return validWeightedItems(rotation) && rotation.length > 0
        && rotation.every(item => Number.isInteger(item.score) && Math.abs(item.score) <= 3000)
        && rotation.reduce((sum, item) => sum + item.score, 0) === 0;
}

/** Smooth weighted round-robin; randomize the initial phase so new visitors also see every weight. */
export function nextInvitation(items, previous, random = Math.random) {
    if (!validWeightedItems(items) || !items.length) throw Error('Invalid invitation rotation');
    const ordered = [...items].sort((a, b) => a.id < b.id ? -1 : a.id > b.id ? 1 : 0);
    const same = validRotation(previous) && ordered.length === previous.length
        && ordered.every((item, index) => item.id === previous[index].id && item.weight === previous[index].weight);
    const rotation = ordered.map((item, index) => ({id:item.id, weight:item.weight, score:same ? previous[index].score : 0}));
    const total = rotation.reduce((sum, item) => sum + item.weight, 0);
    const step = () => {
        let winner;
        for (const item of rotation) {
            item.score += item.weight;
            if (!winner || item.score > winner.score) winner = item;
        }
        winner.score -= total; return winner.id;
    };
    if (!same) {
        const gcd = (a,b) => b ? gcd(b, a % b) : a;
        const cycle = total / rotation.reduce((divisor, item) => gcd(divisor, item.weight), 0);
        const sample = random();
        if (!Number.isFinite(sample) || sample < 0 || sample >= 1) throw Error('Invalid rotation sample');
        for (let i = 0, offset = Math.floor(sample * cycle); i < offset; i++) step();
    }
    const id = step();
    return {invitation:ordered.find(item => item.id === id), rotation};
}

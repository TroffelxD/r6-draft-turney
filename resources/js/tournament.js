export const maps = ['Bank', 'Border', 'Chalet', 'Clubhouse', 'Consulate', 'Kafe', 'Lair', 'Nighthaven Labs', 'Skyscraper'];

export function lineup({ players, coach }) {
    const chemistry = players.length - new Set(players.map(p => p.team)).size;
    const base = players.reduce((sum, p) => sum + p.rating * .7 + p.fit * .3, 0) / players.length;
    return { name: 'Your draft', rating: Math.round(base + chemistry * .6 + (coach.rating - 85) * .15), pool: coach.rating };
}

function shuffle(items) {
    for (let i = items.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [items[i], items[j]] = [items[j], items[i]];
    }
    return items;
}

export function start(event, team, groupBo3 = false) {
    const teams = [team, ...event.teams.map(({roster, ...team}) => team)].map(t => ({
        ...t, wins: 0, losses: 0, diff: 0,
        strengths: Object.fromEntries(maps.map(m => [m, Math.round(+t.rating + (t.pool - 85) * .15 + Math.random() * 12 - 6)])),
    }));
    const groups = Array.from({ length: teams.length >= 12 ? 4 : 2 }, () => []);
    shuffle(teams.map((_, i) => i)).forEach((id, i) => groups[i % groups.length].push(id));
    const queue = [];
    groups.forEach((group, i) => {
        for (const [j, a] of group.entries()) {
            for (const b of group.slice(j + 1)) {
                queue.push({ a: b === 0 ? b : a, b: b === 0 ? a : b, stage: 'Group ' + 'ABCD'[i] });
            }
        }
    });
    const state = { groupBo3, name: event.name, teams, groups, queue, history: [], playoff: false, winners: [], champion: null };
    advance(state);
    return state;
}

export function standings(state, group) {
    return [...group].sort((a, b) => state.teams[b].wins - state.teams[a].wins ||
        state.teams[b].diff - state.teams[a].diff || group.indexOf(a) - group.indexOf(b));
}

function nextRound(s) {
    let seeds = s.winners;
    if (!s.playoff) {
        const ranked = s.groups.map(g => standings(s, g));
        seeds = ranked.flatMap((g, i) => [g[0], ranked[i ^ 1][1]]);
        s.playoff = true;
    }
    if (seeds.length === 1) {
        s.champion = seeds[0];
        return;
    }
    s.winners = [];
    const stage = ({8: 'Quarterfinal', 4: 'Semifinal', 2: 'Grand final'})[seeds.length];
    for (let i = 0; i < seeds.length; i += 2) {
        const [a, b] = seeds.slice(i, i + 2);
        s.queue.push({ a: b === 0 ? b : a, b: b === 0 ? a : b, stage });
    }
}

export function simulateMap(chance) {
    let left = 0, right = 0;
    while (Math.max(left, right) < 7 || (Math.abs(left - right) < 2 && Math.max(left, right) < 8)) {
        if (Math.random() < chance) left++;
        else right++;
    }
    return { left, right };
}

export function seriesSize(s) {
    return s.playoff || s.groupBo3 ? 3 : 1;
}

export function vetoStep(s) {
    const m = s.queue[0];
    if (m.pool.length === seriesSize(s) && (!m.picks || m.pool[0] === m.picks[0])) return 'Locked';
    return seriesSize(s) === 3 && m.bans.length === 1 && !m.picks ? 'Pick' : 'Ban';
}

export function veto(s, map) {
    const match = s.queue[0];
    const step = vetoStep(s);
    if (step === 'Locked' || !match.pool.includes(map)) return;
    match.pool.splice(match.pool.indexOf(map), 1);
    const advantage = m => s.teams[match.a].strengths[m] - s.teams[match.b].strengths[m];
    const priority = m => advantage(m) * (step === 'Pick' ? -1 : 1);
    const reply = match.pool.reduce((best, m) => priority(m) > priority(best) ? m : best);
    match.pool.splice(match.pool.indexOf(reply), 1);
    if (step === 'Pick') match.picks = [map, reply];
    else match.bans.push([map, reply]);
    if (match.picks && match.pool.length === 1) match.pool.unshift(...match.picks);
}

function play(s, liveScores) {
    const match = s.queue.shift();
    const a = s.teams[match.a], b = s.teams[match.b];
    match.scores = [];
    let left = 0, right = 0;
    for (const map of liveScores ? [] : match.pool) {
        const chance = 1 / (1 + Math.exp((b.strengths[map] - a.strengths[map]) / 34));
        const score = simulateMap(chance);
        match.scores.push({ map, ...score });
        if (score.left > score.right) left++;
        else right++;
        if (seriesSize(s) === 1 || Math.max(left, right) === 2) break;
    }
    if (liveScores) {
        match.scores = liveScores;
        left = liveScores.filter(score => score.left > score.right).length;
        right = liveScores.length - left;
        delete match.live;
    }
    match.winner = left > right ? match.a : match.b;
    if (s.playoff) s.winners.push(match.winner);
    else {
        s.teams[match.winner].wins++;
        s.teams[left > right ? match.b : match.a].losses++;
        const diff = match.scores.reduce((sum, score) => sum + score.left - score.right, 0);
        a.diff += diff;
        b.diff -= diff;
    }
    s.history.push(match);
}

export function advance(s, liveScores) {
    if (s.champion !== null) return;
    if (s.queue[0]?.pool) {
        if (vetoStep(s) !== 'Locked') return;
        play(s, liveScores);
    }
    while (true) {
        if (!s.queue.length) nextRound(s);
        if (s.champion !== null) return;
        const match = s.queue[0];
        match.pool = [...maps];
        match.bans = [];
        if (match.a === 0) return;
        while (vetoStep(s) !== 'Locked') {
            const edge = m => (vetoStep(s) === 'Pick' ? -1 : 1) *
                (s.teams[match.a].strengths[m] - s.teams[match.b].strengths[m]);
            veto(s, match.pool.reduce((worst, m) => edge(m) < edge(worst) ? m : worst));
        }
        play(s);
    }
}

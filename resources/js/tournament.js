import { schedule, nextStage } from './sixInvitational.js';

export const maps = ['Clubhouse','Chalet','Bank','Fortress','Border','Lair','Nighthaven Labs','Villa','Kafe'];

export function updatePool(run) {
    const replacements={Consulate:'Fortress',Skyscraper:'Villa'};
    for (const team of run.teams) {
        for (const [old,name] of Object.entries(replacements)) {
            team.strengths[name] ??= Math.round(team.rating + ((team.pool??85)-85)*.15);
        }
    }
    for (const m of run.queue) {
        if (m.live || !m.pool) continue;
        const selected=[...m.bans.flat(),...(m.picks ?? [])];
        if (selected.some(name=>replacements[name])) {
            m.pool=[...maps];
            m.bans=[];
            delete m.picks;
            m.poolChanged=true;
        } else m.pool=m.pool.map(name=>replacements[name] ?? name);
    }
}

export function effectiveRating(player) {
    const overall = player?.rating ?? 85;
    return (overall + 4 * (player?.fit ?? overall)) / 5;
}

function teamBase(players) {
    return players.reduce((sum, p) => sum + effectiveRating(p), 0) / players.length;
}

function opponentTeam({ roster, ...team }) {
    if (roster?.length === 5) team.rating = Math.round(teamBase(roster));
    return team;
}

// Preserve the draw, map variation, results and clock in existing saves.
export function refreshStrengths(run, data) {
    updatePool(run);
    const event = data.events.find(e => e.name === run.name);
    if (!event) return;
    const teams = [lineup(data), ...event.teams.map(opponentTeam)];
    run.teams.forEach((team, i) => {
        const updated = i === 0 ? teams[0] : teams.slice(1).find(t => t.name === team.name);
        if (!updated) return;
        const change = updated.rating - team.rating;
        team.rating = updated.rating;
        for (const map in team.strengths) team.strengths[map] += change;
    });
    const match = run.queue[0];
    if (!match?.live) return;
    const rival = run.teams[match.b];
    const roster = event.teams.find(t => t.name === rival.name)?.roster ?? [];
    match.live.sides.forEach((side, i) => {
        const source = i ? roster : data.players;
        side.forEach(p => {
            const player = source.find(candidate => candidate.name === p.name);
            if (player) p.rating = effectiveRating(player);
        });
    });
    for (const item of match.live.maps) {
        item.edge = run.teams[0].strengths[item.map] - rival.strengths[item.map];
    }
}

export function lineup({ players, coach }) {
    const chemistry = players.length - new Set(players.map(p => p.team)).size;
    const base = teamBase(players);
    return { name: 'Your draft', rating: Math.round(base + chemistry * .6 + (coach.rating - 85) * .15), pool: coach.rating };
}

function shuffle(items) {
    for (let i = items.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [items[i], items[j]] = [items[j], items[i]];
    }
    return items;
}

export function start(event, team, groupBo3 = false, replaced = null) {
    const teams = [team, ...event.teams.filter(t => t.name !== replaced).map(opponentTeam)].map(t => ({
        ...t, wins: 0, losses: 0, diff: 0,
        strengths: Object.fromEntries(maps.map(m => [m, Math.round(+t.rating + (t.pool - 85) * .15 + Math.random() * 12 - 6)])),
    }));
    if (replaced) {
        const run = { si:true, replaced, year:event.year, name:event.name, teams, groupBo3:true,
            ...schedule(event.year,teams,replaced), history:[], playoff:false, winners:[], champion:null };
        advance(run);
        return run;
    }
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

export function playoffRounds(s) {
    const stages = ['Quarterfinal', 'Semifinal', 'Grand final'].slice(s.groups.length === 4 ? 0 : 1);
    const matches = [...s.history, ...s.queue];
    const rounds = [];
    for (const [level, stage] of stages.entries()) {
        const actual = matches.filter(m => m.stage === stage);
        const previous = rounds.at(-1)?.games;
        const games = Array.from({length: s.groups.length / 2 ** level}, (_, i) => {
            const match = actual[i];
            const scores = match?.scores ?? match?.live?.scores ?? [];
            const wins = scores.filter(m => m.left > m.right).length;
            const live = match?.live;
            const current = match && match === s.queue[0];
            const label = match?.winner != null ? 'Final' : live?.finished ? 'Complete' :
                live ? 'Live' : current ? 'Up next' : 'Pending';
            const rows = [0, 1].map(side => {
                const feeder = previous?.[2 * i + side];
                const id = match ? (side ? match.b : match.a) : feeder?.winner;
                const placeholder = feeder ? 'Winner ' + feeder.code :
                    'Group ' + 'ABCD'[side ? i ^ 1 : i] + (side ? ' · 2nd' : ' · 1st');
                return { id, placeholder, score: scores.length || live ? (side ? scores.length - wins : wins) : '–' };
            });
            return {
                code: ({Quarterfinal:'QF', Semifinal:'SF', 'Grand final':'GF'})[stage] + (i+1),
                rows, label, current, winner: match?.winner,
                detail: live && !live.finished ? live.maps[live.index].map + ' · ' + live.left + '–' + live.right : '',
            };
        });
        rounds.push({stage, games});
    }
    return rounds;
}

function nextRound(s) {
    if (s.si) return nextStage(s);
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

export function simulateMap(chance, left=0, right=0) {
    while (Math.max(left, right) < 7 || (Math.abs(left - right) < 2 && Math.max(left, right) < 8)) {
        if (Math.random() < chance) left++;
        else right++;
    }
    return { left, right };
}

export function seriesSize(s) {
    if (s.si && s.queue[0]?.stage === 'Grand final') return 5;
    return s.playoff || s.groupBo3 ? 3 : 1;
}

export function vetoStep(s) {
    const m = s.queue[0];
    if (m.pool.length === seriesSize(s) && (!m.picks || m.pool[0] === m.picks[0])) return 'Locked';
    if (seriesSize(s) === 5) return m.bans.length === 1 && (m.picks?.length ?? 0) < 4 ? 'Pick' : 'Ban';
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
    if (step === 'Pick') match.picks = [...(match.picks ?? []),map, reply];
    else match.bans.push([map, reply]);
    if (match.picks && match.pool.length === 1) match.pool.unshift(...match.picks);
}

function autoVeto(s) {
    const match=s.queue[0];
    while (vetoStep(s)!=='Locked') {
        const edge = m => (vetoStep(s) === 'Pick' ? -1 : 1) *
            (s.teams[match.a].strengths[m] - s.teams[match.b].strengths[m]);
        veto(s, match.pool.reduce((worst, m) => edge(m) < edge(worst) ? m : worst));
    }
}

export function fastForward(s,all=false) {
    while (s.champion===null) {
        autoVeto(s);
        advance(s);
        if(!all)return;
    }
}

function play(s, liveScores) {
    const target = Math.ceil(seriesSize(s) / 2);
    const match = s.queue.shift();
    const a = s.teams[match.a], b = s.teams[match.b];
    const live=match.live;
    match.scores = [...(liveScores ?? live?.scores ?? [])];
    let left = match.scores.filter(score=>score.left>score.right).length;
    let right = match.scores.length-left;
    for (const map of match.pool.slice(match.scores.length)) {
        if (Math.max(left,right)>=target)break;
        const chance = 1 / (1 + Math.exp((b.strengths[map] - a.strengths[map]) / 34));
        const resume=live && !live.mapOver && live.index===match.scores.length;
        const score = resume ? simulateMap(chance,live.left,live.right) : simulateMap(chance);
        match.scores.push({ map, ...score });
        if (score.left > score.right) left++;
        else right++;
        if (Math.max(left, right) === target) break;
    }
    delete match.live;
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
        autoVeto(s);
        play(s);
    }
}

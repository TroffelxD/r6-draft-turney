import { effectiveRating } from './tournament.js';

const pick = list => list[Math.floor(Math.random() * list.length)];
const active = side => side.filter(p => p.alive);

export function beginLive(run, data) {
    const match = run.queue[0];
    const rival = run.teams[match.b];
    const event = data.events.find(e => e.name === run.name);
    const roster = event?.teams.find(t => t.name === rival.name)?.roster ?? rival.roster;
    match.live = createLive(match.pool, data.players, { ...rival, roster }, run.teams[0].strengths);
}

export function createLive(pool, players, opponent, strengths) {
    const sides = [players, opponent.roster || []].map(roster =>
        Array.from({ length: 5 }, (_, i) => ({
            name: roster[i]?.name ?? 'Stand-in',
            rating: effectiveRating(roster[i]),
            role: roster[i]?.role,
            kills: 0, deaths: 0,
        })));
    const game = {
        sides, maps: pool.map(map => ({ map, edge: strengths[map] - opponent.strengths[map] })),
        scores: [], index: 0, left: 0, right: 0, log: [], finished: false,
    };
    nextRound(game);
    return game;
}

function log(g, text, side = null) {
    g.log.unshift({ time: g.time, text, side, planted: g.planted });
    g.log.length = Math.min(60, g.log.length);
}

export function nextRound(g) {
    if (g.finished) return;
    if (g.mapOver) {
        g.index++;
        g.left = g.right = 0;
    }
    const n = g.left + g.right;
    Object.assign(g, {
        round: n + 1, attack: (n < 12 ? Math.floor(n / 6) : n % 2) ^ (g.index % 2),
        time: 180, planted: false, action: null, result: '', mapOver: false,
    });
    g.sides.flat().forEach(p => { p.alive = true; });
    log(g, 'Round ' + g.round + ' · Action phase');
}

function award(g, side, reason) {
    g.result = (side === 0 ? 'Round won' : 'Round lost') + ' · ' + reason;
    log(g, g.result, side);
    if (side === 0) g.left++;
    else g.right++;
    const high = Math.max(g.left, g.right);
    if (high < 7 || (high < 8 && Math.abs(g.left - g.right) < 2)) return;
    g.mapOver = true;
    g.scores.push({map:g.maps[g.index].map, left:g.left, right:g.right});
    const wins = g.scores.filter(m => m.left > m.right).length;
    g.finished = Math.max(wins, g.scores.length - wins) > g.maps.length / 2;
}

function duel(g) {
    const units = g.sides.map(active);
    const fighters = units.map(list => pick(list));
    const edge = g.maps[g.index].edge + (fighters[0].rating - fighters[1].rating) * .4;
    const odds = Math.log(units[0].length / units[1].length) * .45 + edge / 27;
    const busy = g.action && fighters[g.action.side].name === g.action.name;
    const win = busy ? 1 - g.action.side : Number(Math.random() >= 1 / (1 + Math.exp(-odds)));
    const victim = fighters[1 - win];
    fighters[win].kills++;
    victim.deaths++;
    victim.alive = false;
    log(g, fighters[win].name + ' eliminated ' + victim.name, win);
    if (g.action && g.action.side !== win && g.action.name === victim.name) {
        log(g, 'Interaction interrupted');
        g.action = null;
    }
    if (units[1 - win].length === 1 && (!g.planted || win === g.attack)) award(g, win, 'Elimination');
}

// One simulated second. No round or map winner is sampled in advance.
export function tick(g) {
    if (g.result) return;
    g.time = Math.max(0, g.time - 1);
    const atk = g.attack, def = 1 - atk;
    if (g.planted && !g.time) return award(g, atk, 'Defuser activated');
    if (g.action && --g.action.remaining === 0) {
        if (g.planted) return award(g, def, 'Defuser disabled');
        g.planted = true;
        g.action = null;
        g.time = 45;
        log(g, 'Defuser planted', atk);
        return;
    }
    if (!g.action && !g.planted && !g.time) return award(g, def, 'Time expired');
    const attackers = active(g.sides[atk]);
    const contact = g.planted || g.time < 35 ? .105 : g.time < 100 ? .055 : .023;
    if (attackers.length && Math.random() < contact) duel(g);
    if (g.result || g.action) return;
    if (!g.time) return award(g, def, 'Plant denied');
    const attempt = g.planted
        ? !active(g.sides[atk]).length || (g.time < 29 && Math.random() < .08)
        : g.time < 60 && Math.random() < (g.time < 12 ? .22 : .031);
    if (attempt) {
        const side = g.planted ? def : atk;
        const candidates = active(g.sides[side]);
        const actor = candidates.find(p => p.role === 'support') ?? pick(candidates);
        g.action = { name: actor.name, side, remaining: 7 };
        log(g, actor.name + (g.planted ? ' started disabling' : ' started planting'), side);
    }
}

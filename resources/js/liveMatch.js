import { effectiveRating } from './tournament.js';
import { floorAt } from './mapGeometry.js';
import { callTrade, tradeSide } from './tactics.js';
import { damage, gadgets, medical, prepare, vulnerability } from './combat.js';
import { deploy, move, eligible, center, roomAt, layout } from './tacticalMap.js';

const pick = list => list[Math.floor(Math.random() * list.length)];
const active = side => side.filter(p => p.alive);

export function beginLive(run, data) {
    const match = run.queue[0];
    const rival = run.teams[match.b];
    const event = data.events.find(e => e.name === run.name);
    const roster = event?.teams.find(t => t.name === rival.name)?.roster ?? rival.roster;
    match.live = createLive(match.pool, data.players, { ...rival, roster }, run.teams[0].strengths, match.loadout);
    match.live.strategy=match.strategy ?? ['Adaptive','Adaptive'];
}

export function createLive(pool, players, opponent, strengths, loadout) {
    const sides = [players, opponent.roster || []].map(roster =>
        Array.from({ length: 5 }, (_, i) => ({
            name: roster[i]?.name ?? 'Stand-in',
            rating: effectiveRating(roster[i]),
            role: roster[i]?.role,
            kills: 0, deaths: 0,
        })));
    const game = {
        sides, loadout, maps: pool.map(map => ({ map, edge: strengths[map] - opponent.strengths[map] })),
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
    deploy(g);
    prepare(g);
    log(g, 'Round ' + g.round + ' · Action phase');
}

function award(g, side, reason) {
    const {play,calls}=g.board;
    if(play && calls){
        g.siteHistory ??= {};
        g.siteHistory[play.key]={attackLost:side!==g.attack,primary:play.primary,push:calls[0],hold:calls[1]};
    }
    g.lastCalls=g.board.calls;
    g.lastWinner=side;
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

function duel(g, pairs) {
    const units = g.sides.map(active);
    const fighters = pairs.find(pair=>tradeSide(g,pair)>=0) ?? pick(pairs);
    const counter=tradeSide(g,fighters);
    const edge = g.maps[g.index].edge + (fighters[0].rating - fighters[1].rating) * .4;
    const exposed = p => (p.mark ? .45 : 0) + (p.stun ? .65 : 0) + (p.charging ? .4 : 0);
    const odds = (counter===0 ? .45:counter===1?-.45:0) + vulnerability(g,fighters[1],1)-vulnerability(g,fighters[0],0) +
        exposed(fighters[1]) - exposed(fighters[0]) + Math.log(units[0].length / units[1].length) * .45 + edge / 27;
    const busy = g.action && fighters[g.action.side] === g.sides[g.action.side][g.action.index];
    const win = busy ? 1 - g.action.side : Number(Math.random() >= 1 / (1 + Math.exp(-odds)));
    const victim = fighters[1 - win];
    fighters[win].aid=null;
    const from = fighters[win].pos, to = victim.pos;
    from.angle = Math.atan2(to.y-from.y,to.x-from.x)*180/Math.PI;
    g.board.shot = {x1:from.x,y1:from.y,x2:to.x,y2:to.y,side:win,age:0};
    const head = Math.random() < (fighters[win].blind ? .03 : .19);
    const vertical=floorAt(from)!==floorAt(to);
    const floors=layout(g.maps[g.index].map).floors;
    const hit=vertical ? floors[floorAt(from)]+' → '+floors[floorAt(to)]+' hatch' : 'Body hit';
    damage(g,win,fighters[win],victim,38+Math.floor(Math.random()*29),hit,head);
    if (!victim.alive) {
        if (win===counter) log(g,fighters[win].name+' · Trade on '+victim.name,win);
        callTrade(g,1-win,victim,fighters[win]);
    }
}

// One simulated second. No round or map winner is sampled in advance.
export function tick(g) {
    if (g.result) return;
    if (!g.board) deploy(g);
    if (!g.board.devices) prepare(g);
    g.time = Math.max(0, g.time - 1);
    const atk = g.attack, def = 1 - atk;
    if (g.planted && !g.time) return award(g, atk, 'Defuser activated');
    if (g.action && --g.action.remaining === 0) {
        if (g.planted) return award(g, def, 'Defuser disabled');
        const actor = g.sides[atk][g.action.index];
        const point = actor?.pos ?? center(g.board.target,layout(g.maps[g.index].map));
        g.board.device = {x:point.x,y:point.y};
        g.planted = true;
        g.action = null;
        g.time = 45;
        log(g, 'Defuser planted', atk);
        return;
    }
    if (!g.action && !g.planted && !g.time) return award(g, def, 'Time expired');
    medical(g);
    const pairs = move(g);
    gadgets(g);
    const contact = g.planted || g.time < 35 ? .27 : g.time < 100 ? .155 : .10;
    const available = pairs.filter(pair=>pair.every(p=>p.alive));
    const trade=available.some(pair=>tradeSide(g,pair)>=0);
    if (available.length && Math.random() < (trade ? .62 : contact)) duel(g, available);
    if (!g.sides[def].some(p=>p.alive)) return award(g,atk,'Elimination');
    if (!g.planted && !g.sides[atk].some(p=>p.alive)) return award(g,def,'Elimination');
    if (g.result || g.action) return;
    if (!g.time) return award(g, def, 'Plant denied');
    const attempt = g.planted
        ? !active(g.sides[atk]).length || (g.time < 29 && Math.random() < .08)
        : g.board.execute && Math.random() < (g.time < 12 ? .22 : .038);
    if (attempt) {
        const side = g.planted ? def : atk;
        const candidates = g.sides[side].filter(p=>eligible(g,p));
        if (!candidates.length) return;
        const actor = candidates.find(p => p.role === 'support') ?? pick(candidates);
        g.action = { name: actor.name, side, index:g.sides[side].indexOf(actor), site:roomAt(actor.pos), remaining: 7 };
        log(g, actor.name + (g.planted ? ' started disabling' : ' started planting'), side);
    }
}

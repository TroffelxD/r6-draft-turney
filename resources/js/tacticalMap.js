import { roundPlan } from './sitePlans.js';
import { center, layout, path, roomAt, crossing, transit, firingLine, level } from './mapGeometry.js';
import { equip, abilities } from './operators.js';
import { coordinate, skills } from './tactics.js';
export { center, layout, roomAt, visible, width, height } from './mapGeometry.js';

function position(id,side,i,plan) {
    const c = center(id,plan);
    if (plan.blueprint) return {x:c.x+(side?4:-4),y:c.y+(i-2)*2};
    return {x:c.x + (side ? 31 : -31), y:c.y + (i-2)*19};
}

export function deploy(g) {
    const plan = layout(g.maps[g.index].map);
    const flip = (plan.variant+g.round)%2;
    const pair=plan.pairs[(g.round-1+g.index)%plan.pairs.length];
    const sites=[pair[0],pair[2]];
    const play=roundPlan(g,sites);
    const target = sites[play?.primary ?? (g.round+Math.floor(plan.variant/2))%2];
    const base=level(target)*15;
    g.board = {geometryVersion:2,base,sites,target,play,device:null,shot:null,elapsed:0,holes:[]};
    if (g.planted) g.board.device = center(target,plan);
    g.sides.forEach((side,s)=>side.forEach((p,i)=>{
        const attack = s===g.attack;
        const spawn = attack ? base+[0,5,10,5,flip?0:10][i] : [sites[0],sites[1],base+8,base+7,base+(flip?2:12)][i];
        const dest = attack ? (i===2 && p.role!=='support' ? sites.find(id=>id!==target) : target)
            : [sites[0],sites[1],base+8,base+6,base+(flip?1:11)][i];
        const interacting = g.action?.side===s && g.action?.name===p.name;
        if (interacting) Object.assign(g.action,{index:i,site:target});
        const node = interacting ? target : spawn;
        p.pos = {...position(node,s,i,plan), dest, node, route:[],
            wait:attack ? (p.role==='entry'?1:8)+i*2 : i,
            angle:attack?0:180};
        p.task='Deploy';
        p.cut=0;
    }));
    equip(g, true);
}

function walk(plan,p,side,i,urgent) {
    const pos = p.pos;
    if (!urgent && !p.boost && pos.wait>0) { pos.wait--; return; }
    if (!pos.route.length) {
        if (pos.node===pos.dest) return;
        const next = path(plan,pos.node,pos.dest)[1];
        const a = center(pos.node,plan), b = center(next,plan);
        pos.route = crossing(pos.node,next,position(next,side,i,plan),plan) ??
            [{x:(a.x+b.x)/2,y:(a.y+b.y)/2}, {...position(next,side,i,plan),node:next}];
    }
    const waypoint = pos.route[0];
    if (transit(pos,waypoint)) return;
    const dx = waypoint.x-pos.x, dy = waypoint.y-pos.y;
    const distance = Math.hypot(dx,dy);
    const step = (urgent ? 36 : p.role==='entry' ? 13 : 10) * (p.boost ? 1.45 : 1) *
        (1 - (p.armor ?? 0)*.06) * (p.slow ? .45 : 1) * (p.hp<40 ? .8 : 1);
    pos.angle = Math.atan2(dy,dx)*180/Math.PI;
    const fraction = Math.min(1,step/(distance||1));
    pos.x += dx*fraction;
    pos.y += dy*fraction;
    if (fraction===1) {
        pos.route.shift();
        if (waypoint.node!=null) {
            pos.node = waypoint.node;
            pos.wait = 4+i*2;
        }
    }
}

export function move(g) {
    const board = g.board;
    board.base ??= 0;
    board.holes ??= [];
    if (!board.opened) equip(g);
    board.elapsed++;
    abilities(g);
    let plan = layout(g.maps[g.index].map,board.opened,board.holes);
    coordinate(g,plan);
    skills(g,plan);
    if (board.shot && ++board.shot.age>5) board.shot=null;
    g.sides.forEach((side,s)=>side.forEach((p,i)=>{
        if (!p.alive || (g.action?.side===s && g.action?.index===i)) return;
        if (p.stun || p.charging || p.aid || p.breach?.exterior) { p.cut=0; return; }
        const pos = p.pos;
        if (p.task==='Open hatch' && pos.node===pos.dest && !pos.route.length) {
            const hatch=plan.hatches.find(h=>h.high===pos.node);
            if(!hatch)return;
            const low=hatch.low;
            if (!board.holes.includes(low)) {
                p.cut=(p.cut||0)+1;
                if (p.cut>=5) {
                    board.holes.push(low);
                    plan=layout(g.maps[g.index].map,board.opened,board.holes);
                    g.log.unshift({text:p.name+' · Hatch open · '+plan.floors[level(hatch.high)]+' ↓ '+plan.floors[level(low)],side:s,time:g.time,planted:g.planted});
                    p.cut=0;
                }
                return;
            }
        } else p.cut=0;
        if (g.planted && s!==g.attack && pos.node===pos.dest && pos.node===roomAt(board.device) && !pos.route.length) {
            const dx=board.device.x-pos.x, dy=board.device.y-pos.y;
            const distance=Math.hypot(dx,dy);
            if (distance>26 && (!plan.clear || plan.clear(pos,board.device))) {
                pos.x+=dx/distance*16;
                pos.y+=dy/distance*16;
                pos.angle=Math.atan2(dy,dx)*180/Math.PI;
            }
            return;
        }
        walk(plan,p,s,i,p.fast || g.time<36);
    }));
    const pairs = [];
    for (const a of g.sides[0]) for (const b of g.sides[1]) {
        if (a.alive && b.alive && firingLine(plan,a.pos,b.pos) &&
            !(board.smoke && [roomAt(a.pos),roomAt(b.pos)].includes(board.smoke.site))) pairs.push([a,b]);
    }
    return pairs;
}

export function eligible(g,p) {
    if (!p.alive || p.stun || p.charging || p.aid || p.breach) return false;
    if (!g.planted) return g.board.sites.includes(roomAt(p.pos)) && !p.pos.route.length;
    const d = g.board.device;
    return roomAt(p.pos)===roomAt(d) && Math.hypot(p.pos.x-d.x,p.pos.y-d.y)<30;
}


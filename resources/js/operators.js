import {hatchFor} from './mapGeometry.js';
import { center, layout, path, roomAt, visible, level, crossing, transit } from './mapGeometry.js';

export const kits = [
    [
        ['Flint','entry','Opens a soft wall in 3 seconds.'],
        ['Alloy','support','Cuts a reinforced opening in 6 seconds.'],
        ['Pika','flex','Deploys a second recon drone on the flank.'],
        ['Relay','igl','Disables the drone jammer for 24 seconds.'],
        ['Vela','entry','Conceals the plant with a 6-second smoke screen.'],
        ['Pulseway','igl','Scans moving defenders twice per round.'],
        ['Mender','support','Restores 32 HP to a wounded nearby ally once.'],
        ['Skein','flex','A drone disables one nearby electronic device.'],
        ['Sprint','entry','Accelerates the opening push for 25 seconds.'],
        ['Glint','entry','Shrugs off the first flash or movement trap.'],
        ['Ferry','support','Rallies nearby attackers with a speed boost during execution.'],
        ['Hush','flex','Removes a proximity alarm or wire before crossing it.'],
    ],
    [
        ['Shale','support','Reinforces the southern breach panel.'],
        ['Null','igl','Jams nearby drones until the pulse clears.'],
        ['Spool','entry','Stops the first attacker in the central hall for 5 seconds.'],
        ['Prism','flex','Marks attackers crossing the camera sightline.'],
        ['Briar','entry','Reveals the first plant attempt and disrupts the planter once.'],
        ['Latch','support','Locks a reinforced panel for 12 seconds when charged, unless jammed.'],
        ['Vale','support','Gives nearby defenders 15 extra HP at deployment.'],
        ['Traceray','igl','Tracks the first attacker to open a wall.'],
        ['Kite','flex','Takes over one nearby recon drone.'],
        ['Pylon','entry','Drops a slowing field after taking damage.'],
        ['Slate','flex','Deploys a backup interceptor once the first is lost.'],
        ['Veil','entry','Clears the first enemy mark and briefly evades scans.'],
    ],
];

export function assignments(players,side,rotation=0) {
    const order = Array(players.length).fill(null);
    const spare = [];
    const bank=kits[side];
    for (const [name,role] of [...bank.slice(rotation),...bank.slice(0,rotation)]) {
        const i = players.findIndex((p,j)=>p.role===role && !order[j]);
        if (i<0) spare.push(name);
        else order[i]=name;
    }
    return order.map(name=>name ?? spare.shift());
}

export function swap(order,i,name) {
    const j = order.indexOf(name);
    if (j>=0) [order[i],order[j]] = [order[j],order[i]];
    else order[i]=name;
}

function report(g,text,side) {
    g.log.unshift({text,side,time:g.time,planted:g.planted});
    g.log.length=Math.min(60,g.log.length);
}

export function equip(g,fresh=false) {
    const b=g.board;
    const plan=layout(g.maps[g.index].map);
    const base=b.base ?? 0;
    const target=plan.rooms[b.target];
    const distance=p=>Math.hypot(p.x-target.x,p.y-target.y);
    const [soft,inside]=plan.panels.filter(p=>!p.exterior && (plan.key||p.vertical) && level(p.id)===level(base))
        .sort((a,b)=>plan.key?distance(a)-distance(b):0);
    const hard=plan.panels.filter(p=>p.exterior && level(p.id)===level(base) && distance(p)<175)
        .sort((a,b)=>distance(a)-distance(b))[0] ?? inside;
    Object.assign(b,{opened:[], reinforced:hard.code, smoke:null, flash:null,
        jammer:{...center(b.play?.angles[0]??base+8,plan),off:0}, camera:{...center(b.play?.angles[1]??base+7,plan),charges:3},
        trap:{...center(b.play?.entries[1]??base+6,plan)}, interrupted:false, pulse:false, smoked:false, drones:[]});
    g.sides.forEach((side,s)=>{
        const type=Number(s!==g.attack);
        const rotation=s===1 ? ((g.round-1)*5+g.index*3)%kits[type].length : 0;
        const roles=s===0 && g.loadout ? g.loadout[type] : assignments(side,type,rotation);
        side.forEach((p,i)=>{
            Object.assign(p,{op:roles[i],stun:0,mark:0,charging:0,breach:null,used:false,boost:0,cloak:0});
            if (!fresh || type || !['Flint','Alloy'].includes(p.op)) return;
            const panel=p.op==='Flint'?soft:hard;
            p.breach={id:panel.id,to:panel.to,code:panel.code};
            if(panel.exterior){
                p.breach.approach=[panel.points[0]];
                p.breach.exterior=true;
                Object.assign(p.pos,panel.points[0],{node:panel.id,dest:panel.id,wait:0});
                return;
            }
            const node=base+(panel.id%15<5?0:10);
            Object.assign(p.pos,center(node,plan),{node,dest:panel.id,wait:2+i});
            p.pos.y+=(i-2)*(plan.blueprint?2:18);
        });
    });
    const has=name=>g.sides[1-g.attack].some(p=>p.op===name);
    if (!has('Shale') && !has('Latch')) b.reinforced=null;
    if (!has('Null')) Object.assign(b.jammer,{off:999,absent:true});
    if (!has('Prism')) Object.assign(b.camera,{charges:0,absent:true});
    if (!has('Spool')) b.trap=null;
    if (!g.planted) {
        for (const [i,node] of [base+5,base+(b.sites[0]%15===3?0:10)].entries()) {
            if (i && !g.sides[g.attack].some(p=>p.op==='Pika')) continue;
            const goal=i?(hatchFor(plan,b.target)?.high??b.target):(b.play?.entries[b.play.primary]??b.sites[1]);
            b.drones.push({...center(node,plan),node,goal,route:[],jammed:false,alive:true,delay:i*8});
        }
    }
}

function scan(g,source,side,range,plan,label) {
    const target=g.sides[1-side].find(p=>p.alive && !p.mark && !p.cloak &&
        Math.hypot(source.x-p.pos.x,source.y-p.pos.y)<range && visible(plan,source,p.pos));
    if (!target) return false;
    target.mark=10;
    report(g,label+' · '+target.name+' spotted',side);
    return true;
}

function recon(g,plan) {
    const b=g.board, atk=g.attack, def=1-atk;
    const camera=b.camera;
    if (!camera.off && camera.charges && b.elapsed%7===0 && scan(g,camera,def,142,plan,'Prism')) camera.charges--;
    for (const d of b.drones) {
        if (!d.alive || b.elapsed<=d.delay) continue;
        if (d.delay && !d.launched && !g.sides[atk].some(p=>p.op==='Pika' && p.alive)) { d.alive=false; continue; }
        d.launched=true;
        const blocked=!d.hacked && !b.jammer.off && Math.hypot(d.x-b.jammer.x,d.y-b.jammer.y)<112;
        if (blocked && !d.jammed) report(g,'Null · Drone jammed',def);
        d.jammed=blocked;
        if (blocked) {
            if (!b.pulse && g.sides[atk].some(p=>p.op==='Relay' && p.alive && !p.stun)) {
                b.pulse=true;
                b.jammer.off=24;
                report(g,'Relay · Jammer suppressed',atk);
            }
            continue;
        }
        if (!d.route.length) {
            if (d.node===d.goal) d.goal=d.goal===b.sites[1]?b.sites[0]:b.sites[1];
            const next=path(plan,d.node,d.goal)[1];
            const a=center(d.node,plan), c=center(next,plan);
            d.route=crossing(d.node,next,c,plan) ?? [{x:(a.x+c.x)/2,y:(a.y+c.y)/2},{...c,node:next}];
        }
        const dest=d.route[0], dx=dest.x-d.x, dy=dest.y-d.y;
        if (transit(d,dest)) continue;
        const f=Math.min(1,21/(Math.hypot(dx,dy)||1));
        d.x+=dx*f;
        d.y+=dy*f;
        if (f===1) { d.route.shift(); if(dest.node!=null) d.node=dest.node; }
        if (b.elapsed%3===0) scan(g,d,d.hacked?def:atk,135,plan,d.hacked?'Kite':d.delay?'Pika':'Drone');
        if (g.sides[d.hacked?atk:def].some(p=>p.alive && !p.stun && Math.hypot(d.x-p.pos.x,d.y-p.pos.y)<80 && visible(plan,d,p.pos)) && Math.random()<.14) {
            d.alive=false;
            report(g,'Drone destroyed',d.hacked?atk:def);
        }
    }
}

export function abilities(g) {
    const b=g.board, atk=g.attack, def=1-atk;
    if (b.smoke && --b.smoke.left<=0) b.smoke=null;
    if (b.flash && --b.flash.left<=0) b.flash=null;
    if (b.jammer.off) b.jammer.off--;
    for (const p of g.sides.flat()) {
        if (p.stun) p.stun--;
        if (p.mark) p.mark--;
    }
    for (const p of g.sides[atk]) {
        if (!p.alive) continue;
        if (b.trap && roomAt(p.pos)===b.base+6) {
            p.stun=5;
            b.trap=null;
            report(g,'Spool · '+p.name+' trapped',def);
        }
        if (!p.breach || p.stun || p.aid) continue;
        if (p.charging && p.breach.code===b.reinforced && b.lockUntil>b.elapsed && !b.devices?.some(d=>d.kind==='Lock' && (d.off || d.spent))) continue;
        if (!p.breach.exterior && (g.planted || g.time<=75)) {
            if(p.breach.approach) {
                const path=p.breach.approach;
                p.pos.route=path.slice(0,path.length-p.pos.route.length).reverse();
            }
            p.charging=0; p.breach=null; continue;
        }
        if (p.pos.node!==p.breach.id || p.pos.route.length) continue;
        const plan=layout(g.maps[g.index].map,b.opened,b.holes);
        const panel=plan.panels.find(w=>w.code===p.breach.code);
        if(panel?.points && !p.breach.approach){
            const approach=[center(panel.id,plan),...panel.points.slice(0,panel.split)];
            p.breach.approach=approach;
            p.pos.route=approach.slice();
            p.pos.wait=0;
            continue;
        }
        if (!p.charging) {
            p.charging=p.breach.code===b.reinforced?6:3;
            report(g,p.op+' · Charge placed',atk);
        } else if (--p.charging===0) {
            b.opened.push(p.breach.code);
            b.lastBreacher=p.slot;
            b.flash={code:p.breach.code,left:6};
            p.pos.dest=p.breach.to;
            if(panel?.points) p.pos.route=[...panel.points.slice(panel.split),{...center(panel.to,plan),node:panel.to}];
            p.pos.wait=0;
            p.breach=null;
            report(g,p.op+' · Wall opened',atk);
        }
    }
    if (!g.planted && g.action) {
        const actor=g.sides[atk][g.action.index];
        const defenders=g.sides[def];
        if (!b.interrupted && defenders.some(p=>p.alive && p.op==='Briar' && roomAt(p.pos)===g.action.site)) {
            b.interrupted=true;
            actor.mark=10;
            actor.stun=3;
            g.action=null;
            report(g,'Briar · Plant interrupted',def);
        } else if (!b.smoked && g.sides[atk].some(p=>p.alive && !p.stun && p.op==='Vela' && roomAt(p.pos)===g.action.site)) {
            b.smoked=true;
            b.smoke={site:g.action.site,left:6};
            report(g,'Vela · Smoke deployed',atk);
        }
    }
    recon(g,layout(g.maps[g.index].map,b.opened,b.holes));
}

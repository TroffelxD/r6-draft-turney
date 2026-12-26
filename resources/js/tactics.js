import { center, roomAt, visible, level } from './mapGeometry.js';

export const strategies = [
    ['Adaptive','Rush','Roam clear','Controlled','Late execute','Vertical'],
    ['Adaptive','Anchor','Roam','Crossfire','Floor control'],
];

export const explanations = {
    Vertical:'Send a pair to the adjacent floor. Open the hatch and cover the site before the push.',
    'Floor control':'Guard the floor above or below the sites. Contest breaches and rotate back for the retake.',
    Adaptive:'Switch the opening after a loss. React to intel and numbers during the round.',
    Rush:'Move early and attack the site with 2:35 left.',
    'Roam clear':'Hunt spotted roamers before pushing the site at 1:30.',
    Controlled:'Stage near the objective, then push together at 1:18.',
    'Late execute':'Hold support back and save the push for the last 48 seconds.',
    Anchor:'Split between both sites and hold until contact.',
    Roam:'Send up to two roamers forward, then fall back at 1:35.',
    Crossfire:'Hold staggered angles through the middle until 1:10.',
};

const near=(a,b,r=160)=>Math.hypot(a.x-b.x,a.y-b.y)<=r;
const alive=team=>team.filter(p=>p.alive);

function signal(g,s,p,text) {
    g.log.unshift({text:p.op+' · '+text,time:g.time,side:s,planted:g.planted});
    g.log.length=Math.min(60,g.log.length);
    g.board.effects.push({x:p.pos.x,y:p.pos.y,kind:p.op,radius:36,color:s?'#fdba74':'#6ee7b7',left:4});
    p.used=true;
}

export function skills(g,plan) {
    const b=g.board;
    const atk=g.attack, def=1-atk;
    const attackers=alive(g.sides[atk]), defenders=alive(g.sides[def]);
    if (b.field && --b.field.left<=0) b.field=null;
    for (const [s,team] of [[atk,attackers],[def,defenders]]) {
        for (const p of team) {
            if (p.boost) p.boost--;
            if (p.cloak) {p.cloak--; p.mark=0;}
            if (p.used || p.aid || p.charging) continue;
            const fire=text=>signal(g,s,p,text);
            switch (p.op) {
            case 'Pulseway':
                if ([25,87].includes(b.elapsed)) {
                    const moving=defenders.filter(t=>t.pos.route.length && !t.stun && !t.cloak);
                    for (const t of moving) t.mark=8;
                    fire('Motion scan · '+moving.length+' marked');
                    p.used=b.elapsed===87;
                }
                break;
            case 'Mender': {
                const ally=team.find(t=>t!==p && t.hp<=t.maxHp-30 && near(t.pos,p.pos,128) && visible(plan,t.pos,p.pos));
                if (ally) {
                    ally.hp=Math.min(ally.maxHp,ally.hp+32);
                    fire('Healed '+ally.name);
                }
                break;
            }
            case 'Skein': {
                const drone=b.drones.find(d=>d.launched && d.alive && !d.hacked);
                const device=drone && [b.camera,b.jammer,...b.devices.filter(d=>['ADS','Nitro','Alarm'].includes(d.kind))]
                    .find(d=>!d.spent && !d.off && d.charges!==0 && near(d,drone,125) && visible(plan,drone,d));
                if (device) {device.off=35;fire('Drone disrupted electronics');}
                break;
            }
            case 'Sprint':
                if (b.elapsed===1) { p.boost=25; p.pos.wait=0; fire('Fast entry'); }
                break;
            case 'Glint':
                if (p.blind || p.stun) {p.blind=0;p.stun=0;fire('Recovered');}
                break;
            case 'Ferry':
                if (b.execute && !g.planted) {
                    team.filter(t=>near(p.pos,t.pos,230)).forEach(t=>{ t.boost=18; t.pos.wait=0; });
                    fire('Rally');
                }
                break;
            case 'Hush': {
                const device=b.devices.find(d=>!d.spent && ['Alarm','Wire'].includes(d.kind) && near(p.pos,d,150) && visible(plan,p.pos,d));
                if (device) {device.spent=true;fire('Removed '+device.kind);}
                break;
            }
            case 'Latch':
                if (!b.devices.find(d=>d.kind==='Lock')?.off && attackers.some(t=>t.charging && t.breach?.code===b.reinforced)) {
                    b.lockUntil=b.elapsed+12; fire('Panel locked');
                }
                break;
            case 'Vale':
                if (b.elapsed===1) {
                    team.filter(t=>near(p.pos,t.pos,230)).forEach(t=>{t.maxHp+=15; t.hp+=15;});
                    fire('Armor issued');
                }
                break;
            case 'Traceray': {
                const breacher=attackers.find(t=>t.slot===b.lastBreacher);
                if (breacher) {breacher.mark=16;fire('Breach located');}
                break;
            }
            case 'Kite': {
                const drone=b.drones.find(d=>d.launched && d.alive && near(d,p.pos,170) && visible(plan,d,p.pos));
                if (drone) {drone.hacked=true;drone.jammed=false;fire('Drone captured');}
                break;
            }
            case 'Pylon':
                if (p.hurt) {b.field={...center(roomAt(p.pos),plan),left:14};fire('Slow field');}
                break;
            case 'Slate':
                if (b.devices.some(d=>d.kind==='ADS' && d.spent)) {
                    b.devices.push({...center(roomAt(p.pos),plan),kind:'ADS',off:0,spent:false,node:roomAt(p.pos)});
                    fire('Backup ADS');
                }
                break;
            case 'Veil':
                if (p.mark) {p.mark=0;p.cloak=16;fire('Signal masked');}
                break;
            }
        }
    }
    if (b.field) for (const p of attackers) if (near(p.pos,b.field,85)) p.slow=2;
}

export function coordinate(g,plan) {
    const b=g.board;
    const atk=g.attack, def=1-atk;
    const attack=alive(g.sides[atk]), defense=alive(g.sides[def]);
    if (!b.calls) {
        b.calls=strategies.map((options,i)=>{
            const choice=(i===0?atk:def)===0 ? g.strategy?.[i] : null;
            if (choice && choice!=='Adaptive') return choice;
            const last=g.lastCalls?.[i];
            const failed=last && g.lastWinner!==(i===0?atk:def);
            const next=failed ? options.indexOf(last) : g.round+g.index+i;
            return options[1+next%(options.length-1)];
        });
        b.trades=[null,null];
    }
    const [push,hold]=b.calls;
    const igl=attack.find(p=>p.role==='igl');
    const pivot=igl && !b.pivot && !g.planted && !g.action && g.time>70 &&
        defense.filter(p=>p.mark && roomAt(p.pos)===b.target).length>=2;
    if (pivot) {
        b.pivot=true;
        b.target=b.sites.find(id=>id!==b.target);
        g.log.unshift({text:igl.name+' · Rotate to '+plan.rooms[b.target].name,time:g.time,side:atk,planted:false});
    }
    b.execute=g.planted || !!g.action || g.time<=({'Rush':155,'Controlled':78,'Roam clear':90,'Late execute':48,'Vertical':65})[push] ||
        (attack.length>defense.length+1 && !!igl);
    const entries=attack.filter(p=>p.role==='entry');
    const lead=entries[0] ?? attack[0];
    const site=g.planted?roomAt(b.device):g.action?.site ?? b.target;
    const base=b.base ?? 0;
    const flank=base+(b.sites[0]%15===3 ? 12 : 2);
    const adjacent=id=>level(id)===plan.floors.length-1?-15:15;
    const offset=adjacent(site);
    const overhead=site+offset;
    const open=b.holes?.includes(Math.min(site,overhead));
    const candidates=attack.filter(p=>!p.breach && !p.charging);
    // Keep the assigned player on the hatch when another operator finishes breaching.
    const cutter=candidates.find(p=>p.task==='Open hatch') ?? candidates.find(p=>p.role==='flex') ?? candidates.find(p=>p!==lead && p.role!=='support') ?? candidates[0];
    const escort=candidates.find(p=>p!==cutter && p.role==='entry') ?? candidates.find(p=>p!==cutter);
    const split=push!=='Rush' && attack.length>=2;
    const marked=defense.find(p=>p.mark && !b.sites.includes(roomAt(p.pos)));
    const intrusion=attack.find(p=>p.mark && b.sites.includes(roomAt(p.pos)));
    for (const [s,team] of [[atk,attack],[def,defense]]) {
        const trade=b.trades[s];
        if (trade && b.elapsed>trade.until) b.trades[s]=null;
        const roamers=team.filter(p=>p.role==='entry'||p.role==='flex');
        team.forEach((p,i)=>{
            const order=(task,dest,fast=false)=>{
                if (p.task!==task && fast) p.pos.wait=0;
                p.task=task;
                p.pos.dest=dest;
                p.fast=fast;
            };
            const onSite=g.action?.side===s && g.action?.index===p.slot;
            if (onSite) return order(g.planted?'Disable':'Plant',site);
            if (p.aid) return order(p.aid.revive?'Revive':'Heal',p.pos.node);
            if (s===atk && open && roomAt(p.pos)===overhead && attack.length>1 &&
                (g.planted || g.action || (p===cutter && g.time>45))) return order('Vertical cover',overhead);
            if (g.planted) {
                if (s===def) return order('Retake',site,true);
                return order('Guard device',site,true);
            }
            if (p.breach && g.time>75 && !g.action) return order('Breach',p.breach.id,!!plan.key || push==='Rush');
            if (g.action) return order(s===atk?'Cover plant':'Deny plant',site,true);
            const wounded=g.sides[s].find(t=>t.down>6 && near(p.pos,t.pos,180));
            if (wounded && p.role==='support' && g.time>30) return order('Rescue',roomAt(wounded.pos),true);
            if (b.trades[s]?.helper===p.slot && g.time>20) return order('Trade',trade.site,true);
            if (s===atk) {
                if (split && p===cutter && !open && g.time>68 && (!b.execute || push==='Vertical'))
                    return order('Open hatch',overhead,true);
                if (push==='Vertical' && split && p===escort && g.time>70 && !open)
                    return order('Escort',overhead,true);
                if (open && p===cutter && offset>0 && roomAt(p.pos)===overhead)
                    return order('Hatch drop',site,true);
                if (b.execute) return order(p.role==='support'?'Carry defuser':'Execute',site,push==='Rush' || g.time<45);
                if (p===lead) return order(push==='Roam clear'?'Clear roam':'Entry',
                    push==='Roam clear' && marked ? roomAt(marked.pos) : base+7,push==='Rush');
                if (p===entries[1]) return order('Follow entry',lead.pos.node,true);
                if (p.role==='flex') return order('Flank',flank);
                if (p.role==='support') return order('Stage defuser',base+(push==='Late execute'?6:7));
                return order('Coordinate',base+8);
            }
            if (intrusion) return order('Rotate',roomAt(intrusion.pos),true);
            if (g.time<35 || defense.length<=2) return order('Rotate',b.sites[i%2],true);
            const roaming=roamers.indexOf(p);
            if (roaming>=0 && roaming<2 && hold==='Floor control' && g.time>68) {
                const breached=b.holes?.find(low=>b.sites.includes(low)||b.sites.includes(low+15));
                const guard=breached==null ? b.sites[roaming]+adjacent(b.sites[roaming]) : breached+(b.sites.includes(breached)?15:0);
                return order(breached==null?'Floor patrol':'Contest hatch',guard,true);
            }
            if (hold==='Roam' && roaming>=0 && roaming<2 && g.time>95)
                return order('Roam',roaming?flank+adjacent(flank):base+6,true);
            if (hold==='Crossfire' && roaming>=0 && g.time>70)
                return order('Crossfire',base+(roaming%2?7:8));
            return order('Anchor',b.sites[i%2]);
        });
    }
}

export function callTrade(g,side,victim,killer) {
    const b=g.board;
    const helper=g.sides[side].find(p=>p.alive && !p.stun && !p.aid && !p.charging &&
        near(p.pos,victim.pos,165) && !(g.action?.side===side && g.action.index===p.slot));
    if (helper && b.trades) b.trades[side]={helper:helper.slot,target:killer.slot,site:roomAt(killer.pos),until:b.elapsed+6};
}

export function tradeSide(g,pair) {
    return g.board.trades?.findIndex((t,s)=>t && t.until>=g.board.elapsed &&
        t.helper===pair[s].slot && t.target===pair[1-s].slot && !pair[s].blind && !pair[s].stun) ?? -1;
}


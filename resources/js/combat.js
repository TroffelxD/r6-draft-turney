import { center, layout, roomAt, visible } from './mapGeometry.js';

const distance = (a,b) => Math.hypot(a.x-b.x,a.y-b.y);
const geometry = g => layout(g.maps[g.index].map,g.board.opened);
const point = p => ({ x:p.x, y:p.y });
function record(g,text,side) {
    g.log.unshift({text,side,time:g.time,planted:g.planted});
    g.log.length=Math.min(60,g.log.length);
}

export function prepare(g) {
    const b=g.board;
    b.effects=[];
    b.projectiles=[];
    b.devices=[
        ['ADS',b.play?.angles[0]??(b.base??0)+8],['Wire',b.play?.entries[0]??(b.base??0)+7],
        ['Shield',b.sites[0]],['Alarm',b.play?.angles[1]??(b.base??0)+6],['Nitro',b.sites[1]],
    ].map(([kind,node])=>({kind,...center(node,geometry(g)),node,off:0,spent:false}));
    if (g.sides[1-g.attack].some(p=>p.op==='Latch')) {
        const panel=geometry(g).panels.find(p=>p.code===b.reinforced);
        if (panel) b.devices.push({kind:'Lock',node:panel.id,x:panel.x-5,y:panel.y,off:0,spent:false});
    }
    for (const team of g.sides) team.forEach((p,i)=>{
        const armor=p.role==='support'?2:p.role==='entry'?0:1;
        const maxHp=100+armor*10;
        Object.assign(p,{armor,maxHp,hp:p.alive?maxHp:0,down:0,revived:false,aid:null,
            blind:0,slow:0,hurt:0,medkit:p.role==='support'||p.op==='Shale',
            utility:({Flint:'Frag',Alloy:'EMP',Pika:'Flash',Relay:'Frag',Vela:'Flash',
                Briar:'Impact',Spool:'Impact'})[p.op]??null,slot:i});
    });
}

function effect(g,kind,pos,radius,color) {
    g.board.effects.push({...point(pos),kind,radius,color,left:4});
}

function finish(g,p) {
    const killer=g.sides[p.source.side][p.source.slot];
    p.down=0;
    p.deaths++;
    killer.kills++;
    record(g,killer.name+' eliminated '+p.name+' · '+p.source.cause,p.source.side);
}

export function damage(g,side,shooter,victim,amount,cause,head=false) {
    if (!victim.alive) return;
    victim.hp=head?0:Math.max(0,victim.hp-amount);
    victim.hurt=2;
    victim.aid=null;
    if (victim.hp>0) {
        record(g,shooter.name+' · '+cause+' −'+amount+' HP · '+victim.name,side);
        return;
    }
    victim.alive=false;
    victim.charging=0;
    victim.source={side,slot:shooter.slot,cause:head?'Headshot':cause};
    if (g.action?.side===1-side && g.action.index===victim.slot) {
        g.action=null;
        record(g,'Interaction interrupted',side);
    }
    if (!head && !victim.revived && g.sides[1-side].some(p=>p.alive)) {
        victim.down=24;
        record(g,victim.name+' down · '+cause,side);
    } else finish(g,victim);
    if (!g.sides[1-side].some(p=>p.alive)) {
        for (const p of g.sides[1-side]) if (p.down) finish(g,p);
    }
}

export function medical(g) {
    const plan=geometry(g);
    g.sides.forEach((team,s)=>{
        for (const p of team) {
            for (const field of ['hurt','blind','slow']) if (p[field]) p[field]--;
            if (p.down && --p.down===0) finish(g,p);
        }
        const claimed=new Set();
        for (const p of team) {
            if (!p.alive || p.stun || p.charging || p.hurt || (g.action?.side===s && g.action.index===p.slot)) {
                p.aid=null;
                continue;
            }
            const near=t=>!claimed.has(t.slot) && distance(p.pos,t.pos)<=95 && visible(plan,p.pos,t.pos);
            const target=team.find(t=>t.down && near(t)) ??
                (p.medkit && team.find(t=>t.alive && t.hp<=t.maxHp-35 && near(t)));
            if (!target) { p.aid=null; continue; }
            claimed.add(target.slot);
            const revive=!!target.down;
            if (p.aid?.slot!==target.slot || p.aid.revive!==revive) {
                p.aid={slot:target.slot,revive,left:revive?4:3};
            }
            if (--p.aid.left) continue;
            if (revive) Object.assign(target,{alive:true,hp:35,down:0,revived:true});
            else {
                target.hp=Math.min(target.maxHp,target.hp+40);
                p.medkit=false;
            }
            p.aid=null;
            effect(g,'+',target.pos,26,'#34d399');
            record(g,p.name+(revive?' revived ':' healed ')+target.name,s);
        }
    });
}

const radii={Frag:92,Impact:76,Flash:112,EMP:160,Nitro:105};
export function launch(g,side,p,kind,target) {
    const from=point(p.pos);
    g.board.projectiles.push({kind,side,slot:p.slot,from,to:point(target),...from,left:2});
    p.utility=null;
    record(g,p.name+' · '+kind,side);
}

function detonate(g,q) {
    const b=g.board, radius=radii[q.kind], plan=geometry(g);
    const owner=g.sides[q.side][q.slot];
    effect(g,q.kind,q,radius,q.kind==='Flash'?'#fef9c3':q.kind==='EMP'?'#60a5fa':'#fb923c');
    if (q.kind==='EMP') {
        for (const d of [...b.devices,b.jammer,b.camera]) {
            if (distance(d,q)<=radius && d.kind!=='Wire' && d.kind!=='Shield') d.off=16;
        }
        return;
    }
    if (q.kind==='Impact') {
        const panel=plan.panels.filter(w=>!w.open && w.code!==b.reinforced && distance(q,w)<radius &&
            (w.points ? [w.split-1,w.split+1].some(i=>visible(plan,q,w.points[i])) : w.vertical))
            .sort((a,b)=>distance(q,a)-distance(q,b))[0];
        if (panel) {
            b.opened.push(panel.code);
            b.flash={code:panel.code,left:6};
            for (const p of g.sides[g.attack]) if (p.breach?.code===panel.code) {
                // Finish any remaining approach before walking through the new opening.
                if(p.breach.approach){
                    p.pos.route.push(...panel.points.slice(panel.split),{...center(panel.to,plan),node:panel.to});
                    p.pos.wait=0;
                }
                p.breach=null;
                p.charging=0;
            }
        }
    }
    if (q.side===g.attack && q.kind==='Frag') {
        for (const d of b.devices) if (distance(d,q)<radius && visible(plan,d,q)) d.spent=true;
    }
    if (q.kind==='Frag' || q.kind==='Impact') {
        const hatch=plan.hatches.filter(h=>!b.holes?.includes(h.low) && visible(plan,q,center(h.high,plan)))
            .sort((a,b)=>distance(q,center(a.high,plan))-distance(q,center(b.high,plan)))[0];
        if (hatch && distance(q,center(hatch.high,plan))<=radius) {
            b.holes ??= [];
            b.holes.push(hatch.low);
            record(g,'Hatch breached · '+q.kind,q.side);
        }
    }
    for (const p of g.sides[1-q.side]) {
        const dist=distance(q,p.pos);
        if (!p.alive || dist>radius || !visible(plan,q,p.pos)) continue;
        if (q.kind==='Flash') p.blind=7;
        else damage(g,q.side,owner,p,Math.round((q.kind==='Nitro'?125:q.kind==='Frag'?90:62)*(1-.7*dist/radius)),q.kind);
    }
}

export function gadgets(g) {
    const b=g.board,plan=geometry(g);
    b.effects=b.effects.filter(e=>--e.left>0);
    if (b.camera.off) b.camera.off--;
    const atk=g.attack,def=1-atk;
    for (const d of b.devices) {
        if (d.off) d.off--;
        if (d.spent || d.off) continue;
        const target=g.sides[atk].find(p=>p.alive && roomAt(p.pos)===d.node);
        if (!target) continue;
        if (d.kind==='Alarm') {
            target.mark=9;
            d.spent=true;
            effect(g,'Ping',d,62,'#f472b6');
            record(g,'Proximity alarm · '+target.name,def);
        }
        if (d.kind==='Wire') {
            target.slow=3;
            d.crossings=(d.crossings ?? 0)+1;
            if (d.crossings>=5) d.spent=true;
        }
        if (d.kind==='Nitro' && !g.planted && (g.action || g.time<45)) {
            const owner=g.sides[def].find(p=>p.alive && !p.stun && !p.aid && p.op==='Null' && visible(plan,p.pos,target.pos));
            if (owner) {
                if (!d.arming) {
                    d.arming=true;
                    effect(g,'Nitro!',d,105,'#fb7185');
                    continue;
                }
                d.spent=true;
                detonate(g,{...d,side:def,slot:owner.slot});
            }
        }
    }
    b.projectiles=b.projectiles.filter(q=>{
        const f=1-(--q.left)/2;
        q.x=q.from.x+(q.to.x-q.from.x)*f;
        q.y=q.from.y+(q.to.y-q.from.y)*f;
        const ads=b.devices.find(d=>d.kind==='ADS' && !d.spent && !d.off);
        if (ads && q.kind!=='EMP' && q.side===atk && distance(q,ads)<136 && visible(plan,q,ads)) {
            ads.spent=true;
            effect(g,'ADS',q,38,'#a78bfa');
            record(g,'ADS intercepted '+q.kind,def);
            return false;
        }
        if (q.left) return true;
        detonate(g,q);
        return false;
    });
    if (b.elapsed%3!==0 || b.elapsed<12) return;
    for (const s of [atk,def]) {
        for (const p of g.sides[s]) {
            if (!p.alive || !p.utility || p.stun || p.blind || p.charging || p.aid || (g.action?.side===s && g.action.index===p.slot)) continue;
            const targets=p.utility==='EMP' ? [...b.devices.filter(d=>!d.spent && !d.off && ['Lock','ADS','Alarm','Nitro'].includes(d.kind)),...(!b.jammer.absent?[b.jammer]:[])]
                : g.sides[1-s].filter(t=>t.alive).map(t=>t.pos);
            const target=targets.find(t=>distance(p.pos,t)>34 && visible(plan,p.pos,t));
            if (target && !b.projectiles.some(q=>q.kind===p.utility && q.side===s)) {
                launch(g,s,p,p.utility,target);
                break;
            }
        }
    }
}

export function vulnerability(g,p,side) {
    const cover=side!==g.attack && g.board.devices.some(d=>d.kind==='Shield' && !d.spent && d.node===roomAt(p.pos));
    return (p.blind?1.4:0)+(p.slow ? .18:0)+(p.aid ? .6:0)+(p.hp<40 ? .16:0)-(cover ? .22:0);
}

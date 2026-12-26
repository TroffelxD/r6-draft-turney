import { playoffRounds, effectiveRating, lineup, refreshStrengths, vetoStep } from '../../resources/js/tournament.js';
import { beginLive, createLive, tick, nextRound } from '../../resources/js/liveMatch.js';
import test from 'node:test';
import assert from 'node:assert/strict';
import { advance, start, veto, simulateMap, fastForward } from '../../resources/js/tournament.js';
import { readFileSync } from 'node:fs';

test('SI veto preserves picks, joins roster with simulated strengths and starts the clock', () => {
    const team = { name:'Rival', rating:85, pool:85, roster:[{name:'Opponent'}] };
    const event = { name:'Six Invitational', teams:Array(20).fill(team) };
    const s = start(event,team,true);
    const m = s.queue[0];
    for (const step of ['Ban','Pick','Ban','Ban']) {
        assert.equal(vetoStep(s),step);
        veto(s,m.pool[0]);
    }
    assert.equal(vetoStep(s),'Locked');
    assert.deepEqual(m.pool.slice(0,2),m.picks);
    assert.equal(new Set([...m.bans.flat(),...m.pool]).size,9);
    beginLive(s,{events:[event], players:[]});
    assert.equal(m.live.sides[1][0].name,'Opponent');
    assert.ok(m.live.maps.every(map => Number.isFinite(map.edge)));
    tick(m.live);
    assert.equal(m.live.time,179);
});

test('position counts for 80% in both lineups, live duels and resumed saves', () => {
    const players = Array.from({length:5}, (_,i) => ({name:String(i), rating:95, fit:80, team:i}));
    const roster = players.map(p => ({...p,fit:90}));
    const event = {name:'SI',teams:Array(6).fill({name:'Other',pool:85,rating:72,roster})};
    const data = {players, coach:{rating:85}, events:[event]};
    const run = start(event,lineup(data),true);
    assert.equal(effectiveRating(players[0]),83);
    assert.equal(run.teams[0].rating,83);
    assert.equal(run.teams[1].rating,91);
    while(vetoStep(run)!=='Locked') veto(run,run.queue[0].pool[0]);
    beginLive(run,data);
    const game = run.queue[0].live;
    assert.deepEqual(game.sides.map(side=>side[0].rating),[83,91]);
    tick(game);
    const edge = game.maps[0].edge;
    players.forEach(p=>p.fit=85);
    refreshStrengths(run,data);
    refreshStrengths(run,data);
    assert.equal(game.time,179);
    assert.equal(game.sides[0][0].rating,87);
    assert.equal(game.maps[0].edge,edge+4);
});

test('bracket combines completed games, live scores and pending qualification', () => {
    const s = { groups: [[],[],[],[]], history: [], queue: [] };
    assert.equal(playoffRounds(s)[0].games[0].rows[1].placeholder,'Group B · 2nd');
    s.history.push({stage:'Quarterfinal',a:1,b:2,winner:2,scores:[{left:4,right:7},{left:5,right:7}]});
    s.queue.push({stage:'Quarterfinal',a:0,b:3,live:{scores:[{left:7,right:3}],index:1,maps:[{}, {map:'Bank'}],left:2,right:3}});
    const [quarters,semis,final] = playoffRounds(s);
    assert.deepEqual(quarters.games[0].rows.map(r=>r.score),[0,2]);
    assert.equal(quarters.games[1].detail,'Bank · 2–3');
    assert.equal(semis.games[0].rows[0].id,2);
    assert.equal(semis.games[0].rows[1].placeholder,'Winner QF2');
    assert.equal(final.games[0].rows[0].placeholder,'Winner SF1');
});

import { groupsByYear, groupTable, bracket } from '../../resources/js/sixInvitational.js';

test('SI: all replacement slots, playdays, lower bracket and BO5', () => {
    for (const [year,groups] of Object.entries(groupsByYear)) {
        const teams = groups.flat().map(name=>({name,pool:85,rating:85}));
        for (const replaced of groups.flat()) {
            const s = start({year,teams}, {name:'Draft',pool:85,rating:85},true,replaced);
            while(s.champion===null) {
                const m=s.queue[0];
                for(let n=0;vetoStep(s)!=='Locked';n++) {
                    assert.ok(n<5);
                    veto(s,m.pool[0]);
                }
                advance(s);
            }
            assert.equal(s.history.length,66);
            assert.equal(s.teams.length,20);
            for (const group of s.groups) {
                const rows=groupTable(s,group);
                assert.equal(rows.reduce((n,r)=>n+r.pts,0),40);
                assert.ok(rows.every(r=>r.w+r.l===4));
                assert.equal(groupTable(s,group,1).reduce((n,r)=>n+r.pts,0),8);
            }
            const final=s.history.at(-1);
            assert.equal(final.stage,'Grand final');
            assert.equal(final.pool.length,5);
            assert.equal(final.scores.filter(r=>(r.left>r.right)===(final.winner===final.a)).length,3);
            for (const {games} of bracket(s)) for(const game of games) {
                assert.ok(game.rows.every(r=>Number.isInteger(r.id)));
                assert.notEqual(game.m.a,game.m.b);
                if (game.code.startsWith('L')) {
                    const loser=game.m.winner===game.m.a?game.m.b:game.m.a;
                    assert.ok(!s.history.slice(s.history.indexOf(game.m)+1).some(m=>m.a===loser||m.b===loser));
                }
            }
        }
    }
});

import { layout, visible, roomAt, center } from '../../resources/js/tacticalMap.js';
const historical=JSON.parse(readFileSync(new URL('../../resources/data/si2023.json',import.meta.url)));
test('SI 2023 rosters and full tournament without live play',()=>{
    assert.equal(historical.teams.length,20);
    for(const t of historical.teams){
        assert.equal(t.roster.length,5);
        assert.ok(t.roster.every(p=>p.name && p.siegeRating>0 && Number.isFinite(p.rating)));
    }
    for(const year of Object.keys(groupsByYear)){
        const teams=groupsByYear[year].flat().map(name=>({name,pool:85,rating:85}));
        const s=start(year==='2023'?historical:{year,teams},teams[0],true,teams[0].name);
        fastForward(s,true);
        assert.equal(s.history.length,66);
        assert.equal(s.champion,s.history.at(-1).winner);
        assert.equal(s.queue.length,0);
        assert.equal(new Set(s.history.filter(m=>m.day).map(m=>[m.a,m.b].sort().join('/'))).size,40);
        if(year==='2023'){
            assert.equal(new Set(s.openers.map(p=>p[1])).size,4);
            assert.ok(s.openers.every(([a,b])=>a[0]!==b[0]));
        }
    }
});
test('quick results retain partial vetoes, completed maps and current round scores',()=>{
    const s=start(historical,{name:'Draft',pool:85,rating:85},true,'G2 Esports');
    let m=s.queue[0];
    veto(s,m.pool[0]);
    const ban=m.bans[0];
    fastForward(s);
    assert.deepEqual(m.bans[0],ban);
    assert.ok(m.scores.length>=2);
    m=s.queue[0];
    while(vetoStep(s)!=='Locked')veto(s,m.pool[0]);
    const first={map:m.pool[0],left:7,right:1};
    m.live={scores:[first],index:1,left:6,right:6,mapOver:false};
    fastForward(s,true);
    assert.deepEqual(m.scores[0],first);
    assert.ok(m.scores[1].left>=6&&m.scores[1].right>=6);
    assert.equal(s.history.length,66);
});
import { maps } from '../../resources/js/tournament.js';
import { path, level, floorAt, firingLine } from '../../resources/js/mapGeometry.js';

test('movement and combat respect doors on every schematic', () => {
    for (const map of maps) {
        const plan = layout(map);
        for (const r of plan.rooms) {
            if(plan.blueprint) {
                for(const id of r.links.filter(id=>Math.floor(id/15)===Math.floor(r.id/15))) {
                    const pts=[r,...plan.via[r.id+'-'+id],plan.rooms[id]];
                    for(let i=1;i<pts.length;i++) assert.ok(visible(plan,pts[i-1],pts[i]),map+" "+r.id+"-"+id);
                }
                continue;
            }
            for (const id of [r.id+1,r.id+5]) {
                if (id>=15 || id===r.id+1 && id%5===0) continue;
                assert.equal(visible(plan,r,plan.rooms[id]),r.links.includes(id));
            }
        }
        const g = live([map]);
        while (!g.result) {
            const before = g.sides.flat().map(p=>({...p.pos}));
            tick(g);
            const current = layout(map,g.board.opened,g.board.holes);
            g.sides.flat().forEach((p,i)=>{
                if (floorAt(before[i])===floorAt(p.pos)) assert.ok(visible(current,before[i],p.pos));
                else assert.ok(current.rooms[roomAt(before[i])].links.includes(roomAt(p.pos)));
            });
            if (g.action && !g.planted) assert.ok(g.board.sites.includes(roomAt(g.sides[g.action.side][g.action.index].pos)));
            const shot = g.board.shot;
            if (shot) assert.ok(firingLine(current,{x:shot.x1,y:shot.y1},{x:shot.x2,y:shot.y2}));
        }
    }
});

import { abilities, assignments, swap } from '../../resources/js/operators.js';
import { move } from '../../resources/js/tacticalMap.js';

test('operator swaps, breach geometry and round reset on all maps', () => {
    for (const map of maps) {
        const g=live([map]);
        g.loadout=g.sides.map((side,i)=>assignments(side,i));
        swap(g.loadout[0],0,g.loadout[0][1]);
        nextRound(g);
        assert.equal(g.sides[0][0].op,g.loadout[0][0]);
        assert.equal(new Set(g.sides.flat().map(p=>p.op)).size,10);
        for(let i=0;i<100;i++) move(g);
        assert.equal(g.board.opened.length,2,map);
        const plan=layout(map,g.board.opened);
        for(const panel of plan.panels.filter(p=>p.open)){
            if(!panel.exterior)assert.ok(plan.rooms[panel.id].links.includes(panel.to));
            const a=panel.points[panel.split-1],b=panel.points[panel.split+1];
            assert.ok(visible(plan,a,b));
            assert.ok(!visible(layout(map),a,b));
        }
        g.left=6;
        nextRound(g);
        assert.equal(g.attack,1);
        assert.equal(g.board.opened.length,0);
        assert.equal(g.sides[0][0].op,g.loadout[1][0]);
    }
});

test('drones spot, jammer blocks, Relay suppresses and Briar cancels plants', () => {
    const g=live();
    const d=g.board.drones[0];
    g.board.elapsed=3;
    const target=g.sides[1][0];
    Object.assign(target.pos,center(5));
    abilities(g);
    assert.ok(target.mark);
    Object.assign(d,center(8),{alive:true});
    abilities(g);
    assert.ok(d.jammed && g.board.jammer.off);
    const briar=g.sides[1].find(p=>p.op==='Briar');
    Object.assign(briar.pos,center(g.board.target));
    g.action={index:0,side:0,site:g.board.target,remaining:4};
    abilities(g);
    assert.equal(g.action,null);
    assert.equal(g.sides[0][0].stun,3);
});

test('trap slows movement, smoke hides a plant, equipment survives reload', () => {
    const g=live();
    const [runner] = g.sides[0];
    Object.assign(runner.pos,center(6));
    abilities(g);
    assert.equal(runner.stun,5);
    assert.equal(g.board.trap,null);
    const vela=g.sides[0].find(p=>p.op==='Vela');
    Object.assign(vela.pos,center(g.board.target));
    g.board.interrupted=true;
    g.action={index:1,side:0,site:g.board.target,remaining:7};
    abilities(g);
    assert.equal(g.board.smoke.site,g.board.target);
    const saved=JSON.parse(JSON.stringify(g));
    tick(saved);
    assert.equal(saved.board.smoke.left,5);
    assert.equal(saved.sides[0][0].stun,3);
});

import { damage, gadgets, launch, medical } from '../../resources/js/combat.js';

test('DBNO, interrupted aid, revive, medkit and second knock', () => {
    const g=live(), [a]=g.sides[0], [b,c,...rest]=g.sides[1];
    rest.forEach(p=>Object.assign(p.pos,center(0)));
    Object.assign(c.pos,center(9));
    Object.assign(b.pos,center(9));
    b.medkit=false;
    c.medkit=true;
    damage(g,0,a,b,130,'test');
    assert.equal(b.down,24);
    medical(g);
    assert.ok(c.aid.revive);
    damage(g,0,a,c,10,'test');
    assert.equal(c.aid,null);
    for(let i=0;i<5;i++) medical(g);
    assert.equal(b.hp,35);
    assert.equal(a.kills,0);
    for(let i=0;i<3;i++) medical(g);
    assert.equal(b.hp,75);
    assert.equal(c.medkit,false);
    damage(g,0,a,b,100,'test');
    assert.equal(a.kills,1);
    assert.equal(b.down,0);
    damage(g,0,a,c,1,'test',true);
    assert.equal(c.down,0);
    assert.equal(a.kills,2);
});

test('last survivor falling resolves DBNO and credits each kill once',()=>{
    const g=live(), a=g.sides[0][0];
    for (const p of g.sides[1]) damage(g,0,a,p,150,'test');
    assert.equal(a.kills,5);
    assert.ok(g.sides[1].every(p=>!p.down && p.deaths===1));
    tick(g);
    assert.equal(g.left,1);
});

test('ADS blocks frag, EMP allows hits, solid walls shield victims',()=>{
    for (const emp of [true,false]) {
        const g=live(), [a,b]=g.sides[0], victim=g.sides[1][0];
        const device=g.board.devices[0];
        Object.assign(a.pos,center(7));
        Object.assign(b.pos,center(7));
        Object.assign(victim.pos,center(8));
        if(emp) {
            launch(g,0,b,'EMP',device);
            gadgets(g); gadgets(g);
            assert.ok(device.off);
        }
        launch(g,0,a,'Frag',device);
        gadgets(g); gadgets(g);
        assert.equal(victim.hp,victim.maxHp-(emp?90:0));
    }
    const g=live(), victim=g.sides[1][0];
    Object.assign(victim.pos,{x:175,y:65});
    launch(g,0,g.sides[0][0],'Frag',{x:155,y:65});
    gadgets(g); gadgets(g);
    assert.equal(victim.hp,victim.maxHp);
});

import { kits } from '../../resources/js/operators.js';
import { coordinate, skills, callTrade, tradeSide, strategies } from '../../resources/js/tactics.js';

test('all 24 operators can replace or swap a pick, then play both sides after reload',()=>{
    assert.equal(new Set(kits.flat().map(k=>k[0])).size,24);
    for(let i=0;i<12;i++){
        const g=live();
        g.loadout=kits.map(kit=>kit.slice(0,5).map(k=>k[0]));
        kits.forEach((kit,type)=>swap(g.loadout[type],0,kit[i][0]));
        nextRound(g);
        assert.equal(g.sides[0][0].op,kits[0][i][0]);
        const restored=JSON.parse(JSON.stringify(g));
        restored.left=6;
        nextRound(restored);
        assert.equal(restored.sides[0][0].op,kits[1][i][0]);
        assert.equal(new Set(restored.sides[0].map(p=>p.op)).size,5);
        for(let t=0;t<20 && !restored.result;t++) tick(restored);
    }
});

test('game plans, pivot on intel and trade window use the actual round state',()=>{
    const plan=layout('Practice');
    for (const push of strategies[0].slice(1)) {
        const g=live();
        g.strategy=[push,'Anchor'];
        const [lead,helper,igl]=g.sides[0];
        lead.role=helper.role='entry';
        igl.role='igl';
        g.time=130;
        coordinate(g,plan);
        assert.equal(g.board.calls[0],push);
        assert.equal(g.board.execute,push==='Rush');
        const site=g.board.target;
        for(const p of g.sides[1].slice(0,2)) {
            Object.assign(p.pos,center(site));
            p.mark=6;
        }
        coordinate(g,plan);
        assert.notEqual(g.board.target,site);
        const killer=g.sides[1][0];
        lead.alive=false;
        Object.assign(helper.pos,lead.pos);
        callTrade(g,0,lead,killer);
        assert.equal(tradeSide(g,[helper,killer]),0);
        g.board.elapsed+=7;
        assert.equal(tradeSide(g,[helper,killer]),-1);
    }
});

test('operator-specific gadgets require their owners and are consumed',()=>{
    const g=live();
    g.loadout=[['Sprint','Glint','Mender','Hush','Pulseway'],['Vale','Kite','Veil','Pylon','Slate']];
    g.left=6;
    nextRound(g);
    const plan=layout('Practice');
    assert.equal(g.board.trap,null);
    assert.equal(g.board.camera.charges,0);
    assert.equal(g.board.reinforced,null);
    const [vale,kite,veil,pylon]=g.sides[0];
    g.board.elapsed=1;
    const drone=g.board.drones[0];
    Object.assign(drone,{launched:true},center(kite.pos.node));
    veil.mark=10;
    pylon.hurt=1;
    g.board.devices[0].spent=true;
    const hp=vale.hp;
    skills(g,plan);
    assert.equal(vale.hp,hp+15);
    assert.ok(drone.hacked);
    assert.equal(veil.mark,0);
    assert.ok(g.board.field);
    assert.equal(g.board.devices.filter(d=>d.kind==='ADS').length,2);
    skills(g,plan);
    assert.equal(vale.hp,hp+15);
    g.left=0;
    nextRound(g);
    g.board.elapsed=1;
    const [sprint,glint,mender,hush]=g.sides[0];
    sprint.hp-=40;
    Object.assign(mender.pos,center(sprint.pos.node));
    Object.assign(hush.pos,center(6));
    glint.stun=5;
    skills(g,plan);
    assert.equal(glint.stun,0);
    assert.ok(sprint.boost);
    assert.equal(sprint.hp,sprint.maxHp-8);
    assert.ok(g.board.devices.some(d=>d.spent));
});

test('nine maps: connected stairs, opaque floors and one-way hatch drops',()=>{
    for (const map of maps) {
        const plan=layout(map);
        assert.equal(plan.rooms.length,['Bank','Kafe'].includes(map)?60:['Border','Fortress'].includes(map)?30:45);
        assert.equal(plan.pairs.length,4);
        if (map==='Kafe') assert.deepEqual(plan.floors,['1F','2F','3F','Roof']);
        for(const room of plan.rooms) {
            assert.equal(roomAt(center(room.id,plan)),room.id);
            assert.ok(path(plan,0,room.id)?.length);
            assert.ok(path(plan,room.id,0)?.length);
        }
        for (const {low,high} of plan.stairs) {
            assert.deepEqual(path(plan,low,high),[low,high]);
            assert.deepEqual(path(plan,high,low),[high,low]);
            assert.ok(!firingLine(plan,center(low,plan),center(high,plan)));
        }
        for(const {low,high} of plan.hatches) {
            const opened=layout(map,[],[low]);
            assert.ok(!firingLine(plan,center(low,plan),center(high,plan)));
            assert.ok(firingLine(opened,center(low,plan),center(high,plan)));
            assert.ok(!visible(opened,center(low,plan),center(high,plan)));
            assert.deepEqual(path(opened,high,low),[high,low]);
            assert.ok(path(opened,low,high).length>2);
            assert.ok(!firingLine(opened,center(low,plan),center(high%15===14?high-1:high+1,plan)));
        }
    }
});

test('all mapped breaches have traversable approaches and a solid closed wall',()=>{
    for (const map of maps) {
        const closed=layout(map);
        assert.ok(closed.panels.some(p=>!p.vertical));
        assert.ok(closed.panels.some(p=>p.vertical));
        for(const panel of closed.panels){
            const opened=layout(map,[panel.code]);
            const a=panel.points[panel.split-1],b=panel.points[panel.split+1];
            assert.ok(!visible(closed,a,b),map+' closed '+panel.code);
            const points=[...panel.points,opened.rooms[panel.to]];
            if(!panel.exterior)points.unshift(opened.rooms[panel.id]);
            for(let j=1;j<points.length;j++){
                assert.ok(visible(opened,points[j-1],points[j]),map+' opening '+panel.code);
            }
        }
    }
});

test('36 site plans send both teams along connected lanes and change orders on the clock',()=>{
    const keys=new Set();
    for(const map of maps){
        const plan=layout(map);
        for(let i=0;i<4;i++){
            let g=live([map]);
            g.left=i;
            nextRound(g);
            const {sites,play}=g.board;
            keys.add(map+':'+sites.join('/'));
            assert.equal(g.board.target,sites[play.primary]);
            for(const pair of [play.entries,play.angles]){
                assert.notEqual(pair[0],pair[1]);
                pair.forEach((v,j)=>assert.ok(plan.rooms[sites[j]].links.includes(v),map+' '+v));
            }
            const positions=g.sides.map(team=>team.map(p=>[p.pos.x,p.pos.y]));
            move(g);
            assert.deepEqual(g.board.calls,[play.push,play.hold]);
            assert.equal(g.board.pushAt,play.execute);
            assert.equal(g.board.recallAt,play.recall);
            assert.ok(g.board.devices.some(d=>d.kind==='Wire'&&d.node===play.entries[0]));
            assert.ok(g.sides[0].some(p=>play.entries.includes(p.pos.dest)),map+' entry '+i);
            assert.ok(g.sides[1].some(p=>sites.includes(p.pos.dest)));
            g=JSON.parse(JSON.stringify(g));
            for(let step=0;step<18;step++){g.time--;move(g);}
            for(const [s,team] of g.sides.entries()){
                assert.ok(team.some((p,j)=>p.pos.x!==positions[s][j][0]||p.pos.y!==positions[s][j][1]),map+' movement '+s);
            }
            g.time=32;
            coordinate(g,plan);
            assert.ok(g.board.execute);
            assert.ok(g.sides[0].some(p=>p.pos.dest===g.board.target));
            assert.ok(g.sides[1].every(p=>sites.includes(p.pos.dest)));
        }
    }
    assert.equal(keys.size,36);
});

test('post-plant cover stays on the assigned lane until the retake',()=>{
    const g=live(['Bank']);
    const plan=layout('Bank');
    const b=g.board;
    g.planted=true;
    g.time=40;
    b.device=center(b.target,plan);
    const guard=g.sides[1-g.attack][2];
    const lane=b.play.angles[b.play.primary];
    Object.assign(guard.pos,center(lane,plan),{node:lane,route:[]});
    move(g);
    assert.equal(guard.task,'Cut escape');
    assert.equal(guard.pos.x,plan.rooms[lane].x);
    assert.equal(guard.pos.y,plan.rooms[lane].y);
    g.time=20;
    move(g);
    assert.equal(guard.pos.dest,b.target);
});

test('a failed attack changes only the repeated site and respects manual overrides',()=>{
    const g=live(['Clubhouse']);
    const first=g.board.play;
    g.siteHistory={[first.key]:{attackLost:true,primary:first.primary,push:first.push}};
    g.left=4;
    nextRound(g);
    assert.notEqual(g.board.play.primary,first.primary);
    assert.notEqual(g.board.play.push,first.push);
    g.strategy=['Rush','Adaptive'];
    move(g);
    assert.equal(g.board.calls[0],'Rush');
    assert.equal(g.board.pushAt,155);
    g.strategy[0]='Controlled';
    move(g);
    assert.equal(g.board.pushAt,155);
    g.left=8;
    nextRound(g);
    assert.deepEqual(g.board.play.primary,first.primary);
});

test('vertical play survives saving mid-stair and objective rotates across all levels',()=>{
    for (const map of maps) {
        let g=live([map]);
        g.strategy=['Vertical','Floor control'];
        for(let f=0;f<4;f++) {
            g.left=f;
            nextRound(g);
            const pair=layout(map).pairs[f];
            assert.deepEqual(g.board.sites,[pair[0],pair[2]]);
            assert.ok(g.board.sites.every(id=>id<layout(map).rooms.length));
            assert.equal(g.board.holes.length,0);
            let stairs=false;
            for(let i=0;i<100;i++) {
                g.time--;
                move(g);
                if (!stairs && g.sides.flat().some(p=>p.pos.route[0]?.transfer)) {
                    stairs=true;
                    g=JSON.parse(JSON.stringify(g));
                }
                for (const p of g.sides.flat()) assert.ok(roomAt(p.pos)>=0 && roomAt(p.pos)<layout(map).rooms.length);
            }
            assert.ok(stairs,map+' '+f);
            assert.ok(g.board.holes.length>0,map+' level '+f);
        }
    }
});

import { updatePool } from '../../resources/js/tournament.js';

test('active pool and saved veto migration preserve live maps',()=>{
    assert.deepEqual(maps,['Clubhouse','Chalet','Bank','Fortress','Border','Lair','Nighthaven Labs','Villa','Kafe']);
    const active={pool:['Skyscraper'],live:{time:55}};
    const pending={pool:['Villa','Kafe'],bans:[['Bank','Consulate']]};
    const saved={teams:[{rating:85,strengths:{Skyscraper:88}}],queue:[active,pending]};
    updatePool(saved);
    assert.deepEqual(active.pool,['Skyscraper']);
    assert.equal(active.live.time,55);
    assert.deepEqual(pending.pool,maps);
    assert.equal(saved.teams[0].strengths.Fortress,85);
    assert.equal(saved.teams[0].strengths.Villa,85);
});

function live(pool = ['Practice']) {
    const strengths = Object.fromEntries(pool.map(m => [m, 85]));
    return createLive(pool, [], {strengths}, strengths);
}

test('timer, overtime plant, post-plant wipe and disable', () => {
    const g = live();
    g.time = 1;
    g.sides[0].forEach(p => p.alive = false);
    tick(g);
    assert.equal(g.right, 1);
    nextRound(g);
    g.time = 1;
    g.action = { remaining: 1 };
    tick(g);
    assert.equal(g.time, 45);
    g.sides[0].forEach(p => p.alive = false);
    const guard = g.sides[1-g.attack][0];
    const site = roomAt(g.board.device);
    Object.assign(guard.pos,center(site),{node:site,route:[]});
    for(let i=0;i<8;i++) tick(g);
    assert.equal(g.right, 2);
    nextRound(g);
    g.planted = true;
    g.time = 1;
    tick(g);
    assert.equal(g.left, 1);
});

test('live maps finish and their actual scores enter the tournament', () => {
    const team = {rating:85,pool:85};
    const s = start({teams:Array(8).fill(team)},team);
    const m = s.queue[0];
    while(m.pool.length>1) veto(s,m.pool[0]);
    for (const pool of [m.pool, ['Bank','Chalet','Lair']]) {
        const g = live(pool);
        let seconds = 0;
        while (!g.finished) {
            if (g.result) nextRound(g);
            tick(g);
            assert.ok(++seconds < 12000);
        }
        assert.ok(g.scores.length > pool.length / 2);
        if (pool.length === 1) {
            advance(s,g.scores);
            assert.deepEqual(m.scores,g.scores);
            assert.equal(m.winner,g.left>g.right ? m.a : m.b);
        }
    }
});

test('regulation and overtime stop at valid scores', () => {
    assert.deepEqual(simulateMap(1), {left:7,right:0});
    for (let i=0;i<500;i++) {
        const {left,right} = simulateMap(.5);
        assert.ok(Math.max(left,right) === 7 ? Math.min(left,right)<=5 : Math.max(left,right)===8 && Math.min(left,right)>=6);
    }
});

test('each field finishes with one champion after reloads and vetoes', () => {
    for (let count=5;count<=32;count++) {
        const team = {rating:85,pool:85};
        let s = start({teams:Array(count).fill(team)},team);
        let steps = 0;
        while (s.champion === null) {
            assert.ok(++steps < 50);
            const m = s.queue[0];
            assert.equal(m.a,0);
            while(vetoStep(s) !== 'Locked') veto(s,m.pool[0]);
            s = JSON.parse(JSON.stringify(s));
            advance(s);
        }
        assert.equal(s.history.at(-1).winner,s.champion);
        assert.equal(s.history.filter(m=>m.stage==='Grand final').length,1);
        for (const g of s.groups) for(const id of g) assert.equal(s.teams[id].wins+s.teams[id].losses,g.length-1);
        for(const m of s.history) assert.ok(m.stage.startsWith('Group') ? m.scores.length===1 : [2,3].includes(m.scores.length));
    }
});

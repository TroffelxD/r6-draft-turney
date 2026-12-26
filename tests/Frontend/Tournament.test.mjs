import { playoffRounds, effectiveRating, lineup, refreshStrengths, vetoStep } from '../../resources/js/tournament.js';
import { beginLive, createLive, tick, nextRound } from '../../resources/js/liveMatch.js';
import test from 'node:test';
import assert from 'node:assert/strict';
import { advance, start, veto, simulateMap } from '../../resources/js/tournament.js';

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

test('SI: all 40 replacement slots, playdays, lower bracket and BO5', () => {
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

function live(pool = ['Bank']) {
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

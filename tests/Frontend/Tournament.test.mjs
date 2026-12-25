import { vetoStep } from '../../resources/js/tournament.js';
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

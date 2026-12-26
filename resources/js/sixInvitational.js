export const groupsByYear = {
    2023: [
        ['KOI','G2 Esports','w7m esports','Spacestation Gaming','Elevate'],
        ['MNM Gaming','Soniqs','Wolves Esports','Team Liquid','Dire Wolves'],
        ['LOS + oNe','Team BDS','Oxygen Esports','Astralis','CYCLOPS athlete gaming'],
        ['M80','Heroic','DarkZero Esports','FaZe Clan','Team Secret'],
    ],
    2025: [
        ['G2 Esports','M80','TEAM JOEL','Team Liquid','Unwanted'],
        ['CAG Osaka','FaZe Clan','FURIA Esports','Shopify Rebellion','Team Secret'],
        ['DarkZero Esports','PSG Talon','RazaH Company Academy','Team BDS','Team Falcons'],
        ['Oxygen Esports','SCARZ','Spacestation Gaming','Virtus.pro','w7m esports'],
    ],
    2026: [
        ['Weibo Gaming','M80','Team Heretics','Ninjas In Pyjamas','FearX'],
        ['Wildcard','FURIA Esports','Team Falcons','Daystar','Elevate'],
        ['FaZe Clan','Shopify Rebellion','Dplus KIA','G2 Esports','Black Dragons'],
        ['Team Secret','Fluxo W7M','Spacestation Gaming','Oxygen Esports','ENTERPRISE Esports'],
    ],
};

// Index pairs in groupsByYear, ordered by playday. Results are generated afresh.
const fixtures2023 = [
    ['24 01','02 31','14 32','21 03'],
    ['21 34','21 40','12 04','23 41'],
    ['04 32','03 42','34 01','01 42'],
    ['03 14','43 10','30 24','04 31'],
    ['31 02','14 23','02 13','43 20'],
];

export function schedule(year, teams, replaced) {
    const groups = groupsByYear[year].map(names => names.map(name =>
        name === replaced ? 0 : teams.findIndex(t => t.name === name)));
    if (groups.flat().includes(-1) || new Set(groups.flat()).size !== 20) throw Error('Invalid SI field');
    const queue = [];
    // Five matchdays, two series per group and one bye per day.
    for (let day = 1; day <= 5; day++) {
        groups.forEach((g, i) => {
            const games=Number(year)===2023 ? fixtures2023[day-1][i].split(' ') :
                [1,2].map(k=>[(day+k)%5,(day+5-k)%5]);
            for (const [x,y] of games) {
                const a = g[x], b = g[y];
                queue.push({a:b===0?b:a, b:b===0?a:b, day, stage:'Group '+'ABCD'[i]});
            }
        });
    }
    return {groups, queue};
}

export function groupTable(run, group, day = 5) {
    const rows = group.map(id => ({id, w:0, l:0, rw:0, rl:0, pts:0, gd:0, rd:0}));
    for (const m of run.history) {
        if (!m.day || m.day > day || !group.includes(m.a)) continue;
        for (const id of [m.a,m.b]) {
            const row = rows.find(r => r.id === id);
            const won = m.winner === id;
            row[won?'w':'l']++;
            row.pts += won ? (m.scores.length === 2 ? 4 : 3) : (m.scores.length === 2 ? 0 : 1);
            for (const score of m.scores) {
                const [a,b] = id === m.a ? [score.left,score.right] : [score.right,score.left];
                row.rw += a;
                row.rl += b;
                row.rd += a-b;
                row.gd += a>b ? 1 : -1;
            }
        }
    }
    return rows.sort((a,b) => b.pts-a.pts || b.gd-a.gd || b.rd-a.rd || group.indexOf(a.id)-group.indexOf(b.id));
}

// Positive references advance winners. A minus sign sends the loser to the lower bracket.
export const stages = [
    ['U1','Upper round 1',['A2 D3','C2 B3','B2 A3','D2 C3']],
    ['UQ','Upper quarterfinals',['B1 U11','D1 U12','C1 U13','A1 U14']],
    ['L1','Lower round 1',['-U11 C4','-U12 A4','-U13 D4','-U14 B4']],
    ['L2','Lower round 2',['-UQ4 L11','-UQ3 L12','-UQ2 L13','-UQ1 L14']],
    ['US','Upper semifinals',['UQ1 UQ2','UQ3 UQ4']],
    ['L3','Lower round 3',['L21 L22','L23 L24']],
    ['LQ','Lower quarterfinals',['-US1 L31','-US2 L32']],
    ['UF','Upper final',['US1 US2']],
    ['LS','Lower semifinal',['LQ1 LQ2']],
    ['LF','Lower final',['-UF1 LS1']],
    ['GF','Grand final',['UF1 LF1']],
];

export function bracket(run) {
    const seeds = {};
    if (run.playoff) run.groups.forEach((g,i) => groupTable(run,g).forEach((row,j) => {
        seeds['ABCD'[i]+(j+1)] = row.id;
    }));
    const matches = new Map([...run.history,...run.queue].filter(m=>m.code).map(m=>[m.code,m]));
    return stages.map(([key, stage, pairs]) => ({
        key, stage, games:pairs.map((pair,i) => {
            const code = key+(i+1);
            const m = matches.get(code);
            const refs = key==='U1' && run.openers ? run.openers[i] : pair.split(' ');
            const ids = refs.map(ref => seeds[ref]);
            if (m?.winner != null) {
                seeds[code] = m.winner;
                seeds['-'+code] = m.winner === m.a ? m.b : m.a;
            }
            const scores = m?.scores ?? m?.live?.scores;
            const rows = ids.map((id,j) => ({
                id, ref:refs[j],
                score:scores ? scores.filter(s => (s.left>s.right) === (id===m.a)).length : '–',
            }));
            return {code, rows, m};
        }),
    }));
}

// 2023 runners-up choose third-place opponents in points order.
// Prefer lower-rated opponents while keeping a legal draw for the remaining teams.
function chooseOpeners(run){
    const tables=run.groups.map(group=>groupTable(run,group));
    const order=[0,1,2,3].sort((a,b)=>{
        const x=tables[a][1],y=tables[b][1];
        return y.pts-x.pts||y.gd-x.gd||y.rd-x.rd;
    });
    const rating=i=>run.teams[tables[i][2].id].rating;
    function choose(remaining){
        if(!remaining.length)return [];
        const group=order[4-remaining.length];
        for(const candidate of remaining){
            if(group===candidate)continue;
            const tail=choose(remaining.filter(i=>i!==candidate));
            if(tail)return [['ABCD'[group]+'2','ABCD'[candidate]+'3'],...tail];
        }
    }
    return choose([0,1,2,3].sort((a,b)=>rating(a)-rating(b)));
}

export function nextStage(run) {
    if(!run.playoff && Number(run.year)===2023)run.openers=chooseOpeners(run);
    run.playoff = true;
    const round = bracket(run).find(r=>r.games.some(g=>!g.m));
    if (!round) {
        run.champion = run.history.at(-1).winner;
        return;
    }
    for (const game of round.games) {
        const [a,b] = game.rows.map(r=>r.id);
        run.queue.push({stage:round.stage, code:game.code, a:b===0?b:a, b:b===0?a:b});
    }
}

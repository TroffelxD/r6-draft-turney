// Local node IDs correspond to the measured floor geometry. Each row specifies
// preferred site, entry A/B, defensive angles A/B, push and fallback clocks.
// Keys are ordered bomb pairs, independent of the order of rounds.
const plays={
    Clubhouse:{
        '3/9':   ['Vertical','Floor control',1, 7,12, 1,4, 73,93],
        '18/24': ['Roam clear','Roam',0, 6,1, 14,8, 92,104],
        '39/33': ['Controlled','Crossfire',1, 11,12, 14,6, 82,74],
        '43/37': ['Rush','Anchor',1, 11,10, 8,4, 151,64],
    },
    Chalet:{
        '3/9':   ['Controlled','Crossfire',1, 12,7, 2,14, 86,79],
        '24/18': ['Roam clear','Roam',0, 0,12, 8,4, 96,112],
        '39/33': ['Late execute','Anchor',0, 2,13, 12,6, 54,58],
        '28/22': ['Vertical','Floor control',1, 14,5, 11,10, 70,83],
    },
    Bank:{
        '9/3':   ['Vertical','Floor control',0, 8,6, 4,13, 69,94],
        '18/24': ['Roam clear','Roam',1, 10,8, 12,11, 99,106],
        '33/39': ['Controlled','Crossfire',0, 13,8, 7,13, 83,88],
        '28/22': ['Rush','Anchor',0, 4,11, 0,8, 148,60],
    },
    Fortress:{
        '3/9':   ['Roam clear','Roam',1, 10,6, 8,4, 93,115],
        '18/24': ['Controlled','Crossfire',0, 5,1, 2,6, 80,76],
        '13/7':  ['Vertical','Floor control',1, 12,14, 4,11, 77,92],
        '28/22': ['Late execute','Anchor',1, 8,0, 11,14, 56,62],
    },
    Border:{
        '3/9':   ['Vertical','Floor control',0, 12,6, 4,7, 76,85],
        '18/24': ['Controlled','Crossfire',0, 7,10, 1,11, 88,87],
        '7/13':  ['Rush','Anchor',1, 6,5, 1,14, 152,55],
        '12/2':  ['Roam clear','Roam',1, 11,8, 4,0, 101,109],
    },
    Lair:{
        '3/9':   ['Vertical','Floor control',0, 1,13, 11,6, 67,88],
        '18/24': ['Controlled','Crossfire',1, 4,12, 10,2, 84,73],
        '33/39': ['Late execute','Anchor',1, 13,4, 7,12, 51,63],
        '28/22': ['Roam clear','Roam',0, 0,5, 6,1, 98,107],
    },
    'Nighthaven Labs':{
        '3/9':   ['Vertical','Floor control',1, 4,7, 1,13, 78,95],
        '18/24': ['Controlled','Anchor',0, 10,2, 14,5, 87,59],
        '33/39': ['Roam clear','Crossfire',1, 6,5, 11,4, 100,82],
        '28/22': ['Rush','Roam',0, 8,11, 2,0, 149,102],
    },
    Villa:{
        '3/9':   ['Controlled','Floor control',1, 11,2, 8,14, 81,96],
        '18/24': ['Vertical','Roam',0, 7,8, 1,6, 72,105],
        '33/39': ['Roam clear','Crossfire',0, 2,14, 8,4, 94,86],
        '43/37': ['Late execute','Anchor',1, 10,5, 1,11, 53,66],
    },
    Kafe:{
        '3/9':   ['Controlled','Roam',0, 5,12, 2,11, 85,108],
        '24/18': ['Vertical','Floor control',1, 11,6, 4,14, 75,89],
        '39/33': ['Vertical','Crossfire',1, 14,0, 8,7, 68,81],
        '28/24': ['Roam clear','Anchor',0, 8,14, 2,11, 97,65],
    },
};

export function sitePlan(map,sites){
    const row=plays[map]?.[sites.join('/')];
    if(!row)return null;
    const [push,hold,primary,a,b,c,d,execute,recall]=row;
    const base=15*Math.floor(sites[0]/15);
    return {push,hold,primary,entries:[base+a,base+b],angles:[base+c,base+d],execute,recall};
}

// Keep both sides' adjustments independent across repeated visits and side switches.
export function roundPlan(g,sites){
    const map=g.maps[g.index].map;
    const play=sitePlan(map,sites);
    if(!play)return null;
    play.key=[g.index,g.attack,...sites].join('/');
    const last=g.siteHistory?.[play.key];
    if(last?.attackLost){
        play.primary=1-last.primary;
        play.push=last.push==='Controlled'?'Roam clear':'Controlled';
        play.execute=play.push==='Controlled'?80:96;
    }else if(last){
        play.hold=last.hold==='Crossfire'?'Floor control':'Crossfire';
        play.recall=84;
    }
    return play;
}

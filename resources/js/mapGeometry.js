import {floorLayout,nearestFloorRoom} from './floorPlans.js';
// Geometry IDs must remain stable when veto order or competition pools change.
const variants=['Bank','Border','Chalet','Clubhouse','Consulate','Kafe','Lair','Nighthaven Labs','Skyscraper','Fortress','Villa'];
import { profile } from './mapProfiles.js';

const names = ['Gate','Office','Archives','Storage','Lab','Lobby','Hall','Atrium','Control','Server','Yard','Lounge','Gallery','Studio','Vault'];
const plans = new Map();
export const width = 164, height = 132, gap = 24;
export const stride = 660;
export const level = id=>Math.floor(id/15);
export const floorAt = p=>Math.floor(p.y/stride);
export const roomAt = p => p.x>=2000 ? nearestFloorRoom(p) : floorAt(p)*15 + Math.floor(p.y%stride / height) * 5 + Math.floor(p.x / width);
export const center = (id,plan) => plan?.blueprint ? {x:plan.rooms[id].x,y:plan.rooms[id].y} :
    ({x: (id % 5 + .5) * width, y: level(id)*stride+(Math.floor(id%15 / 5) + .5) * height});

export function layout(map, opened = [], holes = []) {
    const key = map + ":" + opened.join(",") + ":" + holes.join(",");
    if (plans.has(key)) return plans.get(key);
    const variant = Math.max(0, variants.indexOf(map));
    const {floors,labels,pairs,url}=profile(map);
    const uploaded=floorLayout(map,{floors,labels,pairs,url,variant},opened,holes);
    if(uploaded){
        if(plans.size>100)plans.clear();
        plans.set(key,uploaded);
        return uploaded;
    }
    const rooms = floors.flatMap((label,f)=>names.map((name,i) => {
        const id=f*15+i;
        const title=labels[id] ?? name;
        return {id,name:title,...center(id),links:[]};
    }));
    const walls = [], panels = [];
    function join(a,b,open) {
        const vertical = b.id === a.id + 1;
        const x = (a.x+b.x)/2, y = (a.y+b.y)/2;
        if (!open) {
            const code = a.id*(a.id<15?16:64)+b.id;
            open = opened.includes(code);
            panels.push({code,id:a.id, to:b.id, vertical, x, y, open});
        }
        const length = (vertical ? height : width)/2;
        for (const sign of [-1,1]) {
            const start = (open ? gap : 0)*sign;
            walls.push(vertical ? {x1:x,y1:y+start,x2:x,y2:y+length*sign}
                : {x1:x+start,y1:y,x2:x+length*sign,y2:y});
        }
        if (open) {
            a.links.push(b.id);
            b.links.push(a.id);
        }
    }
    for (const room of rooms) {
        const i = room.id%15, id=room.id;
        const pattern=variant+level(id)*3;
        // A connected central corridor with different flank entrances per map.
        if (i%5 < 4) join(room, rooms[id+1], i>=5 && i<10 || i%5 !== (i<5 ? pattern%4 : (pattern+2)%4));
        if (i<10) join(room,rooms[id+5], i%5===0 || i%5===4 || i%5 !== 1+((pattern+i-i%5)%3));
    }
    const stairs=[],hatches=[];
    for (let base=0;base<rooms.length-15;base+=15) {
        for (const local of [5+(variant+base)%2, [4,8,14][(variant+base/15)%3]]) {
            const low=base+local, high=low+15;
            rooms[low].links.push(high);
            rooms[high].links.push(low);
            stairs.push({low,high});
        }
        for (const local of [2,3,7,9,12,13]) {
            const low=base+local, high=low+15, open=holes.includes(low);
            if (open) rooms[high].links.push(low);
            hatches.push({low,high,open});
        }
    }
    const plan = {rooms,walls,panels,variant,stairs,hatches,floors,pairs,url};
    if (plans.size>300) plans.clear();
    plans.set(key,plan);
    return plan;
}

export function visible(plan,a,b) {
    if (floorAt(a)!==floorAt(b)) return false;
    if (Math.hypot(a.x-b.x,a.y-b.y)>235) return false;
    if(plan.clear)return plan.clear(a,b);
    return !plan.walls.some(w => {
        const vertical = w.x1===w.x2;
        const t = vertical ? (w.x1-a.x)/(b.x-a.x) : (w.y1-a.y)/(b.y-a.y);
        if (!(t>=0 && t<=1)) return false;
        const point = vertical ? a.y+t*(b.y-a.y) : a.x+t*(b.x-a.x);
        const start = vertical ? w.y1 : w.x1, end = vertical ? w.y2 : w.x2;
        return point>=Math.min(start,end) && point<=Math.max(start,end);
    });
}

export function hatchFor(plan,site) {
    const target=plan.rooms[site];
    const distance=h=>{
        const above=level(h.low)===level(site);
        const r=plan.rooms[above?h.low:h.high];
        return Math.hypot(target.x-r.x,target.y-r.y)+(above?0:800);
    };
    return plan.hatches.filter(h=>level(h.low)===level(site)||level(h.high)===level(site))
        .sort((a,b)=>distance(a)-distance(b))[0];
}

export function firingLine(plan,a,b) {
    if (floorAt(a)===floorAt(b)) return visible(plan,a,b);
    const low=Math.min(roomAt(a),roomAt(b)), high=Math.max(roomAt(a),roomAt(b));
    if (!plan.hatches.some(h=>h.open && h.low===low && h.high===high)) return false;
    return [a,b].every(p=>{
        const c=center(roomAt(p),plan);
        return Math.hypot(p.x-c.x,p.y-c.y)<=54;
    });
}

export function crossing(from,to,landing,plan) {
    if (plan?.blueprint) {
        const points=[center(from,plan)];
        if(level(from)!==level(to)) {
            const drop=plan.hatches.some(h=>h.high===from && h.low===to);
            points.push({...center(to,plan),transfer:drop?1:4});
        } else {
            points.push(...(plan.via[from+'-'+to] ?? []));
            if(plan.key)points.push(center(to,plan));
        }
        return [...points,{...landing,node:to}];
    }
    if (level(from)===level(to)) return null;
    return [center(from),{...center(to),transfer:level(from)>level(to) && [2,3,7,9,12,13].includes(from%15)?1:4},
        {...landing,node:to}];
}

export function transit(pos,step) {
    if (!step.transfer) return false;
    if (--step.transfer===0) {
        pos.x=step.x;
        pos.y=step.y;
        pos.route.shift();
    }
    return true;
}

export function path(plan,from,to) {
    if(plan.blueprint) return blueprintPath(plan,from,to);
    const queue = [[from]], seen = new Set([from]);
    for (const route of queue) {
        const id = route.at(-1);
        if (id===to) return route;
        for (const next of plan.rooms[id].links) {
            if (seen.has(next)) continue;
            seen.add(next);
            queue.push([...route,next]);
        }
    }
}

const routeCache=new WeakMap();
function blueprintPath(plan,from,to) {
    if(!routeCache.has(plan)) routeCache.set(plan,new Map());
    const cache=routeCache.get(plan);
    if(!cache.has(from)) {
        const times=new Map([[from,0]]), routes=new Map([[from,[from]]]);
        const pending=new Set([from]);
        while(pending.size) {
            const a=[...pending].reduce((i,j)=>times.get(i)<times.get(j)?i:j);
            pending.delete(a);
            for(const b of plan.rooms[a].links) {
                let cost=level(a)>level(b)&&plan.hatches.some(h=>h.high===a&&h.low===b&&h.open)?3:7;
                if(level(a)===level(b)) {
                    let prev=plan.rooms[a];
                    cost=1;
                    for(const pt of [...plan.via[a+'-'+b],plan.rooms[b]]) {
                        cost+=Math.ceil(Math.hypot(pt.x-prev.x,pt.y-prev.y)/30);
                        prev=pt;
                    }
                }
                const time=times.get(a)+cost;
                if(time>=(times.get(b)??Infinity)) continue;
                times.set(b,time);
                pending.add(b);
                routes.set(b,[...routes.get(a),b]);
            }
        }
        cache.set(from,routes);
    }
    return cache.get(from).get(to);
}


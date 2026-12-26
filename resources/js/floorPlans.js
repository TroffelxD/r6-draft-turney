import data from './floorData.js';
const keys=['border','chalet','club','fortress','kafe','labs','lair','villa','bank'];
const names=['Border','Chalet','Clubhouse','Fortress','Kafe','Nighthaven Labs','Lair','Villa','Bank'];
const origin=k=>2000+keys.indexOf(k)*1000;
const point=(k,f,i)=>{
    const {cols}=data[k][f];
    return {x:origin(k)+4*(i%cols)+2,y:660*f+24+4*Math.floor(i/cols)+2};
};
export function imageInfo(plan,f) {
    const {file,w,h,l,t,cols,rows}=data[plan.key][f];
    const x=origin(plan.key),y=660*f+24;
    return {file,w,h,x:x-l,y:y-t,view:[x-10,y-10,cols*4+20,rows*4+20].join(' ')};
}
const centers=keys.map(k=>data[k].map((floor,f)=>floor.ids.map(i=>point(k,f,i))));
export function nearestFloorRoom(p) {
    const f=Math.floor(p.y/660),list=centers[Math.floor(p.x/1000)-2][f];
    let best=Infinity,index=0;
    list.forEach((v,i)=>{
        const d=(v.x-p.x)**2+(v.y-p.y)**2;
        if(d<best){best=d;index=i;}
    });
    return f*15+index;
}
export function floorLayout(map,meta,opened,holes) {
    const index=names.indexOf(map),key=keys[index];
    if(!key)return;
    const rooms=centers[index].flat().map((p,id)=>({...p,id,links:[],name:meta.labels[id]??data[key][Math.floor(id/15)].tags[id%15]??'Z'+(id%15+1)}));
    const via={},stairs=[],panels=[],hatches=[],masks=[];
    function edge(a,b,points=[]){
        if(!rooms[a].links.includes(b))rooms[a].links.push(b);
        if(!rooms[b].links.includes(a))rooms[b].links.push(a);
        via[a+'-'+b]=points;
        via[b+'-'+a]=points.slice().reverse();
    }
    data[key].forEach(({cols,rows,runs,routes,panels:slots},f)=>{
        const base=15*f,mask=new Uint8Array(cols*rows);
        for(let i=0;i<runs.length;i+=2)mask.fill(1,runs[i],runs[i+1]+1);
        masks.push(mask);
        for(const [a,b,...points] of routes)edge(base+a,base+b,points.map(i=>point(key,f,i)));
        slots.forEach(([i,vertical,a,b,...route],j)=>{
            const id=base+a,to=base+b,code=7000+f*100+j,open=opened.includes(code);
            const points=route.map(k=>point(key,f,k));
            panels.push({...point(key,f,i),code,id,to,vertical,open,points,split:route.indexOf(i),exterior:id===to});
            if(open){
                if(id!==to)edge(id,to,points);
                for(let d=-2;d<=2;d++)for(let dx=-2;dx<=2;dx++){
                    if(i%cols+dx>=0 && i%cols+dx<cols)mask[i+d*cols+dx]=0;
                }
            }
        });
        if(f===0)return;
        for(const type of ['stairs','holes']){
            for(const upper of data[key][f][type].filter(s=>!s.lower)){
                const lower=data[key][f-1][type].find(s=>s.pair===upper.pair);
                const low=base-15+lower.id,high=base+upper.id;
                const at=(p,level)=>{
                    const src=data[key][level];
                    return {x:origin(key)+p.x-src.l,y:level*660+24+p.y-src.t};
                };
                const link={low,high,bottom:at(lower,f-1),top:at(upper,f)};
                if(type==='stairs'){
                    edge(low,high);
                    stairs.push({...link,exterior:meta.floors[f]==='Roof'});
                }else{
                    const open=holes.includes(low);
                    if(open)rooms[high].links.push(low);
                    hatches.push({...link,open});
                }
            }
        }
    });
    function clear(a,b){
        const f=Math.floor(a.y/660),{cols}=data[key][f],mask=masks[f];
        const steps=Math.max(1,Math.ceil(Math.hypot(a.x-b.x,a.y-b.y)));
        for(let i=0;i<=steps;i++){
            const x=Math.floor((a.x-origin(key)+(b.x-a.x)*i/steps)/4);
            const y=Math.floor((a.y-660*f-24+(b.y-a.y)*i/steps)/4);
            if(x<0||x>=cols||mask[x+y*cols]!==0)return false;
        }
        return true;
    }
    return {...meta,key,blueprint:true,rooms,panels,via,stairs,hatches,clear,walls:[]};
}

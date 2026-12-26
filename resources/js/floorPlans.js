import data from './floorData.js';
import {bankImages,bankView} from './bank.js';
const keys=['border','chalet','club','fortress','kafe','labs','lair','villa'];
const names=['Border','Chalet','Clubhouse','Fortress','Kafe','Nighthaven Labs','Lair','Villa'];
const origin=k=>2000+keys.indexOf(k)*1000;
const point=(k,f,i)=>{
    const {cols}=data[k][f];
    return {x:origin(k)+4*(i%cols)+2,y:660*f+24+4*Math.floor(i/cols)+2};
};
export function imageInfo(plan,f) {
    if(!plan.key){
        const [file,w,h]=bankImages[f];
        return {file:'bank/'+file,w,h,x:350,y:660*f-100,view:bankView(f)};
    }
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
    const rooms=centers[index].flat().map((p,id)=>({...p,id,links:[],name:meta.labels[id]??({6:'Stairs A',8:'Stairs B'}[id%15]??'Z'+(id%15+1))}));
    const via={},stairs=[],panels=[],hatches=[],masks=[];
    function edge(a,b,points=[]){
        rooms[a].links.push(b);
        rooms[b].links.push(a);
        via[a+'-'+b]=points;
        via[b+'-'+a]=points.slice().reverse();
    }
    data[key].forEach(({cols,rows,runs,routes,panels:slots},f)=>{
        const base=15*f,mask=new Uint8Array(cols*rows);
        for(let i=0;i<runs.length;i+=2)mask.fill(1,runs[i],runs[i+1]+1);
        masks.push(mask);
        for(const [a,b,...points] of routes)edge(base+a,base+b,points.map(i=>point(key,f,i)));
        slots.forEach((i,j)=>{
            const id=base+(j?11:1),to=id+3,code=6000+id,open=opened.includes(code);
            panels.push({...point(key,f,i),code,id,to,vertical:true,open});
            if(open){
                edge(id,to);
                for(let d=-2;d<=2;d++)mask.fill(0,i+d*cols-2,i+d*cols+3);
            }
        });
        if(f===0)return;
        for(const local of [6,8]){
            const high=base+local,low=high-15;
            edge(low,high);
            stairs.push({low,high});
        }
        for(const local of [2,3,7,9,12,13]){
            const high=base+local,low=high-15,open=holes.includes(low);
            hatches.push({low,high,open});
            if(open)rooms[high].links.push(low);
        }
    });
    function clear(a,b){
        const f=Math.floor(a.y/660),{cols}=data[key][f],mask=masks[f];
        const steps=Math.max(1,Math.ceil(Math.hypot(a.x-b.x,a.y-b.y)));
        for(let i=0;i<=steps;i++){
            const x=Math.floor((a.x-origin(key)+(b.x-a.x)*i/steps)/4);
            const y=Math.floor((a.y-660*f-24+(b.y-a.y)*i/steps)/4);
            if(mask[x+y*cols]!==0)return false;
        }
        return true;
    }
    return {...meta,key,blueprint:true,rooms,panels,via,stairs,hatches,clear,walls:[]};
}

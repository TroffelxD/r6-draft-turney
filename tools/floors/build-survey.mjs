import {survey} from './survey.mjs';
import fs from 'node:fs';
import {execFileSync} from 'node:child_process';
// Run from the project root on Windows. The source PNGs are read only.
// The raw BGRA pixels are piped directly to Node, never written to disk.
const readImages=String.raw`
Add-Type -AssemblyName System.Drawing
$out=[Console]::OpenStandardOutput()
foreach($name in ($env:SURVEY_FILES -split ';')){
 $b=[Drawing.Bitmap]::new((Resolve-Path -LiteralPath $name).Path)
 try {
  $d=$b.LockBits([Drawing.Rectangle]::new(0,0,$b.Width,$b.Height),1,[Drawing.Imaging.PixelFormat]::Format32bppArgb)
  $pixels=[byte[]]::new($d.Stride*$b.Height)
  [Runtime.InteropServices.Marshal]::Copy($d.Scan0,$pixels,0,$pixels.Length)
  $b.UnlockBits($d)
  $out.Write([BitConverter]::GetBytes([int]$b.Width),0,4)
  $out.Write([BitConverter]::GetBytes([int]$b.Height),0,4)
  $out.Write($pixels,0,$pixels.Length)
 } finally { $b.Dispose() }
}
`;
const files=Object.keys(survey).sort().flatMap(key=>survey[key].sites.map((_,f)=>{
 const name=key==='bank'?['basement','first','second','roof'][f]:f;
 return {key,f,file:'public/maps/'+key+'/'+name+'.png'};
}));
const pixels=execFileSync('powershell.exe',['-NoProfile','-NonInteractive','-Command',readImages],{
 env:{...process.env,SURVEY_FILES:files.map(x=>x.file).join(';')},maxBuffer:180*1024*1024
});
let cursor=0;
const data={};
for(const {key,f} of files){
 const W=pixels.readInt32LE(cursor),H=pixels.readInt32LE(cursor+4);
 cursor+=8;
 const buf=pixels.subarray(cursor,cursor+W*H*4);
 cursor+=buf.length;
 let l=W,r=0,t=H,b=0;
 const white=(x,y)=>buf[4*(x+y*W)+2]>210&&buf[4*(x+y*W)]>200;
 for(let y=0;y<H;y++)for(let x=0;x<W;x++){
 if(y<(key==='labs'?210:key==='border'?160:110)||x<400||!white(x,y))continue;
 l=Math.min(l,x);r=Math.max(r,x);t=Math.min(t,y);b=Math.max(b,y)
 }

 const floor=key==='labs'?[1,0,2][f]:+f;

 const map=survey[key],holes=[],stairs=[],coords={...map.sites[floor]},tags={};
 const allocate=(x,y,name)=>{
 for(const [id,p] of Object.entries(coords))if(Math.hypot(p[0]-x,p[1]-y)<13)return +id;
 const id=[6,8,4,11,1,14,2,12,7,13,5,10,0,9,3].find(i=>!coords[i]);
 if(id==null)throw Error(key+floor);
 coords[id]=[x,y];tags[id]=name;return id;
 };
 for(const [type,links] of [['stairs',stairs],['holes',holes]])for(const [i,group] of map[type].entries()){
 if(floor!==i&&floor!==i+1)continue;
 group.forEach(([a,b,c,d],j)=>{
 const [x,y]=floor===i?[a,b]:[c,d];
 const name=type==='holes'?'H':i===2?'EXT':'S';
 const id=allocate(x,y,name+(j+1));
 links.push({id,x,y,pair:i+'-'+j,lower:floor===i});
 });
 }
 const cols=Math.ceil((r-l+1)/4)+2, rows=Math.ceil((b-t+1)/4)+2,n=cols*rows;
 const X=i=>i%cols,Y=i=>Math.floor(i/cols),dist=(a,b)=>Math.hypot(X(a)-X(b),Y(a)-Y(b));
 const blocked=new Uint8Array(n),inner=new Uint8Array(n),yellow=new Uint8Array(n);
 const row=Array.from({length:rows},()=>[]),col=Array.from({length:cols},()=>[]);
 for(let i=0;i<n;i++){
 let count=0,gold=0;
 for(let dx=0;dx<4;dx++)for(let dy=0;dy<4;dy++){
 let x=l+4*X(i)-4+dx,y=t+4*Y(i)-4+dy,k=(x+y*W)*4;
 if(white(x,y))count++;
 if(buf[k+2]>155&&buf[k+1]>140&&buf[k]<85)gold++;
 }
 if(gold&&holes.some(h=>Math.max(Math.abs(h.x-(l+4*X(i)-2)),Math.abs(h.y-(t+4*Y(i)-2)))<=18))gold=0;
 if(count>=4||gold>=(key==='border'?5:3)){blocked[i]=1;row[Y(i)].push(X(i));col[X(i)].push(Y(i));yellow[i]=gold>=3?1:0}
 }
 for(const list of [row,col]){
 const original=list.map(a=>a.slice());
 list.forEach((v,i)=>{for(let j=1;j<=12;j++){
 const a=original[i-j],b=original[i+j];if(!a?.length||!b?.length)continue;
 v.unshift(Math.max(a[0],b[0],0) < (v[0]??Infinity)?Math.max(a[0],b[0]):v[0]);
 v.push(Math.max(v.at(-1),Math.min(a.at(-1),b.at(-1))));
 }});
 }
 for(let i=0;i<n;i++){
 let x=X(i),y=Y(i),a=row[y],c=col[x];
 if(!blocked[i]&&a[0]<x&&a.at(-1)>x&&c[0]<y&&c.at(-1)>y)inner[i]=1;
 }
 const steps=[1,-1,cols,-cols];
 function flood(start,mask,prev){
 let q=[start];mask[start]=0;
 for(let i=0;i<q.length;i++)for(let d of steps){let j=q[i]+d;if(mask[j]){mask[j]=0;q.push(j);if(prev)prev[j]=q[i]}}
 return q;
 }
 let area=[],mask=inner.slice();
 for(let i=0;i<n;i++)if(mask[i]){let q=flood(i,mask);if(q.length>area.length)area=q}
 let ok=new Uint8Array(n);for(let i of area)ok[i]=1;
 const free=i=>{for(let a=-2;a<=2;a++)for(let d=-2;d<=2;d++)if(!ok[i+a+d*cols])return false;return true};

 const ids=Array(15),candidates=area.filter(free),used=[];
 for(const [id,[x,y]] of Object.entries(coords)){
 let best=-1,score=Infinity;
 for(let i of candidates){
 let z=Math.hypot(l+4*X(i)-2-x,t+4*Y(i)-2-y);
 if(z<score&&used.every(j=>dist(i,j)>4)){score=z;best=i}
 }
 if(score>9)for(let i of area){
 const z=Math.hypot(l+4*X(i)-2-x,t+4*Y(i)-2-y);
 if(z>=score||used.some(j=>dist(i,j)<=4))continue;
 if([-1,0,1].every(d=>[-1,0,1].every(k=>ok[i+d+k*cols]))){score=z;best=i}
 }
 if(score>16)throw Error(key+' '+floor+' anchor '+id+' is '+Math.round(score)+' pixels off');
 ids[id]=best;used.push(best);
 }
 for(let j of [0,5,10,1,2,3,4,6,7,8,9,11,12,13,14]){
 if(ids[j]!=null)continue;
 let best=-1,score=0;
 for(let i of candidates){let s=Math.min(...used.map(j=>dist(i,j)));if(s>score){best=i;score=s}}
 ids[j]=best;used.push(best);
 }
 function clear(a,b){
 let len=dist(a,b)*4;if(len>200)return false;
 for(let j=0;j<=Math.ceil(len);j++){
 let u=j/Math.ceil(len),p=Math.round(X(a)*(1-u)+X(b)*u)+cols*Math.round(Y(a)*(1-u)+Y(b)*u);
 for(const dx of [-.16,.16])for(const dy of [-.16,.16]){
 const cell=Math.round(X(a)*(1-u)+X(b)*u+dx)+cols*Math.round(Y(a)*(1-u)+Y(b)*u+dy);
 if(!ok[cell])return false;
 }
 }
 return true;
 }
 const edges=[];
 for(let a=0;a<15;a++){
 let prev=new Int32Array(n);flood(ids[a],ok.slice(),prev);
 for(let z=a+1;z<15;z++){
 
 let q=[ids[z]];while(q.at(-1)!==ids[a])q.push(prev[q.at(-1)]);
 q.reverse();let via=[];
 for(let j=0;j<q.length-1;){let h=q.length-1;while(!clear(q[j],q[h]))h--;j=h;if(j!==q.length-1)via.push(q[j])}
 edges.push([a,z,q.length,via]);
 }
 }
 const groups=ids.map((_,i)=>i),degree=ids.map(()=>0),routes=[];
 for(let [a,z,len,via] of edges.sort((a,b)=>a[2]-b[2])){
 if(groups[a]===groups[z]&&degree[a]>=3&&degree[z]>=3)continue;
 const old=groups[z];groups.forEach((v,i)=>{if(v===old)groups[i]=groups[a]});
 degree[a]++;degree[z]++;routes.push([a,z,...via]);
 }

 // Yellow strips only. Measure each opening independently from the structural wall mask.
 const panels=[],seen=new Set(),strips=[];
 for(const d of [1,cols])for(let i=0;i<n;i++){
 if(!yellow[i]||yellow[i-d])continue;
 let j=i;while(yellow[j+d])j+=d;
 if((j-i)/d<3)continue;
 let mid=i+Math.floor((j-i)/d/2)*d;
 if(strips.some(p=>dist(p,mid)<5))continue;
 strips.push(mid);
 const normal=d===1?cols:1;
 let A=mid,B=mid;
 for(let k=0;k<3&&blocked[A];k++)A-=normal;
 for(let k=0;k<3&&blocked[B];k++)B+=normal;
 if(!ok[A]&&!ok[B])continue;
 function approaches(start){
 let prev=new Int32Array(n);flood(start,ok.slice(),prev);
 return ids.map((p,id)=>{
 let q=[p];while(q.at(-1)!==start)q.push(prev[q.at(-1)]);
 let via=[];for(let u=0;u<q.length-1;){let h=q.length-1;while(!clear(q[u],q[h]))h--;u=h;via.push(q[u])}
 return {id,len:q.length,via};
 }).sort((a,b)=>a.len-b.len)
 }
 if(!ok[A]||!ok[B]){
 const outer=ok[A]?B:A,inside=ok[A]?A:B;
 if(blocked[outer]||outer<0||outer>=n||inner[outer])continue;
 const a=approaches(inside)[0];
 if(a.len<65 && a.via.length)panels.push([mid,d===cols,a.id,a.id,outer,mid,...a.via.reverse()]);
 continue;
 }
 let choices=[];
 const end=approaches(B).slice(0,4);
 for(const a of approaches(A).slice(0,4))for(const b of end){
 if(a.id===b.id||seen.has(a.id*15+b.id))continue;
 choices.push([a.len+b.len,a,b]);
 }
 if(!choices.length)continue;
 const [,a,b]=choices.sort((a,b)=>a[0]-b[0])[0];
 seen.add(a.id*15+b.id);seen.add(b.id*15+a.id);
 panels.push([mid,d===cols,a.id,b.id,...a.via,mid,...b.via.reverse()]);
 }
 const runs=[];
 for(let i=0;i<n;i++)if(blocked[i]){let j=i;while(blocked[j+1])j++;runs.push(i,j);i=j}
 console.log(key,floor,panels.length);
 (data[key]??=[])[floor]={file:key+'/'+(key==='bank'?['basement','first','second','roof'][f]:f),tags,stairs,holes,w:W,h:H,l:l-4,t:t-4,cols,rows,ids,panels,routes,runs};
}
fs.writeFileSync('resources/js/floorData.js','// Navigation cells measured on the supplied plans (4 px grid).\nexport default '+JSON.stringify(data)+';\n');


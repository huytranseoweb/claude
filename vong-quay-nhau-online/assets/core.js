/* Vòng Quay Nhậu – phần dùng chung cho máy tổng & điện thoại */
const $=(s,r=document)=>r.querySelector(s), $$=(s,r=document)=>[...r.querySelectorAll(s)];
const sleep=ms=>new Promise(r=>setTimeout(r,ms));
const TOKEN_KEY='vqn_token';
let CSRF='';

async function api(a,data,qs=''){
  const h={},t=localStorage.getItem(TOKEN_KEY);
  if(t)h['X-Token']=t; if(CSRF)h['X-CSRF']=CSRF;
  const o={headers:h,credentials:'same-origin',cache:'no-store'};
  if(data!==undefined){o.method='POST';h['Content-Type']='application/json';o.body=JSON.stringify(data);}
  let r;try{r=await fetch('api.php?a='+a+qs,o);}catch(e){throw new Error('Mất kết nối mạng');}
  let j;try{j=await r.json();}catch(e){throw new Error('Máy chủ lỗi ('+r.status+'). Kiểm tra PHP trên hosting.');}
  if(!j.ok){const e=new Error(j.error||'Có lỗi xảy ra');e.status=r.status;throw e;}
  return j;
}
function toast(m){const t=$('#toast');if(!t)return;t.textContent=m;t.classList.add('on');clearTimeout(t._t);t._t=setTimeout(()=>t.classList.remove('on'),3000);}

/* ---------- avatar ---------- */
const COLORS=['#ff4f8b','#3de1ff','#ffc83d','#7c5cff','#2ee59d','#ff8a3d','#e056fd'];
function initials(n){const w=(n||'?').trim().split(/\s+/);return ((w.length>1?w[w.length-2][0]:'')+w[w.length-1][0]).toUpperCase();}
function paint(el,p){
  if(!p){el.style.backgroundImage='';el.style.backgroundColor='';el.textContent='?';return;}
  if(p.img){el.style.backgroundImage=`url("${encodeURI(p.img)}")`;el.style.backgroundColor='';el.textContent='';}
  else{el.style.backgroundImage='';let h=0;for(const c of p.name||'')h=(h*31+c.charCodeAt(0))|0;el.style.backgroundColor=COLORS[Math.abs(h)%COLORS.length];el.textContent=initials(p.name);}
}
function mkAvatar(p,cls='avatar mini'){const d=document.createElement('div');d.className=cls;paint(d,p);return d;}
function readImg(file,size=480){return new Promise((res,rej)=>{
  const url=URL.createObjectURL(file),im=new Image();
  im.onload=()=>{const c=document.createElement('canvas'),s=Math.min(im.width,im.height),z=Math.min(size,s);c.width=c.height=z;c.getContext('2d').drawImage(im,(im.width-s)/2,(im.height-s)/2,s,s,0,0,z,z);URL.revokeObjectURL(url);res(c.toDataURL('image/jpeg',.85));};
  im.onerror=()=>{URL.revokeObjectURL(url);rej(new Error('Không đọc được ảnh này (hãy dùng JPG/PNG)'));};
  im.src=url;});}

/* ---------- sound ---------- */
let SOUND=localStorage.getItem('vqn_sound')!=='0',AC;
function unlockAudio(){try{AC=AC||new (window.AudioContext||window.webkitAudioContext)();if(AC.state==='suspended')AC.resume();}catch(e){}}
addEventListener('pointerdown',unlockAudio,{once:false,passive:true});
function beep(f,d,type='square',vol=.05,when=0){if(!SOUND||!AC)return;try{const t=AC.currentTime+when,o=AC.createOscillator(),g=AC.createGain();o.type=type;o.frequency.value=f;g.gain.setValueAtTime(vol,t);g.gain.exponentialRampToValueAtTime(.0001,t+d);o.connect(g).connect(AC.destination);o.start(t);o.stop(t+d+.02);}catch(e){}}
function fanfare(){[523,659,784,1047].forEach((f,i)=>beep(f,.25,'triangle',.12,i*.11));beep(1047,.6,'triangle',.1,.5);}
function toggleSound(btn){SOUND=!SOUND;localStorage.setItem('vqn_sound',SOUND?'1':'0');if(btn)btn.textContent=SOUND?'🔊':'🔇';unlockAudio();}

/* ---------- confetti ---------- */
let parts=[],raf=0,cv,cx;
function fitFx(){cv=$('#fx');if(!cv)return;cx=cv.getContext('2d');cv.width=innerWidth*devicePixelRatio;cv.height=innerHeight*devicePixelRatio;}
addEventListener('resize',fitFx);
function confetti(n=160){if(!cv)fitFx();if(!cv||(G.st&&G.st.settings&&G.st.settings.confetti===false))return;const W=cv.width,H=cv.height;for(let i=0;i<n;i++)parts.push({x:W/2+(Math.random()-.5)*W*.3,y:H*.45,vx:(Math.random()-.5)*26,vy:-Math.random()*26-8,s:(6+Math.random()*8)*devicePixelRatio,r:Math.random()*6,vr:(Math.random()-.5)*.4,c:COLORS[i%COLORS.length],l:0});if(!raf)fxLoop();}
function fxLoop(){cx.clearRect(0,0,cv.width,cv.height);parts=parts.filter(p=>p.y<cv.height+50&&p.l<400);for(const p of parts){p.l++;p.vy+=.7;p.vx*=.985;p.x+=p.vx;p.y+=p.vy;p.r+=p.vr;cx.save();cx.translate(p.x,p.y);cx.rotate(p.r);cx.fillStyle=p.c;cx.fillRect(-p.s/2,-p.s/4,p.s,p.s/2);cx.restore();}raf=parts.length?requestAnimationFrame(fxLoop):0;if(!raf)cx.clearRect(0,0,cv.width,cv.height);}

/* ---------- game sync ---------- */
const G={st:null,off:0,last:undefined,anim:null,rev:0,onState:null,onLand:null,onError:null};
const now=()=>Date.now()+G.off;
const rnd=a=>a[Math.floor(Math.random()*a.length)];
function rndOther(a,cur){if(!a.length)return null;if(a.length<2)return a[0];let x;do x=rnd(a);while(x===cur);return x;}

function showPerson(p){paint($('#pAvatar'),p);$('#pName').textContent=p?p.name:'Ai sẽ là người may mắn?';}
function showPrize(z){$('#zEmoji').textContent=z?z.e:'🎁';$('#zTitle').textContent=z?z.t:'???';$('#zDesc').textContent=z?(z.d||''):'';}
function showFinal(sp){
  showPerson({name:sp.pname,img:sp.pimg});showPrize(sp.prize);
  $('#cPerson').classList.add('win');$('#cPrize').classList.add('win');
  const r=$('#result');r.innerHTML='';
  const b1=document.createElement('b');b1.textContent=sp.pname;
  const b2=document.createElement('b');b2.textContent=`${sp.prize.e} ${sp.prize.t}`;
  r.append(b1,sp.self?' tự quay trúng ':' trúng ',b2);
  let extra='';const a=sp.prize.a;
  if(sp.target)extra=`👉 ${sp.target}`;
  else if(a==='pick')extra=`⏳ Đang chờ ${sp.pname} chọn người...`;
  else if(a==='prev')extra='Chưa có người quay trước – được miễn! 😎';
  else if(a==='again')extra='🔁 Được quay thêm 1 lần nữa!';
  if(!sp.self&&sp.by&&sp.by!=='Admin'){const s=document.createElement('span');s.className='extra';s.style.color='var(--mut)';s.textContent=`🎲 ${sp.by} quay`;r.appendChild(s);}
  if(extra){const s=document.createElement('span');s.className='extra';s.textContent=extra;r.appendChild(s);}
}
function reel(card,step,dur,final,pitch){return new Promise(res=>{
  card.classList.remove('win');
  if(dur<=0){final();return res();}
  const t0=performance.now();card.classList.add('rolling');
  (function tick(){const k=(performance.now()-t0)/dur;
    if(k>=1){final();card.classList.remove('rolling');card.classList.add('land');setTimeout(()=>card.classList.remove('land'),650);beep(pitch*2,.12,'triangle',.08);return res();}
    step();beep(pitch+Math.random()*80,.025,'square',.03);setTimeout(tick,35+Math.pow(k,3)*380);})();
});}
async function animate(sp){
  G.anim=sp.id;
  $('#cPerson').classList.remove('win');$('#cPrize').classList.remove('win');
  const who=sp.self?`${sp.pname} tự quay cho mình`:`${sp.by||'Admin'} đang quay`;
  const setWait=t=>{const r=$('#result');r.innerHTML='';const s=document.createElement('span');s.className='wait';s.textContent=t;r.appendChild(s);};
  setWait(`🎲 ${who} – chuẩn bị...`);
  if(sp.self)showPerson({name:sp.pname,img:sp.pimg});
  const wait=sp.at-now();if(wait>0)await sleep(wait);
  if(G.anim!==sp.id)return;
  setWait(`🎲 ${who}...`);
  const el=now()-sp.at;
  const pl=G.st.players.length?G.st.players:[{name:sp.pname,img:sp.pimg}];
  const zs=G.st.prizes.filter(z=>z.w>0);
  let cp=null,cz=null;
  await Promise.all([
    reel($('#cPerson'),()=>{cp=rndOther(pl,cp);showPerson(cp);},sp.self?0:sp.dur*.7-el,()=>showPerson({name:sp.pname,img:sp.pimg}),420),
    reel($('#cPrize'),()=>{cz=rndOther(zs,cz);showPrize(cz);},sp.dur-el,()=>showPrize(sp.prize),300)
  ]);
  if(G.anim!==sp.id)return;
  G.anim=null;
  const cur=G.st.spin&&G.st.spin.id===sp.id?G.st.spin:sp;
  showFinal(cur);
  if(sp.dur-el>0){fanfare();confetti(/cả bàn|quay lại/i.test(sp.prize.t)?260:160);}
  G.onLand&&G.onLand(cur);
  G.onState&&G.onState(G.st,G.st);
}
function ingest(st){
  G.off=st.now-Date.now();const prev=G.st;G.st=st;G.rev=st.rev;
  const sp=st.spin;
  if(sp&&sp.id!==G.last){
    const first=G.last===undefined;G.last=sp.id;
    if(!first||now()<sp.at+sp.dur)animate(sp);else showFinal(sp);
  }else if(sp&&!G.anim)showFinal(sp);
  if(!sp)G.last=null;
  G.onState&&G.onState(st,prev);
}
async function poll(interval){
  for(;;){
    try{const j=await api('state',undefined,G.rev?'&rev='+G.rev:'');
      if(j.same)G.off=j.now-Date.now();else ingest(j);
      G.onError&&G.onError(null);
    }catch(e){G.onError&&G.onError(e);}
    await sleep(document.hidden?4000:interval);
  }
}
function forceRefresh(){G.rev=0;}

/* ---------- shared renders ---------- */
function visibleHistory(){const h=(G.st&&G.st.history)||[];return G.anim?h.filter(x=>x.sid!==G.anim):h;}
function renderHistory(box,limit=60,onDel){
  box.innerHTML='';const list=visibleHistory().slice(0,limit);
  if(!list.length){box.innerHTML='<div class="empty">Chưa có lượt quay nào 🍻</div>';return;}
  const total=visibleHistory().length;
  list.forEach((h,i)=>{const it=document.createElement('div');it.className='item';it.appendChild(mkAvatar({name:h.name,img:h.img}));
    const t=document.createElement('div');t.className='t';t.textContent=h.name;const sm=document.createElement('small');sm.textContent=`${h.self?'🙋 ':''}${h.e} ${h.t}${h.target?' → '+h.target:''}${!h.self&&h.by&&h.by!=='Admin'?' · '+h.by+' quay':''}`;t.appendChild(sm);it.appendChild(t);
    const n=document.createElement('small');n.className='hint';n.textContent='#'+(total-i);it.appendChild(n);
    if(onDel){const x=document.createElement('button');x.className='btn del';x.textContent='✕';x.title='Xóa lượt này';x.onclick=()=>onDel(h);it.appendChild(x);}
    box.appendChild(it);});
}
function renderRank(box){
  box.innerHTML='';const cnt={};
  visibleHistory().forEach(h=>{cnt[h.pid]=(cnt[h.pid]||0)+1;if(h.targetId)cnt[h.targetId]=(cnt[h.targetId]||0)+1;});
  const arr=G.st.players.map(p=>({p,n:cnt[p.id]||0})).sort((a,b)=>b.n-a.n);
  if(!arr.length){box.innerHTML='<div class="empty">Chưa có người chơi.</div>';return;}
  arr.forEach((r,i)=>{const it=document.createElement('div');it.className='item';const m=document.createElement('span');m.style.width='24px';m.textContent=['🥇','🥈','🥉'][i]||(i+1);it.appendChild(m);it.appendChild(mkAvatar(r.p));
    const t=document.createElement('div');t.className='t';t.textContent=r.p.name;const sm=document.createElement('small');sm.textContent='số lần bị gọi tên';t.appendChild(sm);it.appendChild(t);
    const n=document.createElement('span');n.className='n';n.textContent=r.n;it.appendChild(n);box.appendChild(it);});
}
/* chọn người cho mục "pick" */
function openPicker(sp,exceptId,onChoose){
  const m=$('#mPick'),g=$('#pickGrid');$('#pickTitle').textContent=`${sp.prize.e} ${sp.prize.t}: chọn 1 người`;
  g.innerHTML='';
  G.st.players.filter(p=>p.id!==exceptId).forEach(p=>{const b=document.createElement('button');b.appendChild(mkAvatar(p,'avatar'));const s=document.createElement('span');s.textContent=p.name;b.appendChild(s);b.onclick=()=>onChoose(p);g.appendChild(b);});
  $('#bPickRand').onclick=()=>{const btns=[...g.children];if(!btns.length)return;let i=Math.floor(Math.random()*btns.length),n=12+Math.floor(Math.random()*btns.length);
    const step=()=>{btns.forEach(b=>b.classList.remove('hl'));const b=btns[i%btns.length];b.classList.add('hl');beep(500,.03);if(--n<=0){setTimeout(()=>b.click(),350);return;}i++;setTimeout(step,Math.max(50,320-n*22));};step();};
  m.classList.add('on');
}
function closeModal(id){$(id).classList.remove('on');}

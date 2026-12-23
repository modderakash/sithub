const C = window.LANDING_CONFIG;
const E = {
  header: document.querySelector('.header'),
  mobileMenuBtn: document.getElementById('mobileMenuBtn'),
  headerMenu: document.getElementById('headerMenu'),
  noticeText: document.getElementById('noticeText'),
  homeLink: document.getElementById('homeLink'),
  contactLink: document.getElementById('contactLink'),
  telegramTop: document.getElementById('telegramTop'),
  floatingTelegram: document.getElementById('floatingTelegram'),
  supportTop: document.getElementById('supportTop'),
  domainInput: document.getElementById('domainInput'),
  checkBtn: document.getElementById('checkBtn'),
  resultNotice: document.getElementById('resultNotice'),
  domainsGrid: document.getElementById('domainsGrid'),
  gamesScroller: document.getElementById('gamesScroller'),
  gamesPrev: document.getElementById('gamesPrev'),
  gamesNext: document.getElementById('gamesNext'),
  whyTitle: document.getElementById('whyTitle'),
  whyText1: document.getElementById('whyText1'),
  whyText2: document.getElementById('whyText2'),
  infoTitle: document.getElementById('infoTitle'),
  infoText: document.getElementById('infoText'),
  infoList: document.getElementById('infoList'),
  firstDepositTitle: document.getElementById('firstDepositTitle'),
  firstDepositTable: document.getElementById('firstDepositTable'),
  bonusTitle: document.getElementById('bonusTitle'),
  bonusTable: document.getElementById('bonusTable'),
  faqList: document.getElementById('faqList'),
  footerText: document.getElementById('footerText')
};

function shuffle(arr){const a=[...arr];for(let i=a.length-1;i>0;i--){const j=Math.floor(Math.random()*(i+1));[a[i],a[j]]=[a[j],a[i]]}return a}
function normalizeDomain(value){
  const candidate=value.trim();
  try{
    const parsed=new URL(/^https?:\/\//i.test(candidate)?candidate:`https://${candidate}`);
    return parsed.hostname.toLowerCase().replace(/^www\./,'').replace(/\.$/,'');
  }catch{
    return candidate.toLowerCase().replace(/^https?:\/\//,'').replace(/^www\./,'').split('/')[0].split('?')[0].split('#')[0].split(':')[0].replace(/\.$/,'');
  }
}
function applyConfiguredLink(element,url){
  element.href=url;
  if(/^https?:\/\//i.test(url)){
    element.target='_blank';
    element.rel='noopener noreferrer';
  }else{
    element.removeAttribute('target');
    element.removeAttribute('rel');
  }
}
function officialUrl(domain,withInvitation=true){
  const url=new URL(`https://${domain}`);
  if(withInvitation&&C.invitationCode) url.searchParams.set('invitationCode',C.invitationCode);
  return url.href;
}
function applyOptionalLink(element,url){
  if(url) applyConfiguredLink(element,url);
  else element.remove();
}
function renderTableCard(titleEl,tableEl,data){
  const card=tableEl.closest('.table-card');
  if(!data||!data.rows||!data.rows.length){
    card.remove();
    return false;
  }
  titleEl.textContent=data.title;
  buildTable(tableEl,data.headers,data.rows);
  return true;
}
function buildTable(tableEl, headers, rows){
  const thead=document.createElement('thead');
  const trh=document.createElement('tr');
  headers.forEach(h=>{const th=document.createElement('th');th.textContent=h;trh.appendChild(th)});
  thead.appendChild(trh);
  const tbody=document.createElement('tbody');
  rows.forEach(row=>{const tr=document.createElement('tr');row.forEach(v=>{const td=document.createElement('td');td.textContent=v;tr.appendChild(td)});tbody.appendChild(tr)});
  tableEl.innerHTML='';
  tableEl.append(thead,tbody);
}
function renderDomains(){
  const visible=shuffle(C.displayDomains).slice(0,C.visibleDomainCount);
  E.domainsGrid.innerHTML='';
  visible.forEach((domain,index)=>{
    const row=document.createElement('div');
    row.className='domain-item';
    row.innerHTML=`<span class="domain-num">${index+1}</span><span class="domain-text">${domain}</span><a class="visit-btn" href="${officialUrl(domain)}" target="_blank" rel="noopener noreferrer">Visit ↗</a>`;
    E.domainsGrid.appendChild(row);
  });
}
function makeGameCard(game){
  const card=document.createElement('a');
  card.className='game-card';
  card.href=game.url||C.buttonLinks.joinNow;
  card.target='_blank';
  card.rel='noopener noreferrer';
  card.innerHTML=`<img src="${game.image}" alt="${game.title}" /><div class="game-title">${game.title}</div>`;
  return card;
}
function renderGames(){
  E.gamesScroller.innerHTML='';
  const track=document.createElement('div');
  track.className='games-track';
  for(let copy=0;copy<2;copy++){
    const set=document.createElement('div');
    set.className='games-set';
    set.setAttribute('aria-hidden',copy===1?'true':'false');
    C.games.forEach(game=>set.appendChild(makeGameCard(game)));
    track.appendChild(set);
  }
  E.gamesScroller.appendChild(track);
}
function renderNoticeMarquee(){
  const items=(C.noticeItems && C.noticeItems.length?C.noticeItems:[C.noticeText]);
  const line=items.map(item=>`<span class="notice-item">${item}</span>`).join('');
  E.noticeText.innerHTML=`<div class="notice-marquee"><div class="notice-track">${line}${line}</div></div>`;
}
function renderTextBlocks(){
  renderNoticeMarquee();
  E.homeLink.textContent='Home';
  E.contactLink.textContent='Contact Us';
  applyConfiguredLink(E.homeLink,C.buttonLinks.home);
  applyConfiguredLink(E.contactLink,C.buttonLinks.contactUs);
  applyOptionalLink(E.telegramTop,C.buttonLinks.telegram);
  applyOptionalLink(E.floatingTelegram,C.buttonLinks.telegram);
  applyOptionalLink(E.supportTop,C.buttonLinks.support);
  E.whyTitle.textContent=C.whyChoose.title;
  E.whyText1.textContent=C.whyChoose.text1;
  E.whyText2.textContent=C.whyChoose.text2;
  E.infoTitle.textContent=C.infoCard.title;
  E.infoText.textContent=C.infoCard.text;
  E.infoList.innerHTML='';
  C.infoCard.bullets.forEach(item=>{const li=document.createElement('li');li.textContent=item;E.infoList.appendChild(li)});
  const tablesGrid=E.firstDepositTable.closest('.tables-grid');
  const shownTables=[
    renderTableCard(E.firstDepositTitle,E.firstDepositTable,C.firstDeposit),
    renderTableCard(E.bonusTitle,E.bonusTable,C.bonus)
  ].filter(Boolean).length;
  if(shownTables===0) tablesGrid.remove();
  else if(shownTables===1) tablesGrid.style.gridTemplateColumns='1fr';
  E.footerText.textContent=C.footer;
}
const FAQ_ICONS=[
  '<svg class="faq-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 20 6v6c0 5-3.3 8.2-8 9-4.7-.8-8-4-8-9V6l8-3Z"/><path d="m8.5 12 2.2 2.2 4.8-5"/></svg>',
  '<svg class="faq-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg>',
  '<svg class="faq-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 9 9-5 9 5M5 10v8M9 10v8M15 10v8M19 10v8M3 20h18"/><path d="M12 7h.01"/></svg>',
  '<svg class="faq-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 13v-1a8 8 0 0 1 16 0v1"/><path d="M5 13H4a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h2v-7H5Zm14 0h1a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2h-2v-7h1Z"/><path d="M18 20c-1.1 1.3-2.8 2-5 2h-1"/></svg>',
  '<svg class="faq-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-2.9-5.6 2.9 1.1-6.2L3 9.6l6.2-.9L12 3Z"/></svg>',
  '<svg class="faq-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4c3.5.2 5.8 2.5 6 6l-5.5 5.5-6-6L14 4Z"/><path d="m8.5 9.5-3.7.8-2 2 4.7 1.2M14.5 15.5l-.8 3.7-2 2-1.2-4.7M16 8h.01"/><path d="M5 19c1.2-2.7 2.6-4.1 5.2-5.2"/></svg>'
];
function renderFaq(){
  E.faqList.innerHTML='';
  C.faq.forEach((item,idx)=>{
    const wrap=document.createElement('div');
    wrap.className='faq-item'+(idx===0?' active':'');
    const bodyHtml=item.body.split('\n').join('<br>');
    const icon=FAQ_ICONS[idx%FAQ_ICONS.length];
    wrap.innerHTML=`<button class="faq-head" type="button" aria-expanded="${idx===0?'true':'false'}"><span class="faq-label">${icon}<span>${item.title}</span></span><svg class="faq-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg></button><div class="faq-body">${bodyHtml}</div>`;
    wrap.querySelector('.faq-head').addEventListener('click',event=>{wrap.classList.toggle('active');event.currentTarget.setAttribute('aria-expanded',String(wrap.classList.contains('active')))});
    E.faqList.appendChild(wrap);
  });
}
/* MD5 in hex. Only used to sign the support-link request the same way the main site does. */
function md5(input){
  const bytes=new TextEncoder().encode(input);
  const words=[];
  for(let i=0;i<bytes.length;i++) words[i>>2]|=bytes[i]<<((i%4)*8);
  const bitLength=bytes.length*8;
  words[bitLength>>5]|=0x80<<(bitLength%32);
  words[(((bitLength+64)>>>9)<<4)+14]=bitLength;
  const add=(x,y)=>(x+y)|0;
  const rotate=(x,n)=>(x<<n)|(x>>>(32-n));
  const step=(q,a,b,x,s,t)=>add(rotate(add(add(a,q),add(x,t)),s),b);
  const S=[7,12,17,22,5,9,14,20,4,11,16,23,6,10,15,21];
  let a=1732584193,b=-271733879,c=-1732584194,d=271733878;
  for(let i=0;i<words.length;i+=16){
    const [oa,ob,oc,od]=[a,b,c,d];
    for(let j=0;j<64;j++){
      const round=j>>4;
      const f=round===0?(b&c)|(~b&d):round===1?(b&d)|(c&~d):round===2?b^c^d:c^(b|~d);
      const g=round===0?j:round===1?(5*j+1)%16:round===2?(3*j+5)%16:(7*j)%16;
      const t=Math.floor(Math.abs(Math.sin(j+1))*4294967296)|0;
      const next=step(f,a,b,words[i+g]|0,S[round*4+(j%4)],t);
      a=d;d=c;c=b;b=next;
    }
    a=add(a,oa);b=add(b,ob);c=add(c,oc);d=add(d,od);
  }
  return [a,b,c,d].map(n=>{let hex='';for(let k=0;k<4;k++) hex+=((n>>>(k*8))&255).toString(16).padStart(2,'0');return hex}).join('');
}
function randomGuid(){
  return 'xxxxxxxxxxxx4xxxyxxxxxxxxxxxxxxx'.replace(/[xy]/g,ch=>{const r=(Math.random()*16)|0;return (ch==='x'?r:(r&0x3)|0x8).toString(16)});
}
/* The work-order link is signed per request and expires, so it is fetched on every click (same request as the main site). */
async function fetchSupportLink(){
  const api=C.supportApi;
  const data={language:api.language,random:randomGuid(),webSite:encodeURIComponent(api.webSite)};
  const sorted={};
  Object.keys(data).sort().forEach(key=>{if(data[key]!==null&&data[key]!=='') sorted[key]=data[key]});
  data.signature=md5(JSON.stringify(sorted)).toUpperCase();
  data.timestamp=Math.floor(Date.now()/1000);
  const controller=new AbortController();
  const timer=setTimeout(()=>controller.abort(),api.timeoutMs);
  try{
    const response=await fetch(api.url,{method:'POST',headers:{'Content-Type':'application/json;charset=UTF-8'},body:JSON.stringify(data),signal:controller.signal});
    const result=await response.json();
    if(result&&result.code===0&&typeof result.data==='string'&&/^https?:\/\//i.test(result.data)) return `${result.data}&language=${api.linkLanguage}`;
    return '';
  }catch{
    return '';
  }finally{
    clearTimeout(timer);
  }
}
let supportOpening=false;
async function openSupport(event){
  event.preventDefault();
  if(supportOpening) return;
  supportOpening=true;
  // Open the window inside the click itself: phones block a window opened after the request has returned.
  const popup=window.open('','_blank');
  if(popup) popup.opener=null;
  const url=(await fetchSupportLink())||C.buttonLinks.support;
  if(!popup) window.location.href=url;
  else if(!popup.closed) popup.location.replace(url);
  supportOpening=false;
}
function showNotice(type,title,message,domain){
  E.resultNotice.className='result-notice '+type;
  E.resultNotice.classList.remove('hidden');
  E.resultNotice.setAttribute('role',type==='error'?'alert':'status');
  E.resultNotice.setAttribute('aria-live',type==='error'?'assertive':'polite');
  const icon=type==='success'?'✅':(type==='error'?'🛡️':'ℹ️');
  let link='';
  if(type==='success'&&domain){
    link=`<a class="open-link-btn" id="openOfficialBtn" href="${officialUrl(domain)}" target="_blank" rel="noopener noreferrer">Open official link</a>`;
  }
  E.resultNotice.innerHTML=`<div class="result-icon" aria-hidden="true">${icon}</div><div class="notice-main"><strong>${title}</strong><span>${message}</span></div>${link}`;
}
function verifyDomain(){
  const raw=E.domainInput.value;
  if(!raw.trim()){
    showNotice('warning',C.verify.emptyTitle,C.verify.emptyMessage);
    return;
  }
  const normalized=normalizeDomain(raw);
  if(C.allOfficialDomains.includes(normalized)){
    showNotice('success',C.verify.validTitle,C.verify.validMessage,normalized)
  }else{
    showNotice('error',C.verify.invalidTitle,C.verify.invalidMessage)
  }
}
function bindEvents(){
  const closeMobileMenu=()=>{
    E.header.classList.remove('menu-open');
    E.mobileMenuBtn.setAttribute('aria-expanded','false');
    E.mobileMenuBtn.setAttribute('aria-label','Open navigation menu');
  };
  E.mobileMenuBtn.addEventListener('click',event=>{
    event.stopPropagation();
    const isOpen=E.header.classList.toggle('menu-open');
    E.mobileMenuBtn.setAttribute('aria-expanded',String(isOpen));
    E.mobileMenuBtn.setAttribute('aria-label',isOpen?'Close navigation menu':'Open navigation menu');
  });
  E.headerMenu.querySelectorAll('a').forEach(link=>link.addEventListener('click',closeMobileMenu));
  document.addEventListener('click',event=>{
    if(!E.header.contains(event.target)) closeMobileMenu();
  });
  document.addEventListener('keydown',event=>{
    if(event.key==='Escape') closeMobileMenu();
  });
  window.addEventListener('resize',()=>{
    if(window.innerWidth>640) closeMobileMenu();
  });
  if(C.supportApi&&E.supportTop.isConnected) E.supportTop.addEventListener('click',openSupport);
  E.checkBtn.addEventListener('click',verifyDomain);
  E.domainInput.addEventListener('keydown',e=>{if(e.key==='Enter')verifyDomain()});
}
function init(){
  renderTextBlocks();
  renderDomains();
  renderGames();
  renderFaq();
  bindEvents();
}
init();

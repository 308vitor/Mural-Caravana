import 'jsr:@supabase/functions-js/edge-runtime.d.ts'
import bcrypt from 'npm:bcryptjs@2.4.3'

const PROJECT_URL = Deno.env.get('SUPABASE_URL')!
const SECRET_MAP = JSON.parse(Deno.env.get('SUPABASE_SECRET_KEYS') ?? '{}')
const SERVICE_KEY = SECRET_MAP.default ?? Deno.env.get('SUPABASE_SERVICE_ROLE_KEY')
const BUCKET = 'mural-fotos'
const CLOSES_AT = new Date('2026-12-17T02:59:00Z').getTime()
const API_BASE = PROJECT_URL + '/functions/v1/mural'
const SITE_FILE = 'index-20261208-v2.html'
const CORS = { 'Access-Control-Allow-Origin': 'https://308vitor.github.io', 'Access-Control-Allow-Methods': 'GET, POST, OPTIONS', 'Access-Control-Allow-Headers': 'Content-Type', 'Vary': 'Origin' }

if (!SERVICE_KEY) throw new Error('Supabase secret key is missing')

const headers = {
  apikey: SERVICE_KEY,
  Authorization: 'Bearer ' + SERVICE_KEY,
  'Content-Type': 'application/json',
}
const json = (data: unknown, status = 200) => new Response(JSON.stringify(data), {
  status,
  headers: { 'Content-Type': 'application/json; charset=utf-8', 'Cache-Control': 'no-store', ...CORS },
})
const fail = (message: string, status = 400) => json({ ok: false, erro: message }, status)
const closed = () => Date.now() >= CLOSES_AT
const imageUrl = (path: string) => PROJECT_URL + '/storage/v1/object/public/' + BUCKET + '/' + encodeURIComponent(path)

async function db(path: string, init: RequestInit = {}) {
  const h = new Headers(headers)
  new Headers(init.headers).forEach((v, k) => h.set(k, v))
  const response = await fetch(PROJECT_URL + '/rest/v1/' + path, { ...init, headers: h })
  const body = await response.text()
  if (!response.ok) throw new Error('Supabase ' + response.status + ': ' + body.slice(0, 400))
  return body ? JSON.parse(body) : null
}

async function removeObject(path: string) {
  const response = await fetch(PROJECT_URL + '/storage/v1/object/' + BUCKET + '/' + encodeURIComponent(path), {
    // Storage's DELETE endpoint rejects an empty body when Content-Type is JSON.
    // Keep the privileged key, but omit Content-Type because this request has no body.
    method: 'DELETE', headers: { apikey: SERVICE_KEY, Authorization: 'Bearer ' + SERVICE_KEY },
  })
  if (!response.ok && response.status !== 404) throw new Error('Não foi possível remover o arquivo do Storage.')
}

async function ensureSiteFile() {
  const publicUrl = PROJECT_URL + '/storage/v1/object/public/mural-site/' + SITE_FILE
  const exists = await fetch(publicUrl, { method: 'HEAD' })
  if (exists.ok) return publicUrl
  const uploaded = await fetch(PROJECT_URL + '/storage/v1/object/mural-site/' + SITE_FILE, {
    method: 'POST',
    headers: { apikey: SERVICE_KEY, Authorization: 'Bearer ' + SERVICE_KEY, 'Content-Type': 'text/html; charset=utf-8', 'x-upsert': 'false' },
    body: page.replaceAll('__MURAL_API_BASE__', API_BASE),
  })
  if (!uploaded.ok && uploaded.status !== 409) throw new Error('Não foi possível publicar a página no Storage.')
  return publicUrl
}

const page = `<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="#0A0A0A"><title>Mural da Caravana • Geração Atômika 2026</title><script src="https://cdn.tailwindcss.com"></script><script>tailwind.config={theme:{extend:{colors:{fundo:'#0A0A0A',card:'#161618',borda:'#27272A',mostarda:'#EAB856',laranja:'#DF642B',carmim:'#C62332'}}}}</script><style>
@font-face{font-family:Sansgeo;src:url('https://raw.githubusercontent.com/308vitor/Mural-Caravana/main/assets/fonts/Sansgeo.otf')}@font-face{font-family:AndaleMono;src:url('https://raw.githubusercontent.com/308vitor/Mural-Caravana/main/assets/fonts/Andale%20Mono.ttf')}html{background:#0A0A0A;-webkit-tap-highlight-color:transparent}body{margin:0;min-height:100vh;color:#F4F4F5;font-family:AndaleMono,monospace;background:#0A0A0A;background-image:radial-gradient(circle at 15% 8%,rgba(223,100,43,.09),transparent 38%),radial-gradient(circle at 92% 55%,rgba(198,35,50,.08),transparent 42%);background-attachment:fixed}.fonte-titulo{font-family:Sansgeo,system-ui,sans-serif}.fonte-dados{font-family:AndaleMono,monospace}.gradiente-marca{background:linear-gradient(135deg,#EAB856 0%,#DF642B 52%,#C62332 100%)}.chip{flex:none;border:1px solid #3F3F46;border-radius:9999px;padding:.5rem 1.05rem;font-size:.95rem;color:#E4E4E7;background:transparent;white-space:nowrap}.chip-ativo{color:#fff;border-color:transparent;background:linear-gradient(135deg,#DF642B,#C62332)}:focus-visible{outline:2px solid #EAB856;outline-offset:2px}#grade{columns:2;column-gap:.75rem}@media(min-width:640px){#grade{columns:3}}@media(min-width:768px){#grade{columns:4}}.foto-item{break-inside:avoid;position:relative;margin:0 0 .75rem;overflow:hidden;border-radius:1rem;border:1px solid #27272A;background:#161618}.foto-item img{display:block;width:100%;height:auto}.coracao{color:#C62332;font-size:1.2em}.hidden{display:none!important}dialog{border:1px solid #27272A;background:#161618;color:#fff;border-radius:1.25rem;padding:1.25rem;max-width:min(94vw,650px);max-height:92vh}dialog::backdrop{background:#000d}#toast{position:fixed;left:50%;bottom:2rem;transform:translateX(-50%);background:#161618;border:1px solid #333;border-radius:999px;padding:.7rem 1rem;z-index:100;white-space:nowrap}.gradiente-marca:hover{filter:brightness(1.08)}
</style></head><body>
<header class="bg-black"><div class="mx-auto flex max-w-5xl flex-col px-4 pb-4 pt-5 sm:flex-row sm:items-end sm:gap-6"><img src="https://raw.githubusercontent.com/308vitor/Mural-Caravana/main/assets/img/logo-26.png" alt="Geração Atômika 26" class="h-auto w-full max-w-[420px] sm:max-w-[380px]"><p class="fonte-titulo mt-1 text-right text-xl tracking-wide text-mostarda sm:mb-1 sm:text-2xl">MURAL DA CARAVANA</p></div><div aria-hidden="true"><div class="h-[3px] bg-mostarda"></div><div class="h-[3px] bg-laranja"></div><div class="h-[3px] bg-carmim"></div></div></header>
<div id="prazo" class="fonte-dados border-b border-borda/60 px-4 py-3 text-center text-[13px] text-mostarda" role="status"></div><nav class="sticky top-0 z-30 border-b border-borda/60 bg-fundo/90 backdrop-blur"><div id="filtros" class="mx-auto flex max-w-5xl gap-2 overflow-x-auto px-4 py-3"><button class="chip chip-ativo" data-filter="">Tudo</button></div></nav>
<main class="mx-auto max-w-5xl px-3 pb-32 pt-4 sm:px-4"><section id="ranking" class="mb-5 hidden rounded-2xl border border-mostarda/40 bg-card/80 p-4"><h2 class="fonte-titulo mb-3 text-xl text-mostarda">As fotos mais curtidas pela galera</h2><div id="topFotos" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4"></div></section><section id="gerencia" class="mb-4 hidden rounded-2xl border border-borda bg-card p-3"><div class="flex flex-wrap items-center gap-3"><label class="fonte-dados text-xs text-zinc-300">Filtrar por autor <select id="autorSelect" class="rounded-xl border border-borda bg-fundo px-3 py-2 text-white"><option value="">Escolha uma pessoa</option></select></label><button id="excluirAutor" class="chip">Excluir todas deste nome</button><button id="limpar" class="chip">Limpar seleção</button><button id="excluirMarcadas" class="rounded-full bg-carmim px-4 py-2 text-sm disabled:opacity-50" disabled>Excluir selecionadas (0)</button></div><p class="mt-2 text-[11px] text-zinc-500">A senha de exclusão será solicitada antes de remover as publicações.</p></section><div id="vazio" class="flex flex-col items-center px-6 py-16 text-center"><img src="https://raw.githubusercontent.com/308vitor/Mural-Caravana/main/assets/img/logo-foguete.png" alt="" class="mb-4 h-auto w-44 opacity-90"><p class="fonte-titulo text-xl text-mostarda">O mural está vazio</p><p class="mt-2 text-sm text-zinc-400">Toque no botão + e envie a primeira foto da caravana.</p></div><section id="grade" aria-label="Fotos da caravana"></section><footer class="mt-10 flex flex-col items-center gap-2 text-center"><img src="https://raw.githubusercontent.com/308vitor/Mural-Caravana/main/assets/img/logo-atmk.png" alt="Geração ATMK" class="h-auto w-14 opacity-90"><p class="text-[12px] text-zinc-500">Geração Atômika 2026 • 12 e 13 de dezembro</p></footer></main>
<button id="btnGerenciar" class="fixed bottom-5 left-5 z-40 rounded-full border border-mostarda/50 bg-card/95 px-4 py-3 text-xs text-mostarda shadow-lg">GERENCIAR FOTOS</button><button id="fab" aria-label="Enviar uma foto" class="gradiente-marca fixed bottom-5 right-5 z-40 flex h-16 w-16 items-center justify-center rounded-full text-3xl text-white shadow-lg">+</button>
<dialog id="envio"><form id="formEnvio"><div class="mb-4 flex items-center justify-between"><h2 class="fonte-titulo text-2xl text-mostarda">Enviar foto</h2><button type="button" data-close="envio" class="text-2xl">×</button></div><label for="nomeEnvio" class="mb-1 block text-sm text-zinc-300">Seu nome</label><input id="nomeEnvio" required minlength="2" maxlength="60" autocomplete="name" placeholder="Como você quer aparecer no mural" class="mb-4 w-full rounded-xl border border-borda bg-fundo px-4 py-3 text-white"><label class="mb-1 block text-sm text-zinc-300" for="fotosInput">Fotos (selecione uma ou mais)</label><input id="fotosInput" type="file" accept="image/*" multiple required class="mb-3 block w-full text-sm"><p id="envioErro" class="mb-3 hidden text-sm text-red-300"></p><button id="enviar" class="gradiente-marca w-full rounded-full px-6 py-4 text-lg">ENVIAR PARA O MURAL</button><p class="mt-3 text-center text-xs text-zinc-500">Imagens de até 20 MB cada.</p></form></dialog>
<dialog id="viewer"><div class="flex justify-end"><button type="button" data-close="viewer" class="text-2xl">×</button></div><img id="viewerImg" class="mx-auto max-h-[65vh] max-w-full object-contain"><div class="flex items-center justify-between gap-3 p-4"><div><p class="text-xs text-zinc-500">Foto de</p><p id="viewerAutor" class="fonte-titulo text-xl text-mostarda"></p></div><div class="flex gap-2"><button id="viewerCurtir" class="rounded-full border border-borda px-4 py-2">♡ <span></span></button><button id="viewerExcluir" class="rounded-full border border-carmim px-4 py-2">EXCLUIR</button><a id="viewerBaixar" class="gradiente-marca rounded-full px-4 py-2" download>BAIXAR</a></div></div><p class="border-t border-borda px-4 py-3 text-xs text-zinc-400">Curtiram: <span id="nomesCurtiram" class="text-zinc-200">Ainda sem curtidas identificadas</span></p></dialog>
<dialog id="senhaModal"><form id="senhaForm"><h2 class="fonte-titulo mb-2 text-xl text-mostarda">Confirmar exclusão</h2><p id="senhaResumo" class="mb-3 text-sm text-zinc-300"></p><label for="senhaInput" class="mb-1 block text-sm text-zinc-300">Senha de exclusão</label><input id="senhaInput" type="password" required autocomplete="current-password" class="mb-3 w-full rounded-xl border border-borda bg-fundo px-4 py-3 text-white"><p id="senhaErro" class="mb-3 hidden text-sm text-red-300"></p><div class="flex gap-2"><button type="button" data-close="senhaModal" class="w-full rounded-full border border-borda px-4 py-3">CANCELAR</button><button class="w-full rounded-full bg-carmim px-4 py-3">EXCLUIR</button></div></form></dialog><div id="toast" class="hidden" role="status"></div><script>const BASE_PATH='__MURAL_API_BASE__';</script>
<script>
(()=>{'use strict';const $=s=>document.querySelector(s),$$=s=>Array.from(document.querySelectorAll(s));let fotos=[],ended=false,selected=null,pendingDelete=null,filter='';const ls={get(k,d=''){try{return localStorage.getItem(k)||d}catch{return d}},set(k,v){try{localStorage.setItem(k,v)}catch{}}};const say=t=>{const e=$('#toast');e.textContent=t;e.classList.remove('hidden');setTimeout(()=>e.classList.add('hidden'),2600)};const cleanName=s=>String(s||'').replace(/<[^>]*>/g,'').replace(/\\s+/g,' ').trim();const api=async(p,o={})=>{const r=await fetch(BASE_PATH+'/api/'+p,o);const d=await r.json();if(!r.ok||d.ok===false)throw new Error(d.erro||'Falha na solicitação');return d};
const filters=authors=>{const f=$('#filtros');f.replaceChildren();[['','Tudo'],...authors.map(a=>[a,a])].forEach(([v,t])=>{const b=document.createElement('button');b.className='chip'+(filter===v?' chip-ativo':'');b.textContent=t;b.dataset.filter=v;b.onclick=()=>{filter=v;render()};f.append(b)});const sel=$('#autorSelect');sel.replaceChildren(new Option('Escolha uma pessoa',''),...authors.map(a=>new Option(a,a)))};
const imgUrl=f=>f.url||'';function card(f){const fig=document.createElement('figure');fig.className='foto-item';fig.dataset.id=f.id;fig.dataset.autor=f.autor;const im=document.createElement('img');im.src=imgUrl(f);im.alt='Foto enviada por '+f.autor;im.loading='lazy';im.onclick=()=>open(f);fig.append(im);const cap=document.createElement('figcaption');cap.className='absolute inset-x-0 bottom-0 flex items-center justify-between gap-2 bg-gradient-to-t from-black/90 to-transparent px-2 pb-2 pt-10';const author=document.createElement('span');author.className='min-w-0 truncate text-xs';author.textContent=f.autor;cap.append(author);const controls=document.createElement('span');controls.className='flex items-center gap-1';const like=document.createElement('button');like.className='rounded-full bg-zinc-100 px-2.5 py-1 text-sm text-zinc-900';like.innerHTML='♡ <span>'+Number(f.curtidas)+'</span>';like.onclick=()=>vote(f,like);controls.append(like);const down=document.createElement('a');down.href=imgUrl(f);down.download='geracao-atomika-'+f.id;down.className='px-2 text-xl';down.title='Baixar foto';down.textContent='↓';controls.append(down);const check=document.createElement('input');check.type='checkbox';check.className='ml-1 h-5 w-5 accent-red-600';check.value=f.id;check.hidden=!$('#gerencia').classList.contains('open');check.onchange=selection;controls.append(check);cap.append(controls);fig.append(cap);return fig}
function render(){filters([...new Set(fotos.map(f=>f.autor))].sort((a,b)=>a.localeCompare(b,'pt-BR')));const all=fotos.filter(f=>!filter||f.autor===filter);$('#grade').replaceChildren(...all.map(card));$('#vazio').classList.toggle('hidden',fotos.length>0);$('#btnGerenciar').classList.toggle('hidden',ended||!fotos.length);$('#fab').classList.toggle('hidden',ended);if(ended){$('#ranking').classList.remove('hidden');$('#topFotos').replaceChildren(...[...fotos].sort((a,b)=>b.curtidas-a.curtidas||b.id-a.id).slice(0,20).map((f,i)=>{const d=document.createElement('div');d.className='flex items-center gap-3 rounded-xl bg-fundo/70 p-2';d.innerHTML='<img class="h-20 w-20 rounded-lg object-cover"><span><b class="block text-xs text-mostarda"></b><span class="block truncate text-sm"></span></span>';d.querySelector('img').src=imgUrl(f);d.querySelector('b').textContent='#'+(i+1)+' · '+f.curtidas+' curtidas';d.querySelector('span span').textContent=f.autor;return d}))}selection()}
async function load(){const d=await api('state');fotos=d.fotos.map(f=>({...f,url:imgUrl(f)}));ended=d.encerrado;$('#prazo').textContent=ended?'MURAL ENCERRADO • GALERIA OFICIAL DE LEMBRANÇAS':'Encerramento dos envios na quarta-feira às 23:59! ⏳ '+(d.ms_restantes>0?'Envios encerram em '+fmt(d.ms_restantes):'');render()}
function fmt(ms){let n=Math.floor(ms/1000),d=Math.floor(n/86400),h=Math.floor(n%86400/3600),m=Math.floor(n%3600/60),s=n%60;return(d?d+'d ':'')+[h,m,s].map(x=>String(x).padStart(2,'0')).join(':')}
async function vote(f,button){if(ended)return;let name=ls.get('atmk_nome_curtidas')||ls.get('atmk_nome');if(!name){name=cleanName(prompt('Qual nome deve aparecer na curtida?')||'');if(name.length<2||name.length>60){say('Informe um nome com 2 a 60 caracteres.');return}ls.set('atmk_nome_curtidas',name)}try{button.disabled=true;const current=f.curtidoBy===name;const d=await api('like',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id:f.id,nome:name,acao:current?'descurtir':'curtir'})});f.curtidas=d.curtidas;f.curtidoBy=current?null:name;render();say(current?'Curtida removida.':'Foto curtida!')}catch(e){say(e.message)}finally{button.disabled=false}}
async function open(f){selected=f;$('#viewerImg').src=imgUrl(f);$('#viewerAutor').textContent=f.autor;$('#viewerBaixar').href=imgUrl(f);$('#viewerBaixar').download='geracao-atomika-'+f.id;$('#viewerCurtir').querySelector('span').textContent=f.curtidas;$('#viewerCurtir').onclick=()=>vote(f,$('#viewerCurtir'));$('#viewerExcluir').classList.toggle('hidden',ended);$('#nomesCurtiram').textContent='Carregando…';$('#viewer').showModal();try{const d=await api('votes?id='+encodeURIComponent(f.id));$('#nomesCurtiram').textContent=d.nomes.length?d.nomes.join(', '):'Ainda sem curtidas identificadas'}catch{$('#nomesCurtiram').textContent='Não foi possível carregar agora'}$('#viewerExcluir').onclick=()=>requestDelete({ids:[f.id],summary:'Excluir a publicação de '+f.autor+'?'})}
function selection(){const ids=$$('.foto-item input:checked').map(x=>Number(x.value));const b=$('#excluirMarcadas');b.textContent='Excluir selecionadas ('+ids.length+')';b.disabled=!ids.length;$('#grade').querySelectorAll('input[type=checkbox]').forEach(c=>c.hidden=!$('#gerencia').classList.contains('open'))}
function requestDelete(task){pendingDelete=task;$('#senhaResumo').textContent=task.summary||'Confirme as fotos selecionadas.';$('#senhaInput').value='';$('#senhaErro').classList.add('hidden');$('#senhaModal').showModal()}
$('#fab').onclick=()=>{if(!ended){$('#nomeEnvio').value=ls.get('atmk_nome');$('#envio').showModal()}};$('#btnGerenciar').onclick=()=>{$('#gerencia').classList.toggle('hidden');$('#gerencia').classList.toggle('open');selection()};$('#limpar').onclick=()=>{$$('#grade input:checked').forEach(c=>c.checked=false);selection()};$('#excluirMarcadas').onclick=()=>requestDelete({ids:$$('#grade input:checked').map(c=>Number(c.value)),summary:'Excluir as fotos selecionadas?'});$('#excluirAutor').onclick=()=>{const autor=$('#autorSelect').value;if(autor)requestDelete({autor,summary:'Excluir todas as fotos de '+autor+'?'})};
$('#formEnvio').onsubmit=async e=>{e.preventDefault();if(ended)return;const name=cleanName($('#nomeEnvio').value),files=Array.from($('#fotosInput').files||[]);if(name.length<2||files.length<1)return;$('#envioErro').classList.add('hidden');$('#enviar').disabled=true;ls.set('atmk_nome',name);try{for(let i=0;i<files.length;i++){const file=files[i];if(!file.type.startsWith('image/')||file.size>20*1024*1024)throw new Error('Cada arquivo precisa ser uma imagem de até 20 MB.');const dims=await new Promise((resolve,reject)=>{const im=new Image();im.onload=()=>resolve([im.naturalWidth,im.naturalHeight]);im.onerror=()=>reject(new Error('Arquivo de imagem inválido.'));im.src=URL.createObjectURL(file)});const fd=new FormData();fd.append('nome',name);fd.append('foto',file);fd.append('largura',dims[0]);fd.append('altura',dims[1]);$('#enviar').textContent='ENVIANDO '+(i+1)+'/'+files.length;await api('upload',{method:'POST',body:fd})}$('#envio').close();$('#formEnvio').reset();await load();say('Fotos publicadas no mural!')}catch(err){$('#envioErro').textContent=err.message;$('#envioErro').classList.remove('hidden')}finally{$('#enviar').disabled=false;$('#enviar').textContent='ENVIAR PARA O MURAL'}};
$('#senhaForm').onsubmit=async e=>{e.preventDefault();if(!pendingDelete)return;const button=$('#senhaForm button[type=submit]');button.disabled=true;try{const d=await api('delete',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({...pendingDelete,senha:$('#senhaInput').value})});$('#senhaModal').close();$('#viewer').close();await load();say(d.removidas===1?'Publicação excluída.':d.removidas+' publicações excluídas.')}catch(err){$('#senhaErro').textContent=err.message;$('#senhaErro').classList.remove('hidden')}finally{button.disabled=false}};
$$('[data-close]').forEach(b=>b.onclick=()=>$('#'+b.dataset.close).close());load().catch(e=>{say('Mural indisponível: '+e.message);$('#vazio').querySelector('p').textContent='Não foi possível carregar o mural. Atualize a página.'});
})();</script></body></html>`

function normalizeName(value: unknown) {
  const text = String(value ?? '').replace(/<[^>]*>/g, '').replace(/\s+/g, ' ').trim()
  if (text.length < 2 || text.length > 60 || !/^[\p{L}\p{M}0-9 .'’-]+$/u.test(text)) return null
  return text.toLocaleLowerCase('pt-BR').replace(/(^|[\s.'’-])\p{L}/gu, x => x.toLocaleUpperCase('pt-BR'))
}

async function handle(req: Request) {
  if (req.method === 'OPTIONS') return new Response(null, { status: 204, headers: CORS })
  const url = new URL(req.url)
    const path = url.pathname.replace(/^\/(?:functions\/v1\/)?mural(?=\/|$)/, '') || '/'
  if (req.method === 'GET' && (path === '/' || path === '')) return Response.redirect(await ensureSiteFile(), 302)
  if (req.method === 'GET' && path === '/api/state') {
    const fotos = await db('fotos?select=id,autor,arquivo,largura,altura,curtidas,criado_em&order=id.desc&limit=500')
    const mapped = fotos.map((f: Record<string, unknown>) => ({ ...f, url: imageUrl(String(f.arquivo)) }))
    return json({ ok: true, fotos: mapped, encerrado: closed(), ms_restantes: Math.max(0, CLOSES_AT - Date.now()) })
  }
  if (req.method === 'GET' && path === '/api/votes') {
    const id = Number(url.searchParams.get('id'))
    if (!Number.isInteger(id) || id < 1) return fail('Foto inválida.', 422)
    const nomes = await db('curtidas_nomes?select=nome&foto_id=eq.' + id + '&order=nome.asc')
    return json({ ok: true, nomes: nomes.map((x: { nome: string }) => x.nome) })
  }
  if (req.method === 'POST' && path === '/api/upload') {
    if (closed()) return fail('Os envios foram encerrados. O mural agora é a galeria oficial de lembranças.', 403)
    const form = await req.formData()
    const autor = normalizeName(form.get('nome'))
    const file = form.get('foto')
    const largura = Number(form.get('largura')), altura = Number(form.get('altura'))
    if (!autor) return fail('Digite um nome válido (2 a 60 caracteres).', 422)
    if (!(file instanceof File) || !file.type.startsWith('image/')) return fail('Escolha uma foto válida.', 422)
    if (file.size < 1 || file.size > 20 * 1024 * 1024) return fail('A foto deve ter até 20 MB.', 413)
    if (!Number.isInteger(largura) || !Number.isInteger(altura) || largura < 1 || altura < 1 || largura * altura > 64_000_000) return fail('Resolução da foto fora do limite suportado.', 422)
    const mime = file.type.toLowerCase()
    if (!['image/jpeg','image/png','image/gif','image/webp','image/bmp','image/avif'].includes(mime)) return fail('Formato não suportado.', 422)
    const ext = ({'image/jpeg':'jpg','image/png':'png','image/gif':'gif','image/webp':'webp','image/bmp':'bmp','image/avif':'avif'} as Record<string,string>)[mime]
    const objectPath = crypto.randomUUID() + '.' + ext
    const bytes = await file.arrayBuffer()
    const storage = await fetch(PROJECT_URL + '/storage/v1/object/' + BUCKET + '/' + objectPath, {
      method: 'POST', headers: { apikey: SERVICE_KEY, Authorization: 'Bearer ' + SERVICE_KEY, 'Content-Type': mime, 'x-upsert': 'false' }, body: bytes,
    })
    if (!storage.ok) throw new Error('Falha ao armazenar a foto (' + storage.status + ').')
    try {
      const saved = await db('fotos?select=id,autor,arquivo,largura,altura,curtidas', { method: 'POST', headers: { Prefer: 'return=representation' }, body: JSON.stringify({ autor, arquivo: objectPath, largura, altura }) })
      return json({ ok: true, foto: { ...saved[0], url: imageUrl(objectPath) } }, 201)
    } catch (e) { await removeObject(objectPath); throw e }
  }
  if (req.method === 'POST' && path === '/api/like') {
    if (closed()) return fail('O mural está encerrado e não aceita mais curtidas.', 403)
    const input = await req.json()
    const id = Number(input.id), nome = normalizeName(input.nome), acao = String(input.acao)
    if (!Number.isInteger(id) || id < 1 || !nome || !['curtir','descurtir'].includes(acao)) return fail('Informe um nome e uma ação válidos.', 422)
    const result = await db('rpc/toggle_mural_like', { method: 'POST', body: JSON.stringify({ p_foto_id: id, p_nome: nome, p_acao: acao }) })
    return json({ ok: true, curtidas: Number(result), curtido: acao === 'curtir' })
  }
  if (req.method === 'POST' && path === '/api/delete') {
    if (closed()) return fail('O prazo de exclusão terminou.', 403)
    const input = await req.json()
    const senha = String(input.senha ?? '')
    if (!senha || senha.length > 255) return fail('Informe a senha de exclusão.', 422)
    const config = await db("configuracoes?select=valor&chave=eq.senha_exclusao_hash&limit=1")
    if (!config.length) return fail('A exclusão ainda não foi configurada.', 503)
    const hash = String(config[0].valor).replace(/^\$2y\$/, '$2a$')
    if (!bcrypt.compareSync(senha, hash)) return fail('Senha incorreta.', 403)
    let query = 'fotos?select=id,arquivo'
    if (Array.isArray(input.ids) && input.ids.length) {
      const ids = input.ids.map(Number).filter((x: number) => Number.isInteger(x) && x > 0)
      if (ids.length !== input.ids.length || ids.length > 500) return fail('Seleção inválida.', 422)
      query += '&id=in.(' + ids.join(',') + ')'
    } else if (typeof input.autor === 'string' && input.autor) query += '&autor=eq.' + encodeURIComponent(input.autor)
    else return fail('Escolha um autor ou selecione fotos.', 422)
    const fotos = await db(query)
    if (!fotos.length) return fail('Nenhuma foto correspondente foi encontrada.', 404)
    for (const foto of fotos) await removeObject(String(foto.arquivo))
    const ids = fotos.map((f: { id: number }) => f.id)
    await db('fotos?id=in.(' + ids.join(',') + ')', { method: 'DELETE' })
    return json({ ok: true, removidas: fotos.length })
  }
  return fail('Rota não encontrada.', 404)
}

Deno.serve(async req => {
  try { return await handle(req) }
  catch (error) {
    console.error('Mural request failed', error)
    return json({ ok: false, erro: 'Não foi possível concluir a solicitação. Tente novamente.' }, 500)
  }
})

{
let META = null, PAR = {}, st = null, tab = "fiche", flash = [], skipVictoryOverlay = false;
const root = document.getElementById("dedale");
const $ = (s) => root.querySelector(s);
const DEDALE_STALE = { dedaleStale: true };
let dedaleGen = 0, saveTimer = null, passage = 0;
function beginPassage() {
  if (passage) return false;
  clearTimeout(saveTimer);
  passage = 1;
  return true;
}
function endPassage() { passage = 0; }
function sameSpot(a, b) {
  if (a == null || b == null) return a == null && b == null;
  return Number(a) === Number(b);
}
async function dedaleApi(path, body) {
  const travel = path === "/move" || path === "/secret" || path === "/undo" || path === "/reset" || path === "";
  const gen = travel ? ++dedaleGen : dedaleGen;
  const headers = {"X-WP-Nonce": (window.DEDALE || {}).nonce || ""};
  const opt = {credentials: "same-origin", headers};
  if (body) { opt.method = "POST"; headers["Content-Type"] = "application/json"; opt.body = JSON.stringify(body); }
  let res;
  try { res = await fetch(((window.DEDALE || {}).rest || "") + path, opt); }
  catch (e) { return travel && gen !== dedaleGen ? DEDALE_STALE : null; }
  if (travel && gen !== dedaleGen) return DEDALE_STALE;
  if (!res.ok && !(path === "/reset" && res.status === 429)) return null;
  return res.json();
}
function absorb(data) {
  if (!data) return;
  if (data.meta) META = data.meta;
  (data.paragraphs || []).forEach((p) => { PAR[p.n] = p; });
  if (data.st) st = data.st;
  if (typeof data.replay_wait !== "undefined") window.DEDALE_REPLAY_WAIT = Number(data.replay_wait) || 0;
}
function save() { clearTimeout(saveTimer); saveTimer = setTimeout(() => { dedaleApi("/state", {st}); }, 400); }
function load() { return null; }
async function reopen(left) {
  let data = null;
  try { data = await dedaleApi("", null); } catch (e) { data = null; }
  if (data && data.dedaleStale) return;
  if (data && data.st) absorb(data);
  if (sameSpot(st && st.cur, left)) flash.push(["bad", "Ce passage reste fermé."]);
  render();
  window.scrollTo({top: 0, behavior: "smooth"});
}
const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const d6 = () => 1 + Math.floor(Math.random() * 6);
const ERAS = [1860, 1890, 1920];
const BEASTS = {gobelin:"Gobelin",rats:"Rats du Dédale",chauvesouris:"Chauve-souris géante",troll:"Troll des glaces",garde:"Garde Van Baten",ogre:"Ogre",
  gargouille:"Gargouille",goule:"Goule",araignee:"Araignée géante",taurogre:"Taurogre",chien:"Chien noir",basilic:"Basilic",serpent:"Serpent des cavernes",
  spectre:"Spectre noyé",anguille:"Anguille des profondeurs",salamandre:"Salamandre",squelette:"Squelette",crabe:"Crabe des cavernes",automate:"Veilleur d'Airain",
  vanbaten:"Le Seigneur Van Baten",ombrecorde:"Ombrecorde, dragon esclave",cendre:"Cendre, dragon libre",lionbuis:"Gardien de buis",loup:"Loup noir",hibou:"Hibou grand-duc"};
const BIMG = {ombrecorde:"dragon",cendre:"dragon"};


function fresh() {
  return {created:false, hab0:0, end0:0, cha0:0, hab:0, end:0, cha:0, para:0, gold:10, meals:6, era:1860, cur:null, prev:null,
    items:[{n:"Épée"},{n:"Armure de cuir"},{n:"Lanterne"},{n:"Sac à dos"},{n:"Diapason des Âges",num:440,desc:"Frappé contre une Pierre-Écho, il ouvre le temps"}],
    kw:[], flags:{}, visited:{}, done:{}, caches:{}, ground:{}, beasts:{}, notes:"", auto:[], hist:[], fight:null, test:null, over:null, potion:null, cheat:false, snaps:[]};
}

/* ---------- conditions et effets ---------- */
function has(n) { return st.items.some((i) => i.n === n); }
function cond(c) {
  if (!c) return true;
  if (c.all) return c.all.every(cond); if (c.any) return c.any.some(cond); if (c.not) return !cond(c.not);
  if (c.never) return false; if (c.kw) return st.kw.includes(c.kw); if (c.flag) return !!st.flags[c.flag];
  if (c.item) return has(c.item); if (c.visited) return !!st.visited[c.visited]; if (c.era) return st.era === c.era;
  if (c.won) return !!st.done["f" + c.won]; if (c.wonbefore) { const v = st.done["f" + c.wonbefore]; return v > 1 && v < st.era; } if (c.again) return (st.visited[c.again] || 0) >= 2; if (c.gold) return st.gold >= c.gold; if (c.meals) return st.meals >= c.meals; return true;
}
function clamp() { st.hab = Math.min(st.hab, st.hab0); st.end = Math.min(st.end, st.end0); st.cha = Math.min(st.cha, st.cha0); st.para = Math.max(0, st.para); st.gold = Math.max(0, st.gold); st.meals = Math.max(0, st.meals); }
function fx(f) {
  if (!f) return;
  for (const [k, v] of Object.entries(f)) {
    if (k === "end") { if (v < 90) { st.end += v; flash.push([v < 0 ? "bad" : "good", (v > 0 ? "+" : "") + v + " Endurance"]); } else { const g = st.end0 - st.end; st.end = st.end0; flash.push(["good", "+" + g + " Endurance (retour à " + st.end0 + ")"]); } }
    else if (k === "hab") { if (v < 90) { st.hab += v; flash.push(["good", "+" + v + " Habileté"]); } else { const g = st.hab0 - st.hab; st.hab = st.hab0; flash.push(["good", "+" + g + " Habileté (retour à " + st.hab0 + ")"]); } }
    else if (k === "cha") { if (v < 90) { st.cha += v; flash.push([v < 0 ? "bad" : "good", (v > 0 ? "+" : "") + v + " Chance"]); } else { const g = st.cha0 - st.cha; st.cha = st.cha0; flash.push(["good", "+" + g + " Chance (retour à " + st.cha0 + ")"]); } }
    else if (k === "cha0") { st.cha0 += v; } else if (k === "hab0") { st.hab0 += v; flash.push(["good", "+" + v + " Habileté de départ (maintenant " + st.hab0 + ")"]); }
    else if (k === "para") { st.para += v; flash.push([v > 0 ? "bad" : "good", (v > 0 ? "+" : "") + v + " Paradoxe"]); }
    else if (k === "gold") { st.gold += v; flash.push([v < 0 ? "bad" : "good", (v > 0 ? "+" : "") + v + " pièces d'or"]); }
    else if (k === "meals") { st.meals += v; flash.push([v < 0 ? "bad" : "good", (v > 0 ? "+" : "") + v + " Repas"]); }
    else if (k === "kw") { for (const w of [].concat(v)) if (!st.kw.includes(w)) { st.kw.push(w); flash.push(["good", "Mot-clé noté : " + w]); } }
    else if (k === "flag") st.flags[v] = 1;
    else if (k === "item") { for (const it of [].concat(v)) { const o = Object.assign({}, it); if (o.t) o.era = st.era; st.items.push(o); flash.push(["good", "Objet noté : " + o.n]); } }
    else if (k === "rm") { st.items = st.items.filter((i) => i.n !== v); }
    else if (k === "note") st.auto.push(v);
    else if (k === "msg") flash.push(["", v]);
  }
  clamp();
}

/* ---------- navigation ---------- */
async function goto(n, f, nested) {
  if (n === "__prev") n = st.prev || META.start;
  if (!nested && !beginPassage()) return;
  const left = st && st.cur;
  try {
    let data = null;
    try { data = await dedaleApi("/move", {to: n, st}); } catch (e) { data = null; }
    if (!data || data.dedaleStale || !data.st) { await reopen(left); return; }
    absorb(data);
    if (f) fx(f);
    const p = PAR[st.cur];
    if (!p) return;
    if (p.era) st.era = p.era;
    fx(p.fx); if (data.first) fx(p.once);
    if (p.jump && p.loc) { st.echo = st.echo || {}; if (!st.echo[p.loc]) { st.echo[p.loc] = true; const g = Math.min(1, st.cha0 - st.cha); if (g > 0) { st.cha += g; flash.push(["good", "Le diapason frémit au contact de cette Pierre-Écho, que vous découvrez pour la première fois : +1 Chance."]); } } }
    if (p.beast) addBeast(p.beast);
    check();
    if (!st.over && META && st.para >= 10 && st.cur !== META.efface) return goto(META.efface, null, true);
    save(); render(); window.scrollTo({top: 0, behavior: "smooth"});
  } finally { if (!nested) endPassage(); }
}
function check() {
  if (st.over) return;
  if (st.end <= 0) { st.end = 0; st.over = "dead"; return; }
  if (st.para >= 10 && META && st.cur !== META.efface) return;
  const p = PAR[st.cur]; if (p && p.end) st.over = p.end === "victory" ? "won" : "dead";
}
async function seal() {
  if (st && !st.over && META && st.para >= 10 && st.cur !== META.efface) return goto(META.efface, null, !!passage);
  save();
  render();
}
function addBeast(b, foe) { if (!st.beasts[b]) st.beasts[b] = {name: BEASTS[b] || (foe && foe.n) || b, h: foe ? foe.h : null, e: foe ? foe.e : null}; }

/* ---------- rendu ---------- */
function textHTML(t) {
  return t.split(/\n\s*\n/).map((blk) => {
    const lines = blk.split("\n").filter((l) => l.trim());
    if (lines.length > 3 && lines.every((l) => l.length < 75)) return '<div class="poem">' + lines.map(esc).join("<br>") + "</div>";
    return lines.map((l) => "<p>" + esc(l) + "</p>").join("");
  }).join("");
}
function dieHTML(v, roll) { const pos = {1:[5],2:[1,9],3:[1,5,9],4:[1,3,7,9],5:[1,3,5,7,9],6:[1,3,4,6,7,9]}[v]; let s = '<div class="die' + (roll ? " roll" : "") + '" aria-label="' + v + '">'; for (let i = 1; i <= 9; i++) s += '<i style="visibility:' + (pos.includes(i) ? "visible" : "hidden") + '"></i>'; return s + "</div>"; }
function pairHTML(a, b, roll) { return '<span class="pair">' + dieHTML(a, roll) + dieHTML(b, roll) + "</span>"; }

function render() {
  root.dataset.era = st.era;
  [...$("#dial").children].forEach((s) => s.classList.toggle("on", +s.textContent === st.era));
  $("#parabar").innerHTML = Array.from({length: 10}, (_, i) => '<i class="' + (i < st.para ? "on" : "") + '"></i>').join("");
  $("#paranum").textContent = st.para;
  $("#mini").innerHTML = st.created ? "Endurance <b>" + st.end + "</b>/" + st.end0 + " · Or <b>" + st.gold + "</b> · Repas <b>" + st.meals + "</b>" : "";
  $("#fullend").hidden = !(st.cheat && st.created && !st.over);
  renderSide();
  if (!st.created) return showTitle();
  if (st.over) return showEnd();
  $("#ov").classList.remove("on");
  const p = PAR[st.cur];
  const A = (p.af || []).find((v) => cond(v.if)), pimg = A && A.img !== undefined ? A.img : (((p.ii || []).find((v) => cond(v.if)) || {}).img || (p.ie && p.ie[st.era]) || p.img || "dedale");
  let h = (pimg ? '<div class="pic">' + PIC(pimg) + '</div>' : '') + '<div class="body"><div class="num"><span class="n">' + p.n + "</span><h2>" + esc(p.ti) + "</h2>" + (p.era ? '<span class="chip">' + p.era + "</span>" : "") + "</div>";
  h += '<div class="text">' + textHTML(A ? A.tx : p.tx) + "</div>";
  h += flash.map((m) => '<div class="msg ' + m[0] + '">' + esc(m[1]) + "</div>").join(""); flash = [];
  if (p.timer && !fightActive(p) && !testActive(p)) {
    if (!st.timer || st.timer.n !== p.n) { st.timer = {n: p.n, end: Date.now() + p.timer.s * 1000}; save(); }
    h += '<div class="timer" role="timer" aria-live="off"><b id="tleft"></b><span class="tb"><i id="tbar"></i></span><span>secondes</span></div>';
  }
  h += interact(p) + "</div>";
  $("#page").innerHTML = h;
  bind(p);
  runTimer(p);
}

let tick = null;
function runTimer(p) {
  clearInterval(tick); tick = null;
  if (!p.timer || !st.timer || st.timer.n !== p.n) return;
  const upd = () => {
    const left = Math.max(0, Math.ceil((st.timer.end - Date.now()) / 1000)), el = $("#tleft"), bar = $("#tbar");
    if (el) { el.textContent = left; bar.style.width = (left / p.timer.s * 100) + "%"; el.parentNode.classList.toggle("low", left <= 15); }
    if (left <= 0) { clearInterval(tick); tick = null; flash.push(["bad", "Le temps est écoulé."]); goto(p.timer.to); }
  };
  upd(); if (st.timer) tick = setInterval(upd, 250);
}
function fightActive(p) { return p.fight && !st.done["f" + p.n] && cond(p.fight.if); }
function testActive(p) { return p.test && cond(p.test.if) && !(p.test.once && st.done["t" + p.n]) && !(st.test && st.test.resolved && !p.test.ok && !p.test.ko); }

function interact(p) {
  if (fightActive(p)) return fightHTML(p);
  if (testActive(p)) return testHTML(p);
  let h = "";
  if (p.fight && st.done["f" + p.n] && cond(p.fight.if)) h += '<div class="msg">Vous avez vaincu ' + (p.fight.foes.length > 1 ? "ces adversaires" : "cet adversaire") + ".</div>";
  if (st.test && st.test.resolved && st.test.n === p.n && !p.test.ok) h += '<div class="msg ' + (st.test.ok ? "good" : "bad") + '">' + st.test.txt + "</div>";
  const ch = (p.ch || []).filter((c) => cond(c.if));
  if (p.fight && p.fight.win && st.done["f" + p.n]) ch.unshift({t: "Continuer", to: p.fight.win});
  if (ch.length && !p.fight && ch.every((c) => c.to === ch[0].to) && PAR[ch[0].to] && fightActive(PAR[ch[0].to])) { const h = st.hist || [], k = h.slice().reverse().find((x) => x !== p.n && x !== ch[0].to && PAR[x]); if (k !== undefined) ch.push({t: "Retourner d'où vous venez", to: k}); }
  if (p.secret) h += '<div class="box secret"><h3>Passage secret</h3><p>' + esc(p.secret.ask) + '</p><form class="row" id="sf"><input id="sv" inputmode="numeric" pattern="[0-9]*" autocomplete="off" aria-label="Numéro de paragraphe"><button>Aller au paragraphe</button></form></div>';
  if (p.jump) h += jumpHTML(p);
  if (p.cache) h += cacheHTML(p);
  h += groundHTML(p);
  if (ch.length) h += '<div class="choices">' + ch.map((c, i) => '<button data-c="' + i + '"><span>' + esc(c.t) + '</span><span class="go">' + (c.to === "__prev" ? "↩" : c.to) + "</span></button>").join("") + "</div>";
  st._ch = ch;
  return h;
}

function testHTML(p) {
  const t = p.test, lab = t.k === "cha" ? "Tenter votre chance" : "Tester votre Habileté";
  let h = '<div class="box"><h3>' + lab + "</h3>";
  if (st.test && st.test.n === p.n && st.test.resolved) {
    h += '<div class="dice">' + pairHTML(st.test.a, st.test.b, true) + '<span>' + st.test.txt + "</span></div>";
    h += '<div class="choices"><button id="tgo"><span>Continuer</span><span class="go">' + (st.test.ok ? t.ok : t.ko) + "</span></button></div>";
  } else h += '<p>2 dés contre votre ' + (t.k === "cha" ? "Chance (" + st.cha + ")" : "Habileté (" + st.hab + ")") + '.</p><button class="big" id="troll">' + lab + "</button>";
  return h + "</div>";
}
async function doTest(p) {
  const t = p.test, a = d6(), b = d6(), v = t.k === "cha" ? st.cha : st.hab, ok = a + b <= v;
  if (t.k === "cha") st.cha = Math.max(0, st.cha - 1);
  const txt = (a + b) + (ok ? " ≤ " : " > ") + v + " : " + (t.k === "cha" ? (ok ? "chanceuse !" : "malchanceuse…") : (ok ? "réussi !" : "échec…"));
  st.test = {n: p.n, a, b, ok, txt, resolved: true};
  if (!t.ok && !t.ko) { fx(ok ? t.okfx : t.kofx); if (t.once) st.done["t" + p.n] = 1; }
  else if ((ok ? t.ok : t.ko) == null) { fx(ok ? t.okfx : t.kofx); if (t.once) st.done["t" + p.n] = 1; }
  check(); await seal();
}

function fightHTML(p) {
  const f = p.fight;
  if (!st.fight || st.fight.n !== p.n) { st.fight = {n: p.n, foes: f.foes.map((x) => Object.assign({}, x, {max: x.e})), i: 0, log: [], luck: false, last: null, rolls: null}; f.foes.forEach((x) => addBeast(x.b || "x", x)); save(); }
  const F = st.fight, bon = (f.bonus || []).filter((b) => cond(b.if)).reduce((s, b) => s + b.h, 0);
  let h = '<div class="box"><h3>Combat</h3>' + (f.note ? "<p>" + esc(f.note) + "</p>" : "") + '<div class="foes">';
  F.foes.forEach((x, i) => { h += '<div class="foe' + (i < F.i ? " dead" : "") + '"><span><b>' + esc(x.n) + "</b>" + (i === F.i ? " ← adversaire" : "") + "</span><span>Hab " + x.h + " · End " + Math.max(0, x.e) + (x.stop ? " (arrêt à " + x.stop + ")" : "") + '</span><span class="hp"><i style="width:' + Math.max(0, (x.e / x.max) * 100) + '%"></i></span></div>'; });
  h += "</div><p>Votre Habileté : " + st.hab + (bon ? " (" + (bon > 0 ? "+" : "") + bon + " pour ce combat)" : "") + " · Endurance : <b>" + st.end + "</b></p>";
  if (F.rolls) h += '<div class="dice"><span>Ennemi</span>' + pairHTML(F.rolls[0], F.rolls[1], true) + "<span>Vous</span>" + pairHTML(F.rolls[2], F.rolls[3], true) + "</div>";
  h += '<div class="row"><button class="big" id="fa">Assaut</button><button id="fl"' + (F.luck ? "" : " disabled") + ">Tenter votre chance</button>" + (f.flee ? '<button id="ff">Fuir (−2 End)</button>' : "") + "</div>";
  h += '<div class="log">' + F.log.slice(-8).reverse().map((l) => "<div>" + esc(l) + "</div>").join("") + "</div>";
  return h + "</div>";
}
function assault(p) {
  const f = p.fight, F = st.fight, x = F.foes[F.i], bon = (f.bonus || []).filter((b) => cond(b.if)).reduce((s, b) => s + b.h, 0);
  const a = d6(), b = d6(), c = d6(), d = d6(), fe = a + b + x.h, me = c + d + st.hab + bon;
  F.rolls = [a, b, c, d]; F.luck = false;
  if (me > fe) { x.e -= (x.dmg || 2); F.last = "foe"; F.luck = true; F.log.push("Vous " + me + " contre " + fe + " : vous blessez " + x.n + "."); }
  else if (fe > me) { const dmg = 2 + (x.extra || 0); st.end -= dmg; F.last = "me"; F.luck = true; F.log.push(x.n + " " + fe + " contre " + me + " : vous perdez " + dmg + " Endurance."); if (x.para_hit) { st.para += x.para_hit; F.log.push("+" + x.para_hit + " Paradoxe."); } }
  else F.log.push("Égalité (" + me + ") : personne n'est touché.");
  afterRound(p);
}
function luck(p) {
  const F = st.fight, x = F.foes[F.i], a = d6(), b = d6(), ok = a + b <= st.cha; st.cha = Math.max(0, st.cha - 1); F.luck = false;
  if (F.last === "foe") { if (ok) { x.e -= (x.dmg || 2); F.log.push("Chance (" + (a + b) + ") : blessure grave !"); } else { x.e += 1; F.log.push("Malchance (" + (a + b) + ") : simple égratignure."); } }
  else { if (ok) { st.end += 1; F.log.push("Chance (" + (a + b) + ") : vous récupérez 1 point."); } else { st.end -= 1; F.log.push("Malchance (" + (a + b) + ") : 1 point de plus perdu."); } }
  clamp(); afterRound(p);
}
function xpBonus(n) {
  if (!st.roll || st.roll[0] + 6 > 8) return;
  st.xp = st.xp || {};
  const wins = Object.keys(st.done).filter((k) => /^f\d+$/.test(k)).length;
  const tiers = [["t1", 3, [6, 160]], ["t2", 8, [60, 216]]];
  for (const [id, need, foes] of tiers) {
    if (st.xp[id]) continue;
    if (wins >= need || foes.includes(n)) {
      st.xp[id] = true; st.hab0 += 1; st.hab += 1;
      flash.push(["good", "L'expérience a affûté vos réflexes : +1 Habileté de départ (maintenant " + st.hab0 + ")."]);
    }
  }
}
function afterRound(p) {
  const F = st.fight, x = F.foes[F.i];
  if (x.e <= (x.stop || 0)) { F.log.push(x.n + (x.stop ? " recule." : " est vaincu.")); F.i++; F.luck = false; }
  check();
  if (!st.over && META && st.para >= 10 && st.cur !== META.efface) return goto(META.efface);
  if (!st.over && F.i >= F.foes.length) { st.done["f" + p.n] = st.era || 1; st.fight = null; xpBonus(p.n); save(); if (p.fight.win) return goto(p.fight.win); return render(); }
  save(); render();
}

function jumpHTML(p) {
  const loose = st.items.filter((i) => i.t);
  return '<div class="box"><h3>Pierre-Écho</h3><p>La pierre bourdonne. Frapper le diapason vous fera changer d\'époque, ici même (+1 Paradoxe).' + (loose.length ? " Les objets de cette époque resteront ici : " + loose.map((i) => esc(i.n)).join(", ") + "." : "") + '</p><div class="row">' +
    Object.entries(p.jump).filter(([y]) => +y !== st.era).map(([y, n]) => '<button data-j="' + y + '">Frapper le diapason · ' + y + "</button>").join("") + "</div></div>";
}
function doJump(p, y) {
  y = +y; const key = p.loc + "|" + st.era;
  const drop = st.items.filter((i) => i.t && i.era !== y);
  if (drop.length) { st.ground[key] = (st.ground[key] || []).concat(drop); st.items = st.items.filter((i) => !drop.includes(i)); }
  st.para += 1; flash.push(["", "Le diapason chante. Les murs se brouillent, puis se recomposent : " + y + "."]);
  if (drop.length) flash.push(["bad", "Restés en " + st.era + " : " + drop.map((i) => i.n).join(", ")]);
  goto(p.jump[y]);
}
function cacheHTML(p) {
  const c = st.caches[p.cache] || [], here = c.filter((x) => x.era <= st.era), mine = st.items.filter((i) => i.t);
  let h = '<div class="box"><h3>Cachette</h3>';
  h += here.length ? "<p>Dans la cachette : " + here.map((x) => esc(x.it.n) + " (caché en " + x.era + ")").join(", ") + ". Ce que vous y laissez vous attendra dans les époques suivantes.</p><button id=\"cget\">Récupérer</button>" : (p.n === 357 && !mine.length ? "<p>Vous n'avez encore rien trouvé dans le Dédale qui mérite d'être caché.</p>" : "<p>Personne ne viendra chercher ici. Ce que vous y cachez vous attendra dans les époques suivantes.</p>");
  if (mine.length) h += '<div class="row" style="margin-top:8px"><select id="csel" aria-label="Objet à cacher">' + mine.map((i, k) => "<option value=\"" + k + "\">" + esc(i.n) + "</option>").join("") + '</select><button id="cput">Cacher ici</button></div>';
  return h + "</div>";
}
function groundHTML(p) {
  const g = st.ground[p.loc + "|" + st.era] || [];
  if (!g.length || !p.loc) return "";
  return '<div class="box"><h3>Au sol</h3><p>' + g.map((i) => esc(i.n)).join(", ") + '</p><button id="gget">Ramasser</button></div>';
}

function bind(p) {
  root.querySelectorAll("[data-c]").forEach((b) => b.onclick = () => { const c = st._ch[+b.dataset.c]; goto(c.to, c.fx); });
  const on = (id, fn) => { const e = document.getElementById(id); if (e) e.onclick = fn; };
  on("troll", () => doTest(p));
  on("tgo", () => { const t = p.test, ok = st.test.ok; goto(ok ? t.ok : t.ko, ok ? t.okfx : t.kofx); });
  on("fa", () => assault(p)); on("fl", () => luck(p));
  on("ff", () => { st.end -= 2; st.fight = null; clamp(); check(); if (st.over) { save(); return render(); } if (META && st.para >= 10 && st.cur !== META.efface) return goto(META.efface); goto(p.fight.flee.to); });
  root.querySelectorAll("[data-j]").forEach((b) => b.onclick = () => doJump(p, b.dataset.j));
  on("cget", () => { const c = st.caches[p.cache]; const here = c.filter((x) => x.era <= st.era); here.forEach((x) => { x.it.era = st.era; st.items.push(x.it); }); st.caches[p.cache] = c.filter((x) => !here.includes(x)); flash.push(["good", "Récupéré : " + here.map((x) => x.it.n).join(", ")]); save(); render(); });
  on("cput", () => { const mine = st.items.filter((i) => i.t), it = mine[+$("#csel").value]; st.items = st.items.filter((i) => i !== it); (st.caches[p.cache] = st.caches[p.cache] || []).push({it, era: st.era}); flash.push(["", "Caché ici en " + st.era + " : " + it.n]); save(); render(); });
  on("gget", () => { const k = p.loc + "|" + st.era; st.items = st.items.concat(st.ground[k]); flash.push(["good", "Ramassé : " + st.ground[k].map((i) => i.n).join(", ")]); delete st.ground[k]; save(); render(); });
  const sf = $("#sf"); if (sf) sf.onsubmit = async (e) => { e.preventDefault(); const v = $("#sv").value.trim(); if (!v || !beginPassage()) return;
    try {
      const data = await dedaleApi("/secret", {value: v});
      if (data && data.dedaleStale) return;
      if (data && data.st) { flash.push(["good", "Le passage s'ouvre."]); absorb(data); const opened = PAR[st.cur]; if (opened && opened.era) st.era = opened.era; if (opened) { fx(opened.fx); if (data.first) fx(opened.once); if (opened.jump && opened.loc) { st.echo = st.echo || {}; if (!st.echo[opened.loc]) { st.echo[opened.loc] = true; const g = Math.min(1, st.cha0 - st.cha); if (g > 0) { st.cha += g; flash.push(["good", "Le diapason frémit au contact de cette Pierre-Écho, que vous découvrez pour la première fois : +1 Chance."]); } } } if (opened.beast) addBeast(opened.beast); } check(); await seal(); return; }
      const pen = (p.secret && p.secret.pen) || {end: -2}; flash.push(["bad", "Le paragraphe " + v + " n'a aucun rapport avec votre situation. Vous revenez sur vos pas."]); fx(pen); check(); await seal();
    } finally { endPassage(); }
  };
}

/* ---------- carnet latéral ---------- */
function useDesc(u) {
  if (!u) return "";
  const p = [];
  if (u.end) p.push(u.end >= 90 ? "rend toute l'Endurance de départ : +" + (st.end0 - st.end) + " maintenant (jusqu'à " + st.end0 + ")" : "+" + u.end + " Endurance (sans dépasser " + st.end0 + ")");
  if (u.hab) p.push(u.hab >= 90 ? "rend toute l'Habileté de départ : +" + (st.hab0 - st.hab) + " maintenant (jusqu'à " + st.hab0 + ")" : "+" + u.hab + " Habileté");
  if (u.cha0) p.push("Chance de départ +" + u.cha0 + " (" + st.cha0 + " → " + (st.cha0 + u.cha0) + ")");
  if (u.cha) p.push(u.cha >= 90 ? "rend toute la Chance : +" + (st.cha0 + (u.cha0 || 0) - st.cha) + " maintenant" : "+" + u.cha + " Chance");
  if (u.para) p.push(u.para + " Paradoxe");
  return p.join(" ; ");
}
function renderSide() {
  root.querySelectorAll(".tabs button").forEach((b) => b.classList.toggle("on", b.dataset.t === tab));
  const s = $("#side"); if (!st) return;
  if (tab === "fiche") {
    if (!st.created) { s.innerHTML = "<p>Votre fiche se remplira dès que les dés auront parlé.</p>"; return; }
    const inFight = !!(st.fight);
    let h = '<div class="stats">' + [["Habileté", st.hab, st.hab0], ["Endurance", st.end, st.end0], ["Chance", st.cha, st.cha0]].map((x) => '<div class="stat"><small>' + x[0] + "</small><b>" + x[1] + "</b><small>départ " + x[2] + "</small></div>").join("") + "</div>";
    h += '<p class="lock">🔒 Tirage de départ verrouillé.</p>';
    h += '<div class="row" style="margin-top:8px"><span>Or : <b>' + st.gold + "</b></span><span>· Repas : <b>" + st.meals + '</b></span><button id="eat"' + (st.meals && !inFight && !st.over ? "" : " disabled") + ">Manger (+4)</button></div>";
    h += "<h4>Inventaire</h4><ul class=\"inv\">" + st.items.map((i, k) => "<li><span>" + esc(i.n) + (i.num ? " <small>n° " + i.num + "</small>" : "") + (i.use ? "<br><small>" + esc(useDesc(i.use)) + " · une seule utilisation</small>" : i.desc ? "<br><small>" + esc(i.desc) + "</small>" : "") + "</span>" + (i.t ? '<span class="tag">' + i.era + "</span>" : "") + (i.use ? '<button data-u="' + k + '"' + (inFight || st.over ? " disabled" : "") + ">Utiliser</button>" : "") + "</li>").join("") + "</ul>";
    h += "<h4>Mots-clés</h4>" + (st.kw.length ? '<div class="kws">' + st.kw.map((w) => "<span>" + esc(w) + "</span>").join("") + "</div>" : "<p class=lock>Aucun pour l'instant.</p>");
    s.innerHTML = h;
    const e = $("#eat"); if (e) e.onclick = () => { st.meals--; st.end += 4; clamp(); flash.push(["good", "Vous mangez un Repas : +4 Endurance"]); save(); render(); };
    s.querySelectorAll("[data-u]").forEach((b) => b.onclick = async () => { const it = st.items[+b.dataset.u]; st.items.splice(+b.dataset.u, 1); fx(it.use); flash.push(["", "Utilisé : " + it.n]); check(); await seal(); });
  } else if (tab === "bestiaire") {
    const ks = Object.keys(st.beasts);
    s.innerHTML = ks.length ? ks.map((k) => { const b = st.beasts[k]; return '<div class="beast">' + IMG(BIMG[k] || k) + "<div><b>" + esc(b.name) + "</b>" + (b.h ? "<br><small>Habileté " + b.h + " · Endurance " + b.e + "</small>" : "") + "</div></div>"; }).join("") : "<p>Les créatures que vous croiserez seront consignées ici.</p>";
  } else if (tab === "carnet") {
    s.innerHTML = (st.auto.length ? st.auto.map((a) => '<div class="auto">' + esc(a) + "</div>").join("") : "") + '<label for="nt"><b>Vos notes et votre carte</b></label><textarea id="nt" placeholder="Notez vos chemins, vos nombres, vos soupçons…">' + esc(st.notes) + "</textarea><h4>Paragraphes visités</h4><div class=\"hist\">" + st.hist.slice(-60).reverse().map((n) => n + " · " + esc(PAR[n].ti)).join("<br>") + "</div>";
    $("#nt").oninput = (e) => { st.notes = e.target.value; save(); };
  } else {
    s.innerHTML = META ? META.intro.rules.map((r) => "<h4>" + esc(r[0]) + "</h4><p>" + esc(r[1]) + "</p>").join("") : "";
  }
}
root.querySelectorAll(".tabs button").forEach((b) => b.onclick = () => { tab = b.dataset.t; renderSide(); });
$("#fullend").onclick = () => { if (!st || st.over) return; const g = st.end0 - st.end; st.end = st.end0; flash.push(["good", "Mode triche : Endurance restaurée (+" + g + ", retour à " + st.end0 + ")"]); save(); render(); };
{
  const TH = "dedale3ages_theme2";
  const apply = (t) => { root.dataset.mode = t; $("#theme").textContent = t === "dark" ? "☀ Mode clair" : "☾ Mode sombre"; };
  let t = null; try { t = localStorage.getItem(TH); } catch (e) {}
  if (t !== "dark" && t !== "light") t = "dark";
  apply(t);
  $("#theme").onclick = () => { t = t === "dark" ? "light" : "dark"; apply(t); try { localStorage.setItem(TH, t); } catch (e) {} };
}
$("#newg").onclick = () => { $("#confirm").classList.add("on"); $("#cfno").focus(); };
$("#cfno").onclick = () => $("#confirm").classList.remove("on");
$("#confirm").onkeydown = (e) => { if (e.key === "Escape") $("#confirm").classList.remove("on"); };
$("#cfyes").onclick = async () => { if (!beginPassage()) return; clearInterval(tick); tick = null; $("#confirm").classList.remove("on"); try { const data = await dedaleApi("/reset", {}); if (!data || data.dedaleStale || !data.st) return; PAR = {}; absorb(data); flash = []; window.scrollTo(0, 0); render(); } finally { endPassage(); } };

/* ---------- écrans ---------- */
function showTitle() {
  const I = META.intro, ov = $("#ov"); ov.classList.add("on");
  let h = '<img class="hero-img" src="' + (META.prologue || "") + '" alt="Un Van Baten joue de l\'éventail-violon, l\'archet-lame posé sur les quatre cordes d\'argent" width="1200" height="800"><h1>' + esc(I.title) + '</h1><p class="sub">' + esc(I.subtitle) + "</p>";
  h += "<details open><summary>Prologue</summary>" + I.prologue.map((p) => "<p>" + esc(p) + "</p>").join("") + "</details>";
  h += "<details open><summary>Règles du jeu</summary>" + I.rules.map((r) => "<h4>" + esc(r[0]) + "</h4><p>" + esc(r[1]) + "</p>").join("") + "</details>";
  h += '<h2 class="fell">Votre héroïne</h2>';
  if (!st.roll) h += "<p>Les dés vont fixer une fois pour toutes votre Habileté, votre Endurance et votre Chance. Il n'y aura pas de second tirage.</p><button class=\"big\" id=\"roll\">Lancer les dés</button>";
  else {
    const r = st.roll;
    h += '<div class="dice"><span>Habileté</span>' + dieHTML(r[0], true) + "<b>= " + (r[0] + 6) + '</b></div><div class="dice"><span>Endurance</span>' + pairHTML(r[1], r[2], true) + "<b>= " + (r[1] + r[2] + 12) + '</b></div><div class="dice"><span>Chance</span>' + dieHTML(r[3], true) + "<b>= " + (r[3] + 6) + "</b></div>";
    h += '<p class="lock">🔒 Tirage enregistré et verrouillé.</p><h3 class="fell">Choisissez votre potion</h3><div class="potions">' +
      [["adresse", "Potion d'Adresse", r[0] + 6 <= 8 ? "Rend toute votre Habileté et, comme votre tirage est faible, augmente sa valeur de départ de 1." : "Rend toute votre Habileté de départ."], ["vigueur", "Potion de Vigueur", "Rend toute votre Endurance de départ."], ["fortune", "Potion de Bonne Fortune", "Rend toute votre Chance et augmente sa valeur de départ de 1."]]
      .map((x) => '<button data-p="' + x[0] + '" class="' + (st.potion === x[0] ? "on" : "") + '"><b>' + x[1] + "</b><br><small>" + x[2] + "</small></button>").join("") + "</div>";
    h += '<label class="cheatbox"><input type="checkbox" id="cheat"' + (st.cheat ? " checked" : "") + '><span>Mode triche : revenir en arrière d\'un cran après une mort, et récupérer toute son Endurance à tout moment</span></label>';
    h += '<button class="big" id="go"' + (st.potion ? "" : " disabled") + ">Commencer : rendez-vous au 1</button>";
  }
  $("#ovin").innerHTML = h;
  const r = $("#roll"); if (r) r.onclick = () => { st.roll = [d6(), d6(), d6(), d6()]; save(); showTitle(); };
  root.querySelectorAll("[data-p]").forEach((b) => b.onclick = () => { st.potion = b.dataset.p; save(); showTitle(); });
  const ck = $("#cheat"); if (ck) ck.onchange = () => { st.cheat = ck.checked; save(); };
  const g = $("#go"); if (g) g.onclick = () => {
    const r = st.roll; st.hab0 = st.hab = r[0] + 6; st.end0 = st.end = r[1] + r[2] + 12; st.cha0 = st.cha = r[3] + 6;
    const weak = r[0] + 6 <= 8, P = {adresse: ["Potion d'Adresse", weak ? {hab0: 1, hab: 99} : {hab: 99}], vigueur: ["Potion de Vigueur", {end: 99}], fortune: ["Potion de Bonne Fortune", {cha0: 1, cha: 99}]}[st.potion];
    st.items.push({n: P[0], use: P[1], desc: weak && st.potion === "adresse" ? "Une seule utilisation. Rend toute votre Habileté et augmente sa valeur de départ de 1" : "Une seule utilisation"}); st.created = true; ov.classList.remove("on"); goto(META.start);
  };
}
function showEnd() {
  clearInterval(tick); tick = null;
  const ov = $("#ov"), p = PAR[st.cur], won = st.over === "won"; ov.classList.add("on");
  let h = '<div class="art">' + PIC((p && p.img) || (won ? "dragon" : "puits")) + "</div><h1>" + (won ? "Victoire" : "Votre aventure s'arrête ici") + "</h1>";
  h += p && p.end ? '<p class="sub">Paragraphe ' + p.n + " · " + esc(p.ti) + "</p>" + textHTML(p.tx) : "<p>Votre Endurance est tombée à zéro" + (p ? " au paragraphe " + p.n + " (" + esc(p.ti) + ")" : "") + ". Le Dédale garde une volontaire de plus.</p>";
  h += "<p>Paragraphes parcourus : " + Object.keys(st.visited).length + " · Paradoxe : " + st.para + "</p>" + (!won && st.cheat && st.snaps && st.snaps.length ? '<div class="row" style="margin-bottom:10px"><button class="big cheat" id="undo">Revenir en arrière d\'un cran</button></div>' : "") + "<button class=\"big\" id=\"again\">Nouvelle aventure (nouveau tirage)</button>";
  $("#ovin").innerHTML = h;
  const again = $("#again");
  const againLabel = again ? again.textContent : "";
  let wait = Number(window.DEDALE_REPLAY_WAIT || 0);
  const armWait = () => {
    if (!again || won) return;
    if (wait <= 0) {
      again.disabled = false;
      again.textContent = againLabel;
      return;
    }
    again.disabled = true;
    again.textContent = "Nouvelle aventure dans " + wait + " s";
    window.setTimeout(() => { wait -= 1; armWait(); }, 1000);
  };
  armWait();
  if (won && !skipVictoryOverlay && typeof window.ctaOpenSuccessOverlay === "function") {
    window.ctaOpenSuccessOverlay({ kind: "dedale" });
  }
  if (won) skipVictoryOverlay = true;
  again.onclick = async () => {
    if (again.disabled || !beginPassage()) return;
    try {
      const data = await dedaleApi("/reset", {});
      if (!data || data.dedaleStale) return;
      if (data.replay_wait) {
        wait = Number(data.replay_wait) || 0;
        window.DEDALE_REPLAY_WAIT = wait;
        armWait();
        return;
      }
      if (!data.st) return;
      PAR = {};
      absorb(data);
      flash = [];
      skipVictoryOverlay = false;
      render();
    } finally { endPassage(); }
  };
  const u = $("#undo"); if (u) u.onclick = async () => { if (!beginPassage()) return; try { const data = await dedaleApi("/undo", {}); if (!data || data.dedaleStale || !data.st) return; absorb(data); flash.push(["good", "Mode triche : retour au paragraphe " + st.cur + "."]); window.scrollTo(0, 0); render(); } finally { endPassage(); } };
}

/* ---------- chargement ---------- */
dedaleApi("", null).then((data) => { if (!data || data.dedaleStale) throw new Error("livre"); absorb(data); if (!st) st = fresh(); if (st.over === "won") skipVictoryOverlay = true; render(); }).catch((e) => { $("#page").innerHTML = '<div class="body"><p>Impossible d\'ouvrir le livre : ' + esc(e.message) + "</p></div>"; });
}

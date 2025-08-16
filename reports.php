<?php require_once __DIR__.'/acl.php'; require_cap('reports.view'); ?>
<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Raporlar · Rentacars</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <style>
    :root{
      --bg:#0d1117;--bg2:#0b1220;--card:#141b25;--text:#e7ecf3;--muted:#9fb0c6;
      --accent:#4f8cff;--border:#1f2634;--danger:#ff4d4f;--ok:#10b981;
      --shadow:0 10px 25px rgba(0,0,0,.35), inset 0 1px 0 rgba(255,255,255,.03);
    }
    *{box-sizing:border-box}
    body{margin:0;background:linear-gradient(180deg,var(--bg),var(--bg2));color:var(--text);font:14px/1.55 ui-sans-serif,system-ui,Segoe UI,Roboto,Arial}
    .wrap{max-width:1280px;margin:0 auto;padding:24px 16px 64px}
    header{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:12px}
    h1{margin:0;font-size:24px;font-weight:800;letter-spacing:.25px}
    .card{background:rgba(20,27,37,.9);border:1px solid var(--border);border-radius:16px;padding:14px;box-shadow:var(--shadow)}
    .filters{display:grid;gap:10px;grid-template-columns:repeat(2,minmax(0,1fr))}
    @media(min-width:900px){.filters{grid-template-columns:170px 170px 1fr 1fr 180px auto auto auto}}
    .input,.select,.btn{padding:10px 12px;border:1px solid var(--border);border-radius:10px;background:var(--card);color:var(--text);outline:none;min-height:40px}
    .btn{cursor:pointer;font-weight:700}
    .btn-primary{background:var(--accent);border-color:transparent}
    .kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-top:14px}
    .kpi h3{margin:0 0 6px;color:var(--muted);font-size:13px}.kpi .val{font-size:26px;font-weight:800}.kpi .sub{margin-top:6px;color:#a1b3cc;font-size:12px}
    .grid{display:grid;gap:16px;margin-top:16px;grid-template-columns:1.2fr .8fr}
    .tile h3{margin:0 0 8px;color:#9fb0c6}
    .table{margin-top:16px}.table .box{overflow:auto;max-height:500px;border:1px solid var(--border);border-radius:12px}
    table{width:100%;border-collapse:collapse;min-width:860px} th,td{padding:10px 12px;border-bottom:1px solid var(--border);text-align:left}
    thead th{position:sticky;top:0;background:#0f1520;color:#b6c0d4;z-index:1}
    .muted{color:#9fb0c6}.right{text-align:right}.hidden{display:none!important}
    /* Daha kısa grafikler */
    .tile canvas{height:220px!important}
  </style>
</head>
<body>
<div class="wrap">
  <header>
    <h1>Raporlar</h1>
    <div style="display:flex;gap:8px">
      <button id="btnCsv" class="btn">CSV</button>
      <button id="btnPdf" class="btn">PDF</button>
    </div>
  </header>

  <div class="card">
    <div class="filters">
      <input type="date" id="start" class="input"/>
      <input type="date" id="end" class="input"/>
      <select id="veh" class="select"><option value="">Araç (Tümü)</option></select>
      <select id="cus" class="select"><option value="">Müşteri (Tümü)</option></select>
      <input type="text" id="q" class="input" placeholder="Ara (plaka/marka/model/müşteri)"/>
      <button id="apply" class="btn btn-primary">Uygula</button>
      <button id="reset" class="btn">Sıfırla</button>
    </div>
    <div class="muted" id="summary" style="margin-top:8px"></div>
  </div>

  <div class="kpis">
    <div class="card kpi"><h3>Toplam Kayıt</h3><div id="k_cnt" class="val">—</div><div id="k_cnt_sub" class="sub">—</div></div>
    <div class="card kpi"><h3>Toplam Gün</h3><div id="k_days" class="val">—</div><div id="k_days_sub" class="sub">—</div></div>
    <div class="card kpi"><h3>Toplam Tutar</h3><div id="k_amt" class="val">—</div><div id="k_amt_sub" class="sub">—</div></div>
    <div class="card kpi"><h3>En Çok Kazandıran Araç</h3><div id="k_topVeh" class="val">—</div><div id="k_topVehSub" class="sub">—</div></div>
  </div>

  <div class="grid">
    <div>
      <div class="card tile"><h3>Günlük Kiralama Sayısı (Son 30 Gün)</h3><canvas id="c1"></canvas></div>
      <div class="card tile"><h3>Günlük Gelir (Son 30 Gün)</h3><canvas id="c2"></canvas></div>
      <div class="card tile"><h3>Aylık Gelir (Son 12 Ay)</h3><canvas id="c3"></canvas></div>
    </div>
    <div>
      <div class="card tile"><h3>Araç Bazlı Gelir (Top 6)</h3><canvas id="c4"></canvas></div>
      <div class="card tile"><h3>Müşteri Bazlı Gelir (Top 6)</h3><canvas id="c5"></canvas></div>
    </div>
  </div>

  <div class="table">
    <div style="display:flex;gap:10px;align-items:center">
      <h3 style="margin:12px 0">Kayıtlar</h3>
      <span id="recInfo" class="muted">—</span>
      <span style="margin-left:auto" class="muted">Sayfa Boyutu:
        <select id="ps" class="select" style="width:96px">
          <option>10</option><option selected>25</option><option>50</option><option>100</option>
        </select>
      </span>
    </div>
    <div id="empty" class="hidden" style="margin:8px 0;padding:14px;border:1px dashed var(--border);border-radius:10px;color:#9fb0c6">Kriterlere uygun kayıt bulunamadı.</div>
    <div class="box"><table id="tbl"><thead><tr><th>Tarih</th><th>Araç</th><th>Müşteri</th><th>Gün</th><th class="right">Tutar</th></tr></thead><tbody></tbody></table></div>
    <div style="display:flex;gap:8px;align-items:center;margin-top:8px">
      <button id="prev" class="btn">Önceki</button>
      <span id="page" class="muted">—</span>
      <button id="next" class="btn">Sonraki</button>
      <span style="margin-left:auto" class="muted">Toplam: <b id="totalRows">—</b></span>
    </div>
  </div>
</div>

<script>
const el = id => document.getElementById(id);
const fmtCur = n => new Intl.NumberFormat('tr-TR',{style:'currency',currency:'TRY'}).format(Number(n||0));
const fmtNum = n => new Intl.NumberFormat('tr-TR').format(Number(n||0));
const toDateOnly = d => { const t = d? new Date(d): new Date(); const y=t.getFullYear(), m=String(t.getMonth()+1).padStart(2,'0'), da=String(t.getDate()).padStart(2,'0'); return `${y}-${m}-${da}`; };

const today = new Date(); const s = new Date(); s.setDate(today.getDate()-29);
el('start').value = toDateOnly(s);
el('end').value   = toDateOnly(today);

let curPage=1;
const MAX_DAILY_POINTS = 30;
const MAX_MONTH_POINTS = 12;

async function fillSelect(selId, url){
  const sel = el(selId); const res = await fetch(url); if(!res.ok) return;
  const arr = await res.json();
  [...sel.options].forEach((o,i)=>{ if(i>0) sel.removeChild(o); });
  arr.forEach(it=>{ const o=document.createElement('option'); o.value=it.id; o.textContent=it.label; sel.appendChild(o); });
}

function qs(o){ return new URLSearchParams(o).toString(); }

async function reload(){
  const p={ start_date:el('start').value, end_date:el('end').value, vehicle_id:el('veh').value, customer_id:el('cus').value, q:el('q').value.trim(), page:curPage, page_size:el('ps').value };
  el('summary').textContent = `Filtre: ${p.start_date||'—'} → ${p.end_date||'—'} · Araç:${p.vehicle_id||'tümü'} · Müşteri:${p.customer_id||'tümü'} · Arama:"${p.q||'-'}"`;

  // Tablo + KPI
  const d = await fetch('data_rentals.php?'+qs(p)).then(r=>r.json());
  const tb=document.querySelector('#tbl tbody'); tb.innerHTML='';
  d.rows.forEach(r=>{
    const veh=[r.plate,[r.brand||'',r.model||''].join(' ').trim()].filter(Boolean).join(' · ') || r.vehicle_id;
    const cus=r.customer_name || r.customer_id;
    const tr=document.createElement('tr');
    tr.innerHTML=`<td>${(r.rental_date||'').substring(0,10)}</td>
      <td>${veh}</td><td>${cus}</td>
      <td class="right">${r.days||0}</td>
      <td class="right">${fmtCur(r.total_price||0)}</td>`;
    tb.append(tr);
  });
  const total = d.meta?.total ?? d.stats.cnt ?? 0;
  el('k_cnt').textContent=fmtNum(d.stats.cnt);
  el('k_days').textContent=fmtNum(d.stats.days_sum);
  el('k_amt').textContent=fmtCur(d.stats.amount_sum);
  el('k_cnt_sub').textContent=`Sayfa: ${fmtNum(d.rows.length)}`;
  el('k_days_sub').textContent=`Ort. Gün: ${fmtNum((d.stats.days_sum||0)/Math.max(1,d.stats.cnt||0))}`;
  el('k_amt_sub').textContent=`Ort. Tutar: ${fmtCur((d.stats.amount_sum||0)/Math.max(1,d.stats.cnt||0))}`;
  const pages = d.meta?.pages ?? Math.ceil((total)/(Number(p.page_size)||25));
  el('page').textContent=`Sayfa ${curPage}/${pages}`; el('totalRows').textContent=fmtNum(total);
  document.getElementById('empty').classList.toggle('hidden', d.rows.length>0);

  // Seriler
  const s = await fetch('reports_series.php?'+qs({start_date:p.start_date,end_date:p.end_date,vehicle_id:p.vehicle_id,customer_id:p.customer_id,q:p.q})).then(r=>r.json());
  const S=s.series||{daily:[],monthly:[],top_vehicle:[],top_customer:[]};

  // Günlük (son 30)
  let dLabels = S.daily.map(x=>x.date);
  let dCounts = S.daily.map(x=>x.count);
  let dRev    = S.daily.map(x=>x.revenue);
  if (dLabels.length > MAX_DAILY_POINTS) {
    dLabels = dLabels.slice(-MAX_DAILY_POINTS);
    dCounts = dCounts.slice(-MAX_DAILY_POINTS);
    dRev    = dRev.slice(-MAX_DAILY_POINTS);
  }

  // Aylık (son 12)
  let mLabels = S.monthly.map(x=>x.month);
  let mRev    = S.monthly.map(x=>x.revenue);
  if (mLabels.length > MAX_MONTH_POINTS) {
    mLabels = mLabels.slice(-MAX_MONTH_POINTS);
    mRev    = mRev.slice(-MAX_MONTH_POINTS);
  }

  // Toplar (ilk 6 zaten server)
  const tvL = S.top_vehicle.map(x=>x.label);
  const tvR = S.top_vehicle.map(x=>x.revenue);
  const tcL = S.top_customer.map(x=>x.label);
  const tcR = S.top_customer.map(x=>x.revenue);

  // Charts
  disposeCharts();
  charts.c1 = makeLine(el('c1').getContext('2d'), dLabels, 'Adet', dCounts);
  charts.c2 = makeLine(el('c2').getContext('2d'), dLabels, 'Gelir (₺)', dRev);
  charts.c3 = makeBar(el('c3').getContext('2d'), mLabels, 'Gelir (₺)', mRev);
  charts.c4 = makeBar(el('c4').getContext('2d'), tvL, 'Gelir (₺)', tvR, true);
  charts.c5 = makeBar(el('c5').getContext('2d'), tcL, 'Gelir (₺)', tcR, true);

  if (S.top_vehicle.length>0){
    el('k_topVeh').textContent = S.top_vehicle[0].label || ('#'+S.top_vehicle[0].key);
    el('k_topVehSub').textContent = fmtCur(S.top_vehicle[0].revenue);
  } else { el('k_topVeh').textContent='—'; el('k_topVehSub').textContent='—'; }
}

/* Charts helpers */
let charts={};
function disposeCharts(){ Object.values(charts).forEach(c=>{try{c.destroy()}catch{}}); charts={}; }
function makeLine(ctx, labels, dsLabel, data){
  return new Chart(ctx,{type:'line',data:{labels,datasets:[{label:dsLabel,data,tension:.25,fill:false}]},
    options:{responsive:true,maintainAspectRatio:false,
      scales:{x:{ticks:{autoSkip:true,maxTicksLimit:8,autoSkipPadding:8}},y:{beginAtZero:true}},
      plugins:{legend:{display:false}}
    }});
}
function makeBar(ctx, labels, dsLabel, data, horizontal=false){
  return new Chart(ctx,{type:'bar',data:{labels,datasets:[{label:dsLabel,data}]},
    options:{indexAxis:horizontal?'y':'x',responsive:true,maintainAspectRatio:false,
      scales:{x:{beginAtZero:true,ticks:{autoSkip:true,maxTicksLimit:8}},y:{beginAtZero:true,ticks:{autoSkip:true,maxTicksLimit:8}}},
      plugins:{legend:{display:false}}
    }});
}

/* Etkileşimler */
document.getElementById('apply').onclick=()=>{ curPage=1; reload(); };
document.getElementById('reset').onclick=()=>{
  const today=new Date(); const s=new Date(); s.setDate(today.getDate()-29);
  el('start').value=toDateOnly(s); el('end').value=toDateOnly(today);
  el('veh').value=''; el('cus').value=''; el('q').value=''; curPage=1; reload();
};
document.getElementById('prev').onclick=()=>{ curPage=Math.max(1,curPage-1); reload(); };
document.getElementById('next').onclick=()=>{ curPage=curPage+1; reload(); };
document.getElementById('ps').onchange=()=>{ curPage=1; reload(); };
document.getElementById('btnCsv').onclick=()=>{ const p={ start_date:el('start').value,end_date:el('end').value,vehicle_id:el('veh').value,customer_id:el('cus').value,q:el('q').value.trim(),page:1,page_size:1000000 }; location.href='export_reports_csv.php?'+qs(p); };
document.getElementById('btnPdf').onclick=()=>{ const p={ start_date:el('start').value,end_date:el('end').value,vehicle_id:el('veh').value,customer_id:el('cus').value,q:el('q').value.trim(),page:1,page_size:1000000 }; location.href='export_reports_pdf.php?'+qs(p); };

/* Başlat */
(async function init(){
  await Promise.all([fillSelect('veh','options_vehicles.php'), fillSelect('cus','options_customers.php')]);
  await reload();
})();
</script>
</body>
</html>

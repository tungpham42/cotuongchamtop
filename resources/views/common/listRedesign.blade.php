<style>
/* Shared redesign for users & puzzles lists. Uses only --xq-* theme tokens so every
   data-board-theme / data-pieces-theme re-skins it automatically. */
.xq-list{--xq-a:var(--xq-accent,#c9a227);--xq-a-rgb:var(--xq-accent-rgb,201,162,39)}
.xq-hero{position:relative;overflow:hidden;text-align:center;padding:2rem 1rem 1.6rem;margin:1.2rem 0 1.4rem;border-radius:var(--cozy-radius,22px);
  background:radial-gradient(120% 140% at 50% 0%,rgba(var(--xq-a-rgb),.28),transparent 60%),linear-gradient(160deg,var(--xq-surface,#2a1c14),var(--xq-surface-2,var(--xq-surface,#1d130d)));
  border:1px solid rgba(var(--xq-a-rgb),.45);box-shadow:var(--cozy-shadow,0 10px 30px rgba(0,0,0,.35)),0 0 40px -10px rgba(var(--xq-a-rgb),.55)}
.xq-hero:before{content:"";position:absolute;inset:0;background:var(--xq-body-pattern,none);opacity:.12;pointer-events:none}
.xq-hero h2{position:relative;margin:0 0 .3rem;text-shadow:0 0 22px rgba(var(--xq-a-rgb),.6)}
.xq-hero h2 i{color:var(--xq-a);margin-right:.4rem}
.xq-hero p{position:relative;margin:0 auto;max-width:560px;opacity:.85}
.xq-hero .xq-cta{position:relative;margin-top:1rem}
.xq-card{border-radius:var(--cozy-radius,22px)!important;overflow:hidden;background:var(--xq-surface,transparent)!important;border:1px solid rgba(var(--xq-a-rgb),.35)!important;
  box-shadow:var(--cozy-shadow,0 10px 30px rgba(0,0,0,.3))!important}
.xq-card .card-body{padding:.75rem!important}
.xq-list .dataTables_wrapper .dataTables_filter input,.xq-list .dataTables_wrapper .dataTables_length select{
  border-radius:999px;border:1px solid rgba(var(--xq-a-rgb),.5);background:rgba(var(--xq-a-rgb),.08);color:inherit;padding:.35rem .9rem;transition:box-shadow .2s var(--cozy-ease,ease),border-color .2s}
.xq-list .dataTables_wrapper .dataTables_filter input:focus{outline:0;border-color:var(--xq-a);box-shadow:0 0 0 3px rgba(var(--xq-a-rgb),.3)}
.xq-list .dataTables_wrapper .dataTables_filter,.xq-list .dataTables_wrapper .dataTables_length{margin-bottom:.6rem}
.xq-list table.dataTable{border-collapse:separate!important;border-spacing:0 8px!important;background:transparent!important}
.xq-list table.dataTable thead th{border:0!important;background:transparent!important;font-size:.78rem;letter-spacing:.08em;text-transform:uppercase;color:var(--xq-a);padding:.3rem .8rem}
.xq-list table.dataTable tbody tr{background:rgba(var(--xq-a-rgb),.07)!important;transition:transform .2s var(--cozy-spring,ease),box-shadow .2s,background .2s}
.xq-list table.dataTable tbody tr:hover{background:rgba(var(--xq-a-rgb),.16)!important;transform:translateY(-2px);box-shadow:0 8px 20px -8px rgba(var(--xq-a-rgb),.7)}
.xq-list table.dataTable tbody td{border:0!important;vertical-align:middle;padding:.65rem .8rem}
.xq-list table.dataTable tbody td:first-child{border-radius:14px 0 0 14px;border-left:3px solid var(--xq-a)!important}
.xq-list table.dataTable tbody td:last-child{border-radius:0 14px 14px 0}
.xq-list table.dataTable tbody tr.child td{border-radius:14px}
/* rank medals */
.xq-rank{display:inline-flex;align-items:center;justify-content:center;min-width:2.3rem;height:2.3rem;padding:0 .5rem;border-radius:999px;font-weight:700;
  background:rgba(var(--xq-a-rgb),.15);border:1px solid rgba(var(--xq-a-rgb),.5);color:inherit}
.xq-rank-1,.xq-rank-2,.xq-rank-3{color:#2b1a05;box-shadow:0 0 16px rgba(var(--xq-a-rgb),.6)}
.xq-rank-1{background:linear-gradient(145deg,#fff3b0,#e0a800);border-color:#e0a800}
.xq-rank-2{background:linear-gradient(145deg,#fff,#aeb6bf);border-color:#aeb6bf}
.xq-rank-3{background:linear-gradient(145deg,#ffd9b0,#b8733a);border-color:#b8733a}
/* elo / rating pills */
.xq-pill{display:inline-flex;align-items:center;gap:.35rem;padding:.25rem .8rem;border-radius:999px;font-weight:700;
  background:linear-gradient(135deg,rgba(var(--xq-a-rgb),.3),rgba(var(--xq-a-rgb),.1));border:1px solid rgba(var(--xq-a-rgb),.6);color:var(--xq-a)}
/* win rate bar */
.xq-win{min-width:110px;text-align:left}
.xq-win b{font-size:.95rem}
.xq-win small{opacity:.7;margin-left:.25rem}
.xq-win .xq-bar{height:6px;border-radius:99px;background:rgba(var(--xq-a-rgb),.18);overflow:hidden;margin-top:4px}
.xq-win .xq-bar i{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,var(--xq-a),var(--xq-ember,var(--xq-a)));box-shadow:0 0 8px rgba(var(--xq-a-rgb),.8)}
.xq-puzzle-name{font-weight:700;font-size:1.05rem}
.xq-list .room-time{font-size:.82rem;opacity:.75;white-space:nowrap}
.xq-list td.room-action .btn{border-radius:999px;font-weight:600;margin:2px}
/* pagination */
.xq-list .dataTables_paginate .paginate_button{border-radius:999px!important;border:1px solid transparent!important;margin:0 2px;color:inherit!important}
.xq-list .dataTables_paginate .paginate_button:hover{background:rgba(var(--xq-a-rgb),.2)!important;border-color:rgba(var(--xq-a-rgb),.6)!important;color:inherit!important}
.xq-list .dataTables_paginate .paginate_button.current,.xq-list .dataTables_paginate .paginate_button.current:hover{background:var(--xq-a)!important;color:#1b1206!important;border-color:var(--xq-a)!important;font-weight:700}
.xq-list .dataTables_info{opacity:.75;font-size:.85rem}
@media(max-width:575px){.xq-hero{padding:1.4rem .8rem}.xq-list table.dataTable tbody td{padding:.5rem .5rem}}
@media(prefers-reduced-motion:reduce){.xq-list table.dataTable tbody tr{transition:none}.xq-list table.dataTable tbody tr:hover{transform:none}}
</style>

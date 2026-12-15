@once
<style>
/* ==========================================================================
   XQ card system — shared by boards / playedBoards / players / puzzles.
   Everything is driven by the --xq-* tokens, so it re-skins automatically
   with <html data-board-theme> and <html data-pieces-theme>.
   ========================================================================== */
.xq-section-title{display:flex;flex-wrap:wrap;align-items:center;gap:.65rem .8rem;width:100%;margin:0 0 1.5rem;padding:0 .25rem;font-size:1.6rem;font-weight:800;letter-spacing:.01em;line-height:1.2;color:var(--xq-cream,#fff6e4);text-shadow:0 2px 14px rgba(var(--xq-shadow-rgb,0,0,0),.7)}
.xq-section-title__icon{display:inline-grid;place-items:center;flex:none;width:2.7rem;height:2.7rem;border-radius:14px;font-size:1.15rem;color:var(--xq-surface-deep,#1f110c);text-shadow:none;background:linear-gradient(145deg,var(--xq-accent-hi,#ffd98a),var(--xq-accent-lo,#f0a93e));box-shadow:0 0 0 1px rgba(var(--xq-accent-rgb,255,200,97),.6),0 8px 20px rgba(var(--xq-accent-rgb,255,200,97),.32),inset 0 1px 0 rgba(255,255,255,.55)}
.xq-section-title__count{padding:.1rem .8rem;border-radius:999px;font-variant-numeric:tabular-nums;font-size:1.25rem;color:var(--xq-accent-hi,#ffd98a);background:rgba(var(--xq-accent-rgb,255,200,97),.14);border:1px solid rgba(var(--xq-accent-rgb,255,200,97),.5);box-shadow:0 0 18px rgba(var(--xq-glow-rgb,255,190,90),.18)}
.xq-section-title a{color:var(--xq-accent-hi,#ffd98a);text-decoration:none;background:linear-gradient(currentColor,currentColor) 0 100%/0 2px no-repeat;transition:background-size .25s ease,color .2s}
.xq-section-title a:hover,.xq-section-title a:focus-visible{color:var(--xq-highlight,#fff1d6);background-size:100% 2px}

@keyframes xq-rise{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
@keyframes xq-live{0%{box-shadow:0 0 0 0 rgba(var(--xq-ember-rgb,255,138,76),.7)}100%{box-shadow:0 0 0 .55rem rgba(var(--xq-ember-rgb,255,138,76),0)}}
.xq-rise{animation:xq-rise .5s cubic-bezier(.2,.8,.2,1) both;animation-delay:calc(var(--xq-i,0) * 45ms)}

.xq-card{position:relative;display:flex;flex-direction:column;height:100%;overflow:hidden;isolation:isolate;border-radius:18px;color:var(--xq-cream,#fff6e4);background:linear-gradient(160deg,rgba(var(--xq-surface-hi-rgb,62,34,25),.94),rgba(var(--xq-surface-deep-rgb,31,17,12),.97));border:1px solid rgba(var(--xq-accent-rgb,255,200,97),.28);box-shadow:0 10px 30px rgba(var(--xq-shadow-rgb,18,7,4),.55),inset 0 1px 0 rgba(var(--xq-highlight-rgb,255,241,214),.08);transition:transform .28s cubic-bezier(.2,.8,.2,1),box-shadow .28s,border-color .28s}
.xq-card::before{content:"";position:absolute;inset:0 0 auto 0;height:3px;z-index:3;pointer-events:none;background:linear-gradient(90deg,transparent,var(--xq-accent,#ffc861),transparent);opacity:.9}
.xq-card:hover,.xq-card:focus-within{transform:translateY(-6px);border-color:rgba(var(--xq-accent-rgb,255,200,97),.72);box-shadow:0 20px 46px rgba(var(--xq-shadow-rgb,18,7,4),.7),0 0 0 1px rgba(var(--xq-accent-rgb,255,200,97),.25),0 0 36px rgba(var(--xq-glow-rgb,255,190,90),.22)}
.xq-card[data-result="1"]::before{background:linear-gradient(90deg,transparent,var(--xq-primary-light,#ee7a5f),transparent)}
.xq-card[data-result="-1"]::before{background:linear-gradient(90deg,transparent,rgba(var(--xq-cream-rgb,255,246,228),.55),transparent)}
.xq-card[data-result="0"]::before{background:linear-gradient(90deg,transparent,rgba(var(--xq-accent-rgb,255,200,97),.4),transparent)}
.xq-card__body{display:flex;flex-direction:column;flex:1 1 auto;gap:.85rem;padding:.9rem 1rem 1.1rem;background:linear-gradient(180deg,rgba(var(--xq-shadow-rgb,18,7,4),.0),rgba(var(--xq-shadow-rgb,18,7,4),.35))}
.xq-card__title{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;text-align:center;font-size:1.12rem;font-weight:800;letter-spacing:.01em;text-transform:none;text-decoration:none!important;color:var(--xq-accent-hi,#ffd98a)!important;transition:color .2s}
.xq-card__title:hover{color:var(--xq-highlight,#fff1d6)!important}

/* board preview */
.xq-card .xq-card__board{position:relative;margin:0;padding:.85rem .85rem .35rem;cursor:pointer;background:radial-gradient(120% 90% at 50% 0%,rgba(var(--xq-accent-rgb,255,200,97),.16),transparent 70%)}
.xq-card .xq-card__board .xq-grid-board{overflow:hidden;border-radius:10px;box-shadow:0 10px 24px rgba(var(--xq-shadow-rgb,18,7,4),.65),0 0 0 1px rgba(var(--xq-accent-rgb,255,200,97),.38);transition:transform .35s cubic-bezier(.2,.8,.2,1)}
.xq-card:hover .xq-grid-board{transform:scale(1.02)}
.xq-card__cta{position:absolute;z-index:4;top:1.2rem;right:1.2rem;display:grid;place-items:center;width:2.5rem;height:2.5rem;border-radius:50%;font-size:.95rem;color:var(--xq-surface-deep,#1f110c);background:linear-gradient(145deg,var(--xq-accent-hi,#ffd98a),var(--xq-accent-lo,#f0a93e));box-shadow:0 6px 16px rgba(var(--xq-shadow-rgb,18,7,4),.6),0 0 0 3px rgba(var(--xq-accent-rgb,255,200,97),.25);opacity:0;transform:scale(.7);transition:opacity .22s,transform .22s;pointer-events:none}
.xq-card:hover .xq-card__cta,.xq-card:focus-within .xq-card__cta{opacity:1;transform:none}
@media (hover:none){.xq-card__cta{opacity:.92;transform:none}}

/* chips */
.xq-chip{display:inline-flex;align-items:center;gap:.4rem;max-width:100%;padding:.28rem .75rem;border-radius:999px;font-size:.74rem;font-weight:800;letter-spacing:.03em;line-height:1.2;white-space:nowrap;color:var(--xq-accent-hi,#ffd98a);background:rgba(var(--xq-surface-deep-rgb,31,17,12),.82);border:1px solid rgba(var(--xq-accent-rgb,255,200,97),.45);-webkit-backdrop-filter:blur(8px);backdrop-filter:blur(8px)}
.xq-chip--float{position:absolute;z-index:4;top:1.2rem;left:1.2rem}
.xq-chip--muted{font-weight:600;color:rgba(var(--xq-cream-rgb,255,246,228),.75);border-color:rgba(var(--xq-cream-rgb,255,246,228),.18)}
.xq-chip--live{color:var(--xq-highlight,#fff1d6);border-color:rgba(var(--xq-ember-rgb,255,138,76),.7)}
.xq-chip--live .xq-dot{background:var(--xq-ember,#ff8a4c);animation:xq-live 1.4s ease-out infinite}
.xq-chip--red-win{color:var(--xq-cream,#fff6e4);background:linear-gradient(135deg,var(--xq-primary-light,#ee7a5f),var(--xq-crimson,#8a1515));border-color:var(--xq-accent,#ffc861)}
.xq-chip--black-win{color:var(--xq-cream,#fff6e4);background:linear-gradient(135deg,#2b2b33,#0b0c10);border-color:rgba(var(--xq-cream-rgb,255,246,228),.45)}
.xq-chip--draw{color:var(--xq-cream,#fff6e4)}
.xq-dot{display:inline-block;flex:none;width:.6rem;height:.6rem;border-radius:50%;background:var(--xq-accent,#ffc861)}
.xq-dot--red{background:radial-gradient(circle at 35% 30%,var(--xq-primary-light,#ee7a5f),var(--xq-crimson,#8a1515));box-shadow:0 0 0 2px rgba(var(--xq-accent-rgb,255,200,97),.6)}
.xq-dot--black{background:radial-gradient(circle at 35% 30%,#4a4a55,#0b0c10);box-shadow:0 0 0 2px rgba(var(--xq-cream-rgb,255,246,228),.55)}

/* versus row */
.xq-versus{display:grid;grid-template-columns:minmax(0,1fr) auto minmax(0,1fr);align-items:center;gap:.6rem}
.xq-player{display:flex;align-items:center;gap:.45rem;min-width:0}
.xq-player--host{justify-content:flex-end;text-align:right}
.xq-player--guest{justify-content:flex-start;text-align:left}
.xq-player__name{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:1.04rem;font-weight:800}
.xq-player__name.host-title{color:var(--xq-primary-light,#ee7a5f);text-shadow:0 0 10px rgba(var(--xq-primary-light-rgb,238,122,95),.45)}
.xq-player__name.guest-title{color:var(--xq-accent-hi,#ffd98a);text-shadow:0 0 10px rgba(var(--xq-accent-rgb,255,200,97),.3)}
.xq-vs{display:grid;place-items:center;width:2.35rem;height:2.35rem;border-radius:50%;font-size:.7rem;font-weight:900;letter-spacing:.06em;color:var(--xq-surface-deep,#1f110c);background:radial-gradient(circle at 30% 25%,var(--xq-accent-hi,#ffd98a),var(--xq-accent-lo,#f0a93e));box-shadow:0 0 0 3px rgba(var(--xq-accent-rgb,255,200,97),.22),0 6px 14px rgba(var(--xq-shadow-rgb,18,7,4),.55)}
.xq-card__meta{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:.5rem;margin-top:auto}
.xq-turn .red-side{color:var(--xq-primary-light,#ee7a5f)}
.xq-turn .black-side{color:#fff}

/* players */
.xq-player-card__body{align-items:center;text-align:center;gap:.7rem;padding:1.6rem 1.25rem 1.4rem}
.xq-avatar{display:grid;place-items:center;width:5.2rem;height:5.2rem;border-radius:50%;padding:.22rem;background:conic-gradient(from 210deg,var(--xq-accent-lo,#f0a93e),var(--xq-accent-hi,#ffd98a),var(--xq-accent-lo,#f0a93e));box-shadow:0 10px 24px rgba(var(--xq-shadow-rgb,18,7,4),.6),0 0 26px rgba(var(--xq-glow-rgb,255,190,90),.28);transition:transform .3s}
.xq-avatar__inner{display:grid;place-items:center;width:100%;height:100%;border-radius:50%;font-size:1.9rem;color:var(--xq-accent-hi,#ffd98a);background:radial-gradient(circle at 50% 30%,var(--xq-surface-hi,#3e2219),var(--xq-surface-deep,#1f110c))}
.xq-card:hover .xq-avatar{transform:scale(1.07) rotate(-4deg)}
.xq-player-card__name{margin:0;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:1.25rem;font-weight:800;color:var(--xq-accent-hi,#ffd98a)}
.xq-elo{display:inline-flex;align-items:baseline;gap:.5rem;padding:.3rem 1rem;border-radius:999px;background:rgba(var(--xq-accent-rgb,255,200,97),.12);border:1px solid rgba(var(--xq-accent-rgb,255,200,97),.4)}
.xq-elo__label{font-size:.7rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:rgba(var(--xq-cream-rgb,255,246,228),.7)}
.xq-elo__value{font-size:1.35rem;font-weight:900;font-variant-numeric:tabular-nums;color:var(--xq-accent,#ffc861)}
.xq-player-card__cta{width:100%;margin-top:auto;padding-top:.4rem}
.xq-btn{position:relative;display:flex;align-items:center;justify-content:center;gap:.55rem;width:100%;padding:.72rem 1rem;overflow:hidden;border-radius:12px;font-weight:800;letter-spacing:.02em;text-decoration:none!important;color:var(--xq-cream,#fff6e4)!important;border:1px solid rgba(var(--xq-accent-rgb,255,200,97),.65);background:linear-gradient(135deg,var(--xq-primary-light,#ee7a5f),var(--xq-primary,#a8402c) 55%,var(--xq-crimson,#8a1515));box-shadow:0 8px 20px rgba(var(--xq-primary-rgb,168,64,44),.45),inset 0 1px 0 rgba(255,255,255,.25);transition:transform .2s,box-shadow .2s}
.xq-btn::after{content:"";position:absolute;inset:0;background:linear-gradient(110deg,transparent 35%,rgba(255,255,255,.3) 50%,transparent 65%);transform:translateX(-120%);transition:transform .6s}
.xq-btn:hover,.xq-btn:focus-visible{transform:translateY(-2px);box-shadow:0 12px 26px rgba(var(--xq-primary-rgb,168,64,44),.6),0 0 0 3px rgba(var(--xq-accent-rgb,255,200,97),.25)}
.xq-btn:hover::after{transform:translateX(120%)}

/* puzzles */
.xq-puzzle__media{position:relative;display:block;overflow:hidden;margin:.75rem .75rem 0;border-radius:12px;box-shadow:0 8px 20px rgba(var(--xq-shadow-rgb,18,7,4),.6),0 0 0 1px rgba(var(--xq-accent-rgb,255,200,97),.35)}
.xq-puzzle__img{display:block;width:100%;height:auto;transition:transform .45s cubic-bezier(.2,.8,.2,1)}
.xq-card:hover .xq-puzzle__img{transform:scale(1.06)}
.xq-puzzle .xq-card__cta{top:.7rem;right:.7rem}
.xq-puzzle__title{margin:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;text-align:center;font-size:1.02rem;font-weight:700;color:var(--xq-accent-hi,#ffd98a)}
.xq-puzzle__title-link{text-decoration:none!important}
.xq-actions{display:grid;grid-template-columns:repeat(3,1fr);gap:.5rem;margin-top:auto}
.xq-action{display:grid;place-items:center;padding:.55rem 0;border-radius:10px;font-size:1rem;text-decoration:none!important;color:var(--xq-accent-hi,#ffd98a)!important;background:rgba(var(--xq-accent-rgb,255,200,97),.1);border:1px solid rgba(var(--xq-accent-rgb,255,200,97),.35);transition:transform .18s,background .18s,color .18s,box-shadow .18s}
.xq-action:hover,.xq-action:focus-visible{transform:translateY(-2px);color:var(--xq-surface-deep,#1f110c)!important;background:linear-gradient(145deg,var(--xq-accent-hi,#ffd98a),var(--xq-accent-lo,#f0a93e));box-shadow:0 6px 14px rgba(var(--xq-accent-rgb,255,200,97),.3)}

@media (max-width:575.98px){.xq-section-title{font-size:1.3rem}.xq-section-title__icon{width:2.35rem;height:2.35rem}}
@media (prefers-reduced-motion:reduce){.xq-rise,.xq-chip--live .xq-dot{animation:none}.xq-card,.xq-card *,.xq-btn,.xq-btn::after{transition:none!important}.xq-card:hover{transform:none}}
</style>
@endonce

<style>
:root{--green:#dddddd;--bg:#080808;--panel:#0f0f0f;--white:#f3f3f3;--muted:rgba(242,242,245,.62);--border:rgba(242,242,245,.11);--danger:#ff9090;--admin-content:1285px;--admin-gutter:28px}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--white);font-family:Inter,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;font-weight:400}
a{color:inherit;text-decoration:none}
body{padding-top:70px}
.admin-fixed-left{display:flex;align-items:center;gap:12px;min-width:0}
.admin-back{width:42px;height:42px;display:grid;place-items:center;border:1px solid var(--border);border-radius:9px;background:transparent;color:var(--white);font-size:20px;line-height:1;transition:border-color .18s ease,color .18s ease,background .18s ease}
.admin-back:hover{border-color:rgba(220,220,223,.38);color:var(--green);background:rgba(220,220,223,.04)}
.admin-text-brand{font-size:16px;font-weight:650;white-space:nowrap}
.topbar{min-height:70px;display:flex;align-items:center;justify-content:space-between;gap:18px;padding:0 28px;border-bottom:1px solid var(--border);background:rgba(7,7,10,.97);position:fixed;top:0;left:0;right:0;z-index:50}
.brand{font-weight:600}.brand span{color:var(--green)}
.admin-brand{display:flex;align-items:center;gap:10px;min-width:0}
.admin-brand img{width:74px;height:40px;object-fit:contain;object-position:left center;display:block}
.admin-brand span{padding-left:10px;border-left:1px solid var(--border);font-size:13px;letter-spacing:.02em;color:var(--muted)}.top-actions{display:flex;align-items:center;gap:10px}.top-actions small{color:var(--muted)}
.btn,button.btn{min-height:42px;padding:0 15px;border:1px solid var(--border);border-radius:9px;background:var(--panel);color:var(--white);font:inherit;font-size:13px;font-weight:500;display:inline-flex;align-items:center;justify-content:center;gap:8px;cursor:pointer}
.btn:hover{border-color:rgba(220,220,223,.35)}.btn-primary{border-color:var(--green);background:var(--green);color:#0e0e0e}.btn-danger{border-color:rgba(255,144,144,.3);color:var(--danger)}.btn-ghost{background:transparent}
.container{width:min(var(--admin-content),calc(100% - (var(--admin-gutter) * 2)));margin:0 auto;padding:34px 0 70px}.page-head{display:flex;justify-content:space-between;gap:20px;align-items:end;margin-bottom:26px}.eyebrow{color:var(--green);font-size:11px;font-weight:600;letter-spacing:.12em;text-transform:uppercase}
h1{margin:7px 0 0;font-size:clamp(30px,5vw,48px);line-height:1;font-weight:600}h2,h3,strong{font-weight:600}.muted{color:var(--muted)}
.notice,.error-box{margin-bottom:20px;padding:13px 15px;border-radius:12px;font-size:13px;line-height:1.55}.notice{border:1px solid rgba(220,220,223,.22);background:rgba(220,220,223,.07);color:#dddddd}.error-box{border:1px solid rgba(255,102,102,.28);background:rgba(255,102,102,.07);color:#ffb4b4}
.card{border:1px solid var(--border);border-radius:14px;background:var(--panel);overflow:hidden}.form-card{padding:22px}.form-layout{display:grid;grid-template-columns:minmax(0,1.12fr) minmax(460px,.88fr);gap:22px;align-items:start}.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}.field{display:grid;gap:7px}.field-full{grid-column:1/-1}.field label{font-size:13px;font-weight:500}.field .help{margin:0;color:var(--muted);font-size:11px;line-height:1.5}
input,textarea,select{width:100%;border:1px solid var(--border);border-radius:11px;background:#0b0b0b;color:var(--white);outline:none;font:inherit;font-weight:400}input,select{min-height:46px;padding:0 13px}textarea{min-height:140px;padding:12px 13px;resize:vertical;line-height:1.55}
input:focus,textarea:focus,select:focus{border-color:rgba(220,220,223,.55);box-shadow:0 0 0 3px rgba(220,220,223,.07)}
.checkbox{min-height:46px;display:flex;align-items:center;gap:10px;padding:0 13px;border:1px solid var(--border);border-radius:11px;background:#0b0b0b}.checkbox input{width:18px;height:18px;min-height:auto}.form-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:22px}

/* Taguri */
.tag-editor{display:grid;gap:10px;padding:12px;border:1px solid var(--border);border-radius:12px;background:#0b0b0b}.tag-list{display:flex;flex-wrap:wrap;gap:8px;min-height:32px}.tag-chip{display:inline-flex;align-items:center;gap:7px;min-height:30px;padding:0 10px;border:1px solid rgba(220,220,223,.24);border-radius:999px;background:rgba(220,220,223,.06);color:#dddddd;font-size:12px}.tag-chip button{width:18px;height:18px;padding:0;border:0;background:transparent;color:inherit;cursor:pointer}
.tag-add-row{display:grid;grid-template-columns:1fr auto;gap:8px}.tag-add-row input{min-width:0}.tag-count{font-size:11px;color:var(--muted)}

/* Imagini și video */
.media-title{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;margin-bottom:12px}.media-title p{margin:3px 0 0;color:var(--muted);font-size:11px;line-height:1.45}.upload-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.media-slot{min-width:0;border:1px solid var(--border);border-radius:16px;overflow:hidden;background:#0b0b0b;display:grid;grid-template-columns:1fr 1fr}.media-slot:not(.has-media){position:relative;min-height:250px;border-style:dashed;display:block}.media-slot:not(.has-media) input[type=file]{position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer;z-index:5}
.slot-empty{min-height:250px;display:grid;place-items:center;text-align:center;padding:20px;color:var(--muted);font-size:13px;line-height:1.5}.slot-empty strong{display:block;margin-bottom:6px;color:var(--white);font-size:15px;font-weight:500}
.slot-preview{grid-column:1/-1;aspect-ratio:16/10;overflow:hidden;background:#040404;position:relative}.slot-preview img,.slot-preview video,.preview-media img,.preview-media video,.crop-stage img,.crop-stage video{width:100%;height:100%;display:block;object-fit:var(--fit,contain);object-position:center;transform:translate(calc(50% - var(--crop-x,50%)),calc(50% - var(--crop-y,50%))) rotate(var(--rotation,0deg)) scale(var(--zoom,1));transform-origin:center}
.primary-wrap,.delete-wrap{display:flex;align-items:center;gap:7px;min-height:44px;padding:0 12px;border-top:1px solid var(--border);font-size:12px;color:var(--muted)}.delete-wrap{justify-content:flex-end}.primary-wrap input,.delete-wrap input{width:16px;height:16px;min-height:auto;margin:0}.primary-wrap:has(input:checked){color:var(--green)}
.slot-actions{grid-column:1/-1;display:flex;padding:10px;border-top:1px solid var(--border);background:#101010}.slot-actions button{width:100%;min-height:40px;border:1px solid rgba(242,242,245,.14);border-radius:10px;background:#0b0b0b;color:var(--white);font:inherit;font-size:12px;font-weight:500;cursor:pointer}.slot-actions button:hover{border-color:rgba(220,220,223,.35);color:var(--green)}

/* Previzualizare */
.preview-panel{position:sticky;top:92px;display:grid;gap:16px}.preview-box{border:1px solid var(--border);border-radius:18px;padding:16px;background:var(--panel)}.preview-box h3{margin:0 0 6px;font-size:14px;font-weight:500}.preview-box>p{margin:0 0 14px;color:var(--muted);font-size:11px}
.preview-small{overflow:hidden;border-radius:16px;background:#efefef;color:#121212}.preview-small .preview-media{aspect-ratio:4/3}.preview-media{overflow:hidden;position:relative;background:#010101}.preview-placeholder{height:100%;display:grid;place-items:center;text-align:center;padding:14px;color:rgba(255,255,255,.48);font-size:12px}.preview-body{padding:15px}.preview-kicker{font-size:10px;font-weight:500;text-transform:uppercase;letter-spacing:.06em;opacity:.58}.preview-title{margin:5px 0 14px;font-size:20px;line-height:1.08;font-weight:600}.preview-link{font-size:11px;font-weight:500}

/* Previzualizare modal */
.site-modal-preview{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(280px,.7fr);min-height:520px;overflow:hidden;border:1px solid rgba(242,242,245,.12);border-radius:16px;background:#040404}
.site-modal-left{display:grid;grid-template-rows:minmax(0,1fr) auto;min-width:0;background:#010101}.site-modal-main{position:relative;min-height:410px;overflow:hidden;display:grid;place-items:center}.site-modal-main img,.site-modal-main video{width:100%;height:100%;object-fit:var(--fit,contain);object-position:center;transform:translate(calc(50% - var(--crop-x,50%)),calc(50% - var(--crop-y,50%))) rotate(var(--rotation,0deg)) scale(var(--zoom,1));transform-origin:center;background:#010101}.site-modal-thumbs{min-height:86px;display:flex;gap:9px;align-items:center;padding:10px 12px 12px;background:#040404;overflow-x:auto}
.site-thumb{flex:0 0 78px;height:60px;border:1px solid rgba(255,255,255,.12);border-radius:8px;overflow:hidden;background:#0b0b0b;cursor:pointer;padding:0}.site-thumb.active{border-color:var(--green)}.site-thumb img,.site-thumb video{width:100%;height:100%;object-fit:cover;display:block}
.site-modal-side{padding:28px 25px 22px;display:flex;flex-direction:column;min-width:0;background:#080808}.site-modal-category{color:var(--green);font-size:13px;font-weight:600;margin-bottom:20px}.site-modal-title{margin:0 0 20px;font-size:clamp(30px,3vw,42px);line-height:1.04;font-weight:600}.site-modal-description{margin:0 0 20px;color:rgba(242,242,245,.78);line-height:1.6;font-size:15px}.site-modal-tags{display:flex;flex-wrap:wrap;gap:7px;margin-bottom:22px}.site-modal-tag{padding:5px 9px;border:1px solid rgba(220,220,223,.22);border-radius:999px;color:rgba(242,242,245,.72);background:rgba(220,220,223,.035);font-size:11px}.site-modal-cta{margin-top:auto;padding-top:20px;border-top:1px solid rgba(242,242,245,.12);color:var(--green);font-size:14px;font-weight:600;line-height:1.35}

/* Ajustarea imaginilor */
.crop-modal{position:fixed;inset:0;background:rgba(0,0,3,.82);display:none;place-items:center;padding:18px;z-index:100}.crop-modal.open{display:grid}.crop-box{width:min(780px,100%);border:1px solid var(--border);border-radius:20px;background:#0f0f0f;padding:18px}.crop-head{display:flex;justify-content:space-between;gap:12px;align-items:center;margin-bottom:14px}.crop-head h3{margin:0;font-weight:500}
.crop-stage{width:min(600px,100%);aspect-ratio:4/3;margin:0 auto;background:#040404;overflow:hidden;border-radius:14px;position:relative;touch-action:none;cursor:grab}.crop-stage:active{cursor:grabbing}.crop-stage img,.crop-stage video{pointer-events:none;user-select:none}.crop-tip{text-align:center;color:var(--muted);font-size:11px;margin:10px 0 0}.crop-controls{display:grid;gap:12px;margin-top:16px}
.fit-switch{display:grid;grid-template-columns:1fr 1fr;gap:8px}.fit-switch button{min-height:40px;border:1px solid var(--border);border-radius:10px;background:#0b0b0b;color:var(--white);font:inherit;font-weight:400;cursor:pointer}.fit-switch button.active{border-color:var(--green);color:var(--green)}
.slider-row{display:grid;grid-template-columns:80px 1fr 70px;gap:10px;align-items:center}.slider-row input{min-height:auto}.crop-foot{display:flex;justify-content:space-between;gap:8px;margin-top:16px}
.danger-zone{margin-top:24px;padding:18px;border:1px solid rgba(255,102,102,.2);border-radius:16px;background:rgba(255,102,102,.035)}

@media(max-width:1100px){.form-layout{grid-template-columns:1fr}.preview-panel{position:static}}
@media(max-width:850px){.site-modal-preview{grid-template-columns:1fr}.site-modal-side{min-height:340px}.upload-grid{grid-template-columns:1fr}}
@media(max-width:700px){.topbar{padding:0 16px}.page-head{align-items:stretch;flex-direction:column}.form-grid{grid-template-columns:1fr}.field-full{grid-column:auto}}
@media(max-width:480px){.tag-add-row{grid-template-columns:1fr}}

/* Se ascunde inputul după selectarea fișierului. */
.media-slot.has-media > input[type="file"]{
  position:absolute!important;
  width:1px!important;
  height:1px!important;
  opacity:0!important;
  pointer-events:none!important;
  overflow:hidden!important;
}

/* Controale pentru media nouă. */
.new-delete-wrap button{
  border:0;
  padding:0;
  background:transparent;
  color:var(--muted);
  font:inherit;
  font-size:12px;
  cursor:pointer;
}
.new-delete-wrap button:hover{color:var(--danger)}
.new-primary-wrap,.new-delete-wrap{border-top:1px solid var(--border)}


/* Ajustarea imaginilor: poziție, zoom și rotire. */
.slot-preview img,.slot-preview video,
.preview-media img,.preview-media video,
.crop-stage img,.crop-stage video,
.site-modal-main img,.site-modal-main video{
  object-position:center!important;
  transform:
    translate(
      calc(50% - var(--crop-x,50%)),
      calc(50% - var(--crop-y,50%))
    )
    rotate(var(--rotation,0deg))
    scale(var(--zoom,1))!important;
  transform-origin:center!important;
}

/* Modalul din admin are același raport ca modalul public. */
.site-modal-main{aspect-ratio:4/3;min-height:0}
.site-modal-main img,.site-modal-main video{object-fit:var(--fit,contain)!important}

/* Lista proiectelor */
.toolbar{
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:14px;
  margin-bottom:16px;
  flex-wrap:wrap;
}

.toolbar form{
  display:flex;
  gap:8px;
  flex-wrap:wrap;
  align-items:center;
}

.search{
  width:min(360px,100%);
}

.table-wrap{
  overflow-x:auto;
}

.table-wrap table{
  width:100%;
  border-collapse:collapse;
  table-layout:auto;
  min-width:860px;
}

.table-wrap thead{
  background:#101010;
}

.table-wrap th,
.table-wrap td{
  padding:14px 16px;
  border-bottom:1px solid var(--border);
  text-align:left;
  vertical-align:middle;
}

.table-wrap th{
  color:rgba(242,242,245,.52);
  font-size:11px;
  font-weight:500;
  text-transform:uppercase;
  letter-spacing:.06em;
  white-space:nowrap;
}

.table-wrap td{
  font-size:13px;
}

.table-wrap tr:last-child td{
  border-bottom:0;
}

.table-media{
  width:86px;
  height:68px;
  border-radius:10px;
  overflow:hidden;
  background:#010101;
  flex:none;
}

.table-media img,
.table-media video{
  width:100%;
  height:100%;
  display:block;
  object-fit:cover;
  object-position:center;
  transform:none !important;
}

.no-thumb{
  width:86px;
  height:68px;
  display:grid;
  place-items:center;
  border-radius:10px;
  background:#090909;
  color:rgba(242,242,245,.3);
  font-size:11px;
  text-align:center;
}

.title-cell{
  max-width:360px;
}

.title-cell strong{
  display:block;
  margin-bottom:4px;
  font-size:14px;
  font-weight:500;
}

.title-cell span{
  display:block;
  color:var(--muted);
  font-size:12px;
  line-height:1.45;
  max-width:340px;
  white-space:nowrap;
  overflow:hidden;
  text-overflow:ellipsis;
}

.badge{
  display:inline-flex;
  align-items:center;
  min-height:28px;
  padding:0 9px;
  border:1px solid var(--border);
  border-radius:999px;
  color:var(--muted);
  font-size:11px;
  font-weight:500;
  white-space:nowrap;
}

.badge-green{
  border-color:rgba(220,220,223,.25);
  background:rgba(220,220,223,.07);
  color:#dddddd;
}

.row-actions{
  display:flex;
  gap:7px;
  flex-wrap:wrap;
}

.row-actions .btn{
  min-height:35px;
  padding:0 10px;
  font-size:12px;
}

.empty{
  padding:54px 20px;
  text-align:center;
  color:var(--muted);
}

@media(max-width:700px){
  .toolbar{
    align-items:stretch;
  }

  .toolbar form{
    width:100%;
  }

  .search{
    width:100%;
  }
}


.crop-save-note{
  margin:0;
  color:var(--muted);
  font-size:11px;
  line-height:1.45;
}

.crop-foot{
  align-items:center;
  flex-wrap:wrap;
}

.crop-foot-actions{
  margin-left:auto;
  display:flex;
  gap:8px;
  flex-wrap:wrap;
}


/* =========================================================
   FIX MODAL AJUSTARE — BUTOANELE DE SALVARE RĂMÂN VIZIBILE
   ========================================================= */

.crop-modal{
  padding:12px !important;
  overflow:hidden !important;
}

.crop-box{
  width:min(820px,100%) !important;
  max-height:calc(100vh - 24px) !important;
  overflow-y:auto !important;
  overflow-x:hidden !important;
  scrollbar-width:none !important;
  padding:16px !important;
}

.crop-box::-webkit-scrollbar{
  width:0 !important;
  height:0 !important;
  display:none !important;
}

/* micșorăm puțin zona media ca să încapă și controalele */
.crop-stage{
  width:min(600px,100%) !important;
  height:min(52vh,430px) !important;
  aspect-ratio:auto !important;
}

/* controalele rămân compacte */
.crop-controls{
  gap:10px !important;
  margin-top:12px !important;
}

.slider-row{
  min-height:34px;
}

/* footer-ul cu salvare rămâne permanent vizibil */
.crop-foot{
  position:sticky !important;
  bottom:-16px !important;
  z-index:20 !important;
  margin-top:14px !important;
  padding:12px 0 16px !important;
  background:
    linear-gradient(
      to bottom,
      rgba(14,14,17,0),
      #0f0f0f 18%,
      #0f0f0f 100%
    ) !important;
}

.crop-save-note{
  flex:1 1 260px;
}

.crop-foot-actions{
  flex:0 0 auto;
}

/* pe laptopuri cu înălțime mică */
@media (max-height:780px){
  .crop-stage{
    height:min(46vh,350px) !important;
  }

  .crop-tip{
    margin-top:7px !important;
  }

  .crop-controls{
    gap:8px !important;
    margin-top:9px !important;
  }

  .fit-switch button{
    min-height:36px !important;
  }

  .slider-row{
    min-height:30px;
  }
}

/* pe telefon */
@media (max-width:700px){
  .crop-modal{
    padding:6px !important;
  }

  .crop-box{
    max-height:calc(100vh - 12px) !important;
    padding:12px !important;
  }

  .crop-stage{
    height:min(45vh,340px) !important;
  }

  .crop-foot{
    bottom:-12px !important;
  }

  .crop-foot-actions{
    width:100%;
  }

  .crop-foot-actions .btn{
    flex:1;
  }
}


/* Schimbarea fișierului în același slot. */
.replace-wrap{
  min-height:44px;
  display:flex;
  align-items:center;
  justify-content:flex-end;
  padding:0 12px;
  border-top:1px solid var(--border);
  color:var(--green);
  font-size:12px;
  cursor:pointer;
}
.replace-wrap input{display:none}
.replace-wrap:hover{color:var(--white)}


.drag-handle{cursor:grab;color:var(--muted);font-size:20px;user-select:none}.table-wrap tr.dragging{opacity:.45}.file-label{margin-top:5px!important;font-size:10px!important;color:rgba(220,220,223,.62)!important}

/* Bara admin este identică în toate paginile. */
.admin-fixed-bar{min-height:78px;padding:0 30px;position:fixed;top:0;left:0;right:0;z-index:80;background:rgba(7,7,10,.985);backdrop-filter:blur(10px)}
.admin-fixed-left{display:flex;align-items:center;gap:16px;min-width:0}
.admin-text-brand{font-size:18px;font-weight:650;letter-spacing:-.02em;white-space:nowrap}
.admin-text-brand span{color:var(--green)}
.admin-back{width:44px;height:44px;display:grid;place-items:center;border:1px solid var(--border);border-radius:11px;color:var(--white);font-size:21px;line-height:1;background:transparent;transition:border-color .18s ease,color .18s ease,background .18s ease}
.admin-back:hover,.admin-back:focus-visible{border-color:rgba(220,220,223,.4);color:var(--green);background:rgba(220,220,223,.04);outline:none}
.admin-fixed-bar .top-actions{margin-left:auto}
.admin-fixed-bar .btn{min-height:46px;padding:0 18px;border-radius:11px;font-weight:600}
@media(max-width:700px){.admin-fixed-bar{padding:0 14px;min-height:68px}.admin-fixed-left{gap:9px}.admin-text-brand{font-size:16px}.admin-back{width:40px;height:40px}.admin-fixed-bar .top-actions{gap:7px}.admin-fixed-bar .btn{min-height:40px;padding:0 11px;font-size:12px}.admin-fixed-bar .top-actions .btn:first-child{display:none}}

/* Săgeata paginilor interne stă sub meniul fix, separat de bara principală. */
.admin-fixed-bar .admin-back{position:fixed;top:92px;left:30px;z-index:79;display:flex;align-items:center;justify-content:center;padding:0;line-height:1}
.admin-fixed-bar .admin-back{font-size:0}
.admin-fixed-bar .admin-back::before{content:"←";display:block;font-size:21px;line-height:1;transform:translateY(-2.5px)}
.admin-fixed-bar:has(.admin-back) + .container{padding-top:72px}
@media(max-width:700px){
  .admin-fixed-bar .admin-back{top:80px;left:14px}
  .admin-fixed-bar:has(.admin-back) + .container{padding-top:68px}
}

/* v76 - încărcare media prin click sau drag & drop, fără texte suplimentare */
.admin-file-drop{transition:border-color .16s ease,box-shadow .16s ease,background .16s ease}
.admin-file-drop.is-drag-over{border-color:rgba(220,220,223,.75)!important;box-shadow:0 0 0 3px rgba(220,220,223,.08)!important;background:rgba(220,220,223,.025)!important}
.media-delete-btn{color:var(--danger)!important}
/* ALD silver finish; status colors retain their meaning. */
.btn-primary{background:linear-gradient(112deg,#a1a1a1,#f5f5f5 43%,#b4b4b4 65%,#dedede)!important;color:#141414!important;border-color:#ddd!important}
.admin-fixed-bar{border-bottom:1px solid #666}
</style>

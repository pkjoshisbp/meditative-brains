<style>
.mf-collections{color:#20392f}.mf-collections .eyebrow{font-size:.77rem;letter-spacing:.14em;text-transform:uppercase;font-weight:800;color:#447464}.mf-collections a{text-underline-offset:4px}
.mf-collections .mf-hero{position:relative;overflow:hidden;color:#fff;border-radius:26px;padding:clamp(30px,5vw,76px);background:radial-gradient(ellipse at 85% 12%,#5f9e8677,transparent 42%),linear-gradient(120deg,#102e35,#19564d 58%,#21755d);min-height:295px;isolation:isolate}
.mf-collections .mf-hero:after{content:"";position:absolute;right:-90px;top:-130px;width:460px;height:460px;border:1px solid #ffffff40;border-radius:50%;box-shadow:0 0 0 65px #ffffff0b,0 0 0 130px #ffffff09;z-index:-1;pointer-events:none}
.mf-collections .mf-hero h1{font-size:clamp(2.2rem,5.2vw,4.7rem);line-height:1.1;letter-spacing:-.045em;max-width:850px}.mf-collections .mf-hero p{max-width:760px;color:#e4f1e9;font-size:1.12rem}.mf-collections .mf-hero .eyebrow{color:#bcebd6}
.mf-collections .mf-action{background:#f8d894;color:#23372e;border-radius:12px;padding:13px 20px;font-weight:800;display:inline-block;text-decoration:none;border:0}.mf-collections .mf-action:hover{background:#ffe7b5;color:#20382e}
.mf-collections .mf-outline{border:1px solid #d8e9df;padding:12px 18px;border-radius:12px;display:inline-block;text-decoration:none;font-weight:700;color:#1c584b;background:white}
.mf-collections .mf-card{border:1px solid #dce8e0;box-shadow:0 12px 40px #183a2c0d;border-radius:21px;padding:26px;background:#fff;height:100%;transition:transform .25s,box-shadow .25s;display:flex;flex-direction:column}.mf-collections .mf-card:hover{transform:translateY(-4px);box-shadow:0 20px 42px #183a2c18}
.mf-collections .mf-cover{height:155px;position:relative;border-radius:15px;background:linear-gradient(125deg,var(--tint,#1b7666),#102d3d);color:white;display:flex;align-items:end;padding:20px;overflow:hidden;margin-bottom:20px}.mf-collections .mf-cover:after{content:"";position:absolute;width:200px;height:200px;border:1px solid #ffffff44;border-radius:50%;right:-70px;top:-75px;box-shadow:0 0 0 28px #ffffff0c,0 0 0 56px #ffffff0c}.mf-collections .mf-cover span{position:relative;z-index:1;max-width:75%;font-weight:800;font-size:1.1rem}
.mf-collections .mf-card h2{font-size:1.5rem}.mf-collections .mf-card p{color:#50645d}.mf-collections .mf-card ul{line-height:1.65;padding-left:1.3rem}.mf-collections .mf-card li{margin-bottom:6px}
.mf-collections .mf-section{margin-top:52px;margin-bottom:52px}.mf-collections .mf-panel{background:#e9f3ed;border-radius:23px;padding:clamp(24px,4vw,46px)}.mf-collections .mf-dark{background:linear-gradient(130deg,#172e34,#164f48);color:white}.mf-collections .mf-dark p{color:#d5e9df}
.mf-collections .mf-pill{border:1px solid #d5e5dc;background:#f2f8f3;border-radius:40px;padding:7px 13px;display:inline-block;font-size:.84rem;font-weight:700;margin:0 7px 8px 0}
.mf-collections .mf-preview{padding:22px;background:#fff;border:1px solid #d9e6dc;border-radius:18px}.mf-collections audio{width:100%}
.mf-collections .edition-select{max-width:370px}.mf-collections .chapter-list{counter-reset:chapter;list-style:none;padding:0}.mf-collections .chapter-list li{counter-increment:chapter;display:flex;align-items:center;gap:14px;padding:15px;border-bottom:1px solid #e1eae3;background:#fff}.mf-collections .chapter-list li:before{content:counter(chapter,decimal-leading-zero);color:#138064;font-weight:800;font-size:.9rem}
.mf-collections .mf-slides{position:relative;min-height:300px}.mf-collections .mf-slide{display:none}.mf-collections .mf-slide.active{display:block;animation:mfAppear .5s ease}.mf-collections .mf-dots{display:flex;gap:9px;margin-top:22px}.mf-collections .mf-dots button{width:28px;height:6px;border:0;border-radius:9px;background:#ffffff70}.mf-collections .mf-dots button.active{background:#f6cf80;width:49px}
@keyframes mfAppear{from{opacity:.4;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}@media(prefers-reduced-motion:reduce){.mf-collections *{animation:none!important;transition:none!important}}
@media(max-width:575px){.mf-collections .mf-hero{border-radius:16px;min-height:0}.mf-collections .mf-card{padding:19px}.mf-collections .mf-cover{height:130px}}

.mf-collections .mf-image-slider{position:relative;border-radius:22px;overflow:hidden;background:#103b43;box-shadow:0 20px 50px #0b304027;margin-bottom:42px}
.mf-collections .mf-image-slide{display:none;position:relative;aspect-ratio:1672/941}.mf-collections .mf-image-slide.active{display:block;animation:mfAppear .5s ease}
.mf-collections .mf-image-slide img{width:100%;height:100%;object-fit:cover;display:block}
.mf-collections .mf-image-slide>a{display:block;width:100%;height:100%}
.mf-collections .mf-image-controls{position:absolute;bottom:13px;right:16px;display:flex;gap:8px;z-index:2}
.mf-collections .mf-image-controls button{width:12px;height:12px;border-radius:100%;border:1px solid white;background:#ffffff85;cursor:pointer;padding:0}
.mf-collections .mf-image-controls button.active{background:#ffdb76;width:30px;border-radius:8px}
@media(max-width:575px){.mf-collections .mf-image-slider{border-radius:12px}.mf-collections .mf-image-controls{bottom:6px;right:8px;gap:5px}.mf-collections .mf-image-controls button{width:9px;height:9px}}

/* Photo-backed title cards replace obsolete decorative gradient shapes. */
.mf-collections .mf-cover{position:relative;aspect-ratio:4/3;height:auto;min-height:0;overflow:hidden;display:block;padding:0;background:#243e40;margin-bottom:20px}
.mf-collections .mf-cover::after{content:none!important;display:none!important;box-shadow:none!important}
.mf-collections .mf-cover::before{content:"";position:absolute;inset:0;z-index:1;background:linear-gradient(0deg,rgba(9,26,29,.88),rgba(9,26,29,.05) 80%);pointer-events:none}
.mf-collections .mf-cover>img{display:block;width:100%;height:100%;object-fit:cover;position:absolute;inset:0;transition:transform .4s ease}
.mf-collections .mf-card:hover .mf-cover>img{transform:scale(1.035)}
.mf-collections .mf-cover>span{position:absolute;z-index:2;left:20px;right:18px;bottom:17px;max-width:none;color:#fff;font-size:clamp(1.05rem,1.7vw,1.4rem);line-height:1.2;letter-spacing:-.015em;text-shadow:0 1px 8px #0008}
@media(prefers-reduced-motion:reduce){.mf-collections .mf-cover>img{transition:none!important}}

/* Bundle contrast fix: storefront heading rules were overriding white text in dark panels. */
.mf-collections #complete-bundle.mf-dark .col-lg-7,
.mf-collections #complete-bundle.mf-dark .col-lg-7 h2,
.mf-collections #complete-bundle.mf-dark .col-lg-7 li{color:#fff!important}
.mf-collections #complete-bundle.mf-dark .col-lg-7 p{color:#e1ede8!important}
.mf-collections #complete-bundle.mf-dark .col-lg-7 .eyebrow{color:#bcebd6!important}
.mf-collections #complete-bundle .mf-preview,.mf-collections #complete-bundle .mf-preview h3{color:#18322e!important}

/* Purchase box in dark bundle: ensure savings and owned-book notes stay dark on white. */
.mf-collections #complete-bundle .mf-preview p,
.mf-collections #complete-bundle.mf-dark .mf-preview p,
.mf-collections #complete-bundle .mf-preview .small{color:#344c43!important;opacity:1!important}
.mf-collections #complete-bundle .mf-preview del{color:#59655f!important}

/* 4:3 source artwork; display complete image and avoid facial cropping. */
.mf-collections #collection-titles .mf-cover{aspect-ratio:4/3!important;height:auto!important;min-height:0!important}
.mf-collections #collection-titles .mf-cover>img{object-fit:contain!important;object-position:center!important;transform:none!important}
.mf-collections #collection-titles .mf-card:hover .mf-cover>img{transform:none!important}

/* Collection hero: use an actual collection photo beside slide text, not an empty ornament. */
.mf-collections .mf-hero-with-image{border-radius:0;background:#113c37;min-height:500px}
.mf-collections .mf-hero-with-image:after{display:none}
.mf-collections .mf-hero-photo{position:absolute;inset:0 0 0 auto;width:44%;z-index:-1;pointer-events:none}
.mf-collections .mf-hero-photo img{width:100%;height:100%;display:block;object-fit:cover;object-position:center}
.mf-collections .mf-hero-photo:after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,#113c37 0%,#113c37b0 24%,#113c3705 100%)}
.mf-collections .mf-hero-with-image .mf-slides,.mf-collections .mf-hero-with-image>.d-flex,.mf-collections .mf-hero-with-image .mf-dots{position:relative;z-index:1;max-width:66%}
.mf-collections .mf-hero-with-image h1{font-size:clamp(2rem,4vw,4rem)}
@media(max-width:850px){.mf-collections .mf-hero-with-image{min-height:0}.mf-collections .mf-hero-photo{width:100%;opacity:.32}.mf-collections .mf-hero-photo:after{background:#113c37a8}.mf-collections .mf-hero-with-image .mf-slides,.mf-collections .mf-hero-with-image>.d-flex,.mf-collections .mf-hero-with-image .mf-dots{max-width:100%}}
/* Mobile conversion: bundle appears before the lengthy title list, and buttons fit narrow screens. */
@media(max-width:575px){
 .mf-collections .mf-section{margin-top:28px;margin-bottom:28px}
 .mf-collections .mf-hero{padding:24px 20px}
 .mf-collections .mf-hero h1{font-size:clamp(1.9rem,8vw,2.65rem)}
 .mf-collections .mf-action,.mf-collections .mf-outline{max-width:100%;text-align:center}
 .mf-collections #complete-bundle .mf-action,.mf-collections #complete-bundle .btn-success{width:100%}
 .mf-collections .mf-card .mf-outline{display:block}
 .mf-collections .mf-image-slider{margin-bottom:24px}
 .mf-collections .mf-panel{padding:22px 18px}
}
.mf-collections #complete-bundle,.mf-collections #collection-titles{scroll-margin-top:85px}
</style>

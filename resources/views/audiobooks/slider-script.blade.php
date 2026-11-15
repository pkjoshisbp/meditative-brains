<script>
(()=>{document.querySelectorAll('[data-mf-slider]').forEach(root=>{
 const slides=[...root.querySelectorAll('.mf-image-slide')];const dots=[...root.querySelectorAll('.mf-image-controls button')];if(slides.length<2)return;
 let current=0;let timer;const show=i=>{current=(i+slides.length)%slides.length;slides.forEach((s,j)=>s.classList.toggle('active',j===current));dots.forEach((d,j)=>{d.classList.toggle('active',j===current);d.setAttribute('aria-pressed',String(j===current))})};
 const start=()=>{clearInterval(timer);if(!matchMedia('(prefers-reduced-motion: reduce)').matches)timer=setInterval(()=>{if(!document.hidden)show(current+1)},7000)};
 dots.forEach((d,i)=>d.addEventListener('click',()=>{show(i);start()}));root.addEventListener('mouseenter',()=>clearInterval(timer));root.addEventListener('mouseleave',start);root.addEventListener('focusin',()=>clearInterval(timer));root.addEventListener('focusout',start);start();
});})();
</script>
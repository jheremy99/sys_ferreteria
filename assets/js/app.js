(function(){
  const b=document.body, KEY='ferre_sb';
  try{ if(localStorage.getItem(KEY)==='1' && innerWidth>991) b.classList.add('sb-collapsed'); }catch(e){}
  document.querySelectorAll('[data-sb-toggle]').forEach(btn=>btn.addEventListener('click',()=>{
    if(innerWidth>991){ b.classList.toggle('sb-collapsed'); try{localStorage.setItem(KEY,b.classList.contains('sb-collapsed')?'1':'0')}catch(e){} }
    else b.classList.toggle('sb-open');
  }));
  document.querySelectorAll('.sb-backdrop').forEach(x=>x.addEventListener('click',()=>b.classList.remove('sb-open')));
})();

/* Modo oscuro */
(function(){const b=document.getElementById('btnTema');if(!b)return;const h=document.documentElement;
 const ico=()=>b.innerHTML='<i class="bi '+(h.getAttribute('data-bs-theme')==='dark'?'bi-sun':'bi-moon-stars')+'"></i>';ico();
 b.addEventListener('click',()=>{const d=h.getAttribute('data-bs-theme')!=='dark';d?h.setAttribute('data-bs-theme','dark'):h.removeAttribute('data-bs-theme');
  try{localStorage.setItem('tema',d?'dark':'light')}catch(e){}ico();});})();

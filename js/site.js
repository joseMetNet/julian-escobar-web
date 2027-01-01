(function(){
  // menú móvil
  var btn=document.querySelector('.menu-btn'),nav=document.getElementById('nav');
  if(btn&&nav){
    btn.addEventListener('click',function(){var o=nav.classList.toggle('open');btn.setAttribute('aria-expanded',o?'true':'false');});
    nav.addEventListener('click',function(e){if(e.target.tagName==='A'){nav.classList.remove('open');btn.setAttribute('aria-expanded','false');}});
  }
  // filtros del portafolio
  var chips=document.querySelectorAll('.chip'),films=document.querySelectorAll('.film');
  chips.forEach(function(c){c.addEventListener('click',function(){
    chips.forEach(function(x){x.setAttribute('aria-pressed','false');});
    c.setAttribute('aria-pressed','true');
    var f=c.getAttribute('data-f');
    films.forEach(function(el){el.classList.toggle('hide',f!=='todo'&&el.getAttribute('data-cat').indexOf(f)<0);});
    if(window.__rail)window.__rail();
  });});
  // carrusel horizontal del portafolio
  var rail=document.querySelector('.films'),dots=document.querySelector('.dots'),cnt=document.querySelector('.count'),nbs=document.querySelectorAll('.rail-btn');
  if(rail&&dots){
    var vis=[];
    var pad=function(n){return(n<10?'0':'')+n;};
    var idx=function(){var l=rail.getBoundingClientRect().left+parseFloat(getComputedStyle(rail).paddingLeft),b=0,bd=1e9;vis.forEach(function(el,i){var d=Math.abs(el.getBoundingClientRect().left-l);if(d<bd){bd=d;b=i;}});return b;};
    var rnav=document.querySelector('.rail-nav');var upd=function(){var fit=rail.scrollWidth<=rail.clientWidth+4;if(rnav)rnav.style.visibility=fit?'hidden':'';var i=idx(),end=rail.scrollLeft+rail.clientWidth>=rail.scrollWidth-4;if(end&&!fit)i=vis.length-1;
      Array.prototype.forEach.call(dots.children,function(d,k){d.classList.toggle('on',k===i);});
      if(cnt)cnt.textContent=pad(i+1)+' / '+pad(vis.length);
      if(nbs[0])nbs[0].disabled=rail.scrollLeft<4;if(nbs[1])nbs[1].disabled=end;};
    window.__rail=function(){vis=Array.prototype.filter.call(films,function(el){return!el.classList.contains('hide');});
      dots.innerHTML='';vis.forEach(function(){dots.appendChild(document.createElement('span'));});
      rail.scrollTo({left:0,behavior:'auto'});upd();};
    var t;rail.addEventListener('scroll',function(){clearTimeout(t);t=setTimeout(upd,60);},{passive:true});
    window.addEventListener('resize',upd);
    nbs.forEach(function(b){b.addEventListener('click',function(){var i=idx()+parseInt(b.getAttribute('data-dir'),10);i=Math.max(0,Math.min(vis.length-1,i));
      rail.scrollTo({left:rail.scrollLeft+vis[i].getBoundingClientRect().left-vis[idx()].getBoundingClientRect().left,behavior:'smooth'});});});
    window.__rail();
  }
  // servicios: video de fondo y aparición suave al llegar
  var ss=document.querySelector('.svc-sec'),sv=ss&&ss.querySelector('.svc-bg');
  if(ss){
    var start=function(){if(sv&&!sv.src){sv.src=sv.getAttribute('data-src');sv.playbackRate=.8;}if(sv)sv.play().catch(function(){});};
    if('IntersectionObserver' in window){
      new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){ss.classList.add('in');start();}else if(sv&&sv.src){sv.pause();}});},{threshold:.2}).observe(ss);
    }else{ss.classList.add('in');start();}
  }
  // playlists de SoundCloud: cargan al acercarse
  var ifr=document.querySelectorAll('.pl-player iframe[data-src]');
  var ld=function(f){if(!f.src)f.src=f.getAttribute('data-src');};
  if('IntersectionObserver' in window){var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){ld(e.target);io.unobserve(e.target);}});},{rootMargin:'400px'});ifr.forEach(function(f){io.observe(f);});}
  else ifr.forEach(ld);
  // videos: cargar solo al dar play
  document.querySelectorAll('.film .play[data-src]').forEach(function(b){b.addEventListener('click',function(){
    document.querySelectorAll('.film video').forEach(function(v){v.pause();});
    var m=b.parentNode,v=document.createElement('video');
    v.src=b.getAttribute('data-src');v.controls=true;v.autoplay=true;v.playsInline=true;
    v.setAttribute('poster',b.getAttribute('data-poster'));
    v.setAttribute('aria-label',b.getAttribute('aria-label'));
    m.innerHTML='';m.appendChild(v);v.play().catch(function(){});
  });});
  // botón showreel: lleva al portafolio y reproduce el primero
  var sr=document.getElementById('ver-showreel');
  if(sr){sr.addEventListener('click',function(e){var p=document.querySelector('.film .play[data-src]');if(p){e.preventDefault();document.getElementById('obras').scrollIntoView({behavior:'smooth'});setTimeout(function(){p.click();},500);}});}
  // formulario: arma el mensaje y abre WhatsApp
  var f=document.getElementById('cotizar');
  if(f){f.addEventListener('submit',function(e){
    e.preventDefault();
    if(!f.reportValidity())return;
    var d=new FormData(f);
    var en=window.__lang==='en';
    var msg=(en?'Hi Julián, I am writing from your website.%0A%0A':'Hola Julián, te escribo desde tu página web.%0A%0A')+
      (en?'*Name:* ':'*Nombre:* ')+encodeURIComponent(d.get('nombre'))+'%0A'+
      (d.get('correo')?(en?'*Email:* ':'*Correo:* ')+encodeURIComponent(d.get('correo'))+'%0A':'')+
      (en?'*Project:* ':'*Proyecto:* ')+encodeURIComponent(d.get('tipo'))+'%0A'+
      (d.get('fecha')?(en?'*Delivery date:* ':'*Fecha de entrega:* ')+encodeURIComponent(d.get('fecha'))+'%0A':'')+
      '%0A'+encodeURIComponent(d.get('mensaje'));
    var wa='https://wa.me/573128385788?text='+msg;
    if(!f.dataset.api){ev('mensaje_whatsapp',{tipo:d.get('tipo')||''});window.open(wa,'_blank','noopener');return;}
    var b=f.querySelector('button[type=submit]'),n=f.querySelector('.note'),bt=b.textContent;
    b.disabled=true;b.textContent='Enviando…';
    var datos={};d.forEach(function(v,k){datos[k]=v;});
    fetch(f.dataset.api,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(datos)})
      .then(function(r){return r.json().then(function(j){return{ok:r.ok&&j.ok,j:j};});})
      .then(function(r){
        if(r.ok){ev('mensaje_enviado',{tipo:datos.tipo||''});f.reset();n.textContent='¡Gracias! Tu mensaje le llegó a Julián y te responderá pronto. ';}
        else{n.textContent=(r.j.error||'No se pudo enviar.')+' ';}
        var a=document.createElement('a');a.href=wa;a.target='_blank';a.rel='noopener';a.textContent=r.ok?'¿Prefieres WhatsApp? Escríbele aquí.':'Envíalo por WhatsApp.';n.appendChild(a);
      })
      .catch(function(){window.open(wa,'_blank','noopener');})
      .then(function(){b.disabled=false;b.textContent=bt;});
  });}
  // Eventos para Google Analytics (se ven en el panel)
  function ev(n,p){if(typeof window.gtag==='function')window.gtag('event',n,p||{});}
  window.__ev=ev;
  document.addEventListener('click',function(e){
    var a=e.target.closest&&e.target.closest('a,button.play');if(!a)return;
    var h=a.getAttribute('href')||'';
    if(a.classList.contains('play'))ev('video_obra',{obra:a.getAttribute('aria-label')||''});
    else if(h.indexOf('wa.me')>-1)ev('clic_whatsapp');
    else if(h.indexOf('soundcloud.com')>-1)ev('clic_soundcloud');
    else if(h.indexOf('.pdf')>-1)ev('descarga_resena');
    else if(/instagram|youtube|tiktok/.test(h))ev('clic_redes',{red:(h.match(/instagram|youtube|tiktok/)||[''])[0]});
  },true);
  var y=document.getElementById('y');if(y)y.textContent=new Date().getFullYear();
})();

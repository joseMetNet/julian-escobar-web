/* Julián Escobar — botón ES/EN.
   El español es el idioma de la página. El inglés sale de /js/i18n-en.json (textos fijos y contenido inicial)
   y de window.__I18N_EXTRA (las traducciones que se escriben en el panel), que tiene prioridad.
   Recuerda la elección y acepta ?lang=en. */
(function(){
  var KEY='je-lang',dic=null,cargando=null,lang='es';
  var orig=new WeakMap(),origAttr=new WeakMap(),ATTR=['alt','aria-label','placeholder','title'];
  var MES={ene:'Jan',feb:'Feb',mar:'Mar',abr:'Apr',may:'May',jun:'Jun',jul:'Jul',ago:'Aug',sep:'Sep',oct:'Oct',nov:'Nov',dic:'Dec'};
  var MESL={enero:'January',febrero:'February',marzo:'March',abril:'April',mayo:'May',junio:'June',julio:'July',agosto:'August',septiembre:'September',setiembre:'September',octubre:'October',noviembre:'November',diciembre:'December'};
  var norm=function(s){return s.replace(/\s+/g,' ').trim();};

  function tr(s){
    var k=norm(s);if(!k)return null;
    if(dic[k]!=null)return dic[k];
    var m;
    if((m=k.match(/^Reproducir (.+)$/)))return 'Play '+(tr(m[1])||m[1]);
    if((m=k.match(/^Playlist (.+) en SoundCloud$/)))return (tr(m[1])||m[1])+' playlist on SoundCloud';
    if((m=k.match(/^Póster de (.+)$/)))return 'Poster for '+(tr(m[1])||m[1]);
    if((m=k.match(/^(\d{1,2}) (ene|feb|mar|abr|may|jun|jul|ago|sep|oct|nov|dic)\.?(,? \d{4})?$/i)))return MES[m[2].toLowerCase()]+' '+m[1]+(m[3]?', '+m[3].replace(/\D/g,''):'');
    if((m=k.match(/^(\d{1,2}) de ([a-záéíóú]+)(?: de (\d{4}))?$/i))&&MESL[m[2].toLowerCase()])return MESL[m[2].toLowerCase()]+' '+m[1]+(m[3]?', '+m[3]:'');
    return null;
  }

  function nodoTexto(n){
    if(!orig.has(n))orig.set(n,n.nodeValue);
    var es=orig.get(n);
    if(lang==='es'){if(n.nodeValue!==es)n.nodeValue=es;return;}
    var t=tr(es);if(t==null)return;
    var pre=es.match(/^\s*/)[0],pos=es.match(/\s*$/)[0],v=pre+t+pos;
    if(n.nodeValue!==v)n.nodeValue=v;
  }
  function atributos(el){
    var o=origAttr.get(el);if(!o){o={};origAttr.set(el,o);}
    ATTR.forEach(function(a){
      if(!el.hasAttribute(a))return;
      if(!(a in o))o[a]=el.getAttribute(a);
      var v=lang==='es'?o[a]:(tr(o[a])||o[a]);
      if(el.getAttribute(a)!==v)el.setAttribute(a,v);
    });
  }
  function recorrer(raiz){
    if(raiz.nodeType===3){nodoTexto(raiz);return;}
    if(raiz.nodeType!==1)return;
    var w=document.createTreeWalker(raiz,NodeFilter.SHOW_ELEMENT|NodeFilter.SHOW_TEXT,{acceptNode:function(n){
      var p=n.nodeType===3?n.parentNode:n;
      return p&&p.closest&&p.closest('script,style,iframe,noscript,[data-noi18n]')?NodeFilter.FILTER_REJECT:NodeFilter.FILTER_ACCEPT;}});
    var n=raiz;do{if(n.nodeType===3)nodoTexto(n);else atributos(n);}while((n=w.nextNode()));
  }

  var tituloEs=document.title,meta=document.querySelector('meta[name=description]'),metaEs=meta&&meta.content;
  var ocupado=false;
  function aplicar(){
    ocupado=true;
    document.documentElement.lang=lang;
    window.__lang=lang;
    document.title=lang==='es'?tituloEs:(tr(tituloEs)||tituloEs);
    if(meta)meta.content=lang==='es'?metaEs:(tr(metaEs)||metaEs);
    recorrer(document.body);
    document.querySelectorAll('.lang button').forEach(function(b){b.setAttribute('aria-pressed',b.getAttribute('data-l')===lang?'true':'false');});
    if(typeof obs!=='undefined')obs.takeRecords();
    ocupado=false;
  }
  function cargar(){
    if(dic)return Promise.resolve();
    if(!cargando)cargando=fetch('/js/i18n-en.json?v=1').then(function(r){return r.json();}).catch(function(){return {};}).then(function(j){
      dic={};var x=window.__I18N_EXTRA||{};
      Object.keys(j).forEach(function(k){dic[norm(k)]=j[k];});
      Object.keys(x).forEach(function(k){if(x[k])dic[norm(k)]=x[k];});
    });
    return cargando;
  }
  function poner(l,guardar){
    if(guardar)try{localStorage.setItem(KEY,l);}catch(e){}
    if(l==='en'){cargar().then(function(){lang='en';aplicar();});}
    else{lang='es';if(dic)aplicar();else{document.documentElement.lang='es';window.__lang='es';document.querySelectorAll('.lang button').forEach(function(b){b.setAttribute('aria-pressed',b.getAttribute('data-l')==='es'?'true':'false');});}}
    if(typeof window.gtag==='function'&&guardar)window.gtag('event','cambio_idioma',{idioma:l});
  }

  document.querySelectorAll('.lang button').forEach(function(b){b.addEventListener('click',function(){poner(b.getAttribute('data-l'),true);});});
  // contenido que se agrega después (mensajes del formulario, videos): se traduce al aparecer
  var obs=new MutationObserver(function(ms){
    if(!dic)return;
    ms.forEach(function(m){m.addedNodes.forEach(function(n){if(n.nodeType===3)orig.set(n,n.nodeValue);recorrer(n);});});
    obs.takeRecords();
  });
  obs.observe(document.body,{childList:true,subtree:true});

  var q=(location.search.match(/[?&]lang=(en|es)/)||[])[1],g=null;
  try{g=localStorage.getItem(KEY);}catch(e){}
  var ini=q||g||'es';
  if(q)try{localStorage.setItem(KEY,q);}catch(e){}
  poner(ini,false);
})();

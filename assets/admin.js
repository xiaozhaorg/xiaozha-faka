(function(){
function bind(){
  var root=document.documentElement;
  document.querySelectorAll('.theme-toggle').forEach(function(b){
    if(b.dataset.bound)return;
    b.dataset.bound='1';
    b.addEventListener('click',function(){
      var t=root.getAttribute('data-theme')==='dark'?'light':'dark';
      root.setAttribute('data-theme',t);
      try{localStorage.setItem('faka_theme',t)}catch(e){}
    });
  });
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',bind);else bind();
})();

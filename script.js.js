var B=[["Miejski Classic","Miejski","🚲",40,true,"7 przerzutek, kosz"],["City Comfort","Miejski","🚲",45,true,"Wygodne siodło, błotniki"],["Trail Pro","Górski","🚵",70,true,"Amortyzator, 21 biegów"],["Rock Master","Górski","🚵",80,false,"Hamulce tarczowe"],["Volt E-City","Elektryczny","⚡",120,true,"Zasięg do 80 km"],["Volt E-Trek","Elektryczny","⚡",140,true,"Silnik 250 W"],["Kid Mini","Dziecięcy","🧒",25,true,"Koła 20 cali"],["Road Sprint","Szosowy","🏁",75,false,"Lekka rama aluminiowa"]];
var cat="Wszystkie",onlyAv=false,sort="def";
var cats=["Wszystkie"].concat(B.map(function(b){return b[1]}).filter(function(v,i,a){return a.indexOf(v)==i}));
var cE=document.getElementById("cats"),g=document.getElementById("grid"),t=document.getElementById("toast"),cnt=document.getElementById("count");

function toast(m){t.textContent=m;t.className="on";clearTimeout(toast.h);toast.h=setTimeout(function(){t.className=""},2400)}

function draw(){
  g.innerHTML="";
  var list=B.filter(function(b){return (cat=="Wszystkie"||b[1]==cat)&&(!onlyAv||b[4])});
  if(sort=="asc")list.sort(function(a,b){return a[3]-b[3]});
  if(sort=="desc")list.sort(function(a,b){return b[3]-a[3]});
  cnt.textContent="Znaleziono: "+list.length;
  if(!list.length){g.innerHTML='<div class="empty">Brak rowerów spełniających kryteria.</div>';return}
  list.forEach(function(b,i){
    var d=document.createElement("div");
    d.className="card"+(b[4]?"":" off");
    d.style.animationDelay=(i*50)+"ms";
    d.innerHTML='<div class="pic"><span>'+b[2]+'</span><span class="tag'+(b[4]?'':' no')+'">'+(b[4]?"Dostępny":"Niedostępny")+'</span></div>'+
    '<div class="cb"><div class="cat">'+b[1]+'</div><h3>'+b[0]+'</h3><div class="meta">'+b[5]+'</div>'+
    '<div class="row"><span class="price">'+b[3]+' zł <small>/ doba</small></span><button class="btn"'+(b[4]?"":" disabled")+'>'+(b[4]?"Zarezerwuj":"Brak")+'</button></div></div>';
    d.querySelector("button").onclick=function(){openRes(b)};
    g.appendChild(d);
  });
}

function chips(){
  cE.innerHTML="";
  cats.forEach(function(c){
    var x=document.createElement("button");
    x.className="chip";x.textContent=c;x.setAttribute("aria-pressed",c==cat);
    x.onclick=function(){cat=c;chips();draw()};
    cE.appendChild(x);
  });
}

document.getElementById("onlyAv").onchange=function(e){onlyAv=e.target.checked;draw()};
document.getElementById("sort").onchange=function(e){sort=e.target.value;draw()};

/* motyw */
var root=document.documentElement;
try{var s=localStorage.getItem("theme");if(s)root.setAttribute("data-theme",s)}catch(e){}
document.getElementById("theme").onclick=function(){
  var dark=root.getAttribute("data-theme")=="dark"||(!root.getAttribute("data-theme")&&matchMedia("(prefers-color-scheme:dark)").matches);
  var n=dark?"light":"dark";root.setAttribute("data-theme",n);
  try{localStorage.setItem("theme",n)}catch(e){}
};

/* animacja przy przewijaniu */
var rv=document.querySelectorAll(".feat,.step,.sub,section h2");
rv.forEach(function(el){el.classList.add("rv")});
if("IntersectionObserver" in window){
  var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add("on");io.unobserve(e.target)}})},{threshold:.15});
  rv.forEach(function(el){io.observe(el)});
}else{rv.forEach(function(el){el.classList.add("on")})}

/* rezerwacja */
var dlg=document.getElementById("dlg"),d1=document.getElementById("d1"),d2=document.getElementById("d2"),
nm=document.getElementById("nm"),ph=document.getElementById("ph"),err=document.getElementById("err"),
sumTxt=document.getElementById("sumTxt"),sumVal=document.getElementById("sumVal"),cur=null;
function iso(d){var m=d.getMonth()+1,x=d.getDate();return d.getFullYear()+"-"+(m<10?"0":"")+m+"-"+(x<10?"0":"")+x}
function days(){if(!d1.value||!d2.value)return 0;return Math.round((new Date(d2.value)-new Date(d1.value))/864e5)}
function calc(){
  var n=days();
  if(d1.value&&d2.value&&n<1){sumTxt.textContent="Zwrot musi być po odbiorze";sumVal.textContent="–";return}
  if(n<1){sumTxt.textContent="Wybierz daty";sumVal.textContent="–";return}
  sumTxt.textContent=n+" "+(n==1?"doba":"dób")+" × "+cur[3]+" zł";sumVal.textContent=(n*cur[3])+" zł";
}
function openRes(b){
  cur=b;document.getElementById("dBike").textContent=b[2]+" "+b[0]+" · "+b[1];
  var today=new Date(),tom=new Date(today.getTime()+864e5);
  d1.min=iso(today);d1.value=iso(today);d2.min=iso(tom);d2.value=iso(tom);err.textContent="";calc();
  if(dlg.showModal)dlg.showModal();else dlg.setAttribute("open","");
}
d1.onchange=function(){
  if(d1.value){var nx=new Date(new Date(d1.value).getTime()+864e5);d2.min=iso(nx);if(!d2.value||d2.value<=d1.value)d2.value=iso(nx)}
  calc();
};
d2.onchange=calc;
document.getElementById("dx").onclick=function(){dlg.close()};
dlg.addEventListener("click",function(e){if(e.target===dlg)dlg.close()});
document.getElementById("rf").onsubmit=function(e){
  e.preventDefault();
  if(days()<1){err.textContent="Wybierz poprawne daty odbioru i zwrotu.";return}
  if(nm.value.trim().length<3){err.textContent="Podaj imię i nazwisko.";nm.focus();return}
  if(ph.value.replace(/\D/g,"").length<9){err.textContent="Podaj poprawny numer telefonu.";ph.focus();return}
  var n=days();dlg.close();
  toast("Zarezerwowano: "+cur[0]+" · "+n+" "+(n==1?"doba":"dób")+" · "+(n*cur[3])+" zł");
};

chips();draw();

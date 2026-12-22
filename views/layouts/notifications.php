<?php if (WorkspaceAccess::allows('desk') && !Auth::isDeveloper() && !Auth::isPlatformAdmin()): ?>
<details class="notice-box" id="noticeBox">
<summary aria-label="Notifications" title="Notifications"><svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 10a7 7 0 0 1 14 0v4l2 4H3l2-4zM10 21h4"/></svg><b hidden></b></summary>
<section><strong>Today’s notifications</strong><div aria-live="polite">Checking for updates…</div></section>
</details>
<style>
.notice-box{position:relative;color:#17354a;font:14px system-ui}.notice-box summary{display:grid;place-items:center;cursor:pointer;background:#e4f5f3;border-radius:12px;width:40px;height:40px}
.notice-box b{position:absolute;right:-5px;top:-6px;background:#be123c;color:white;border-radius:20px;padding:2px 5px;font-size:11px}
.notice-box section{position:fixed;right:12px;top:68px;background:white;width:min(350px,94vw);z-index:1000;border:1px solid #dce6ef;box-shadow:0 18px 60px #1234;border-radius:16px;padding:16px;max-height:70vh;overflow:auto}
.notice-box section a{display:block;padding:12px 2px;border-top:1px solid #e2e8f0;color:#075e59}.notice-box section div{margin-top:12px}
</style>
<script>
(()=>{
 const box=document.getElementById('noticeBox'), list=box.querySelector('div'), badge=box.querySelector('b');
 const key='hms-notices-<?=Tenant::id()?>-<?=Auth::id()?>-<?=date('Ymd')?>';
 let items=[],seen=[];
 try {seen=JSON.parse(localStorage.getItem(key)||'[]')} catch {}
 function update(){
   if(box.open){
     seen=items.map(item=>item.id);
     try {localStorage.setItem(key,JSON.stringify(seen))} catch {}
   }
   const count=items.filter(item=>!seen.includes(item.id)).length;
   badge.hidden=!count;
   badge.textContent=count;
 }
 async function refresh(){
   try{
     const response=await fetch('/index.php?action=staff_notifications',{cache:'no-store'});
     const result=await response.json();
     if(!Array.isArray(result)) throw Error();
     items=result;
     list.replaceChildren(...items.map(item=>{
       const link=document.createElement('a');
       link.href='/hospital/?token='+item.token;
       link.textContent='Token #'+item.token+' · '+item.label;
       return link;
     }));
     if(!items.length) list.textContent='No updates today.';
     update();
   } catch {list.textContent='Updates unavailable. Retrying…';badge.hidden=true}
 }
 box.addEventListener('toggle',update);
 document.addEventListener('click',event=>{if(!box.contains(event.target))box.open=false});
 document.addEventListener('keydown',event=>{if(event.key==='Escape')box.open=false});
 refresh();
 setInterval(()=>{if(!document.hidden)refresh()},30000);
})();
</script>
<?php endif ?>

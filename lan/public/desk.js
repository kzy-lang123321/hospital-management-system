const queue = document.querySelector('#queue, #history');
if (queue) {
  const network = document.querySelector('#network');
  async function refresh() {
    try {
      const response = await fetch(location.href, {cache:'no-store', headers:{'X-Desk-Refresh':'1'}, signal:AbortSignal.timeout(8000)});
      const html = new DOMParser().parseFromString(await response.text(), 'text/html');
      if (html.querySelector('.login') || [403,404].includes(response.status)) {
        location.replace('./');
        return;
      }
      const next = html.getElementById(queue.id);
      if (!response.ok || !next) throw new Error('Queue unavailable');
      queue.replaceChildren(...next.childNodes);
      network.textContent = 'Local server · updated ' + new Date().toLocaleTimeString();
    } catch {
      network.textContent = 'Connection lost · showing last update, retrying';
    }
    setTimeout(refresh, 5000);
  }
  setTimeout(refresh, 5000);
}
document.querySelector('#print')?.addEventListener('click', () => window.print());
document.addEventListener('click', event => {
  const button = event.target.closest('.rx');
  if (!button) return;
  const article = button.closest('article');
  article.classList.add('selected');
  window.print();
  article.classList.remove('selected');
});
const visitQR = document.querySelector('#visitQR');
if (visitQR && window.QRCode) {
  const link = new URL(location.pathname,location.origin);
  link.searchParams.set('token',new URLSearchParams(location.search).get('token'));
  new QRCode(visitQR,{text:link.href,width:112,height:112});
}
const language = document.querySelector('#language');
const dictionary = {
  'Sign out':'سائن آؤٹ','Visit queue':'مریضوں کی فہرست','Waiting room':'انتظار گاہ',
  'Dashboard':'ڈیش بورڈ','Find token':'ٹوکن تلاش کریں','Token number':'ٹوکن نمبر',
  'Print token slip':'پرچی پرنٹ کریں','+ Book appointment':'+ وقت لیں',
  'Existing patient MRN':'پرانے مریض کا ایم آر نمبر','New patient only':'صرف نئے مریض',
  'First name':'پہلا نام','Last name':'آخری نام','Age':'عمر','Phone':'فون',
  'Doctor':'ڈاکٹر','Choose doctor':'ڈاکٹر چنیں','Date':'تاریخ','Time':'وقت','Gender':'جنس',
  'Reason for visit':'آنے کی وجہ','Book & generate token':'وقت اور ٹوکن جاری کریں',
  'Queue date':'تاریخ','Show queue':'فہرست دیکھیں','Patient history':'طبی تاریخ',
  'Add to visit':'اندراج','Details':'تفصیل','Save to profile':'محفوظ کریں',
  'Diagnosis':'تشخیص','Prescription':'نسخہ','Lab order':'لیب ٹیسٹ','Complete visit':'معائنہ مکمل کریں',
  'Print prescription':'نسخہ پرنٹ کریں','Review WhatsApp reminder':'واٹس ایپ پیغام دیکھیں'
};
function setLanguage(urdu) {
  document.documentElement.dir = urdu ? 'rtl' : 'ltr';
  document.documentElement.lang = urdu ? 'ur' : 'en';
  language.textContent = urdu ? 'English' : 'اردو';
  const labels = urdu ? dictionary : Object.fromEntries(Object.entries(dictionary).map(([a,b])=>[b,a]));
  document.querySelectorAll('button,nav a,summary,label,legend,option,h2,input').forEach(node=>{
    if(node.tagName==='OPTION' && !node.hasAttribute('value')) node.value=node.textContent;
    if(node.placeholder && labels[node.placeholder]) node.placeholder=labels[node.placeholder];
    for(const part of node.childNodes){
      if(part.nodeType===Node.TEXT_NODE && Object.hasOwn(labels,part.data.trim())) part.data=labels[part.data.trim()];
    }
  });
}
if(language){
  language.onclick=()=>{
    const urdu=document.documentElement.lang!=='ur';
    setLanguage(urdu);
    try {localStorage.setItem('hmsUrdu',String(urdu))} catch {}
  };
  try {setLanguage(localStorage.getItem('hmsUrdu')==='true')} catch {}
}

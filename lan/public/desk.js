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

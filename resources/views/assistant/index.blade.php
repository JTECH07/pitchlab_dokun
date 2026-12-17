<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
 <meta charset="utf-8">
 <meta name="viewport" content="width=device-width, initial-scale=1">
 <meta name="csrf-token" content="{{ csrf_token() }}">
 <title>Assistant culturel ƉƆKUN</title>
 <link rel="preconnect" href="https://fonts.bunny.net">
 <link href="https://fonts.bunny.net/css?family=dm-serif-display:400|manrope:400,500,600,700,800&display=swap" rel="stylesheet"/>
 <script src="https://cdn.tailwindcss.com"></script>
 <script>
tailwind.config = {
 darkMode: 'class',
 theme: { extend: {
  colors: { dokun: { green:'#064E3B', gold:'#C99424', ivory:'#F8F6F0', charcoal:'#17201D' } },
  fontFamily: { sans:['Manrope','sans-serif'], serif:['"DM Serif Display"','serif'] },
 }}
}
 </script>
 <style>body{font-family:'Manrope',sans-serif;} h1,h2,h3,.font-serif{font-family:'DM Serif Display',serif;}</style>
</head>
<body class="antialiased bg-dokun-ivory text-dokun-charcoal min-h-screen">
@include('partials.navbar', ['active' => 'assistant'])

<main class="pt-32 pb-24 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
 <div class="mb-8">
  <span class="inline-block mb-3 px-4 py-1.5 rounded-full bg-dokun-gold/10 text-dokun-gold text-xs font-bold uppercase tracking-widest">IA culturelle</span>
  <h1 class="text-3xl md:text-5xl font-serif text-dokun-green mb-3">Assistant culturel ƉƆKUN</h1>
  <p class="text-dokun-charcoal/70 max-w-2xl">Posez vos questions sur les artisans, les expériences, les événements et les mots locaux. L'assistant s'appuie uniquement sur les informations vérifiées de la plateforme.</p>
 </div>

 <div class="bg-white rounded-2xl border border-emerald-100 shadow-lg overflow-hidden flex flex-col">
  <div id="chat-messages" class="flex-1 p-5 space-y-4 min-h-[320px] max-h-[55vh] overflow-y-auto"></div>

  <div id="suggestions" class="px-5 pb-3 flex flex-wrap gap-2">
   <button type="button" class="suggestion rounded-full border border-dokun-green/20 bg-dokun-ivory px-4 py-2 text-xs font-semibold text-dokun-green hover:bg-dokun-green hover:text-white transition">Que puis-je faire à Porto-Novo aujourd'hui ?</button>
   <button type="button" class="suggestion rounded-full border border-dokun-green/20 bg-dokun-ivory px-4 py-2 text-xs font-semibold text-dokun-green hover:bg-dokun-green hover:text-white transition">Je cherche une expérience poterie</button>
   <button type="button" class="suggestion rounded-full border border-dokun-green/20 bg-dokun-ivory px-4 py-2 text-xs font-semibold text-dokun-green hover:bg-dokun-green hover:text-white transition">Quels événements sont prévus ?</button>
  </div>

  <form id="chat-form" class="p-4 border-t border-emerald-50 bg-slate-50/60 flex gap-2">
   <input id="chat-input" type="text" maxlength="2000" autocomplete="off" placeholder="Écrivez votre question…" class="flex-1 rounded-xl border border-slate-200 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green/30" required>
   <button id="chat-send" type="submit" class="px-6 py-3 rounded-xl bg-dokun-green text-white font-bold text-sm hover:bg-dokun-green/90 transition disabled:opacity-50">Envoyer</button>
  </form>
 </div>
</main>

<script>
(function () {
 const chatUrl = @json(route('features.assistant.chat'));
 const confirmUrl = @json(route('features.assistant.confirm-booking'));
 const csrf = document.querySelector('meta[name="csrf-token"]').content;
 const messagesEl = document.getElementById('chat-messages');
 const form = document.getElementById('chat-form');
 const input = document.getElementById('chat-input');
 const sendBtn = document.getElementById('chat-send');
 let sessionId = @json($sessionId);

 const initialMessages = @json($messages->map(fn ($m) => ['role' => $m->role, 'content' => $m->content])->values());

 function scrollBottom() { messagesEl.scrollTop = messagesEl.scrollHeight; }

 function addBubble(role, text) {
  const wrap = document.createElement('div');
  wrap.className = role === 'user' ? 'flex justify-end' : 'flex justify-start';
  const bubble = document.createElement('div');
  bubble.className = role === 'user'
   ? 'max-w-[85%] rounded-2xl rounded-br-sm bg-dokun-green text-white px-4 py-3 text-sm whitespace-pre-line'
   : 'max-w-[85%] rounded-2xl rounded-bl-sm bg-dokun-ivory border border-emerald-100 px-4 py-3 text-sm whitespace-pre-line';
  bubble.textContent = text;
  wrap.appendChild(bubble);
  messagesEl.appendChild(wrap);
  scrollBottom();
  return wrap;
 }

 function addBookingCard(booking) {
  const wrap = document.createElement('div');
  wrap.className = 'flex justify-start';
  const card = document.createElement('div');
  card.className = 'max-w-[90%] rounded-2xl bg-amber-50 border border-dokun-gold/40 p-4 text-sm';

  const title = document.createElement('p');
  title.className = 'font-bold text-dokun-green mb-1';
  title.textContent = 'Confirmer la réservation';
  card.appendChild(title);

  const details = document.createElement('p');
  details.className = 'text-dokun-charcoal/75 mb-3';
  const total = booking.total_amount ? ' · ' + Number(booking.total_amount).toLocaleString('fr-FR') + ' ' + booking.currency : '';
  details.textContent = booking.experience_title + ' · ' + booking.date + ' · ' + booking.guests + ' personne(s)' + total;
  card.appendChild(details);

  const btn = document.createElement('button');
  btn.type = 'button';
  btn.className = 'px-4 py-2 rounded-lg bg-dokun-gold text-white font-bold hover:bg-dokun-gold/90 transition disabled:opacity-50';
  btn.textContent = 'Confirmer cette réservation';
  btn.addEventListener('click', async () => {
   btn.disabled = true;
   btn.textContent = 'Confirmation…';
   try {
    const res = await fetch(confirmUrl, {
     method: 'POST',
     headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
     body: JSON.stringify({ token: booking.confirm_token })
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.message || 'Erreur de confirmation.');
    const r = data.reservation;
    btn.remove();
    const ok = document.createElement('p');
    ok.className = 'font-semibold text-emerald-700';
    ok.textContent = 'Réservation enregistrée · Référence ' + r.reference + '. ';
    const link = document.createElement('a');
    link.href = r.receipt_url;
    link.className = 'underline font-bold';
    link.textContent = 'Voir mon billet';
    ok.appendChild(link);
    card.appendChild(ok);
   } catch (e) {
    btn.disabled = false;
    btn.textContent = 'Réessayer';
    const err = document.createElement('p');
    err.className = 'mt-2 text-xs text-red-600';
    err.textContent = e.message;
    card.appendChild(err);
   }
  });
  card.appendChild(btn);
  wrap.appendChild(card);
  messagesEl.appendChild(wrap);
  scrollBottom();
 }

 async function sendMessage(text) {
  if (!text.trim()) return;
  addBubble('user', text);
  input.value = '';
  sendBtn.disabled = true;
  const loading = addBubble('assistant', '…');
  try {
   const res = await fetch(chatUrl, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
    body: JSON.stringify({ message: text, session_id: sessionId })
   });
   const data = await res.json();
   loading.remove();
   if (!res.ok || data.status === 'error') {
    addBubble('assistant', data.message || "L'assistant est momentanément indisponible.");
   } else {
    sessionId = data.session_id || sessionId;
    addBubble('assistant', data.reply);
    if (data.pending_booking) addBookingCard(data.pending_booking);
   }
  } catch (e) {
   loading.remove();
   addBubble('assistant', "Connexion impossible. Veuillez réessayer.");
  } finally {
   sendBtn.disabled = false;
   input.focus();
  }
 }

 initialMessages.forEach(m => addBubble(m.role === 'user' ? 'user' : 'assistant', m.content));

 form.addEventListener('submit', e => { e.preventDefault(); sendMessage(input.value); });
 document.querySelectorAll('.suggestion').forEach(btn => btn.addEventListener('click', () => sendMessage(btn.textContent)));
})();
</script>
</body>
</html>

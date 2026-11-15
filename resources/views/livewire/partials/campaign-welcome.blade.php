@php
$welcomes = [
 'general' => [
  'title' => 'A personal welcome to your mental fitness journey',
  'description' => 'Happiness, confidence, calmness and motivation are skills worth practising.',
  'cta' => 'Explore our audio collections', 'url' => route('audiobooks.index'),
  'script' => 'Welcome to Mental Fitness Store. I\'m glad you\'ve found your way here. Can I ask you something? We spend so much time trying to improve our lives. We learn new skills, take care of our bodies, and work hard towards our goals. But how often do we set aside time to care for the mind that guides everything we do? Maybe you\'re looking for more happiness. Or a little more confidence. Perhaps you want a calmer response to difficult moments, or the motivation to take that next step. Whatever brought you here, you don\'t need to figure everything out today. Mental fitness is about practising useful ways of thinking and responding, a little at a time. At Mental Fitness Store, you\'ll find a growing library of audio programmes exploring happiness, confidence, calmness, patience, and personal growth. We\'ve worked to keep these programmes affordable. But you don\'t need to make a purchase just to understand what they\'re about. Start by exploring a topic that matters to you. Listen to a free preview. Notice whether an idea resonates. And if something feels useful, give yourself the opportunity to practise it. You can begin with a few meaningful minutes. Welcome to your mental fitness journey.',
 ],
 'happiness' => [
  'title' => 'Happiness is something you can practise',
  'description' => 'Explore practical habits and ways of thinking that support everyday happiness.',
  'cta' => 'Explore Practicing Happiness', 'url' => route('practicing-happiness.landing'),
  'script' => 'What if happiness is not only something you wait to feel, but also something you can practise? At Mental Fitness Store, Practicing Happiness explores everyday habits, constructive self-talk, and ways to respond to life with greater perspective. No programme can promise instant happiness, but regular practice gives you an opportunity to try a different approach. Listen to the free preview of Practicing Happiness. See whether its ideas connect with your life, and take your first step.',
 ],
 'confidence' => [
  'title' => 'Confidence can grow through practice',
  'description' => 'Explore audio programmes that encourage constructive self-talk and small steps.',
  'cta' => 'Explore confidence audiobooks', 'url' => route('audiobooks.index'),
  'script' => 'Welcome. I\'m glad you\'re here. Can I ask you something? Have you ever wanted to do something meaningful, but found yourself holding back? Maybe you weren\'t sure you were ready. Maybe that inner voice kept telling you to wait until you felt more confident. It\'s a familiar feeling. But here\'s something worth considering. What if confidence isn\'t only a feeling we have before we begin? What if it\'s also something we develop by practising how we think, and by taking small steps even when we\'re uncertain? Building confidence doesn\'t mean never feeling nervous or doubtful. It means learning to respond to those feelings with a little more patience, perspective, and courage. At Mental Fitness Store, our audio programmes explore constructive self-talk, personal growth, and everyday mental fitness. They\'re not a promise that doubt will vanish overnight. They\'re an invitation to practise a different way of meeting it. You don\'t have to make a big commitment today. Just listen to a free preview. Give yourself a few minutes to reflect on what you hear. You might discover one useful thought, or one small action, that helps you begin. And sometimes, that is exactly where confidence starts.',
 ],
 'calmness' => [
  'title' => 'Make space for more calm',
  'description' => 'Discover focused listening for calmness, patience and emotional balance.',
  'cta' => 'Explore calming audio', 'url' => route('audiobooks.index'),
  'script' => 'Welcome. I\'m glad you\'re here. Let me ask you something. When was the last time you gave your mind a moment to settle, without feeling that you had to fix everything immediately? Life can be noisy. Responsibilities pile up, thoughts keep moving, and even a quiet moment can feel hard to find. Perhaps you\'ve come looking for a little more peace. Not a life without challenges. Just a calmer way to meet them. Here\'s something worth remembering. Calmness doesn\'t mean that nothing ever upsets us. It can mean gradually learning to notice our thoughts, make room for our feelings, and choose how we respond. And, like many worthwhile skills, those habits take practice. At Mental Fitness Store, you\'ll find audio programmes exploring peace, patience, emotional balance, and mindful attention. There is no promise that a recording will make every worry disappear. But it may offer a useful idea, a gentler perspective, or a quiet moment in which to begin again. You don\'t need to rush. Choose a topic that speaks to you and listen to a free preview. Take a few minutes for yourself. Perhaps that small pause can be the start of a more peaceful daily practice.',
 ],
 'motivation' => [
  'title' => 'Progress begins with a small step',
  'description' => 'Explore motivation, steady action and practical personal growth.',
  'cta' => 'Explore motivational audio', 'url' => route('audiobooks.index'),
  'script' => 'Welcome. I\'m glad you\'ve arrived. Can I ask you something? Is there something you\'ve wanted to begin, but somehow keep putting off? Maybe you know what matters to you. Maybe you\'ve even made a plan. Yet when the moment comes, it\'s surprisingly easy to tell yourself, tomorrow. If that sounds familiar, you\'re certainly not the only one. Here\'s a thought worth sitting with. What if we don\'t always have to wait for motivation before taking the first step? Sometimes a small action is what helps us discover the motivation to continue. Progress doesn\'t have to be dramatic to be meaningful. It can begin with noticing an unhelpful thought, making one practical decision, and following through, one day at a time. At Mental Fitness Store, our audio programmes explore motivation, steady action, confidence, and personal growth. They don\'t promise instant success. Instead, they\'re designed to offer ideas you can reflect on and practise in everyday life. You don\'t need to change your whole routine today. Just listen to a free preview. Find one idea that feels useful. And when you\'re ready, take one small step towards something that matters to you. That step could be the beginning of something worthwhile.',
 ],
];
$welcome = $welcomes[$welcomeCampaign ?? 'general'] ?? $welcomes['general'];
$liveViraj = [
 'general' => 'general-viraj-v4-pauses',
 'happiness' => 'happiness-viraj-v4-pauses-test',
 'confidence' => 'confidence-viraj-v4-pauses',
 'calmness' => 'calmness-viraj-v4-pauses',
 'motivation' => 'motivation-viraj-v4-pauses',
];
$campaignVoice = $welcomeCampaign ?? 'general';
$audioFile = $liveViraj[$campaignVoice] ?? $liveViraj['general'];
if ($campaignVoice === 'happiness' && (($current ?? null) === 'en-us' || request()->query('edition') === 'en-us')) $audioFile = 'happiness-andrew-en-us';
if ($campaignVoice === 'happiness' && request()->query('audio_test') === 'viraj') $audioFile = 'happiness-viraj-v4-preview';
if ($campaignVoice === 'happiness' && request()->query('audio_test') === '1') $audioFile = 'happiness-rehaan-slower-test';
@endphp
<section class="mf-welcome py-3" aria-label="Welcome audio" data-mf-welcome data-campaign="{{ $welcomeCampaign ?? 'general' }}">
 <div class="container">
  <div class="mf-welcome-card">
   <div class="mf-welcome-copy">
    <span class="mf-welcome-eyebrow"><i class="fas fa-headphones me-1"></i> A PERSONAL WELCOME</span>
    <h2>Listen before you buy: a short introduction.</h2>
    <p class="mf-welcome-subtitle">{{ $welcome['title'] }}</p>
    <p>{{ $welcome['description'] }}</p>
    <a href="{{ $welcome['url'] }}" class="mf-welcome-link">{{ $welcome['cta'] }} <i class="fas fa-arrow-right ms-1"></i></a>
   </div>
   <div class="mf-welcome-player">
    <button type="button" class="mf-welcome-play" data-welcome-play aria-label="Play welcome audio"><i class="fas fa-play"></i> <span>Listen before you buy</span></button>
    <button type="button" class="mf-welcome-stop" data-welcome-stop aria-label="Replay welcome audio" disabled><i class="fas fa-redo"></i></button>
    <span class="mf-welcome-status" aria-live="polite" data-welcome-status>Listen when you are ready · Pause or replay anytime</span>
   </div>
   <audio data-welcome-audio preload="metadata" src="{{ asset('audio/welcome/'.$audioFile.'.m4a') }}" hidden></audio>
   <script type="application/json" data-welcome-text>@json($welcome['script'])</script>
  </div>
 </div>
</section>
<style>
.mf-welcome{background:#f5faf7;border-bottom:1px solid #dce9df}
.mf-welcome-card{display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;padding:18px 0}
.mf-welcome-copy{flex:1 1 370px}
.mf-welcome-eyebrow{font-size:.7rem;font-weight:750;letter-spacing:.13em;color:#167051}
.mf-welcome-subtitle{font-weight:650;color:#1b654e!important}
.mf-welcome h2{font-size:clamp(1.13rem,2vw,1.52rem);font-weight:750;color:#164c3d;margin:4px 0}
.mf-welcome p{color:#53675e;font-size:.9rem;margin:0 0 5px}
.mf-welcome-link{font-size:.88rem;color:#116b4c;font-weight:650}
.mf-welcome-player{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.mf-welcome-play{background:#176a50;color:white;border:0;border-radius:24px;padding:11px 17px;font-weight:650;white-space:nowrap}
.mf-welcome-stop{background:white;border:1px solid #bad5c5;border-radius:50%;width:40px;height:40px;color:#24664f}
.mf-welcome-stop:disabled{opacity:.4}
.mf-welcome-status{font-size:.76rem;color:#62766a;min-width:110px}
@media(max-width:767px){.mf-welcome-card{gap:12px}.mf-welcome-player{width:100%}}
</style>
<script>
(function(){
 function initWelcome(){
  const root=document.querySelector('[data-mf-welcome]');
  if(!root||root.dataset.ready==='1')return;
  root.dataset.ready='1';
  const play=root.querySelector('[data-welcome-play]'), stop=root.querySelector('[data-welcome-stop]'), status=root.querySelector('[data-welcome-status]'),audio=root.querySelector('[data-welcome-audio]');
  const script=JSON.parse(root.querySelector('[data-welcome-text]').textContent);
  const voiceAvailable=('speechSynthesis' in window && 'SpeechSynthesisUtterance' in window);
  // Introduction is user-initiated from the page. No blocking popup.
  let speaking=false,paused=false,started=false,halfSent=false,completeSent=false,startedAt=0,elapsed=0,estimated=script.split(/\s+/).length/2.4;
  function track(name, detail={}){
   const properties={content_name:'Welcome - '+root.dataset.campaign,content_type:'welcome_audio',variant:root.dataset.campaign,playback:audio.getAttribute('src')?'file':'browser_speech',...detail};
   // Shared tracker records first-party events and forwards consented events to GA4.
   if(typeof window.mfTrack==='function'){window.mfTrack(name,{properties});return;}
   // Fallback if the marketing tracker was not initialized.
   const csrf=document.querySelector('meta[name="csrf-token"]')?.content;
   if(!csrf)return;
   fetch('/marketing/event',{method:'POST',credentials:'same-origin',keepalive:true,headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'Accept':'application/json'},body:JSON.stringify({event_name:name,properties})}).catch(()=>{});
  }
  function markStart(){if(!started){started=true;track('WelcomeAudioPlay')}startedAt=Date.now()}
  function markPause(){if(startedAt){elapsed+=(Date.now()-startedAt)/1000;startedAt=0}if(!audio.getAttribute('src')&&!halfSent&&elapsed>=estimated*.5){halfSent=true;track('WelcomeAudioHalf')}}
  function markComplete(){if(!completeSent&&started){completeSent=true;track('WelcomeAudioComplete')}markPause()}
  function newListen(){started=false;halfSent=false;completeSent=false;elapsed=0;startedAt=0;if(typeof reached!=='undefined')reached.clear()}
  setInterval(()=>{if(!audio.getAttribute('src')&&speaking&&started&&!halfSent&&elapsed+(Date.now()-startedAt)/1000>=estimated*.5){halfSent=true;track('WelcomeAudioHalf')}},1000);
  function label(){play.querySelector('span').textContent=paused?'Resume welcome':speaking?'Pause welcome':'Listen before you buy';play.querySelector('i').className=paused||!speaking?'fas fa-play':'fas fa-pause';stop.disabled=!speaking&&!paused;
}
  function reset(){speaking=false;paused=false;status.textContent='Listen when you are ready';label()}
  function halt(){markPause();newListen();audio.pause();audio.currentTime=0;if(voiceAvailable)window.speechSynthesis.cancel();reset()}
  play.addEventListener('click',function(){
   if(audio.getAttribute('src')){
    if(!audio.paused){audio.pause();markPause();paused=true;speaking=false;status.textContent='Paused';label();return;}
    document.querySelectorAll('audio,video').forEach(x=>{if(x!==audio)x.pause()});
    audio.play().then(()=>{markStart();speaking=true;paused=false;status.textContent='Playing welcome';label()}).catch(()=>status.textContent='Tap again to play');
    return;
   }
   if(!voiceAvailable){status.textContent='Audio preview not supported on this browser';return;}
   if(paused){window.speechSynthesis.resume();markStart();speaking=true;paused=false;status.textContent='Playing welcome';label();return;}
   if(speaking){window.speechSynthesis.pause();markPause();paused=true;speaking=false;status.textContent='Paused';label();return;}
   document.querySelectorAll('audio,video').forEach(x=>x.pause());
   window.speechSynthesis.cancel();
   const utterance=new SpeechSynthesisUtterance(script);utterance.lang='en-IN';utterance.rate=.92;
   utterance.onend=()=>{markComplete();reset();newListen()};utterance.onerror=()=>{markPause();reset();newListen()};
   markStart();speaking=true;status.textContent='Playing welcome';label();
   window.speechSynthesis.speak(utterance);
  });
  stop.addEventListener('click',function(){
    halt();
    play.click();
  });
  const reached=new Set();
  audio.addEventListener('timeupdate',()=>{
    if(!started||!Number.isFinite(audio.duration)||audio.duration<=0)return;
    const fraction=audio.currentTime/audio.duration;
    for(const [threshold,eventName] of [[.25,'WelcomeAudioQuarter'],[.5,'WelcomeAudioHalf'],[.75,'WelcomeAudioThreeQuarter']]){
      if(fraction>=threshold&&!reached.has(eventName)){
        reached.add(eventName);
        if(threshold===.5)halfSent=true;
        track(eventName);
      }
    }
  });
  audio.addEventListener('ended',()=>{markComplete();reset();newListen()});
  document.addEventListener('visibilitychange',()=>{if(document.hidden&&speaking){markPause();if(audio.getAttribute('src'))audio.pause();else if(voiceAvailable)window.speechSynthesis.pause();speaking=false;paused=true;status.textContent='Paused';label()}});
  window.addEventListener('pagehide',halt,{once:true});
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initWelcome);else initWelcome();
 document.addEventListener('livewire:navigated',initWelcome);
})();
</script>

@extends('adminlte::page')
@section('title','Video Recording Studio')
@section('content_header')<h1>Video Recording Studio</h1>@stop
@section('content')
<style>#mf-tele-script{width:100%;height:55vh;min-height:340px;background:#121b29;color:#fff;font-size:28px;line-height:1.6;padding:25px;border-radius:12px}#mf-video-preview{width:100%;max-height:280px;transform:scaleX(-1)}.rec-button{margin:4px}</style>
<div class="row"><div class="col-md-8"><div class="card"><div class="card-header">Read your script (not recorded)</div><div class="card-body">
<label>Text size <input type="range" min="18" max="60" value="28" id="mf-font"></label>
<textarea id="mf-tele-script" placeholder="Paste your script here. Read it and look towards your camera."></textarea>
<small>Script is saved in this browser only. Position the camera just above the text.</small>
</div></div></div><div class="col-md-4"><div class="card"><div class="card-header">Camera recording</div><div class="card-body">
<label>Quality <select id="mf-quality" class="form-control"><option value="720">720p</option><option value="1080">1080p</option></select></label>
<button id="mf-camera" class="btn btn-info btn-block my-2">Enable camera and microphone</button>
<div id="mf-frame"><video id="mf-video-preview" autoplay muted playsinline></video></div>
<label><input id="mf-hide" type="checkbox"> Hide my video preview</label>
<div><button id="mf-start" class="btn btn-danger rec-button" disabled>Start</button><button id="mf-pause" class="btn btn-warning rec-button" disabled>Pause</button><button id="mf-stop" class="btn btn-dark rec-button" disabled>Stop</button></div>
<p id="mf-status" role="status">Camera off</p><h3 id="mf-time">00:00</h3>
<p>Shortcuts when script is not focused: <kbd>Alt+R</kbd> Start, <kbd>Alt+P</kbd> Pause / resume, <kbd>Alt+S</kbd> Stop. Mouse buttons work at any time.</p>
<div id="mf-result" hidden><video id="mf-play" controls playsinline style="width:100%"></video><a id="mf-download" class="btn btn-success btn-block" download>Download recording</a><small>Download before leaving this page. Nothing is uploaded to the server.</small></div>
</div></div></div></div>
@stop
@section('js')
<script>
(()=>{'use strict';
const el=id=>document.getElementById(id),script=el('mf-tele-script');
try{script.value=localStorage.getItem('mf-tele-script')||'';}catch(e){}
script.addEventListener('input',()=>{try{localStorage.setItem('mf-tele-script',script.value)}catch(e){}});
el('mf-font').oninput=e=>script.style.fontSize=e.target.value+'px';
el('mf-hide').onchange=e=>el('mf-frame').hidden=e.target.checked;
let stream,recorder,chunks=[],clock,seconds=0,downloadUrl;
function status(t){el('mf-status').textContent=t}
function buttons(m){el('mf-start').disabled=m!=='ready';el('mf-pause').disabled=!['recording','paused'].includes(m);el('mf-stop').disabled=!['recording','paused'].includes(m);el('mf-pause').textContent=m==='paused'?'Resume':'Pause'}
function tick(){seconds++;el('mf-time').textContent=String(Math.floor(seconds/60)).padStart(2,'0')+':'+String(seconds%60).padStart(2,'0')}
function pauseClock(){clearInterval(clock);clock=null}
function startClock(){pauseClock();clock=setInterval(tick,1000)}
function fail(e){status('Error: '+(e?.message||e));console.error(e)}
el('mf-camera').onclick=async()=>{
try{
if(!window.MediaRecorder||!navigator.mediaDevices?.getUserMedia)throw Error('Camera recording requires a modern browser over HTTPS');
if(stream)stream.getTracks().forEach(t=>t.stop());
const h=+el('mf-quality').value;
stream=await navigator.mediaDevices.getUserMedia({video:{width:{ideal:h===1080?1920:1280},height:{ideal:h}},audio:{echoCancellation:true,noiseSuppression:true}});
el('mf-video-preview').srcObject=stream;await el('mf-video-preview').play();buttons('ready');status('Ready to record')
}catch(e){fail(e)}
};
el('mf-start').onclick=()=>{
if(!stream)return;
try{
const type=['video/mp4','video/webm;codecs=vp9,opus','video/webm;codecs=vp8,opus','video/webm'].find(t=>MediaRecorder.isTypeSupported(t));
recorder=new MediaRecorder(stream,type?{mimeType:type}:undefined);chunks=[];seconds=0;el('mf-time').textContent='00:00';el('mf-result').hidden=true;
if(downloadUrl)URL.revokeObjectURL(downloadUrl);
recorder.ondataavailable=e=>{if(e.data.size)chunks.push(e.data)};
recorder.onerror=e=>fail(e.error||e);
recorder.onstop=()=>{
pauseClock();const mime=recorder.mimeType||'video/webm';const blob=new Blob(chunks,{type:mime});
if(!blob.size){status('Recording was empty');return}
downloadUrl=URL.createObjectURL(blob);el('mf-play').src=downloadUrl;el('mf-download').href=downloadUrl;
el('mf-download').download='mental-fitness-'+new Date().toISOString().replace(/[:.]/g,'-')+(mime.includes('mp4')?'.mp4':'.webm');
el('mf-result').hidden=false;status('Recording finished. Download it now.');
};
recorder.start(1000);startClock();buttons('recording');status('● Recording')
}catch(e){fail(e)}
};
el('mf-pause').onclick=()=>{
if(!recorder)return;
try{if(recorder.state==='recording'){recorder.pause();pauseClock();buttons('paused');status('Paused')}
else if(recorder.state==='paused'){recorder.resume();startClock();buttons('recording');status('● Recording')}}catch(e){fail(e)}
};
el('mf-stop').onclick=()=>{if(!recorder||recorder.state==='inactive')return;recorder.stop();pauseClock();buttons('ready');status('Finishing…')};
document.addEventListener('keydown',e=>{if(!e.altKey||e.ctrlKey||e.metaKey||e.repeat)return;const b={'r':'mf-start','p':'mf-pause','s':'mf-stop'}[e.key.toLowerCase()];if(b&&!el(b).disabled){e.preventDefault();el(b).click()}});
window.addEventListener('beforeunload',e=>{if(recorder&&recorder.state!=='inactive'){e.preventDefault();e.returnValue=''}});
})();
</script>
@stop

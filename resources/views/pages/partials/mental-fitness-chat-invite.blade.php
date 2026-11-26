<section class="mf-chat-invite" aria-label="Help choosing your audiobook">
 <div class="mf-chat-invite-text">
  <div class="mf-chat-invite-mark" aria-hidden="true"><i class="fas fa-comments"></i></div>
  <div><strong>Not sure which audiobook fits you?</strong>
   <p>Tell our AI Mental Fitness Assistant what you want to work on—happiness, confidence, calmness, focus or motivation. It can help you explore the available titles.</p>
  </div>
 </div>
 <button class="mf-chat-invite-button" type="button" data-mf-chat-open><i class="fas fa-comment-dots me-1"></i> Chat with our AI Assistant</button>
 <span class="mf-chat-invite-error" role="status" hidden>The assistant could not open just now. Please try the chat icon in the corner.</span>
</section>
@once
<style>
.mf-chat-invite{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:19px 22px;background:#e9f4ed;border:1px solid #c9e2d2;border-radius:14px;max-width:1030px;margin:20px auto;color:#173d32}
.mf-chat-invite-text{display:flex;align-items:flex-start;gap:13px;min-width:0}
.mf-chat-invite-mark{display:flex;align-items:center;justify-content:center;background:#206b50;border-radius:12px;color:#fff;font-size:20px;width:44px;height:44px;flex:none}
.mf-chat-invite strong{font-size:1.04rem;line-height:1.35;display:block}
.mf-chat-invite p{margin:4px 0 0;color:#496b59;line-height:1.5;font-size:.91rem}
.mf-chat-invite-button{background:#155e45;border:0;color:#fff;border-radius:8px;padding:13px 18px;font-weight:800;white-space:nowrap}
.mf-chat-invite-button:hover{background:#104b35}
.mf-chat-invite-error{color:#8b3434;font-size:.81rem}
@media(max-width:767px){.mf-chat-invite{margin:15px 0;padding:15px;align-items:stretch;flex-direction:column;gap:12px}.mf-chat-invite-button{width:100%;white-space:normal}.mf-chat-invite p{font-size:.86rem}}
</style>
<script>
(function(){
 const openChat=function(button){
  const tryOpen=()=>{
   const instance=window.__AiChatWidgetInstances?.[Object.keys(window.__AiChatWidgetInstances||{})[0]] || window.AiChatWidget;
   if(instance && typeof instance.toggle==='function') {
    if(!instance.isOpen) instance.toggle();
    return true;
   }
   const widget=document.querySelector('.ai-chat-widget .ai-chat-button');
   if(widget){widget.click();return true}
   return false;
  };
  if(tryOpen())return;
  // The widget script is asynchronous. Allow a brief load window.
  let attempts=0;
  const timer=setInterval(()=>{
   if(tryOpen() || ++attempts>=12){
    clearInterval(timer);
    if(attempts>=12)button.closest('.mf-chat-invite')?.querySelector('.mf-chat-invite-error')?.removeAttribute('hidden');
   }
  },250);
 };
 document.addEventListener('click',e=>{
  const button=e.target.closest('[data-mf-chat-open]');
  if(!button)return;
  e.preventDefault();
  openChat(button);
 });
})();
</script>
@endonce

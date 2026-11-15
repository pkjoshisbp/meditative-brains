@extends('adminlte::page')
@section('title','Homepage Banners')
@section('content_header')<h1>Homepage Banners</h1>@stop
@section('content')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<div id="banner-notice" role="status" aria-live="polite"></div>
<div class="card"><div class="card-header"><strong>Create / Edit Banner</strong></div><div class="card-body">
<form action="{{ route('admin.homepage-banners.save') }}" method="post" enctype="multipart/form-data" id="banner-form">
@csrf <input type="hidden" name="id" id="banner-id">
<div class="row">
<div class="col-md-8"><label>Headline</label><input name="title" id="banner-title" class="form-control mb-2" required></div>
<div class="col-md-4"><label>Accent phrase (highlighted)</label><input name="accent" id="banner-accent" class="form-control mb-2"></div>
<div class="col-md-6"><label>Short message</label><input name="intro" id="banner-intro" class="form-control mb-2"></div>
<div class="col-md-6"><label>Supporting copy</label><input name="detail" id="banner-detail" class="form-control mb-2"></div>
<div class="col-md-6"><label>Desktop image (JPG, PNG, WebP)</label><input type="file" name="desktop" class="form-control mb-2" accept="image/*"></div>
<div class="col-md-6"><label>Mobile image (JPG, PNG, WebP)</label><input type="file" name="mobile" class="form-control mb-2" accept="image/*"></div>
<div class="col-md-4"><label>Presentation</label><select name="mode" id="banner-mode" class="form-control mb-2"><option value="overlay">Background + editable text/buttons</option><option value="complete">Complete artwork (text already in image)</option></select></div>
<div class="col-md-4"><label>Sort order</label><input type="number" min="0" name="display_order" id="banner-order" value="0" class="form-control mb-2"></div>
<div class="col-md-4"><label style="display:block">Visibility</label><label><input type="checkbox" name="active" id="banner-active" value="1" checked> Show on homepage</label></div>
<div class="col-md-3"><label>First button label</label><input name="button1_text" id="banner-b1" value="Browse Store" class="form-control mb-2"></div>
<div class="col-md-3"><label>First button URL</label><input name="button1_url" id="banner-u1" value="/products" class="form-control mb-2"></div>
<div class="col-md-3"><label>Second button label</label><input name="button2_text" id="banner-b2" value="Explore Practicing Happiness" class="form-control mb-2"></div>
<div class="col-md-3"><label>Second button URL</label><input name="button2_url" id="banner-u2" value="/about" class="form-control mb-2"></div>
</div><p class="small text-muted">For complete artwork, use images containing the headline and button designs. The two button URLs remain clickable over the artwork. When editing an existing banner, leave an image field empty to retain its current image.</p>
<button type="submit" class="btn btn-primary" id="banner-save"><span id="banner-save-label">Save banner</span><span id="banner-save-spinner" class="spinner-border spinner-border-sm ml-2 d-none" role="status" aria-hidden="true"></span></button> <span id="banner-save-status" class="text-muted small" aria-live="polite"></span><button type="reset" class="btn btn-secondary" onclick="document.getElementById('banner-id').value='';">Reset</button>
</form></div></div>
<div class="card"><div class="card-header"><strong>Current Slides</strong></div><div class="card-body table-responsive">
<table class="table table-bordered"><thead><tr><th>Preview</th><th>Headline</th><th>Order</th><th>Visible</th><th>Actions</th></tr></thead><tbody id="banner-rows">
@forelse($banners as $item)<tr><td><img src="{{ asset($item['desktop']) }}" style="width:170px;max-width:100%" alt=""></td><td>{{ $item['title'] }}<br><small>{{ $item['mode']??'overlay' }}</small></td><td>{{ $item['order']??0 }}</td><td>{{ !empty($item['active'])?'Yes':'No' }}</td>
<td><button type="button" class="btn btn-sm btn-info" onclick="editBannerById('{{ $item['id'] }}')">Edit</button>
<form action="{{ route('admin.homepage-banners.delete',$item['id']) }}" method="post" class="d-inline" onsubmit="return confirm('Remove this banner?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Delete</button></form></td></tr>
@empty<tr><td colspan="5">No banners configured</td></tr>@endforelse
</tbody></table></div></div>
@stop
@section('js')
<script>
let homepageBanners = @json($banners);
function renderBannerRows(items) {
 const body=document.getElementById('banner-rows');
 body.replaceChildren();
 const value=v=>String(v??'');
 for(const b of items){
  const row=document.createElement('tr');
  const preview=document.createElement('td');
  const img=document.createElement('img');img.src='/'+value(b.desktop).replace(/^\//,'');img.alt='';img.style.cssText='width:170px;max-width:100%';preview.append(img);row.append(preview);
  const title=document.createElement('td');title.textContent=value(b.title);title.append(document.createElement('br'));
  const mode=document.createElement('small');mode.textContent=value(b.mode||'overlay');title.append(mode);row.append(title);
  for(const val of [b.order,b.active?'Yes':'No']){const cell=document.createElement('td');cell.textContent=value(val);row.append(cell)}
  const actions=document.createElement('td');
  const edit=document.createElement('button');edit.type='button';edit.className='btn btn-sm btn-info';edit.textContent='Edit';edit.addEventListener('click',()=>editBannerById(b.id));actions.append(edit);
  const del=document.createElement('form');del.action=@json(route('admin.homepage-banners'))+'/'+encodeURIComponent(b.id);del.method='post';del.className='d-inline';del.innerHTML=@json(csrf_field().method_field('DELETE'));
  del.addEventListener('submit',event=>{if(!confirm('Remove this banner?'))event.preventDefault()});
  const btn=document.createElement('button');btn.className='btn btn-sm btn-danger ml-1';btn.textContent='Delete';del.append(btn);actions.append(del);row.append(actions);body.append(row);
 }
 if(!items.length){const row=document.createElement('tr'),cell=document.createElement('td');cell.colSpan=5;cell.textContent='No banners configured';row.append(cell);body.append(row)}
}
const bannerForm=document.getElementById('banner-form');
bannerForm.addEventListener('submit', async function(event){
 event.preventDefault();
 const save=document.getElementById('banner-save'),spin=document.getElementById('banner-save-spinner'),status=document.getElementById('banner-save-status'),notice=document.getElementById('banner-notice');
 save.disabled=true;spin.classList.remove('d-none');status.textContent='Saving banner and uploading images…';notice.replaceChildren();
 try{
  const result=await fetch(bannerForm.action,{method:'POST',body:new FormData(bannerForm),headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'});
  const data=await result.json();
  if(!result.ok)throw new Error(data.message || Object.values(data.errors||{}).flat().join(' ') || 'Unable to save banner.');
  homepageBanners=data.banners;
  renderBannerRows(homepageBanners);
  status.textContent='Saved successfully';
  notice.className='alert alert-success';notice.textContent=data.message || 'Saved successfully';
  bannerForm.reset();document.getElementById('banner-id').value='';
 }catch(error){
  status.textContent='Save failed';notice.className='alert alert-danger';notice.textContent=error.message || 'Unable to save banner.';
 }finally{save.disabled=false;spin.classList.add('d-none')}
});
function editBannerById(id) {
 const item = homepageBanners.find(b => String(b.id) === String(id));
 if (item) editBanner(item);
}
function editBanner(x){
 let m={'banner-id':x.id,'banner-title':x.title,'banner-accent':x.accent,'banner-intro':x.intro,'banner-detail':x.detail,'banner-mode':x.mode||'overlay','banner-order':x.order||0,'banner-b1':x.button1_text,'banner-u1':x.button1_url,'banner-b2':x.button2_text,'banner-u2':x.button2_url};
 Object.entries(m).forEach(([id,value])=>document.getElementById(id).value=value??'');
 document.getElementById('banner-active').checked=!!x.active;
 window.scrollTo({top:0,behavior:'smooth'});
}
</script>
@stop

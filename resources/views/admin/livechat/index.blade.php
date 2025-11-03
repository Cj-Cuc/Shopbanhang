@extends('admin_layout')
@section('admin_content')

<div class="row" style="min-height:70vh;">
  <div class="col-sm-4">
    <h4><i class="fa fa-comments"></i> Live Chat – Operator</h4>
    <ul id="conv-list" class="list-group" style="max-height:65vh;overflow:auto;"></ul>
    <div class="mt-2">
      <button id="tab-open" class="btn btn-primary btn-sm">Đang mở</button>
      <button id="tab-closed" class="btn btn-secondary btn-sm">Đã đóng</button>
    </div>
  </div>

  <div class="col-sm-8" style="border-left:1px solid #eee;">
    <div id="thread" style="height:55vh;overflow:auto;background:#fafafa;padding:10px;border:1px solid #eee;border-radius:6px;"></div>
    <div class="input-group mt-2">
      <input id="msg" type="text" class="form-control" placeholder="Nhập tin nhắn...">
      <button id="send" class="btn btn-success">Gửi</button>
      <button id="close" class="btn btn-warning">Đóng hội thoại</button>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
(function(){
  let currentId = null;
  let lastId = null;
  let mode = 'open';
  const list = document.getElementById('conv-list');
  const thread = document.getElementById('thread');
  const msg = document.getElementById('msg');

  // hiển thị danh sách hội thoại
  function li(c){
    const el = document.createElement('li');
    el.className = 'list-group-item';
    el.style.cursor='pointer';
    el.textContent = (c.customer_name||'Khách') + ' • ' + (new Date(c.last_message_at)).toLocaleString();
    el.onclick = ()=>loadThread(c.id);
    return el;
  }

  async function loadList(){
    const res = await fetch(`{{ route('admin.livechat.conversations') }}?status=${mode}`);
    const data = await res.json();
    list.innerHTML = '';
    (data.conversations||[]).forEach(c=> list.appendChild(li(c)));
  }

  // hiển thị tin nhắn
  function bubble(m){
    const wrap = document.createElement('div');
    wrap.style.textAlign = (m.direction==='out') ? 'right' : 'left';

    const b = document.createElement('div');
    b.style.display='inline-block';
    b.style.padding='8px 10px';
    b.style.margin='4px';
    b.style.border='1px solid #e5e7eb';
    b.style.borderRadius='10px';
    b.style.background = (m.direction==='out') ? '#d1e7ff' : '#fff';

    const small = document.createElement('div');
    small.style.fontSize='12px';
    small.style.color='#888';
    small.textContent = m.sender_name + ' • ' + (new Date(m.created_at)).toLocaleTimeString();

    const text = document.createElement('div');
    text.textContent = m.body;

    b.appendChild(text);
    b.appendChild(small);
    wrap.appendChild(b);

    thread.appendChild(wrap);
    thread.scrollTop = thread.scrollHeight;
  }

  async function loadThread(id){
    currentId = id; lastId = null; thread.innerHTML='';
    poll();
  }

  async function poll(){
    if(!currentId) return;
    let url = `{{ url('admin/livechat/messages') }}/${currentId}`;
    if(lastId) url += `?after_id=${lastId}`;
    const res = await fetch(url);
    const data = await res.json();
    (data.messages||[]).forEach(m=>{ bubble(m); lastId = m.id; });
    setTimeout(poll, 2000);
  }

  async function send(){
    if(!currentId) return alert('Chọn hội thoại trước.');
    const body = msg.value.trim(); if(!body) return;
    const res = await fetch(`{{ url('admin/livechat/send') }}/${currentId}`, {
      method:'POST',
      headers: {'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
      body: JSON.stringify({body})
    });
    if(res.ok){ msg.value=''; } else { alert('Gửi thất bại'); }
  }

  async function closeConv(){
    if(!currentId) return;
    const res = await fetch(`{{ url('admin/livechat/close') }}/${currentId}`, {
      method:'POST',
      headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'}
    });
    if(res.ok){ currentId=null; thread.innerHTML=''; loadList(); }
  }

  document.getElementById('send').onclick = send;
  document.getElementById('close').onclick = closeConv;
  document.getElementById('tab-open').onclick = ()=>{ mode='open'; loadList(); };
  document.getElementById('tab-closed').onclick = ()=>{ mode='closed'; loadList(); };

  loadList();
})();
</script>
@endpush

class EventsModule {
  constructor(){
    this.container = document.getElementById('events-container');
    this.form = document.getElementById('event-form');
    this.submitBtn = document.getElementById('evt-submit');
    this.cancelBtn = document.getElementById('evt-cancel');
    this.inputs = {
      title: document.getElementById('evt-title'),
      date: document.getElementById('evt-date'),
      discount: document.getElementById('evt-discount'),
      category: document.getElementById('evt-category'),
      venue: document.getElementById('evt-venue'),
      description: document.getElementById('evt-description')
    };
    this.events = [];
    this.editingId = null;
    this.bindForm();
    this.init();
  }
  bindForm(){
    this.form.addEventListener('submit', e=>{
      e.preventDefault();
      if(this.editingId) this.updateEvent(); else this.addEvent();
    });
    this.cancelBtn.addEventListener('click', ()=> this.resetForm());
  }
  async init(){
    this.container.innerHTML = '<div class="card"><p>Loading events...</p></div>';
    await this.fetchEvents();
    this.render();
  }
  async fetchEvents(){
    try {
      const res = await fetch('events.php?_='+Date.now());
      if(!res.ok) throw new Error('network');
      const data = await res.json();
      this.events = data.events || [];
    } catch(e){
      this.container.innerHTML = '<div class="card alert-error"><p>Failed to load events</p></div>';
    }
  }
  cardHTML(ev){
    const eventDate = ev.date ? new Date(ev.date).toLocaleDateString() : '';
    return `
      <div class="event-actions">
        <button class="btn btn-small" data-act="edit" data-id="${ev.id}">Edit</button>
        <button class="btn btn-small btn-danger" data-act="delete" data-id="${ev.id}">Delete</button>
      </div>
      <h3>${this.escape(ev.title)}</h3>
      <p><strong>Date:</strong> ${eventDate}</p>
      <p><strong>Venue:</strong> ${this.escape(ev.venue||'')}</p>
      <p><strong>Category:</strong> ${this.escape(ev.category||'')}</p>
      <p><strong>Discount:</strong> ${this.escape(ev.discount||'')}</p>
      <p>${this.escape(ev.description||'')}</p>`;
  }
  render(){
    if(!this.events || this.events.length===0){
      this.container.innerHTML = '<div class="card"><p>No events yet.</p></div>';
      return;
    }
    const frag = document.createDocumentFragment();
    this.events.forEach(ev=>{
      const card = document.createElement('div');
      card.className='card event-card';
      card.innerHTML = this.cardHTML(ev);
      frag.appendChild(card);
    });
    this.container.innerHTML='';
    this.container.appendChild(frag);
    this.attachCardHandlers();
  }
  attachCardHandlers(){
    this.container.querySelectorAll('[data-act]').forEach(btn=>{
      btn.addEventListener('click', (e)=>{
        const id = parseInt(btn.getAttribute('data-id'),10);
        const act = btn.getAttribute('data-act');
        if(act==='edit') this.populateForm(id);
        if(act==='delete') this.deleteEvent(id);
      });
    });
  }
  escape(s){return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');}
  formData(mode,id){
    const fd = new FormData();
    fd.append('mode', mode);
    if(id) fd.append('id', id);
    fd.append('title', this.inputs.title.value.trim());
    fd.append('date', this.inputs.date.value);
    fd.append('description', this.inputs.description.value.trim());
    fd.append('discount', this.inputs.discount.value.trim());
    fd.append('category', this.inputs.category.value.trim());
    fd.append('venue', this.inputs.venue.value.trim());
    return fd;
  }
  async addEvent(){
    const fd = this.formData('add');
    const res = await fetch('events.php',{method:'POST', body: fd});
    const data = await res.json();
    if(data.success){
      this.events.unshift(data.event); // newest on top
      this.render();
      this.resetForm();
    } else alert('Add failed: '+(data.error||''));
  }
  populateForm(id){
    const ev = this.events.find(e=>e.id==id); if(!ev) return;
    this.inputs.title.value = ev.title||'';
    this.inputs.date.value = ev.date||'';
    this.inputs.discount.value = ev.discount||'';
    this.inputs.category.value = ev.category||'';
    this.inputs.venue.value = ev.venue||'';
    this.inputs.description.value = ev.description||'';
    this.editingId = id;
    this.submitBtn.textContent = 'Update Event';
    this.submitBtn.dataset.mode='update';
    this.cancelBtn.classList.remove('d-none');
  }
  async updateEvent(){
    const fd = this.formData('update', this.editingId);
    const res = await fetch('events.php',{method:'POST', body: fd});
    const data = await res.json();
    if(data.success){
      const idx = this.events.findIndex(e=>e.id==this.editingId);
      if(idx>-1) this.events[idx] = data.event;
      this.render();
      this.resetForm();
    } else alert('Update failed: '+(data.error||''));
  }
  async deleteEvent(id){
    if(!confirm('Delete event #'+id+'?')) return;
    const fd = new FormData(); fd.append('mode','delete'); fd.append('id',id);
    const res = await fetch('events.php',{method:'POST', body: fd});
    const data = await res.json();
    if(data.success){
      this.events = this.events.filter(e=>e.id!=id);
      this.render();
      if(this.editingId===id) this.resetForm();
    } else alert('Delete failed: '+(data.error||''));
  }
  resetForm(){
    Object.values(this.inputs).forEach(i=> i.value='');
    this.editingId = null;
    this.submitBtn.textContent='Add Event';
    this.submitBtn.dataset.mode='add';
    this.cancelBtn.classList.add('d-none');
  }
}
document.addEventListener('DOMContentLoaded',()=> new EventsModule());
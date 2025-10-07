class StoreManagementModule {
    constructor(){
        this.customers = [];
        this.filteredCustomers = [];
        this.container = document.getElementById('customers-container');
        this.init();
    }
    async init(){
        this.showLoading();
        await this.loadFromDB();
        this.render();
    }
    showLoading(){ this.container.innerHTML = '<div class="card"><p>Loading customers...</p></div>'; }
    showError(msg){ this.container.innerHTML = `<div class="card alert-error"><p>${msg}</p></div>`; }
    async loadFromDB(){
        try {
            const res = await fetch('customers.php?_='+Date.now());
            if(!res.ok) throw new Error('Network error');
            const data = await res.json();
            this.customers = data.customers || [];
            this.filteredCustomers = [...this.customers];
        } catch(e){
            this.showError('Could not load customers');
        }
    }
    escapeHtml(str){
        return String(str||'')
            .replace(/&/g,'&amp;')
            .replace(/</g,'&lt;')
            .replace(/>/g,'&gt;')
            .replace(/"/g,'&quot;')
            .replace(/'/g,'&#39;');
    }
    render(){
        if(this.filteredCustomers.length===0){
            this.container.innerHTML = '<div class="card"><p>No customers found.</p></div>';
            return;
        }
        const table = document.createElement('table');
        table.className='customers-table';
        table.innerHTML = `
            <thead><tr>
                <th>ID</th><th>Name</th><th>Phone</th><th>Email</th><th>Address</th><th>Total Purchase (₹)</th><th>Loyalty Points</th><th>Actions</th>
            </tr></thead><tbody></tbody>`;
        const tbody = table.querySelector('tbody');
        this.filteredCustomers.forEach(c=>{
            const tr = document.createElement('tr');
            tr.dataset.id = c.id;
            tr.innerHTML = `
                <td>${c.id}</td>
                <td>${this.escapeHtml(c.name)}</td>
                <td>${this.escapeHtml(c.phone)}</td>
                <td>${this.escapeHtml(c.email)}</td>
                <td>${this.escapeHtml(c.address)}</td>
                <td>${(parseInt(c.totalPurchases,10)||0).toLocaleString()}</td>
                <td>${parseInt(c.loyaltyPoints,10)||0}</td>
                <td><button class='btn btn-small' data-action='edit'>Edit</button> <button class='btn btn-small btn-danger' data-action='delete'>Delete</button></td>`;
            tbody.appendChild(tr);
        });
        this.container.innerHTML='';
        this.container.appendChild(table);
        this.attachRowHandler(tbody);
        const countEl = document.getElementById('customer-count');
        if(countEl) countEl.textContent = this.filteredCustomers.length;
    }
    attachRowHandler(tbody){
        tbody.addEventListener('click',(e)=>{
            const btn = e.target.closest('button');
            if(!btn) return;
            const tr = btn.closest('tr');
            const id = parseInt(tr.dataset.id,10);
            switch(btn.dataset.action){
                case 'edit': this.editRow(tr,id); break;
                case 'delete': this.deleteCustomer(id); break;
                case 'save': this.saveRow(tr,id); break;
                case 'cancel': this.render(); break;
            }
        });
    }
    editRow(tr,id){
        const c = this.customers.find(x=>x.id==id);
        if(!c) return;
        tr.innerHTML = `
            <td>${c.id}</td>
            <td><input value='${this.escapeHtml(c.name)}'></td>
            <td><input value='${this.escapeHtml(c.phone)}'></td>
            <td><input value='${this.escapeHtml(c.email)}'></td>
            <td><input value='${this.escapeHtml(c.address)}'></td>
            <td><input type='number' value='${c.totalPurchases}' style='width:90px'></td>
            <td><input type='number' value='${c.loyaltyPoints}' style='width:70px'></td>
            <td><button class='btn btn-small' data-action='save'>Save</button> <button class='btn btn-small btn-clear' data-action='cancel'>Cancel</button></td>`;
    }
    async saveRow(tr,id){
        const inputs = tr.querySelectorAll('input');
        const [name,phone,email,address,total,points] = [...inputs].map(i=>i.value.trim());
        const fd = new FormData();
        fd.append('mode','update');
        fd.append('id',id);
        fd.append('name',name); fd.append('phone',phone); fd.append('email',email); fd.append('address',address);
        fd.append('total_purchases', total||0); fd.append('loyalty_points', points||0);
        const res = await fetch('customers.php',{method:'POST', body: fd});
        const data = await res.json();
        if(data.success){
            const idx = this.customers.findIndex(c=>c.id==id);
            this.customers[idx] = data.customer;
            this.filteredCustomers = [...this.customers];
            this.render();
        } else alert('Update failed: '+(data.error||''));
    }
    async deleteCustomer(id){
        if(!confirm('Delete customer #'+id+'?')) return;
        const fd = new FormData();
        fd.append('mode','delete'); fd.append('id',id);
        const res = await fetch('customers.php',{method:'POST', body: fd});
        const data = await res.json();
        if(data.success){
            this.customers = this.customers.filter(c=>c.id!=id);
            this.filteredCustomers = [...this.customers];
            this.render();
        } else alert('Delete failed: '+(data.error||''));
    }
    applyFilters(){
        const term = document.getElementById('searchInput').value.toLowerCase();
        const min = parseFloat(document.getElementById('minPurchase').value)||0;
        this.filteredCustomers = this.customers.filter(c=>{
            const t = (c.name||'').toLowerCase();
            return (!term || t.includes(term) || (c.phone||'').includes(term)) && (parseInt(c.totalPurchases,10)||0) >= min;
        });
        this.render();
    }
    clearFilters(){
        document.getElementById('searchInput').value='';
        document.getElementById('minPurchase').value='';
        this.filteredCustomers=[...this.customers];
        this.render();
    }
}
document.addEventListener('DOMContentLoaded',()=>{ window.storeManagementModule = new StoreManagementModule(); });
function applyFilters(){ window.storeManagementModule && window.storeManagementModule.applyFilters(); }
function clearFilters(){ window.storeManagementModule && window.storeManagementModule.clearFilters(); }
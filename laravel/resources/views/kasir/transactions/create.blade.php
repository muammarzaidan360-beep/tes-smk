@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h2 class="mb-0">Kasir</h2>
        <small class="text-muted">Pilih produk, atur jumlah, lalu proses pembayaran.</small>
    </div>
    <a href="/transactions" class="btn btn-outline-secondary">Riwayat Transaksi</a>
</div>

@if(isset($activeShift) && $activeShift)
<div class="alert alert-info py-2 mb-3 d-flex justify-content-between align-items-center">
    <div>
        <strong>Shift aktif</strong> &middot; dibuka {{ $activeShift->opened_at?->format('d/m/Y H:i') }} &middot; Kas awal Rp {{ number_format($activeShift->opening_cash, 0, ',', '.') }}
    </div>
    <a href="{{ route('shifts.index') }}" class="btn btn-sm btn-outline-primary">Kelola Shift</a>
</div>
@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="d-flex gap-2 mb-3">
                    <input type="text" id="searchProduct" class="form-control" placeholder="Cari produk...">
                    <select id="categoryFilter" class="form-select" style="max-width:220px">
                        <option value="">Semua Kategori</option>
                    </select>
                </div>
                <div id="productGrid" class="row g-2"></div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm sticky-top" style="top:1rem;">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <span>Pesanan</span>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-light text-dark" id="cartCount">0 item</span>
                    <button type="button" class="btn btn-sm btn-outline-light" id="clearCartBtn">Kosongkan</button>
                </div>
            </div>
            <div class="card-body p-0">
                <div id="cartEmpty" class="p-4 text-center text-muted">Belum ada item. Klik produk untuk menambah.</div>
                <div class="table-responsive" id="cartWrap" style="display:none; max-height:320px; overflow:auto;">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Produk</th>
                                <th style="width:130px">Qty</th>
                                <th class="text-end">Subtotal</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="cartBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white">
                <div class="d-flex justify-content-between mb-1">
                    <span>Subtotal</span>
                    <span class="fw-semibold" id="subtotalText">Rp 0</span>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label mb-1 small">Diskon (Rp)</label>
                        <input type="number" id="discountInput" class="form-control form-control-sm" min="0" value="0">
                    </div>
                    <div class="col-6">
                        <label class="form-label mb-1 small">Pajak (Rp)</label>
                        <input type="number" id="taxInput" class="form-control form-control-sm" min="0" value="0">
                    </div>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="fw-semibold">Total Bayar</span>
                    <span class="fw-bold fs-5" id="totalText">Rp 0</span>
                </div>
                <div class="mb-2">
                    <label class="form-label mb-1 small">Metode Pembayaran</label>
                    <select id="paymentMethod" class="form-select form-select-sm">
                        <option value="cash">Tunai</option>
                        <option value="qris">QRIS</option>
                        <option value="transfer">Transfer</option>
                        <option value="debit">Debit</option>
                    </select>
                </div>
                <div class="mb-2" id="cashSection">
                    <label class="form-label mb-1 small">Uang Diterima (Rp)</label>
                    <input type="number" id="cashInput" class="form-control" min="0" placeholder="Masukkan nominal uang">
                    <div class="d-flex gap-1 flex-wrap mt-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm cash-quick" data-value="exact">Uang Pas</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm cash-quick" data-value="10000">10.000</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm cash-quick" data-value="20000">20.000</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm cash-quick" data-value="50000">50.000</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm cash-quick" data-value="100000">100.000</button>
                    </div>
                </div>
                <div class="d-flex justify-content-between mb-3">
                    <span>Kembalian</span>
                    <span class="fw-semibold" id="changeText">Rp 0</span>
                </div>
                <button id="payBtn" class="btn btn-success w-100 btn-lg" disabled>Proses Pembayaran</button>
                <div id="msg" class="mt-2"></div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
const products = @json($products);

let cart = [];

function fmt(n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); }
function escapeHtml(s) { return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

function initCategories() {
    const cats = [...new Set(products.map(p => p.category).filter(Boolean))];
    const sel = document.getElementById('categoryFilter');
    cats.forEach(c => {
        const opt = document.createElement('option');
        opt.value = c; opt.textContent = c;
        sel.appendChild(opt);
    });
}

function renderProducts() {
    const q = document.getElementById('searchProduct').value.toLowerCase();
    const cat = document.getElementById('categoryFilter').value;
    const grid = document.getElementById('productGrid');
    const filtered = products.filter(p => {
        const matchQ = p.name.toLowerCase().includes(q);
        const matchCat = !cat || p.category === cat;
        return matchQ && matchCat;
    });
    if (filtered.length === 0) {
        grid.innerHTML = '<div class="col-12"><div class="text-muted text-center p-4">Produk tidak ditemukan.</div></div>';
        return;
    }
    grid.innerHTML = filtered.map(p => {
        const inCart = cart.find(i => i.product_id == p.id);
        const remaining = p.stock - (inCart ? inCart.qty : 0);
        const disabled = remaining <= 0;
        const img = p.image
            ? `<img src="${p.image}" alt="${escapeHtml(p.name)}" style="height:110px;object-fit:cover;" class="card-img-top">`
            : `<div class="d-flex align-items-center justify-content-center bg-light text-secondary" style="height:110px;font-size:2rem;">🍽️</div>`;
        return `
        <div class="col-6 col-md-4">
            <div class="card h-100 ${disabled ? 'opacity-50' : 'product-card'}" ${disabled ? '' : `onclick="addToCart(${p.id})"`} style="${disabled ? '' : 'cursor:pointer;'}">
                ${img}
                <div class="card-body p-2">
                    <div class="fw-semibold small" title="${escapeHtml(p.name)}">${escapeHtml(p.name)}</div>
                    <div class="text-success fw-bold small">${fmt(p.sell_price)}</div>
                    <div class="text-muted" style="font-size:.75rem">Stok: ${remaining}</div>
                </div>
            </div>
        </div>`;
    }).join('');
}

function addToCart(productId) {
    const p = products.find(x => x.id == productId);
    if (!p) return;
    const existing = cart.find(i => i.product_id == productId);
    const newQty = existing ? existing.qty + 1 : 1;
    if (newQty > p.stock) { alert('Stok tidak cukup'); return; }
    if (existing) existing.qty = newQty;
    else cart.push({product_id: p.id, name: p.name, price: p.sell_price, qty: 1, stock: p.stock});
    renderCart(); renderProducts();
}

function changeQty(idx, delta) {
    const item = cart[idx];
    const p = products.find(x => x.id == item.product_id);
    const newQty = item.qty + delta;
    if (newQty <= 0) { cart.splice(idx, 1); }
    else if (newQty > p.stock) { alert('Stok tidak cukup'); return; }
    else { item.qty = newQty; }
    renderCart(); renderProducts();
}

function removeItem(idx) {
    cart.splice(idx, 1);
    renderCart(); renderProducts();
}

function cartSubtotal() { return cart.reduce((s, i) => s + i.qty * i.price, 0); }
function getDiscount() { return Math.max(0, parseFloat(document.getElementById('discountInput').value) || 0); }
function getTax() { return Math.max(0, parseFloat(document.getElementById('taxInput').value) || 0); }
function grandTotal() {
    const subtotal = cartSubtotal();
    const discount = Math.min(getDiscount(), subtotal);
    return Math.max(0, subtotal - discount + getTax());
}

function renderCart() {
    const body = document.getElementById('cartBody');
    const empty = document.getElementById('cartEmpty');
    const wrap = document.getElementById('cartWrap');
    const count = cart.reduce((s, i) => s + i.qty, 0);
    document.getElementById('cartCount').textContent = count + ' item';
    if (cart.length === 0) {
        empty.style.display = 'block'; wrap.style.display = 'none';
    } else {
        empty.style.display = 'none'; wrap.style.display = 'block';
        body.innerHTML = cart.map((it, idx) => `
            <tr>
                <td>
                    <div class="fw-semibold small">${escapeHtml(it.name)}</div>
                    <div class="text-muted" style="font-size:.75rem">${fmt(it.price)}</div>
                </td>
                <td>
                    <div class="input-group input-group-sm">
                        <button class="btn btn-outline-secondary" onclick="changeQty(${idx}, -1)">-</button>
                        <input type="text" class="form-control text-center" value="${it.qty}" readonly>
                        <button class="btn btn-outline-secondary" onclick="changeQty(${idx}, 1)">+</button>
                    </div>
                </td>
                <td class="text-end fw-semibold small">${fmt(it.qty * it.price)}</td>
                <td class="text-end"><button class="btn btn-sm btn-outline-danger" onclick="removeItem(${idx})">&times;</button></td>
            </tr>`).join('');
    }
    updatePayment();
}

function updatePayment() {
    const subtotal = cartSubtotal();
    const discount = Math.min(getDiscount(), subtotal);
    const tax = getTax();
    const total = Math.max(0, subtotal - discount + tax);
    const method = document.getElementById('paymentMethod').value;
    const cashSection = document.getElementById('cashSection');
    const cashInput = document.getElementById('cashInput');

    document.getElementById('subtotalText').textContent = fmt(subtotal);
    document.getElementById('totalText').textContent = fmt(total);

    if (method === 'cash') {
        cashSection.style.display = '';
        const cash = parseFloat(cashInput.value) || 0;
        const change = cash - total;
        const changeEl = document.getElementById('changeText');
        changeEl.textContent = fmt(Math.max(0, change));
        changeEl.className = 'fw-semibold ' + (cash >= total && total > 0 ? 'text-success' : (cash > 0 ? 'text-danger' : ''));
        document.getElementById('payBtn').disabled = !(total > 0 && cash >= total);
    } else {
        cashSection.style.display = 'none';
        cashInput.value = total > 0 ? total : '';
        const changeEl = document.getElementById('changeText');
        changeEl.textContent = fmt(0);
        changeEl.className = 'fw-semibold text-success';
        document.getElementById('payBtn').disabled = !(total > 0);
    }
}

document.getElementById('cashInput').addEventListener('input', updatePayment);
document.getElementById('discountInput').addEventListener('input', updatePayment);
document.getElementById('taxInput').addEventListener('input', updatePayment);
document.getElementById('paymentMethod').addEventListener('change', updatePayment);
document.getElementById('searchProduct').addEventListener('input', renderProducts);
document.getElementById('categoryFilter').addEventListener('change', renderProducts);

document.querySelectorAll('.cash-quick').forEach(btn => {
    btn.addEventListener('click', () => {
        const v = btn.dataset.value;
        document.getElementById('cashInput').value = v === 'exact' ? grandTotal() : v;
        updatePayment();
    });
});

document.getElementById('clearCartBtn').addEventListener('click', () => {
    if (cart.length === 0) return;
    cart = [];
    document.getElementById('msg').innerHTML = '';
    renderCart(); renderProducts();
});

async function refreshProducts() {
    try {
        const res = await fetch('/api/products', { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const fresh = await res.json();
        products.length = 0;
        fresh.forEach(p => products.push({
            id: p.id,
            name: p.name,
            category: p.category || '-',
            sell_price: Number(p.sell_price),
            stock: Number(p.stock),
            image: p.image || null,
        }));
        cart = cart.map(it => {
            const p = products.find(x => x.id == it.product_id);
            if (!p) return null;
            return { ...it, stock: p.stock, price: p.sell_price, qty: Math.min(it.qty, p.stock) };
        }).filter(it => it && it.qty > 0);
        renderProducts(); renderCart();
    } catch (_) {}
}

document.getElementById('payBtn').onclick = async function() {
    const subtotal = cartSubtotal();
    const discount = Math.min(getDiscount(), subtotal);
    const tax = getTax();
    const total = Math.max(0, subtotal - discount + tax);
    const paymentMethod = document.getElementById('paymentMethod').value;
    const cash = paymentMethod === 'cash' ? (parseFloat(document.getElementById('cashInput').value) || 0) : total;
    if (cart.length === 0) return;
    if (paymentMethod === 'cash' && cash < total) {
        document.getElementById('msg').innerHTML = '<div class="alert alert-danger">Uang diterima kurang.</div>';
        return;
    }
    this.disabled = true;
    this.textContent = 'Memproses...';
    try {
        const res = await fetch('/transactions', {
            method: 'POST',
            headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN': '{{ csrf_token() }}'},
            body: JSON.stringify({
                items: cart.map(i => ({product_id: i.product_id, qty: i.qty})),
                discount_amount: discount,
                tax_amount: tax,
                payment_method: paymentMethod,
                paid_amount: cash,
            })
        });
        const json = await res.json();
        if (res.ok && json.success) {
            const change = Number(json.change_amount ?? (cash - total));
            const methodLabels = {cash: 'Tunai', qris: 'QRIS', transfer: 'Transfer', debit: 'Debit'};
            document.getElementById('msg').innerHTML = `
                <div class="alert alert-success">
                    <div class="fw-bold">Pembayaran berhasil!</div>
                    <div>ID Transaksi: #${json.transaction_id}</div>
                    <div>Subtotal: ${fmt(json.subtotal ?? subtotal)}</div>
                    <div>Diskon: ${fmt(json.discount_amount ?? discount)}</div>
                    <div>Pajak: ${fmt(json.tax_amount ?? tax)}</div>
                    <div>Total: ${fmt(json.total)}</div>
                    <div>Metode: ${escapeHtml(methodLabels[json.payment_method] || json.payment_method)}</div>
                    <div>Dibayar: ${fmt(json.paid_amount ?? cash)}</div>
                    <div>Kembalian: ${fmt(change)}</div>
                    <a href="/transactions/${json.transaction_id}" class="btn btn-sm btn-outline-success mt-2">Lihat Detail / Cetak Struk</a>
                </div>`;
            cart = [];
            document.getElementById('cashInput').value = '';
            document.getElementById('discountInput').value = '0';
            document.getElementById('taxInput').value = '0';
            document.getElementById('paymentMethod').value = 'cash';
            await refreshProducts();
        } else {
            const msg = json.message || (json.errors ? Object.values(json.errors).flat().join(' ') : 'Gagal menyimpan transaksi.');
            document.getElementById('msg').innerHTML = `<div class="alert alert-danger">${escapeHtml(msg)}</div>`;
            await refreshProducts();
        }
    } catch (e) {
        document.getElementById('msg').innerHTML = '<div class="alert alert-danger">Terjadi kesalahan jaringan/server.</div>';
    } finally {
        this.disabled = false;
        this.textContent = 'Proses Pembayaran';
        updatePayment();
    }
};

initCategories();
renderProducts();
renderCart();
</script>
<style>
.product-card:hover { border-color: #198754; box-shadow: 0 .25rem .5rem rgba(0,0,0,.08); }
</style>
@endpush
@endsection

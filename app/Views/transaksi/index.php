<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php if (!empty($success)): ?><div class="md-alert md-alert-success"><?= esc($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="md-alert md-alert-error"><?= esc($error) ?></div><?php endif; ?>
<section class="md-page-head"><div><span class="md-kicker">POINT OF SALE</span><h2>Transaksi Penjualan</h2><p>Pilih barang, masukkan jumlah, periksa total, lalu selesaikan pembayaran.</p></div><a class="md-button md-button-light" href="<?= site_url((session()->get('role')==='admin'?'admin':'kasir').'/transaksi/riwayat') ?>">Riwayat Transaksi</a></section>
<?php if (session()->get('role')==='admin'): ?><section class="md-card" style="padding:16px;margin-bottom:16px"><form method="get" class="md-filter-form"><div class="md-filter-field"><label for="posBranch">Cabang transaksi</label><select id="posBranch" name="cabang" onchange="this.form.submit()"><?php foreach($branches as $b): ?><option value="<?= esc($b['kode_cabang'],'attr') ?>" <?= $selectedBranch===$b['kode_cabang']?'selected':'' ?>><?= esc($b['nama_cabang']) ?> (<?= esc($b['kode_cabang']) ?>)</option><?php endforeach; ?></select></div></form></section><?php endif; ?>
<?php if (!$selectedBranch): ?><section class="md-card" style="padding:24px">Belum ada cabang aktif. Tambahkan cabang terlebih dahulu.</section>
<?php elseif (!$products): ?><section class="md-card" style="padding:24px">Belum ada produk aktif yang memiliki stok tersedia pada cabang ini. Tambahkan produk dan stok awal melalui menu Data Produk.</section>
<?php else: ?>
<form method="post" action="<?= site_url((session()->get('role')==='admin'?'admin':'kasir').'/transaksi/simpan') ?>" id="checkoutForm" class="pos-layout">
<?= csrf_field() ?><input type="hidden" name="kode_cabang" value="<?= esc($selectedBranch,'attr') ?>">
<section class="md-card pos-left">
<div class="pos-card-head">
    <div><span class="md-kicker">DAFTAR PRODUK</span><h3>Pilih Produk</h3></div>
    <span class="md-badge" id="posProductCount"><?= count($products) ?> produk tersedia</span>
</div>

<div class="pos-product-picker">
    <div class="pos-product-search-row">
        <label class="pos-product-search" for="posProductSearch">
            <span class="pos-search-symbol" aria-hidden="true"></span>
            <input type="search" id="posProductSearch" placeholder="Cari nama, kode barang, atau barcode..." autocomplete="off" aria-label="Cari produk">
            <kbd>⌕</kbd>
        </label>
        <span class="pos-product-hint">Klik kartu produk untuk menambahkan ke keranjang</span>
    </div>

    <div class="pos-product-grid" id="posProductGrid">
        <?php foreach($products as $p): ?>
            <button
                class="pos-product-card"
                type="button"
                data-add-product="<?= esc($p['kode_barang'],'attr') ?>"
                data-search="<?= esc(($p['nama_barang'] ?? '').' '.($p['kode_barang'] ?? '').' '.($p['barcode'] ?? ''),'attr') ?>"
                aria-label="Tambah <?= esc($p['nama_barang'],'attr') ?> ke keranjang"
            >
                <span class="pos-product-card-top">
                    <span class="pos-product-card-icon" aria-hidden="true">▣</span>
                    <span class="pos-product-stock">Stok <?= number_format((int)$p['jumlah_stok'],0,',','.') ?> <?= esc($p['satuan']) ?></span>
                </span>
                <span class="pos-product-name"><?= esc($p['nama_barang']) ?></span>
                <span class="pos-product-code"><?= esc($p['kode_barang']) ?></span>
                <span class="pos-product-card-bottom">
                    <strong class="pos-product-price">Rp<?= number_format((float)$p['harga_jual'],0,',','.') ?></strong>
                    <span class="pos-product-add">＋ Tambah</span>
                </span>
            </button>
        <?php endforeach; ?>
    </div>

    <div class="pos-search-empty" id="posSearchEmpty" hidden>
        <span aria-hidden="true">⌕</span>
        <strong>Produk tidak ditemukan</strong>
        <small>Coba gunakan nama, kode barang, atau barcode yang berbeda.</small>
    </div>

    <select id="posProduct" class="pos-product-source" aria-hidden="true" tabindex="-1">
        <option value="">Pilih produk...</option>
        <?php foreach($products as $p): ?>
            <option value="<?= esc($p['kode_barang'],'attr') ?>"
                data-name="<?= esc($p['nama_barang'],'attr') ?>"
                data-price="<?= (int)$p['harga_jual'] ?>"
                data-stock="<?= (int)$p['jumlah_stok'] ?>"
                data-unit="<?= esc($p['satuan'],'attr') ?>">
                <?= esc($p['nama_barang']) ?> — <?= esc($p['kode_barang']) ?>
                (stok <?= number_format((int)$p['jumlah_stok'],0,',','.') ?>)
            </option>
        <?php endforeach; ?>
    </select>
    <button class="pos-product-source" type="button" id="addProductToCart" tabindex="-1" aria-hidden="true">Tambah</button>
</div>

<div class="pos-cart-heading">
    <div><span class="md-kicker">PESANAN</span><h4>Keranjang Belanja</h4></div>
    <span class="pos-cart-count" id="posCartCount">0 produk</span>
</div>
<div class="md-table-wrap"><table class="md-table pos-cart-table"><thead><tr><th>Barang</th><th>Harga</th><th>Qty</th><th>Diskon</th><th>Subtotal</th><th></th></tr></thead><tbody id="cartBody"><tr id="cartEmpty"><td colspan="6" class="pos-empty">Keranjang masih kosong. Pilih produk untuk memulai transaksi.</td></tr></tbody></table></div>
</section>
<aside class="md-card pos-summary"><span class="md-kicker">RINGKASAN PEMBAYARAN</span><h3>Total Belanja</h3><div class="pos-total" id="grandTotal">Rp0</div><div class="md-field"><label for="paymentMethod">Metode pembayaran</label><select name="metode" id="paymentMethod" required><option value="TUNAI">Tunai</option><option value="QRIS">QRIS</option><option value="DEBIT">Kartu Debit</option><option value="TRANSFER">Transfer</option></select></div><div class="md-field" id="cashPaymentField"><label for="paidAmount">Nominal diterima (Rp)</label><input id="paidAmount" name="nominal_dibayar" type="text" inputmode="numeric" data-rupiah-input value="0" required><small>Untuk pembayaran non-tunai, sistem mencatat pembayaran sesuai total belanja.</small></div><div class="pos-change-row"><span>Kembalian</span><strong id="changeAmount">Rp0</strong></div><button class="md-button md-button-primary pos-pay-button" type="submit">Selesaikan Transaksi</button><p class="pos-safe-note">Stok diperiksa ulang dan dikurangi secara otomatis ketika transaksi berhasil.</p></aside></form>
<?php endif; ?>
<section class="md-card" style="margin-top:20px;padding:18px"><div class="pos-card-head"><div><span class="md-kicker">AKTIVITAS CABANG</span><h3>Transaksi Terbaru</h3></div></div><div class="md-table-wrap"><table class="md-table"><thead><tr><th>No. Transaksi</th><th>Waktu</th><th>Kasir</th><th>Total</th><th>Status</th></tr></thead><tbody><?php if(!$recent): ?><tr><td colspan="5">Belum ada transaksi.</td></tr><?php endif; ?><?php foreach($recent as $r): ?><tr><td><a href="<?= site_url((session()->get('role')==='admin'?'admin':'kasir').'/transaksi/struk/'.rawurlencode($r['no_transaksi'])) ?>"><?= esc($r['no_transaksi']) ?></a></td><td><?= esc($r['tanggal_waktu']) ?></td><td><?= esc($r['nama_lengkap']) ?></td><td>Rp<?= number_format((float)$r['total_belanja'],0,',','.') ?></td><td><?= esc(ucfirst($r['status'])) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<script>
(() => {
 const select=document.getElementById('posProduct');
 const add=document.getElementById('addProductToCart');
 const body=document.getElementById('cartBody');
 if(!select||!add||!body)return;

 const money=n=>'Rp'+Number(n||0).toLocaleString('id-ID');
 const fmt=n=>Number(n||0).toLocaleString('id-ID');
 const totalEl=document.getElementById('grandTotal');
 const paid=document.getElementById('paidAmount');
 const method=document.getElementById('paymentMethod');
 const change=document.getElementById('changeAmount');
 const cartCount=document.getElementById('posCartCount');
 const searchInput=document.getElementById('posProductSearch');
 const productGrid=document.getElementById('posProductGrid');
 const productCount=document.getElementById('posProductCount');
 const searchEmpty=document.getElementById('posSearchEmpty');
 const productCards=productGrid ? Array.from(productGrid.querySelectorAll('[data-add-product]')) : [];
 const cart=new Map();

 function digits(v){return Number(String(v||'').replace(/\D/g,''))||0;}
 function totals(){
     let t=0;
     cart.forEach(x=>t+=Math.max(0,x.price*x.qty-x.discount));
     totalEl.textContent=money(t);
     const cash=method.value==='TUNAI'?digits(paid.value):t;
     change.textContent=money(Math.max(0,cash-t));
     document.getElementById('cashPaymentField').style.display=method.value==='TUNAI'?'':'none';
     paid.required=method.value==='TUNAI';
 }
 function escapeHtml(v){
     return String(v).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 }
 function render(){
     body.innerHTML='';
     if(cartCount) cartCount.textContent=cart.size+' produk';
     if(!cart.size){
         body.innerHTML='<tr><td colspan="6" class="pos-empty">Keranjang masih kosong. Pilih produk untuk memulai transaksi.</td></tr>';
         totals();
         return;
     }
     let i=0;
     cart.forEach((x,code)=>{
         const tr=document.createElement('tr');
         tr.innerHTML=`<td><strong>${escapeHtml(x.name)}</strong><small class="pos-code">${escapeHtml(code)} · stok ${fmt(x.stock)}</small><input type="hidden" name="items[${i}][kode_barang]" value="${escapeHtml(code)}"></td><td>${money(x.price)}</td><td><input class="pos-number" type="number" min="1" max="${x.stock}" name="items[${i}][qty]" value="${x.qty}" data-code="${escapeHtml(code)}" data-kind="qty"></td><td><input class="pos-number" type="text" inputmode="numeric" value="${fmt(x.discount)}" data-code="${escapeHtml(code)}" data-kind="discount"><input type="hidden" name="items[${i}][voucher]" value="${x.discount}" data-voucher="${escapeHtml(code)}"></td><td>${money(Math.max(0,x.price*x.qty-x.discount))}</td><td><button type="button" class="md-button md-button-small md-button-danger" data-remove="${escapeHtml(code)}">×</button></td>`;
         body.appendChild(tr);
         i++;
     });
     totals();
 }

 function addSelectedProduct(){
     const o=select.options[select.selectedIndex];
     if(!o || !o.value)return;
     const code=o.value;
     if(cart.has(code)){
         const x=cart.get(code);
         if(x.qty<x.stock)x.qty++;
     } else {
         cart.set(code,{name:o.dataset.name,price:Number(o.dataset.price),stock:Number(o.dataset.stock),qty:1,discount:0});
     }
     select.value='';
     render();
 }

 add.addEventListener('click',addSelectedProduct);

 if(productGrid){
     productGrid.addEventListener('click',e=>{
         const card=e.target.closest('[data-add-product]');
         if(!card)return;
         select.value=card.dataset.addProduct;
         addSelectedProduct();
         card.classList.add('is-added');
         window.setTimeout(()=>card.classList.remove('is-added'),220);
     });
 }

 function filterProducts(){
     if(!searchInput||!productGrid)return;
     const query=searchInput.value.trim().toLocaleLowerCase('id-ID');
     let visible=0;
     productCards.forEach(card=>{
         const content=(card.dataset.search||'').toLocaleLowerCase('id-ID');
         const matched=!query||content.includes(query);
         card.hidden=!matched;
         if(matched)visible++;
     });
     if(productCount){
         productCount.textContent=query ? `${visible} produk ditemukan` : `${visible} produk tersedia`;
     }
     if(searchEmpty)searchEmpty.hidden=visible!==0;
 }
 if(searchInput)searchInput.addEventListener('input',filterProducts);

 body.addEventListener('change',e=>{
     const el=e.target,code=el.dataset.code;
     if(!code||!cart.has(code))return;
     const x=cart.get(code);
     if(el.dataset.kind==='qty')x.qty=Math.max(1,Math.min(x.stock,Number(el.value)||1));
     if(el.dataset.kind==='discount')x.discount=Math.min(x.price*x.qty,digits(el.value));
     render();
 });
 body.addEventListener('click',e=>{
     const b=e.target.closest('[data-remove]');
     if(b){cart.delete(b.dataset.remove);render();}
 });
 paid.addEventListener('input',totals);
 method.addEventListener('change',totals);

 document.getElementById('checkoutForm').addEventListener('submit',e=>{
     if(!cart.size){e.preventDefault();alert('Keranjang masih kosong.');return;}
     let total=0;
     cart.forEach(x=>total+=Math.max(0,x.price*x.qty-x.discount));
     if(method.value==='TUNAI'&&digits(paid.value)<total){
         e.preventDefault();
         alert('Nominal pembayaran belum mencukupi.');
     }
 });
 filterProducts();
 totals();
})();
</script>
<?= $this->endSection() ?>

<?php /** login.php — halaman login. */ ?>
<div class="login-shell">
  <div class="login-intro">
    <div class="brand large"><span class="brand-mark">SB</span><span>Sahabat Bansos</span></div>
    <p class="eyebrow">SISTEM PAKAR BANTUAN SOSIAL</p>
    <h1>Data terverifikasi.<br><em>Keputusan lebih terarah.</em></h1>
    <p class="intro-copy">Portal pengajuan, survei lapangan, dan peninjauan hasil bantuan sosial dalam satu alur.</p>
    <div class="login-steps"><span>01 · Ajukan</span><span>02 · Survei</span><span>03 · Tinjau</span></div>
  </div>

  <div class="login-card">
    <p class="eyebrow"><?= $page === 'register' ? 'PENDAFTARAN AKUN' : 'SELAMAT DATANG' ?></p>
    <h2><?= $page === 'register' ? 'Daftar akun Sahabat Bansos' : 'Masuk ke akun' ?></h2>
    <p class="muted-text"><?= $page === 'register' ? 'Pilih jenis akun sesuai jalur pengajuan yang akan digunakan.' : 'Login untuk mengajukan dan memantau permohonan bantuan.' ?></p>
    <?php if ($flash): ?><div class="alert <?= h($flash['type']) ?>"><?= h($flash['message']) ?></div><?php endif; ?>
    <?php if ($loginError): ?><div class="alert danger"><?= h($loginError) ?></div><?php endif; ?>

    <?php if ($page === 'register'): ?>
      <form method="post" action="index.php?page=register" class="stack">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
        <input type="hidden" name="action" value="register">
        <label>Nama lengkap pemilik akun<input name="nama_akun" maxlength="100" autocomplete="name" required placeholder="Nama lengkap"></label>
        <label>NIK (16 angka)<input name="nik" inputmode="numeric" pattern="[0-9]{16}" minlength="16" maxlength="16" autocomplete="off" required placeholder="Masukkan 16 digit NIK"></label>
        <label>Jenis akun
          <select name="jenis_akun" id="jenis-akun" required>
            <option value="warga">Masyarakat (pengajuan mandiri)</option>
            <option value="kepala_desa">Kepala desa (pengajuan melalui desa)</option>
          </select>
        </label>
        <div id="data-desa" hidden>
          <p class="tiny muted-text">Data berikut akan diperiksa Admin sebelum akun kepala desa dapat digunakan.</p>
          <label>Provinsi
            <select name="provinsi_desa" id="reg-provinsi" required>
              <option value="">Memuat daftar provinsi...</option>
            </select>
          </label>
          <label>Kabupaten / kota
            <select name="kabupaten_desa" id="reg-kabupaten" required disabled>
              <option value="">Pilih provinsi terlebih dahulu</option>
            </select>
          </label>
          <label>Kecamatan
            <select name="kecamatan_desa" id="reg-kecamatan" required disabled>
              <option value="">Pilih kabupaten/kota terlebih dahulu</option>
            </select>
          </label>
          <label>Nama desa / kelurahan
            <select name="nama_desa" id="reg-desa" required disabled>
              <option value="">Pilih kecamatan terlebih dahulu</option>
            </select>
          </label>
          <p id="reg-wilayah-status" class="tiny muted-text" role="status" aria-live="polite">Memuat data wilayah Indonesia...</p>
          <button id="reg-wilayah-retry" class="btn secondary tiny" type="button" hidden>Coba Lagi</button>
          <label>Nomor identitas / SK kepala desa<input name="nomor_identitas_desa" maxlength="100" placeholder="Nomor SK atau identitas jabatan"></label>
        </div>
        <label>Username<input name="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9_.-]+" autocomplete="username" required placeholder="Buat username"></label>
        <label>Password<input name="password" type="password" minlength="8" autocomplete="new-password" required placeholder="Minimal 8 karakter"></label>
        <label>Ulangi password<input name="password_confirm" type="password" minlength="8" autocomplete="new-password" required placeholder="Ulangi password"></label>
        <button class="btn primary full" type="submit">Buat akun <span>→</span></button>
      </form>
      <script>
        (function(){
          const select=document.getElementById('jenis-akun');
          const box=document.getElementById('data-desa');
          const fields=box.querySelectorAll('input, select');
          function sync(){const head=select.value==='kepala_desa';box.hidden=!head;fields.forEach(el=>el.required=head);}
          select.addEventListener('change',sync);sync();

          const apiHosts=[
            {base:'https://wilayah.id/api',format:'json'},
            {base:'https://wilayah.web.id/api',format:'paged'}
          ];
          const province=document.getElementById('reg-provinsi');
          const regency=document.getElementById('reg-kabupaten');
          const district=document.getElementById('reg-kecamatan');
          const village=document.getElementById('reg-desa');
          const status=document.getElementById('reg-wilayah-status');
          const retry=document.getElementById('reg-wilayah-retry');
          const selects=[province,regency,district,village];

          function options(el,rows,placeholder){
            el.replaceChildren();
            const first=document.createElement('option');first.value='';first.textContent=placeholder;el.appendChild(first);
            rows.forEach(row=>{const opt=document.createElement('option');opt.value=row.name;opt.textContent=row.name;opt.dataset.code=row.code;el.appendChild(opt);});
            el.disabled=rows.length===0;
          }
          async function request(url){
            const controller=new AbortController();
            const timer=window.setTimeout(()=>controller.abort(),12000);
            try{
              const response=await fetch(url,{mode:'cors',cache:'no-store',headers:{Accept:'application/json'},signal:controller.signal});
              if(!response.ok)throw new Error('HTTP '+response.status);
              return await response.json();
            }finally{window.clearTimeout(timer);}
          }
          async function load(level,code){
            let lastError;
            for(const host of apiHosts){
              try{
                const path={
                  provinces:host.format==='json'?'/provinces.json':'/provinces?limit=100&page=1',
                  regencies:host.format==='json'?'/regencies/'+encodeURIComponent(code)+'.json':'/regencies/'+encodeURIComponent(code)+'?limit=100&page=1',
                  districts:host.format==='json'?'/districts/'+encodeURIComponent(code)+'.json':'/districts/'+encodeURIComponent(code)+'?limit=100&page=1',
                  villages:host.format==='json'?'/villages/'+encodeURIComponent(code)+'.json':'/villages/'+encodeURIComponent(code)+'?limit=100&page=1'
                }[level];
                const payload=await request(host.base+path);
                if(!Array.isArray(payload.data))throw new Error('Format respons API tidak sesuai');
                let rows=payload.data;
                if(host.format==='paged'&&Number(payload.meta?.totalPages||1)>1){
                  for(let page=2;page<=Number(payload.meta.totalPages);page++){
                    const next=await request(host.base+path.replace('page=1','page='+page));
                    if(Array.isArray(next.data))rows=rows.concat(next.data);
                  }
                }
                rows=rows.map(row=>({code:String(row.code),name:String(row.name)}));
                if(rows.length)return rows;
                throw new Error('Data wilayah kosong');
              }catch(error){lastError=error;console.warn('API wilayah gagal:',host.base,error);}
            }
            throw lastError||new Error('API wilayah tidak tersedia');
          }
          function reset(level){
            const labels=['Pilih provinsi terlebih dahulu','Pilih kabupaten/kota terlebih dahulu','Pilih kecamatan terlebih dahulu'];
            for(let i=level+1;i<selects.length;i++)options(selects[i],[],labels[i-1]);
          }
          async function loadProvinces(){
            retry.hidden=true;province.disabled=true;status.textContent='Memuat daftar provinsi...';
            try{const rows=await load('provinces');options(province,rows,'Pilih provinsi');reset(0);status.textContent=rows.length+' provinsi tersedia.';}
            catch(error){console.error(error);province.disabled=false;options(province,[],'Daftar provinsi gagal dimuat');status.textContent='Data wilayah belum dapat dihubungi. Periksa koneksi lalu tekan Coba Lagi.';retry.hidden=false;}
          }
          province.addEventListener('change',async()=>{reset(0);const code=province.selectedOptions[0]?.dataset.code;if(!code)return;retry.hidden=true;status.textContent='Memuat kabupaten/kota...';try{const rows=await load('regencies',code);options(regency,rows,'Pilih kabupaten/kota');status.textContent=rows.length+' kabupaten/kota tersedia.';}catch(error){console.error(error);status.textContent='Kabupaten/kota gagal dimuat. Tekan Coba Lagi.';retry.hidden=false;}});
          regency.addEventListener('change',async()=>{reset(1);const code=regency.selectedOptions[0]?.dataset.code;if(!code)return;retry.hidden=true;status.textContent='Memuat kecamatan...';try{const rows=await load('districts',code);options(district,rows,'Pilih kecamatan');status.textContent=rows.length+' kecamatan tersedia.';}catch(error){console.error(error);status.textContent='Kecamatan gagal dimuat. Tekan Coba Lagi.';retry.hidden=false;}});
          district.addEventListener('change',async()=>{reset(2);const code=district.selectedOptions[0]?.dataset.code;if(!code)return;retry.hidden=true;status.textContent='Memuat desa/kelurahan...';try{const rows=await load('villages',code);options(village,rows,'Pilih desa/kelurahan');status.textContent=rows.length+' desa/kelurahan tersedia.';}catch(error){console.error(error);status.textContent='Desa/kelurahan gagal dimuat. Tekan Coba Lagi.';retry.hidden=false;}});
          retry.addEventListener('click',loadProvinces);
          loadProvinces();
        })();
      </script>
      <p class="tiny muted-text"><a href="index.php?page=login">Sudah punya akun? Masuk</a></p>
    <?php else: ?>
      <form method="post" action="index.php?page=login" class="stack">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
        <input type="hidden" name="action" value="login">
        <label>Username<input name="username" autocomplete="username" required placeholder="Masukkan username"></label>
        <label>Password<input name="password" type="password" autocomplete="current-password" required placeholder="Masukkan password"></label>
        <button class="btn primary full" type="submit">Masuk <span>→</span></button>
      </form>
      <p class="tiny muted-text"><a href="index.php?page=register">Belum punya akun? Daftar di sini</a></p>
      
      <p class="tiny muted-text">Untuk demo lokal. Password pada data SQL awal belum di-hash.</p>
    <?php endif; ?>
  </div>
</div>

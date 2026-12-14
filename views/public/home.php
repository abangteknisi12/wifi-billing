<?php
$companyName = (string) ($settings['company_name'] ?? 'NetBill');
$tagline = (string) ($settings['company_tagline'] ?? 'Internet cepat, tagihan mudah.');
$phone = (string) ($settings['company_phone'] ?? '');
$address = (string) ($settings['company_address'] ?? '');
$packageCount = count($packages);
$featuredIndex = $packageCount >= 2 ? 1 : 0;
?>
<section class="hero">
    <div class="container hero__grid">
        <div>
            <span class="eyebrow">WiFi rumah tanpa ribet</span>
            <h1>Internet cepat,<br><span>tagihan cukup dari HP.</span></h1>
            <p class="hero__lead">
                <?= e($tagline) ?> Daftar online, pilih paket, dan bayar tagihan bulanan
                lewat QRIS, e-wallet, virtual account, atau transfer bank.
            </p>
            <div class="hero__cta">
                <a class="btn btn-primary btn-lg" href="<?= e(url('/daftar')) ?>">Daftar Sekarang</a>
                <a class="btn btn-secondary btn-lg" href="<?= e(url('/login')) ?>">Cek Tagihan</a>
            </div>
            <div class="hero__trust">
                <span class="chip">QRIS</span>
                <span class="chip">GoPay / ShopeePay</span>
                <span class="chip">Virtual Account</span>
                <span class="chip">Transfer Bank</span>
            </div>
            <div class="hero__stats">
                <div class="hero__stat">
                    <strong><?= number_format($activeCustomers, 0, ',', '.') ?>+</strong>
                    <span>Pelanggan aktif</span>
                </div>
                <div class="hero__stat">
                    <strong><?= $packageCount ?></strong>
                    <span>Pilihan paket</span>
                </div>
                <div class="hero__stat">
                    <strong><?= $lowestPrice > 0 ? money($lowestPrice) : '-' ?></strong>
                    <span>Mulai per bulan</span>
                </div>
            </div>
        </div>

        <div class="hero-card" aria-hidden="true">
            <div class="hero-card__top">
                <span class="hero-card__label">Tagihan Bulanan</span>
                <span class="hero-card__dot"></span>
            </div>
            <div class="hero-card__panel">
                <div class="hero-card__label">Total tagihan</div>
                <div class="hero-card__amount"><?= $lowestPrice > 0 ? money($lowestPrice) : 'Rp 150.000' ?><span> / bulan</span></div>
                <div class="hero-card__meta">
                    <div>Jatuh tempo<strong>Tanggal 10</strong></div>
                    <div style="text-align: right;">Status<strong style="color:#6ee7b7;">Siap dibayar</strong></div>
                </div>
                <div class="hero-card__methods">
                    <div class="hero-card__method">QRIS</div>
                    <div class="hero-card__method">E-Wallet</div>
                    <div class="hero-card__method">Bank</div>
                </div>
                <div class="hero-card__paid"><span>✓</span> Pembayaran otomatis tercatat</div>
            </div>
        </div>
    </div>
</section>

<section class="section" id="paket">
    <div class="container">
        <div class="section-head section-head--center">
            <span class="eyebrow">Paket internet</span>
            <h2>Pilih kecepatan yang pas untuk rumahmu</h2>
            <p>Harga transparan, tanpa biaya tersembunyi. Semua paket sudah termasuk perangkat dan dukungan teknis.</p>
        </div>

        <?php if ($packages === []): ?>
            <div class="card">
                <div class="empty-state">
                    <div class="empty-state__icon">!</div>
                    <h3>Paket belum tersedia</h3>
                    <p>Admin belum menambahkan paket internet. Silakan hubungi kami untuk informasi lebih lanjut.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="package-grid">
                <?php foreach ($packages as $index => $package): ?>
                    <?php $featured = $index === $featuredIndex; ?>
                    <article class="package-card <?= $featured ? 'package-card--featured' : '' ?>">
                        <?php if ($featured): ?>
                            <span class="package-card__tag">Paling populer</span>
                        <?php endif; ?>
                        <span class="package-card__name"><?= e($package['name']) ?></span>
                        <div class="package-card__speed"><?= (int) $package['speed_mbps'] ?><span> Mbps</span></div>
                        <p class="package-card__desc"><?= e($package['description'] ?: 'Koneksi stabil untuk streaming, belajar, dan bekerja dari rumah.') ?></p>
                        <div class="package-card__price">
                            <strong><?= money($package['price']) ?></strong>
                            <span>/ bulan</span>
                        </div>
                        <?php $features = feature_list($package['features'] ?? null); ?>
                        <?php if ($features !== []): ?>
                            <ul class="package-card__features">
                                <?php foreach (array_slice($features, 0, 5) as $feature): ?>
                                    <li><?= e($feature) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <ul class="package-card__features">
                                <li>Unlimited tanpa FUP</li>
                                <li>Instalasi cepat</li>
                                <li>Dukungan pelanggan</li>
                            </ul>
                        <?php endif; ?>
                        <a class="btn <?= $featured ? 'btn-primary' : 'btn-secondary' ?> btn-block" href="<?= e(url('/daftar?package_id=' . $package['id'])) ?>">Pilih Paket</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section section--soft" id="cara">
    <div class="container">
        <div class="section-head section-head--center">
            <span class="eyebrow">Mudah &amp; cepat</span>
            <h2>Berlangganan dalam 3 langkah</h2>
            <p>Tanpa antre, tanpa ribet. Semua proses dilakukan secara online.</p>
        </div>
        <div class="steps">
            <div class="step-card">
                <span class="step-card__num">1</span>
                <h3>Daftar online</h3>
                <p>Isi data diri, pilih paket, dan tentukan alamat pemasangan. Proses kurang dari 3 menit.</p>
            </div>
            <div class="step-card">
                <span class="step-card__num">2</span>
                <h3>Bayar &amp; jadwalkan instalasi</h3>
                <p>Bayar tagihan instalasi secara online atau transfer. Tim kami akan menghubungi Anda untuk jadwal pemasangan.</p>
            </div>
            <div class="step-card">
                <span class="step-card__num">3</span>
                <h3>Nikmati internetnya</h3>
                <p>Setelah instalasi selesai, layanan langsung aktif. Tagihan berikutnya otomatis muncul di portal.</p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="feature-grid">
            <div class="feature-card">
                <div class="feature-card__icon">⚡</div>
                <h3>Pembayaran instan</h3>
                <p>Bayar tagihan kapan saja. Status lunas langsung tercatat setelah pembayaran dikonfirmasi.</p>
            </div>
            <div class="feature-card">
                <div class="feature-card__icon">🔔</div>
                <h3>Tagihan otomatis</h3>
                <p>Tagihan bulanan dibuat otomatis sesuai tanggal tagihan Anda, tanpa perlu diingat manual.</p>
            </div>
            <div class="feature-card">
                <div class="feature-card__icon">🛡️</div>
                <h3>Aman &amp; transparan</h3>
                <p>Riwayat pembayaran dan rincian tagihan tersimpan rapi dan dapat diunduh kapan saja.</p>
            </div>
            <div class="feature-card">
                <div class="feature-card__icon">💬</div>
                <h3>Dukungan pelanggan</h3>
                <p>Butuh bantuan? Hubungi tim kami melalui WhatsApp atau email yang tersedia di website.</p>
            </div>
        </div>
    </div>
</section>

<section class="section section--soft" id="faq">
    <div class="container">
        <div class="section-head section-head--center">
            <span class="eyebrow">Pertanyaan umum</span>
            <h2>Hal yang sering ditanyakan</h2>
        </div>
        <div class="faq">
            <details>
                <summary>Bagaimana cara mendaftar layanan?</summary>
                <p>Klik tombol Daftar Sekarang, pilih paket, lalu isi data diri dan alamat pemasangan. Setelah mendaftar, Anda akan mendapatkan tagihan instalasi yang dapat dibayar online.</p>
            </details>
            <details>
                <summary>Metode pembayaran apa saja yang tersedia?</summary>
                <p>Kami mendukung pembayaran online melalui QRIS, e-wallet, virtual account, dan kartu (melalui Midtrans), serta transfer bank manual dengan konfirmasi bukti pembayaran.</p>
            </details>
            <details>
                <summary>Kapan layanan mulai aktif?</summary>
                <p>Layanan aktif setelah pembayaran tagihan instalasi dikonfirmasi dan proses pemasangan selesai dilakukan oleh tim teknis.</p>
            </details>
            <details>
                <summary>Bagaimana jika tagihan terlambat dibayar?</summary>
                <p>Pastikan tagihan dibayar sebelum tanggal jatuh tempo. Layanan dapat ditangguhkan sementara jika tagihan melewati masa tenggang, dan akan aktif kembali setelah pembayaran lunas.</p>
            </details>
        </div>

        <div class="cta-band mt-4">
            <div>
                <h2>Siap pasang WiFi di rumah?</h2>
                <p>Daftar sekarang dan tim kami akan menghubungi Anda untuk proses instalasi.</p>
            </div>
            <a class="btn btn-primary btn-lg" href="<?= e(url('/daftar')) ?>">Mulai Pendaftaran</a>
        </div>
    </div>
</section>

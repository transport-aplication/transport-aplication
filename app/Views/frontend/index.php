                                <select id="origin-select-detail" class="form-select">
                                    <option value="medan">Medan (Dalam Sumut)</option>
                                    <option value="jakarta">Jakarta (Luar Sumut)</option>
                                    <option value="palembang">Palembang (Luar Sumut)</option>
                                    <option value="surabaya">Surabaya (Luar Sumut)</option>
                                    <option value="gps">Lokasi GPS Saya</option>
                                </select>
                                <button type="button" id="btn-use-gps" class="btn-outline-sm" title="Deteksi GPS">
                                    GPS
                                </button>
                            </div>
                        </div>

                        <div class="trip-toggle" role="group" aria-label="Tipe Perjalanan">
                            <button type="button" id="btn-trip-roundtrip" class="toggle-btn is-active" data-trip="roundtrip">
                                Pulang-Pergi (PP)
                            </button>
                            <button type="button" id="btn-trip-oneway" class="toggle-btn" data-trip="oneway">
                                Sekali Jalan
                            </button>
                        </div>
                    </div>

                    <!-- Ringkasan Total Biaya -->
                    <div id="transport-summary" class="summary-card hidden"></div>

                    <!-- Daftar Kartu Tiket / Segmen -->
                    <div id="transport-segments" class="segments-stack">
                        <div class="empty-box">Pilih destinasi untuk menghitung estimasi transportasi.</div>
                    </div>
                </div>

                <!-- Kalkulator Tarif Antar Simpul (Endpoint /api/transport/tarif) -->
                <div class="section-block">
                    <div class="section-head">
                        <h2 class="section-title">Cek Tarif Antar Simpul</h2>
                    </div>

                    <form id="tarif-form" class="control-card">
                        <div class="tarif-grid">
                            <div class="control-row">
                                <label for="tarif-asal" class="control-label">Simpul Asal</label>
                                <select id="tarif-asal" class="form-select" required></select>
                            </div>
                            <div class="control-row">
                                <label for="tarif-tujuan" class="control-label">Simpul Tujuan</label>
                                <select id="tarif-tujuan" class="form-select" required></select>
                            </div>
                            <div class="control-row">
                                <label for="tarif-jam" class="control-label">Jam Berangkat (Opsional)</label>
                                <input type="time" id="tarif-jam" class="form-input" value="09:00">
                            </div>
                        </div>
                        <button type="submit" id="btn-cek-tarif" class="btn-primary btn-md">
                            Cek Tarif &amp; Jadwal
                        </button>
                    </form>

                    <div id="tarif-results" class="segments-stack"></div>
                </div>

                <p class="disclaimer-text">
                    * Estimasi tarif dihitung otomatis dari jarak &amp; jadwal armada pada API Transportasi, sedangkan data destinasi bersumber dari API JejakSumut.
                </p>
            </div>
        </section>

        <!-- Modal Pilih Lokasi Asal (dari Pill Halaman 1) -->
        <div id="origin-modal" class="modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="origin-modal-title">
            <div class="modal-card">
                <div class="modal-head">
                    <h3 id="origin-modal-title">Pilih Lokasi Asal Kamu</h3>
                    <button type="button" id="btn-close-origin" class="btn-text-close">✕</button>
                </div>
                <p class="modal-desc">
                    Koordinat asal dipakai untuk menentukan rute pesawat + darat (dari luar Sumut) atau langsung darat (dari dalam Sumut).
                </p>
                <div class="preset-list">
                    <button type="button" class="preset-btn" data-origin="gps">Gunakan GPS Perangkat</button>
                    <button type="button" class="preset-btn" data-origin="medan">Medan, Sumatera Utara</button>
                    <button type="button" class="preset-btn" data-origin="jakarta">Jakarta (DKI Jakarta)</button>
                    <button type="button" class="preset-btn" data-origin="palembang">Palembang, Sumatera Selatan</button>
                    <button type="button" class="preset-btn" data-origin="surabaya">Surabaya, Jawa Timur</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.APP_CONFIG = {
            transportApi: <?= json_encode($transportApi) ?>,
            wisataProxyApi: <?= json_encode($wisataProxyApi) ?>
        };
    </script>
    <script
        src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
        crossorigin=""
    ></script>
    <script src="<?= base_url('js/app.js') ?>"></script>
</body>
</html>
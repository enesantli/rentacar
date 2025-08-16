README-setup.md
# Raporlar Modülü Kurulum
1) Depoyu/scripleri sunucuya atın.
2) `.env.example` → `.env` kopyalayın, DB ve APP_SECRET'i doldurun.
3) `composer install` çalıştırın (dompdf ve intl için).
4) Veritabanında:
   - `schema_users.sql`
   - `schema_indexes.sql`
   dosyalarını uygulayın (indexler büyük datasetlerde çok hız kazandırır).
5) Web sunucunuzun document root'unda bu dosyalar erişilebilir olmalı.
6) `login.php` üzerinden giriş yapın (örnek admin kullanıcısı var).
7) `reports.php` açın.
   - Grafik/özet için `reports_series.php`
   - Tablo/KPI için `data_rentals.php`
   - Export için `export_reports_csv.php`, `export_reports_pdf.php` (imzalı link şart!)
8) Çoklu tenant gerekiyorsa `reports_series.php` ve `reports_query.php` içindeki
   `TENANT_SCOPED` sabitleri `true` kalsın ve `rentals.company_id` dolu/indexli olsun.
9) Cache süreleri:
   - Seriler: 30 sn (`SERIES_CACHE_TTL`)
   - Count/Stats: 20 sn (reports_query içinde)
   `nocache=1` ile bypass edebilirsiniz.

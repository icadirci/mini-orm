# Mini ORM

Mini ORM, sade bir Active Record katmani ve sorgu kurucu (query builder) saglayan, MySQL hedefli bir PHP 8.2 projesidir. Iliskiler (belongsTo, hasMany, belongsToMany), eager/lazy loading ve basit model API'lari ile calismayi kolaylastirir. Depo, Docker Compose ile calismaya hazir gelmektedir.

## Ozellikler
- Aktif kayit tarzinda `Model::create`, `Model::find`, `Model::where` benzeri cagri zincirleri
- `with()` destekli eager loading ve gecikmeli (lazy) iliski yukleme
- MySQL baglantisi icin sade `.env` tabanli ayar yonetimi
- Testler icin PHPUnit 11 kullanimi
- Docker Compose ile Nginx, PHP-FPM ve MySQL servisleri

## Gereksinimler
- Docker ve Docker Compose
- Alternatif olarak dogrudan calistirmak icin PHP 8.2+ ve Composer

## Kurulum
1. Depoyu klonlayin ve dizine girin.
2. `.env` dosyasini olusturun:
   ```bash
   cp .env-example .env
   ```
3. `.env` icindeki `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_PORT` degiskenlerini ihtiyaciniza gore duzenleyin.
4. Composer bagimliliklarini yukleyin:
   ```bash
   docker compose run --rm php-fpm composer install
   ```
   Yerel PHP kullaniyorsaniz `composer install` calistirmaniz yeterlidir.

## Servisleri Baslatma
```bash
docker compose up -d
```
Bu komut MySQL, PHP-FPM ve Nginx hizmetlerini ayaga kaldirir. Varsayilan olarak:
- PHP uygulama kodu `/application` icine map edilir.
- Nginx `http://localhost:10000` uzerinden yayin yapacak sekilde ayarlidir.
- MySQL 8.0 konteyneri `localhost:10002` portundan erisilebilir.

## Migration Calistirma
Migrationlar `database/migrate.php` betigi uzerinden calistirilir:
```bash
docker compose exec php-fpm php database/migrate.php
```
Yerel ortamda dogrudan `php database/migrate.php` komutunu kullanabilirsiniz.

## Seed Calistirma
Ornek kullanici ve yazi verilerini eklemek icin:
```bash
docker compose exec php-fpm php database/seed.php
```
Betik once migrationlarin calismis oldugunu varsayar ve `users` ile `posts` tablolarina ornek kayitlar ekler.

## Ornek Calistirma
`example.php` basit bir kullanimi demonstrasyon olarak sunar:
```bash
docker compose exec php-fpm php example.php
```
Komut, ilk kullaniciyi olusturur, bir gonderi kaydi ekler ve kayitli gonderileri yazdirir.

## Testler
Testleri calistirmadan once `.env` dosyanizin test icin ayrilmis bir veritabani (ornek: `orm_test`) isaret ettiginden emin olun. Testler tablolarin icerigini silecegi icin paylasilan verileri kullanmayin.
```bash
docker compose exec php-fpm ./vendor/bin/phpunit
```
Yerel calistirma icin:
```bash
./vendor/bin/phpunit
```
Testler `tests/TestCase.php` araciligi ile veritabani baglantisi kurar ve her calistirmada tablo semasini sifirlar.


## Notlar
- MySQL verileri `mysql_data` isimli Docker volume'u uzerinde saklanir.
- `.env` icindeki sifreleri degistirerek MySQL konteyneri ile senkron tutmayi unutmayin (`docker-compose.yml` altindaki ortam degiskenleri).
- Proje PHP 8.2 ozelliklerini (tipli ozellikler vb.) kullandigindan daha dusuk PHP surumleri desteklenmez.

# KAIHL Youth Forum — WordPress

Bu klasör, kök dizindeki statik sitenin (`index.html`, `styles.css`, `app.js` …) **birebir aynısını** WordPress üzerinde çalıştırır ve sitedeki bütün içeriği yönetim panelinden düzenlenebilir yapar. Kök dizindeki HTML projesine dokunulmamıştır; WordPress dosyalarının hepsi burada durur.

```
wordpress/
├── themes/kaihl-youth-forum/   # Görünüm: orijinal HTML'in PHP şablonları + orijinal CSS/JS/görseller
├── plugins/kaihl-yf-core/      # İçerik: panel menüleri, içerik türleri, ilk kurulum verisi
└── tools/                      # Geliştirici betikleri (karşılaştırma, veri çıkarma)
```

- **Tema** sadece görünümden sorumludur. `styles.css` ve `chamber.css` orijinalin aynısıdır. JS dosyalarında yalnızca tarih, görsel yolu ve iki küçük metnin WordPress'ten okunması için 4 satır değişmiştir.
- **Eklenti** içerikten sorumludur. Tema değişse bile içerikler kaybolmaz.

## Doğrulama

WordPress çıktısı orijinal `index.html` ile eleman eleman karşılaştırıldı (`tools/compare_dom.py`): 1076 düğümün tamamı aynı, fark 0. Masaüstü (1440 px) ve telefon (390 px) ekran görüntüleri bütün bölümlerde ve komite detay penceresinde piksel düzeyinde aynı.

## LocalWP'de kurulum (Mac)

1. LocalWP'de yeni bir site oluşturun (PHP 8.1+ önerilir).
2. Terminalde temayı ve eklentiyi siteye **sembolik bağlantı** ile ekleyin. Böylece repo tek kaynak olur ve yaptığınız değişiklikler doğrudan sitede görünür:
   ```bash
   REPO=~/path/to/youth-forum          # reponun bulunduğu klasör
   SITE=~/"Local Sites"/youth-forum/app/public/wp-content
   ln -s "$REPO/wordpress/themes/kaihl-youth-forum" "$SITE/themes/kaihl-youth-forum"
   ln -s "$REPO/wordpress/plugins/kaihl-yf-core"    "$SITE/plugins/kaihl-yf-core"
   ```
3. WordPress panelinde: **Görünüm → Temalar → KAIHL Youth Forum → Etkinleştir**.
4. **Eklentiler → KAIHL Youth Forum — İçerik Yönetimi → Etkinleştir.** İlk etkinleştirmede mevcut sitenin bütün içeriği (10 komite, liderler, iletişim kartları, SSS, sponsorlar) ve iki menü otomatik olarak panele aktarılır. Site, orijinalin aynısı olarak açılır.
5. Panel dili: **Ayarlar → Genel → Site Dili = English (US)** (ziyaretçiler İngilizce görür). Her yönetici **Kullanıcılar → Profil → Dil = Türkçe** seçerek paneli Türkçe kullanır.

> Eklenti temadan önce etkinleştirildiyse menüler oluşmamış olabilir. **Youth Forum → Forum Ayarları → Araçlar → Eksik içeriği içe aktar** düğmesi eksik olanları tamamlar; var olan hiçbir kaydı değiştirmez.

## Hangi içerik nereden düzenlenir?

| Sitede | Panelde |
|---|---|
| Amblem, logo yazısı, sekme başlığı, açıklama, açılır menü başlığı ve alt satırı | Youth Forum → Forum Ayarları → **Genel ve Menü** |
| Menü bağlantıları (isim, adres, alt yazı) | Görünüm → Menüler → **Ana Menü** (isim = menü öğesi adı, alt yazı = "Açıklama" alanı) |
| Geri sayım tarihi ve saati, saat dilimi, bitiş tarihi, "2–4 April 2027" metni, geri sayım etiketleri | Forum Ayarları → **Etkinlik ve Geri Sayım** |
| Hero başlığı, yıl, slogan, "Apply now" butonu | Forum Ayarları → **Ana Sayfa Girişi** |
| Liderler başlığı | Forum Ayarları → Ana Sayfa Girişi |
| Lider adı, görevi, fotoğrafı (ekle/sil/sırala) | Youth Forum → **Liderler** |
| "Ideas Meet / In Dialogue", giriş metni, ilkeler, yan not | Forum Ayarları → **Youth Forum Bölümü** |
| Gündem başlığı, açıklaması, kürsü yazısı, alt satır, mobil ipucu | Forum Ayarları → **Gündem (Komiteler)** |
| Komite adı, öneki, gündem konusu, açıklaması, ekip, illüstrasyon (ekle/sil/sırala) | Youth Forum → **Komiteler** |
| Konum başlığı, mekân, adres, ulaşım, butonlar, harita bağlantısı ve görseli | Forum Ayarları → **Konum** |
| İletişim başlığı ve açıklaması, SSS başlığı | Forum Ayarları → **İletişim ve SSS** |
| İletişim kartları (e-posta veya bağlantı; ekle/sil/sırala) | Youth Forum → **İletişim Kartları** |
| Kart grupları ("Forum Inboxes", "Social", "Organising Team"), sırası, sütun sayısı | Youth Forum → **İletişim Grupları** |
| SSS soruları ve cevapları (ekle/sil/sırala) | Youth Forum → **SSS** |
| Başvuru/duyuru bölümü ("Stay Tuned"): başlık, duyuru metni, buton | Forum Ayarları → **Başvuru / Duyuru** |
| Footer metinleri, Instagram | Forum Ayarları → **Footer** ve **Genel ve Menü** |
| Footer bağlantıları | Görünüm → Menüler → **Footer Menü** |
| Sponsor logoları, adları, isteğe bağlı bağlantıları (ekle/sil/sırala) | Youth Forum → **Sponsorlar** |

**Sıralama:** Liste öğelerinin düzenleme ekranında sağdaki **Sıralama → Sıra** kutusundaki küçük sayı önce gösterilir. Komite numaraları (01, 02 …) bu sıraya göre otomatik verilir.

**Yer tutucular:** Metinlerde `{count}` komite sayısıyla, `{date}` etkinlik tarihi metniyle otomatik değiştirilir (ör. footer'daki "{count} cases").

**Görseller:** Görsel seçilmediğinde sitenin orijinal görseli kullanılır. "Orijinal görsele dön" bağlantısı her zaman ilk hâle döndürür.

## Ekip girişi: bağlantı + tek kullanımlık kod

Ekip hesapları **yalnızca yönetim panelinden** açılır; siteden kayıt olmak kapalıdır. Ekip üyeleri şifre kullanmaz: her kişinin kendine özel bir **giriş bağlantısı** ve **6 haneli, tek kullanımlık bir kodu** vardır.

**Bütün kullanıcı işleri tek sayfada: Kullanıcılar → Ekip** (Youth Forum menüsünde de var). Sayfa sitenin tasarımıyla (koyu mor zemin, altın düğmeler, Inter yazı tipi) çizilir. Üst Yönetici kullanıcılarla ilgili her işi buradan yapar; WordPress'in kendi kullanıcı ekranları ona bu sayfayı açar.

- **Liste:** Bütün ekip üyeleri; rolleri, kod durumları (Kod hazır / Kod kullanıldı / Kilitli) ve son giriş tarihleri. Bir satıra tıklayınca kişinin sayfası açılır. Administrator hesapları bu listede görünmez.
- **Ekip üyesi ekle:** Yalnızca bir **kullanıcı adı** (ör. `ayse.kaya`; Türkçe karakter kullanmayın) ve **rol**. E-posta, ad soyad ve parola istenmez. Kaydedince kişinin sayfası açılır.
- **Kişinin sayfası:**
  - **Giriş bilgileri:** bağlantı, kod ve bunları içeren **gönderilmeye hazır mesaj**. **Mesajı kopyala** ile kopyalayıp WhatsApp, e-posta vb. ile iletin.
  - **Yeni kod oluştur:** mevcut kod geçersiz olur, bağlantı aynı kalır.
  - **Rol:** rolü değiştirip **Rolü kaydet**. Kişinin açık oturumu kapanır, bir sonraki girişte yeni rolle çalışır.
  - **Hesabı sil:** kişi artık giriş yapamaz (geri alınamaz).
- Kimse kendi rolünü değiştiremez ve kendi hesabını silemez. Üst Yönetici, Administrator hesaplarını göremez ve değiştiremez.

**Giriş:** Kişi bağlantıyı açınca sitenin tasarımında bir sayfa kodu sorar. Kod doğruysa kendi rolüyle panele girer: case sorumluları kendi case'lerine, Üst Yönetici Forum Ayarları'na yönlendirilir. **Kod bu anda geçersiz olur.** Tekrar giriş için yeni kod oluşturulması gerekir. "Beni hatırla" işaretlenirse oturum 14 gün açık kalır; işaretlenmezse tarayıcı kapanınca kapanır.

### Roller

WordPress'in Editör, Yazar, Katkıda Bulunan ve Abone rolleri kaldırılmıştır. Yalnızca şu roller vardır:

| Rol | Yapabilecekleri |
|---|---|
| **Administrator** | Her şey (site sahibi). Şifreyle giriş yapar. |
| **Üst Yönetici** | Sitenin bütün içeriğini yönetir: Forum Ayarları, bütün case'ler, liderler, iletişim kartları, SSS, sponsorlar ve menüler. Bütün kullanıcı işlerini yapar: ekip üyesi ekler, kod verir, rol değiştirir, hesap siler. Eklenti, tema ve WordPress ayarlarına giremez; Administrator hesaplarını düzenleyemez ve kimseye Administrator rolü veremez. |
| **Case 01 · …** ile **Case 10 · …** (her case için bir rol) | Kendi case'inin YF Command uygulamasını yönetir ve case'in sitedeki içeriğini (başlık, önek, gündem konusu, açıklama, ekip, illüstrasyon) düzenler. Panelde yalnızca "YF Command" ve "Case içeriği" menülerini görür. Başka case'leri, site ayarlarını ve kullanıcıları göremez. Yeni case ekleyemez, silemez, sırasını veya yayın durumunu değiştiremez. |

- Case rolleri case'lerden **otomatik** oluşur. Yeni case eklenince rolü de oluşur. Case'lerin adı veya sırası değişince rol adı güncellenir; "Case 03" numarası sitedeki numarayla aynı kalır. Bir case **kalıcı olarak silinince** rolü de kaldırılır ve o roldeki kişiler panelde hiçbir şey yapamaz hâle gelir.
- Bir case'e birden fazla kişi atanabilir. Rol, Ekip sayfasında kişinin sayfasından değiştirilir.

**Güvenlik**
- Kod kısa olsa da tek başına işe yaramaz; girmek için kişiye özel, tahmin edilemeyen 40 karakterlik bağlantı da gerekir.
- Bağlantı ve kod, yöneticinin tekrar görebilmesi için veritabanında **şifrelenmiş** saklanır. Şifreleme anahtarı `wp-config.php`'deki güvenlik anahtarlarından türetilir. Kod girişte ayrıca hash ile doğrulanır ve kullanılınca silinir. Hosting'e taşırken `wp-config.php`'deki anahtarlar değişirse kayıtlı bağlantılar okunamaz; bu durumda her kişi için **Yeni kod oluştur** demek yeterlidir.
- Bir hesapta 5 hatalı koddan sonra hesap 15 dakika kilitlenir. Bir IP adresinden 20 hatalı denemeden sonra o adres 1 saat bekletilir. Yeni kod oluşturmak kilidi kaldırır.
- Administrator dışındaki bütün hesaplarda şifreyle giriş, şifre sıfırlama ve uygulama şifreleri kapalıdır.
- Bağlantı ve kod HTTPS üzerinden iletilmelidir; canlı sitede SSL sertifikası açık olmalıdır.

## YF Command: case yönetim uygulaması

Her case'in kendi oturumunu yönettiği, sitenin tasarımında tam ekran bir uygulama. MUN terimleri delegelerin de gördüğü projeksiyon ekranıyla uyumlu olsun diye uygulama İngilizcedir.

- **Açılış:** Case sorumluları giriş yapınca doğrudan kendi case'lerinin uygulamasına girer. Panelde "YF Command" ve "Case içeriği" menüleri vardır. Üst Yönetici ve Administrator, **Youth Forum → YF Command** ekranından istediği case'i seçer.
- **Kayıt:** Her case'in oturumu ayrı saklanır ve otomatik kaydedilir; üst bardaki "Saved" işareti bunu gösterir. Bağlantı koparsa uygulama tekrar dener ve cihazda bir yedek tutar. Aynı case iki cihazda açılırsa sonradan kaydeden, öncekini habersiz silmek yerine güncel hâli görür.
- **Projeksiyon:** Üst bardaki **Projector view** yeni bir pencerede delegelere yansıtılacak büyük ekranı açar: mod, gündem, konuşan delegasyon, sayaç, sıradaki konuşmacılar ve oylama sonucu. Bu ekran başkanın ekranını canlı izler.

| Bölüm | Neler var |
|---|---|
| **Session** | O anki mod ve gündem; konuşan delegasyon; büyük konuşmacı sayacı ve süre çubuğu; caucus sayacı; sıradaki konuşmacılar (ekle, sırala, çıkar); söz devri (Chair'e, sorulara, başka delegasyona); Chair'in doğrudan mod değiştirmesi. Kısayollar: **Space** sayacı başlatır/durdurur, **N** sıradaki konuşmacıya geçer. |
| **Roll Call** | Case'e özel delegasyon listesi (alt alta yazarak toplu ekleme, ad değiştirme, sıralama, silme); Absent / Present / Present & voting; yeter sayı, basit ve üçte iki çoğunluk hesabı. |
| **Motions** | 21 önerge türü (Suspend, Adjourn, Close Debate, Moderated/Unmoderated Caucus, Round Robin, Single Speaker, Consultation of the Whole, Introduce Draft Resolution/Amendment, Set Speaking Time, Open/Close Speakers' List, Set the Agenda …). Önergeler bozuculuk sırasına göre dizilir. Lehte/aleyhte oylar girilir; gereken çoğunluk otomatik hesaplanır. Önerge geçerse mod kendiliğinden değişir ve diğer önergeler düşer. |
| **Voting** | Karar tasarısı, değişiklik önergesi veya serbest konu üzerine esas oylama; Yes / No / Abstain, yoklamalı oylamada Pass. "Present & voting" delegasyonlar çekimser kalamaz. İsteğe bağlı P5 tarzı veto vardır. |
| **Resolutions** | Karar tasarısı editörü: başlık, sponsorlar, imzacılar, giriş ve işlem maddeleri. Açılış ifadesi önerileri vardır; maddeler otomatik 1., 2., a) şeklinde numaralanır. Tasarı sunulunca numara alır (ör. `C03/DR/1`) ve kilitlenir; sonrasında değişiklik önergeleriyle değişir. Kabul edilen değişiklik metne işlenir. Resmî başlıklı baskı / PDF çıktısı alınabilir. |
| **Statistics** | Konuşma sayısı ve süresi, önergeler, oylamalar; delegasyon bazında tablo; zaman çizelgesi. |
| **Settings** | Gündem, GSL konuşma süresi, yeter sayı yüzdesi, veto; oturum yedeğini indirme/yükleme; yeni oturum (delegasyonlar ve tasarılar kalır) ve her şeyi silme. |

### Bilerek sabit bırakılanlar

Bunlar içerik değil tasarımın parçası olduğu için panelden değiştirilmez: hero'daki kartal çizimi ve 3D yuvarlak masa animasyonu, dekoratif SVG simgeler, renkler ve yazı tipleri, ekran okuyucu etiketleri (ör. "Skip to content", "Open menu") ve "Copy/Copied" gibi düğme mikro metinleri. Konum bölümündeki çizim krokinin yerine panelden bir harita görseli yüklenebilir.

### Dikkat edilmesi gerekenler

- **Komite sayısı:** Telefondaki koltuk yayı 10 koltuğa göre çizilmiştir (her koltuk 20°). 10'dan fazla komite eklenirse mobil koltuk haritası taşar.
- **Menüye yeni bağlantı:** Menü bağlantıları sayfadaki bölümlere (`#top`, `#forum`, `#agenda`, `#location`, `#contact`, `#faq`, `#apply`) gitmelidir. Sitenin sayfa geçiş sistemi yalnızca bu bölümleri tanır.
- **Başvuru e-postası:** "Applications & other" kartı kaihlyfapplication@gmail.com adresini gösterir; eski yer tutucu adres (applications@kaihlyouthforum.example) eklenti güncellenince bu adresle değiştirilir.
- **Tek sayfa:** Site tek sayfadır. Tema, başka bir adrese gelen ziyaretçiyi ana sayfaya yönlendirir. Yeni bölüm, sayfa veya menü öğesi oluşturmaz.

## Orijinal dosyalarla senkron

Temadaki `styles.css`, `chamber.css` ve `assets/` dosyaları kökteki dosyaların kopyasıdır. Kökte tasarım değişikliği yapılırsa aynı değişiklik temaya da kopyalanmalıdır. JS dosyalarında yalnızca şu satırlar farklıdır:

| Dosya | Değişiklik |
|---|---|
| `app.js` | `EVENT_DATE` ayarlardan okunur; kartal SVG'sinin yolu tema klasöründen alınır |
| `chamber.js` | "Swipe the cards or tap a seat" ipucu ayarlardan okunur |
| `agenda-sheet.js` | Detay penceresindeki "Case" etiketi ayarlardan okunur |

`tools/compare_dom.py` ile WordPress çıktısının orijinalle aynı kaldığı her zaman kontrol edilebilir:

```bash
curl -s http://youth-forum.local/ > /tmp/wp.html
python3 wordpress/tools/compare_dom.py index.html /tmp/wp.html   # beautifulsoup4 gerekir
```

## Hosting'e taşıma

Kodda sabit adres veya sabit dosya yolu yoktur. Eklenti dışında başka bir eklentiye (ACF vb.) ihtiyaç yoktur.

1. **Yalnızca kod:** `themes/kaihl-youth-forum` ve `plugins/kaihl-yf-core` klasörlerini ayrı ayrı zip'leyip hosting'deki WordPress'e **Tema/Eklenti yükle** ile kurun. İlk etkinleştirmede orijinal içerik otomatik gelir.
2. **İçerikle birlikte:** LocalWP'de siteye sağ tıklayıp **Export** ile ya da All-in-One WP Migration / Duplicator ile bütün siteyi taşıyın. Veritabanındaki adresler bu araçlarla otomatik güncellenir.
3. Taşımadan sonra **Ayarlar → Kalıcı Bağlantılar → Kaydet** demek yeterlidir.

Gereksinimler: WordPress 6.4+, PHP 7.4+ (8.1+ önerilir).

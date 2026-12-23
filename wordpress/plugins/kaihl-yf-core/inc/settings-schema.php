<?php
/**
 * "Forum Ayarları" fields: one entry per single piece of text or image on the site.
 * Defaults are the exact content of the original static site (English, as shown to visitors).
 * Labels are Turkish because the admin team works in Turkish.
 *
 * Placeholders usable in text fields: {count} = number of committees, {date} = event date text.
 */

defined( 'ABSPATH' ) || exit;

function kyf_settings_schema() {
	return [
		'general'  => [
			'title'  => __( 'Genel ve Menü', 'kaihl-yf' ),
			'fields' => [
				'emblem'          => [ 'image', __( 'Amblem (header ve footer logosu)', 'kaihl-yf' ), 'assets/yf-emblem.png' ],
				'wordmark_strong' => [ 'text', __( 'Logo yazısı — kalın kısım', 'kaihl-yf' ), 'KAIHL' ],
				'wordmark_rest'   => [ 'text', __( 'Logo yazısı — ikinci satır', 'kaihl-yf' ), 'YOUTH FORUM' ],
				'doc_title'       => [ 'text', __( 'Tarayıcı sekmesindeki başlık', 'kaihl-yf' ), "KAIHL Youth Forum '27" ],
				'meta_description'=> [ 'textarea', __( 'Arama motoru açıklaması', 'kaihl-yf' ), 'KAIHL Youth Forum brings high-school students together to debate current issues, exchange ideas, and develop shared solutions.' ],
				'share_image'     => [ 'image', __( 'Paylaşım görseli (WhatsApp, Instagram, X bağlantı önizlemesi; 1200×630)', 'kaihl-yf' ), 'assets/share.jpg' ],
				'nav_heading'     => [ 'text', __( 'Açılır menü başlığı', 'kaihl-yf' ), "KAIHL Youth Forum '27" ],
				'nav_days_suffix' => [ 'text', __( 'Menü altı: gün sayacının yanındaki metin', 'kaihl-yf' ), 'days to go' ],
				'nav_email'       => [ 'text', __( 'Menü altı: e-posta', 'kaihl-yf' ), 'kaihlyouthforum@gmail.com' ],
				'instagram_url'   => [ 'url', __( 'Instagram bağlantısı (footer)', 'kaihl-yf' ), 'https://www.instagram.com/kaihlyouthforum/' ],
				'instagram_handle'=> [ 'text', __( 'Instagram kullanıcı adı (footer)', 'kaihl-yf' ), '@kaihlyouthforum' ],
			],
		],
		'event'    => [
			'title'  => __( 'Etkinlik ve Geri Sayım', 'kaihl-yf' ),
			'note'   => __( 'Geri sayım, başlangıç tarihi ve saatine göre çalışır. Tarih metni (ör. "16–18 April 2027") ana sayfa, başvuru bölümü ve footer\'da otomatik oluşturulur.', 'kaihl-yf' ),
			'fields' => [
				'event_start_date' => [ 'date', __( 'Başlangıç tarihi', 'kaihl-yf' ), '2027-04-16' ],
				'event_start_time' => [ 'time', __( 'Başlangıç saati (geri sayım bu ana göre)', 'kaihl-yf' ), '08:00' ],
				'event_utc_offset' => [ 'text', __( 'Saat dilimi (UTC farkı, Türkiye için +03:00)', 'kaihl-yf' ), '+03:00' ],
				'event_end_date'   => [ 'date', __( 'Bitiş tarihi', 'kaihl-yf' ), '2027-04-18' ],
				'event_date_text'  => [ 'text', __( 'Tarih metni (boş bırakılırsa otomatik oluşturulur)', 'kaihl-yf' ), '' ],
				'countdown_days'   => [ 'text', __( 'Geri sayım: "gün" etiketi', 'kaihl-yf' ), 'days' ],
				'countdown_hours'  => [ 'text', __( 'Geri sayım: "saat" etiketi', 'kaihl-yf' ), 'hours' ],
				'countdown_minutes'=> [ 'text', __( 'Geri sayım: "dakika" etiketi', 'kaihl-yf' ), 'minutes' ],
				'countdown_seconds'=> [ 'text', __( 'Geri sayım: "saniye" etiketi', 'kaihl-yf' ), 'seconds' ],
			],
		],
		'hero'     => [
			'title'  => __( 'Ana Sayfa Girişi', 'kaihl-yf' ),
			'fields' => [
				'hero_eyebrow'     => [ 'text', __( 'Üst küçük başlık', 'kaihl-yf' ), 'KAIHL · Youth Forum' ],
				'hero_title'       => [ 'text', __( 'Ana başlık', 'kaihl-yf' ), 'Youth Forum' ],
				'hero_year'        => [ 'text', __( 'Ana başlık — yıl', 'kaihl-yf' ), "'27" ],
				'hero_slogan_1'    => [ 'text', __( 'Slogan — 1. kısım', 'kaihl-yf' ), 'Reframing Systems,' ],
				'hero_slogan_2'    => [ 'text', __( 'Slogan — 2. kısım', 'kaihl-yf' ), 'Redefining Futures' ],
				'hero_button_text' => [ 'text', __( 'Buton metni', 'kaihl-yf' ), 'Apply now' ],
				'hero_button_url'  => [ 'url', __( 'Buton bağlantısı', 'kaihl-yf' ), '#apply' ],
				'home_about_title' => [ 'text', __( 'Ana sayfa tanıtım başlığı (Leadership\'in üstü)', 'kaihl-yf' ), 'What Is Youth Forum?' ],
				'home_about_text'  => [ 'textarea', __( 'Ana sayfa tanıtım paragrafı (boş bırakılırsa bölüm gizlenir)', 'kaihl-yf' ), 'KAIHL Youth Forum is a conference organized by students of Kartal Anadolu Imam Hatip High School. Under the slogan “Reframing Systems, Redefining Futures,” participants step into the roles of diplomats, lawyers, economists and policymakers, and work through ten cases on global and historical challenges to build solutions together.' ],
				'home_about_link'  => [ 'text', __( 'Ana sayfa tanıtım bağlantısı (Youth Forum sayfasına gider)', 'kaihl-yf' ), 'More about the forum' ],
				'home_cases_title' => [ 'text', __( 'Ana sayfa case listesi başlığı (case adları ve logoları Komiteler\'den gelir)', 'kaihl-yf' ), 'The Cases' ],
				'home_contact_kicker' => [ 'text', __( 'Ana sayfa iletişim kutusu — küçük etiket', 'kaihl-yf' ), 'Contact' ],
				'home_contact_title'  => [ 'text', __( 'Ana sayfa iletişim kutusu — başlık (boş bırakılırsa kutu gizlenir)', 'kaihl-yf' ), 'Questions about the forum?' ],
				'home_contact_text'   => [ 'textarea', __( 'Ana sayfa iletişim kutusu — açıklama', 'kaihl-yf' ), 'Write to the organising team about applications, the cases or anything else you would like to know.' ],
				'home_contact_button' => [ 'text', __( 'Ana sayfa iletişim kutusu — buton (İletişim sayfasını açar; yanındaki e-posta "Menü altı: e-posta" ayarından gelir)', 'kaihl-yf' ), 'Contact the team' ],
				'leaders_title'    => [ 'text', __( 'Liderler bölümü başlığı', 'kaihl-yf' ), 'Leadership' ],
			],
		],
		'forum'    => [
			'title'  => __( 'Youth Forum Bölümü', 'kaihl-yf' ),
			'fields' => [
				'forum_title_1'    => [ 'text', __( 'Başlık — 1. satır', 'kaihl-yf' ), 'About' ],
				'forum_title_2'    => [ 'text', __( 'Başlık — 2. satır (vurgulu)', 'kaihl-yf' ), 'Youth Forum' ],
				'forum_kicker'     => [ 'text', __( 'Üst etiket (başlığın altı, boş bırakılabilir)', 'kaihl-yf' ), '' ],
				'forum_question'   => [ 'text', __( 'Soru başlığı (başlığın altında, boş bırakılabilir)', 'kaihl-yf' ), 'What Is the Kartal Anadolu Imam Hatip High School Youth Forum Conference?' ],
				'forum_lead'       => [ 'textarea', __( 'Giriş paragrafı (hakkında, ilk paragraf)', 'kaihl-yf' ), 'The KAIHL Youth Forum that is organized by students of Kartal Anadolu Imam Hatip High School, is a multifaceted conference platform that invites young people to examine global issues from diverse perspectives and develop ideas for the future. Held this year under the slogan “Reframing Systems, Redefining Futures,” the forum aims to encourage participants to critically reassess existing systems and explore alternative approaches to shaping the future.' ],
				'forum_body'       => [ 'textarea', __( 'Hakkında — devam paragrafları (paragrafları boş bir satırla ayırın)', 'kaihl-yf' ), "One of the forum’s defining features is its approach to participants, who are positioned not merely as students but as representatives assuming various professional and institutional roles, including lawyers, diplomats, economists, academics, and policymakers. Through committees addressing a wide range of fields, such as international law, economics, politics, healthcare, climate, and culture, participants engage in diplomatic negotiations, strategic deliberations, and collective decision-making processes to develop solutions to global and historical challenges.\n\nBy bringing academic knowledge together with universal values, ethical responsibility, justice, and equity, KAIHL Youth Forum seeks to cultivate young individuals who do not merely analyze the world but also recognize their responsibility towards it. Bringing together diverse disciplines and perspectives, the forum aims to strengthen participants’ skills in diplomacy, critical thinking, negotiation, leadership, and problem-solving, while encouraging them to approach the challenges of the future with a comprehensive and multifaceted perspective." ],
				'forum_principles' => [ 'lines', __( 'İlkeler (her satıra bir ilke; numaralar otomatik)', 'kaihl-yf' ), "Debate\nListen\nBuild together" ],
				'forum_note'       => [ 'textarea', __( 'Yan not', 'kaihl-yf' ), 'A respectful space for debate, open to different perspectives.' ],
				'forum_note_sign'  => [ 'text', __( 'Yan not imzası', 'kaihl-yf' ), 'KAIHL Youth Forum' ],
			],
		],
		'agenda'   => [
			'title'  => __( 'Gündem (Komiteler)', 'kaihl-yf' ),
			'note'   => __( 'Komitelerin kendisi "Komiteler" menüsünden eklenir ve düzenlenir.', 'kaihl-yf' ),
			'fields' => [
				'agenda_title'        => [ 'text', __( 'Bölüm başlığı', 'kaihl-yf' ), 'Case Agendas' ],
				'agenda_chair_title'  => [ 'text', __( 'Ortadaki kürsü yazısı (sayı otomatik)', 'kaihl-yf' ), 'Cases, One Forum' ],
				'agenda_bottom_left'  => [ 'text', __( 'Alt satır — sol', 'kaihl-yf' ), '{count} cases' ],
				'agenda_hint'         => [ 'text', __( 'Mobil ipucu metni', 'kaihl-yf' ), 'Swipe the cards or tap a seat' ],
				'agenda_case_label'   => [ 'text', __( 'Detay penceresindeki etiket ("Case 01")', 'kaihl-yf' ), 'Case' ],
			],
		],
		'location' => [
			'title'  => __( 'Konum', 'kaihl-yf' ),
			'fields' => [
				'location_title'         => [ 'text', __( 'Bölüm başlığı', 'kaihl-yf' ), 'Getting Here' ],
				'location_kicker'        => [ 'text', __( 'Küçük etiket', 'kaihl-yf' ), 'Venue' ],
				'location_name'          => [ 'text', __( 'Mekân adı', 'kaihl-yf' ), 'Kartal Anadolu İmam Hatip Lisesi' ],
				'location_address'       => [ 'lines', __( 'Adres (her satır ayrı satırda görünür)', 'kaihl-yf' ), "Esentepe, Pamuk Sk. No:3\n34870 Kartal / İstanbul" ],
				'location_transit_title' => [ 'text', __( 'Ulaşım başlığı', 'kaihl-yf' ), 'By Public Transport' ],
				'location_transit_text'  => [ 'textarea', __( 'Ulaşım metni', 'kaihl-yf' ), 'There is an İETT bus stop right behind the school. From Kartal Marmaray station, take the KM34 bus. You can also get off at Başak Marmaray station and take the Esenkent minibus to the stop nearby.' ],
				'location_btn1_text'     => [ 'text', __( '1. buton metni', 'kaihl-yf' ), 'Directions by transit' ],
				'location_btn1_url'      => [ 'url', __( '1. buton bağlantısı', 'kaihl-yf' ), 'https://www.google.com/maps/dir/?api=1&destination=Kartal+Anadolu+%C4%B0mam+Hatip+Lisesi,+Pamuk+Sk.+No:3,+34870+Kartal,+%C4%B0stanbul&travelmode=transit' ],
				'location_btn2_text'     => [ 'text', __( '2. buton metni', 'kaihl-yf' ), 'Open in Google Maps' ],
				'location_btn2_url'      => [ 'url', __( '2. buton bağlantısı', 'kaihl-yf' ), 'https://www.google.com/maps/search/?api=1&query=Kartal+Anadolu+%C4%B0mam+Hatip+Lisesi,+Pamuk+Sk.+No:3,+34870+Kartal,+%C4%B0stanbul' ],
				'location_map_url'       => [ 'url', __( 'Harita kartının bağlantısı', 'kaihl-yf' ), 'https://www.google.com/maps/search/?api=1&query=Kartal+Anadolu+%C4%B0mam+Hatip+Lisesi,+Pamuk+Sk.+No:3,+34870+Kartal,+%C4%B0stanbul' ],
				'location_map_label'     => [ 'text', __( 'Harita kartı üzerindeki yazı', 'kaihl-yf' ), 'Kartal Anadolu İmam Hatip Lisesi' ],
				'location_map_image'     => [ 'image', __( 'Harita görseli (boş bırakılırsa mevcut çizim kroki kullanılır)', 'kaihl-yf' ), '' ],
			],
		],
		'contact'  => [
			'title'  => __( 'İletişim ve SSS', 'kaihl-yf' ),
			'note'   => __( 'İletişim kartları "İletişim Kartları", sorular "SSS" menüsünden yönetilir.', 'kaihl-yf' ),
			'fields' => [
				'contact_title' => [ 'text', __( 'İletişim başlığı', 'kaihl-yf' ), 'Contact' ],
				'faq_title'     => [ 'text', __( 'SSS başlığı', 'kaihl-yf' ), 'Frequently Asked Questions' ],
			],
		],
		'apply'    => [
			'title'  => __( 'Başvuru', 'kaihl-yf' ),
			'note'   => __( 'Ana sayfadaki "Apply now" butonunun açtığı sayfa. Sayfa tarihlere göre kendiliğinden değişir: açılış gününden önce "Stay Tuned", açıkken bilgiler ve beş başvuru formu (bağlantısı girilmeyen formun yanında "Coming soon" yazar), son başvuru gününden sonra "Applications Closed" ve sonuç tarihi. Gelen cevaplar Google Forms\'ta (formun "Yanıtlar" sekmesi).', 'kaihl-yf' ),
			'fields' => [
				'apply_state'        => [ 'select', __( 'Başvuru sayfası', 'kaihl-yf' ), 'auto', [ 'auto' => __( 'Tarihlere göre (önerilen): açılıştan önce "Stay Tuned", açıkken form, sonra "Closed"', 'kaihl-yf' ), 'closed' => __( 'Her zaman "Stay Tuned" (tarihler ne olursa olsun)', 'kaihl-yf' ) ] ],
				'apply_opens'        => [ 'date', __( 'Başvuruların açıldığı gün', 'kaihl-yf' ), '2027-02-08' ],
				'apply_deadline'     => [ 'date', __( 'Son başvuru günü (bu günün sonunda kapanır)', 'kaihl-yf' ), '2027-03-10' ],
				'apply_results'      => [ 'date', __( 'Sonuçların açıklanacağı gün', 'kaihl-yf' ), '2027-03-21' ],
				'apply_url_individual' => [ 'url', __( 'Bireysel (Individual) — Google Form bağlantısı', 'kaihl-yf' ), 'https://docs.google.com/forms/d/e/1FAIpQLScGikxoolzBW3op1viCTbbT7HmRluqdagQuKs9WEVjMOWOvuw/viewform?usp=header' ],
				'apply_url_delegation' => [ 'url', __( 'Delegasyon (Delegation) — Google Form bağlantısı', 'kaihl-yf' ), 'https://docs.google.com/forms/d/e/1FAIpQLSeXFA0wf1TepoOA3nR0xDXyfmnF54GmA8bw8gl_NRd0klBO3g/viewform?usp=header' ],
				'apply_url_chairboard' => [ 'url', __( 'Chairboard üyesi (Chairboard Member) — Google Form bağlantısı', 'kaihl-yf' ), 'https://docs.google.com/forms/d/e/1FAIpQLSe7b-hglQz9PWnyUWLERzi81-Fj2c_hnIz9qVVIxvW6Fhn-Wg/viewform?usp=header' ],
				'apply_url_visitor' => [ 'url', __( 'Ziyaretçi (Visitor Attendance) — Google Form bağlantısı', 'kaihl-yf' ), 'https://docs.google.com/forms/d/e/1FAIpQLScSD0LDHSWCpa43FKTSZYbArLl9KbcbCWRU9EURyQxBm3doYw/viewform?usp=header' ],
				'apply_url_accommodation' => [ 'url', __( 'Konaklama (Accommodation) — Google Form bağlantısı', 'kaihl-yf' ), 'https://docs.google.com/forms/d/e/1FAIpQLScUap1l1w4pt8gGdDUdluHYVZ3N32t2NaZQCFR8WOfDAqcjLg/viewform?usp=header' ],
				'apply_kicker'       => [ 'text', __( 'Küçük etiket (her üç durumda)', 'kaihl-yf' ), 'Applications' ],
				'apply_title'        => [ 'text', __( 'Açılmadan önce: başlık', 'kaihl-yf' ), 'Stay' ],
				'apply_title_accent' => [ 'text', __( 'Açılmadan önce: başlık — vurgulu kısım', 'kaihl-yf' ), 'Tuned' ],
				'apply_lead'         => [ 'textarea', __( 'Açılmadan önce: duyuru metni ({opens}, {deadline}, {results} tarihlerle değişir)', 'kaihl-yf' ), "Applications for KAIHL Youth Forum '27 open on {opens} and stay open until {deadline}. The application forms will be shared here." ],
				'apply_open_title'   => [ 'text', __( 'Açıkken: başlık', 'kaihl-yf' ), 'Choose Your' ],
				'apply_open_accent'  => [ 'text', __( 'Açıkken: başlık — vurgulu kısım', 'kaihl-yf' ), 'Application' ],
				'apply_open_lead'    => [ 'textarea', __( 'Açıkken: açıklama', 'kaihl-yf' ), "There is a separate form for each way of joining KAIHL Youth Forum '27. Choose the one that fits you; if more than one applies to you, fill in each of them. The forms open in Google Forms, in a new tab." ],
				'apply_points'       => [ 'lines', __( 'Açıkken: bilgi maddeleri (her satır bir madde)', 'kaihl-yf' ), '' ],
				'apply_text_individual' => [ 'text', __( 'Bireysel (Individual) — kısa açıklama', 'kaihl-yf' ), 'Apply on your own as a delegate and join one of the ten cases.' ],
				'apply_text_delegation' => [ 'text', __( 'Delegasyon (Delegation) — kısa açıklama', 'kaihl-yf' ), 'Apply together with your school as a group of delegates.' ],
				'apply_text_chairboard' => [ 'text', __( 'Chairboard üyesi (Chairboard Member) — kısa açıklama', 'kaihl-yf' ), 'Apply to join the chairboard that leads the sessions of a case.' ],
				'apply_text_visitor' => [ 'text', __( 'Ziyaretçi (Visitor Attendance) — kısa açıklama', 'kaihl-yf' ), 'Come and follow the forum as a visitor, without joining a case.' ],
				'apply_text_accommodation' => [ 'text', __( 'Konaklama (Accommodation) — kısa açıklama', 'kaihl-yf' ), 'Request a place to stay during the forum. The number of places is limited.' ],
				'apply_contact'      => [ 'text', __( 'Sorular için e-posta', 'kaihl-yf' ), 'kaihlyfapplication@gmail.com' ],
				'apply_ended_title'  => [ 'text', __( 'Kapandıktan sonra: başlık', 'kaihl-yf' ), 'Applications' ],
				'apply_ended_accent' => [ 'text', __( 'Kapandıktan sonra: başlık — vurgulu kısım', 'kaihl-yf' ), 'Closed' ],
				'apply_ended_lead'   => [ 'textarea', __( 'Kapandıktan sonra: metin (sonuçlardan önce)', 'kaihl-yf' ), 'Applications are now closed. Thank you to everyone who applied! Results will be announced on {results}.' ],
				'apply_results_lead' => [ 'textarea', __( 'Kapandıktan sonra: metin (sonuç günü ve sonrası)', 'kaihl-yf' ), 'Applications are closed and the results were announced on {results}. Thank you to everyone who applied!' ],
				'apply_button_text'  => [ 'text', __( 'Açılmadan önce ve kapandıktan sonra: buton metni', 'kaihl-yf' ), 'Explore the agenda' ],
				'apply_button_url'   => [ 'url', __( 'Açılmadan önce ve kapandıktan sonra: buton bağlantısı', 'kaihl-yf' ), '#agenda' ],
			],
		],
		'footer'   => [
			'title'  => __( 'Footer', 'kaihl-yf' ),
			'note'   => __( 'Footer bağlantıları Görünüm → Menüler altındaki "Footer" menüsünden, sponsor logoları "Sponsorlar" menüsünden yönetilir.', 'kaihl-yf' ),
			'fields' => [
				'footer_title'      => [ 'text', __( 'Marka adı', 'kaihl-yf' ), 'KAIHL Youth Forum' ],
				'footer_explore'    => [ 'text', __( 'Bağlantılar sütunu başlığı', 'kaihl-yf' ), 'Explore' ],
				'footer_conference' => [ 'text', __( 'Konferans sütunu başlığı', 'kaihl-yf' ), 'Conference' ],
				'footer_conf_lines' => [ 'lines', __( 'Konferans sütunu satırları', 'kaihl-yf' ), "{date}\n{count} cases" ],
				'footer_follow'     => [ 'text', __( 'Takip başlığı', 'kaihl-yf' ), 'Follow' ],
				'footer_partners'   => [ 'text', __( 'Sponsorlar başlığı', 'kaihl-yf' ), 'Partners & Sponsors' ],
				'footer_bottom'     => [ 'text', __( 'En alt satır', 'kaihl-yf' ), "KAIHL Youth Forum '27" ],
			],
		],
	];
}

/** Flat list: key => [type, label, default]. */
function kyf_settings_fields() {
	static $flat = null;
	if ( null === $flat ) {
		$flat = [];
		foreach ( kyf_settings_schema() as $tab ) {
			$flat += $tab['fields'];
		}
	}
	return $flat;
}

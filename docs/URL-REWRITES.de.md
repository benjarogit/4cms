# Umschreibung öffentlicher URLs · I-87

[English](URL-REWRITES.md) · [Oberflächenregister](SURFACES.de.md#siteweite-seo-routen-und-sprachen--i-87i-88)

Der Eigentümer wählte am 8. Dezember 2026 WoltLab-inspirierte Routen:

- Feste Ansichten erhalten benannte Pfade: `/`, `/categories/`, `/search/`, `/top/`, `/lightbox/`, `/login/`, `/register/`, `/logout/`, `/language/`, `/rss/`, `/captcha/`.
- Datensätze verwenden Routentyp, stabile numerische ID und optionalen lesbaren Slug: `/album/12-river-trails/`, `/media/45-sunrise/`, `/user/8-alex/`, `/postcards/45-sunrise/`.
- Redaktionelle Pages verwenden ihren eindeutigen Root-Slug: `/privacy/`.
- Kontoaktionen erhalten benannte Pfade unter `/account/`, darunter Upload-, Profil-, Passwort-, Medien- und Kommentaraktionen; Kontaktformulare verwenden `/contact/`.
- Download- und Vorschaubild-Endpunkte verwenden `/download/{image-id}/` und `/thumbnail/{image-id}/`. Das sind Funktionsendpunkte, keine indexierbaren Inhaltsseiten.

Bestehende `.php`-Pfade bleiben gültig. Query-Parameter und Fragmente bleiben erhalten, wenn sie Filter, Paginierung, Rückweg, Sitzung oder RSS-Bereich beschreiben. Numerische IDs sind maßgeblich; ein veralteter Slug darf kein anderes Medium öffnen. Page-Slugs bestehen aus kleingeschriebenem ASCII, sind eindeutig und dürfen nicht mit festen Routen oder vorhandenen Dateien/Ordnern kollidieren.

Die ACP-Einstellung **SEO-URLs aktivieren** ist standardmäßig aus. Zuerst Serverregeln im tatsächlichen Dokumentenstamm installieren und saubere Pfade prüfen, danach die Einstellung aktivieren. Fehlende/fehlerhafte Regeln dürfen bestehende `.php`-Links nicht brechen. IIS-Regeln sind nur ein nicht validierter Entwurf; IIS-Unterstützung erst nach einem Test unter Windows/IIS zusagen.

## Apache / LiteSpeed

Die Integration installiert folgende `.htaccess` im Galerie-Stammverzeichnis. Apache `mod_rewrite` oder die entsprechende LiteSpeed-Funktion muss aktiv sein. Vorhandene Dateien und Ordner werden zuerst durchgereicht.

```apache
RewriteEngine On

RewriteCond %{REQUEST_FILENAME} -f [OR]
RewriteCond %{REQUEST_FILENAME} -d
RewriteRule ^ - [L]

RewriteRule ^$ index.php [QSA,L]
RewriteRule ^categories/?$ index.php [QSA,L]
RewriteRule ^search/?$ search.php [QSA,L]
RewriteRule ^top/?$ top.php [QSA,L]
RewriteRule ^top/(hits|rating|votes|downloads)/?$ top.php?rank=$1 [QSA,L]
RewriteRule ^lightbox/?$ lightbox.php [QSA,L]
RewriteRule ^login/?$ login.php [QSA,L]
RewriteRule ^register/?$ register.php [QSA,L]
RewriteRule ^logout/?$ logout.php [QSA,L]
RewriteRule ^language/?$ language.php [QSA,L]
RewriteRule ^rss/?$ rss.php [QSA,L]
RewriteRule ^captcha/?$ captcha.php [QSA,L]
RewriteRule ^account/?$ member.php?action=editprofile [QSA,L]
RewriteRule ^account/lost-password/?$ member.php?action=lostpassword [QSA,L]
RewriteRule ^account/upload/?$ member.php?action=uploadform [QSA,L]
RewriteRule ^account/upload/save/?$ member.php?action=uploadimage [QSA,L]
RewriteRule ^account/upload/receipt/?$ member.php?action=uploadreceipt [QSA,L]
RewriteRule ^account/submission/receipt/?$ member.php?action=contributorreceipt [QSA,L]
RewriteRule ^account/profile/update/?$ member.php?action=updateprofile [QSA,L]
RewriteRule ^account/password/update/?$ member.php?action=updatepassword [QSA,L]
RewriteRule ^account/password/reset/?$ member.php?action=passwordreset [QSA,L]
RewriteRule ^account/password/reset-request/?$ member.php?action=sendpassword [QSA,L]
RewriteRule ^account/media/edit/?$ member.php?action=editimage [QSA,L]
RewriteRule ^account/media/update/?$ member.php?action=updateimage [QSA,L]
RewriteRule ^account/media/remove/?$ member.php?action=removeimage [QSA,L]
RewriteRule ^account/media/delete/?$ member.php?action=deleteimage [QSA,L]
RewriteRule ^account/comments/edit/?$ member.php?action=editcomment [QSA,L]
RewriteRule ^account/comments/update/?$ member.php?action=updatecomment [QSA,L]
RewriteRule ^account/comments/remove/?$ member.php?action=removecomment [QSA,L]
RewriteRule ^account/comments/delete/?$ member.php?action=deletecomment [QSA,L]
RewriteRule ^contact/?$ member.php?action=mailform [QSA,L]

RewriteRule ^album/([0-9]+)(?:-([a-z0-9-]+))?/?$ categories.php?cat_id=$1&fourcms_slug=$2 [QSA,L]
RewriteRule ^media/([0-9]+)(?:-([a-z0-9-]+))?/?$ details.php?image_id=$1&fourcms_slug=$2 [QSA,L]
RewriteRule ^user/([0-9]+)(?:-([a-z0-9-]+))?/?$ member.php?action=showprofile&user_id=$1&fourcms_slug=$2 [QSA,L]
RewriteRule ^postcards/([0-9]+)(?:-([a-z0-9-]+))?/?$ postcards.php?image_id=$1&fourcms_slug=$2 [QSA,L]
RewriteRule ^download/([0-9]+)/?$ download.php?image_id=$1 [QSA,L]
RewriteRule ^thumbnail/([0-9]+)/?$ thumbnail.php?image_id=$1 [QSA,L]

RewriteRule ^([a-z0-9][a-z0-9-]*)/?$ pages.php?slug=$1 [QSA,L]
```

Bei einer Installation in einem Unterordner muss `.htaccess` in diesem Galerie-Ordner liegen. Die Muster gelten relativ zu diesem Ordner. Der Alias `/categories/` behält das bisherige Verhalten und führt zur Galerie-Startseite; Alben nutzen `/album/{id}-{slug}/`.

## Nginx

Diese Locations in den Serverblock der Galerie übernehmen. Bei einer Installation unter `/gallery/` den Location-Präfix anpassen. Vorhandene PHP-Locations und Sicherheitsregeln bleiben bestehen.

```nginx
location / {
    try_files $uri $uri/ @fourcms;
}

location @fourcms {
    rewrite ^/$ /index.php last;
    rewrite ^/categories/?$ /index.php last;
    rewrite ^/search/?$ /search.php last;
    rewrite ^/top/?$ /top.php last;
    rewrite ^/top/(hits|rating|votes|downloads)/?$ /top.php?rank=$1 last;
    rewrite ^/lightbox/?$ /lightbox.php last;
    rewrite ^/login/?$ /login.php last;
    rewrite ^/register/?$ /register.php last;
    rewrite ^/logout/?$ /logout.php last;
    rewrite ^/language/?$ /language.php last;
    rewrite ^/rss/?$ /rss.php last;
    rewrite ^/captcha/?$ /captcha.php last;
    rewrite ^/account/?$ /member.php?action=editprofile last;
    rewrite ^/account/lost-password/?$ /member.php?action=lostpassword last;
    rewrite ^/account/upload/?$ /member.php?action=uploadform last;
    rewrite ^/account/upload/save/?$ /member.php?action=uploadimage last;
    rewrite ^/account/upload/receipt/?$ /member.php?action=uploadreceipt last;
    rewrite ^/account/submission/receipt/?$ /member.php?action=contributorreceipt last;
    rewrite ^/account/profile/update/?$ /member.php?action=updateprofile last;
    rewrite ^/account/password/update/?$ /member.php?action=updatepassword last;
    rewrite ^/account/password/reset/?$ /member.php?action=passwordreset last;
    rewrite ^/account/password/reset-request/?$ /member.php?action=sendpassword last;
    rewrite ^/account/media/edit/?$ /member.php?action=editimage last;
    rewrite ^/account/media/update/?$ /member.php?action=updateimage last;
    rewrite ^/account/media/remove/?$ /member.php?action=removeimage last;
    rewrite ^/account/media/delete/?$ /member.php?action=deleteimage last;
    rewrite ^/account/comments/edit/?$ /member.php?action=editcomment last;
    rewrite ^/account/comments/update/?$ /member.php?action=updatecomment last;
    rewrite ^/account/comments/remove/?$ /member.php?action=removecomment last;
    rewrite ^/account/comments/delete/?$ /member.php?action=deletecomment last;
    rewrite ^/contact/?$ /member.php?action=mailform last;
    rewrite ^/album/([0-9]+)(-([a-z0-9-]+))?/?$ /categories.php?cat_id=$1&fourcms_slug=$3 last;
    rewrite ^/media/([0-9]+)(-([a-z0-9-]+))?/?$ /details.php?image_id=$1&fourcms_slug=$3 last;
    rewrite ^/user/([0-9]+)(-([a-z0-9-]+))?/?$ /member.php?action=showprofile&user_id=$1&fourcms_slug=$3 last;
    rewrite ^/postcards/([0-9]+)(-([a-z0-9-]+))?/?$ /postcards.php?image_id=$1&fourcms_slug=$3 last;
    rewrite ^/download/([0-9]+)/?$ /download.php?image_id=$1 last;
    rewrite ^/thumbnail/([0-9]+)/?$ /thumbnail.php?image_id=$1 last;
    rewrite ^/([a-z0-9][a-z0-9-]*)/?$ /pages.php?slug=$1 last;
}
```

Nginx hängt ursprüngliche Query-Parameter an Rewrite-Ziele mit neuen Argumenten an, sofern die Ersetzung nicht mit `?` endet. Filter, Paginierung, POST-Aktionen und RSS-Bereich auf der Zielversion prüfen.

## lighttpd

Folgendes in den `$HTTP["url"]`-Bereich der Galerie-Konfiguration einfügen. Der Root-Pfad benötigt eine eigene `url.rewrite-once`-Regel, da `/` ein vorhandenes Verzeichnis ist. lighttpd gleicht Rewrite-Regeln gegen die vollständige URI einschließlich Query-String ab; deshalb erlauben die Muster diesen Suffix und `${qsa}` erhält die Query-Parameter. `${qsa}` erfordert lighttpd 1.4.50 oder neuer. `url.rewrite-if-not-file` lässt vorhandene Dateien einschließlich `.php`-Routen unverändert.

```lighttpd
url.rewrite-once = (
  "^/(?:[?].*)?$" => "/index.php${qsa}"
)

url.rewrite-if-not-file = (
  "^/album/([0-9]+)(-([a-z0-9-]+))?/?(?:[?].*)?$" => "/categories.php?cat_id=$1&fourcms_slug=$3${qsa}",
  "^/media/([0-9]+)(-([a-z0-9-]+))?/?(?:[?].*)?$" => "/details.php?image_id=$1&fourcms_slug=$3${qsa}",
  "^/user/([0-9]+)(-([a-z0-9-]+))?/?(?:[?].*)?$" => "/member.php?action=showprofile&user_id=$1&fourcms_slug=$3${qsa}",
  "^/postcards/([0-9]+)(-([a-z0-9-]+))?/?(?:[?].*)?$" => "/postcards.php?image_id=$1&fourcms_slug=$3${qsa}",
  "^/download/([0-9]+)/?(?:[?].*)?$" => "/download.php?image_id=$1${qsa}",
  "^/thumbnail/([0-9]+)/?(?:[?].*)?$" => "/thumbnail.php?image_id=$1${qsa}",
  "^/account/lost-password/?(?:[?].*)?$" => "/member.php?action=lostpassword${qsa}",
  "^/account/upload/?(?:[?].*)?$" => "/member.php?action=uploadform${qsa}",
  "^/account/upload/save/?(?:[?].*)?$" => "/member.php?action=uploadimage${qsa}",
  "^/account/upload/receipt/?(?:[?].*)?$" => "/member.php?action=uploadreceipt${qsa}",
  "^/account/submission/receipt/?(?:[?].*)?$" => "/member.php?action=contributorreceipt${qsa}",
  "^/account/profile/update/?(?:[?].*)?$" => "/member.php?action=updateprofile${qsa}",
  "^/account/password/update/?(?:[?].*)?$" => "/member.php?action=updatepassword${qsa}",
  "^/account/password/reset/?(?:[?].*)?$" => "/member.php?action=passwordreset${qsa}",
  "^/account/password/reset-request/?(?:[?].*)?$" => "/member.php?action=sendpassword${qsa}",
  "^/account/media/edit/?(?:[?].*)?$" => "/member.php?action=editimage${qsa}",
  "^/account/media/update/?(?:[?].*)?$" => "/member.php?action=updateimage${qsa}",
  "^/account/media/remove/?(?:[?].*)?$" => "/member.php?action=removeimage${qsa}",
  "^/account/media/delete/?(?:[?].*)?$" => "/member.php?action=deleteimage${qsa}",
  "^/account/comments/edit/?(?:[?].*)?$" => "/member.php?action=editcomment${qsa}",
  "^/account/comments/update/?(?:[?].*)?$" => "/member.php?action=updatecomment${qsa}",
  "^/account/comments/remove/?(?:[?].*)?$" => "/member.php?action=removecomment${qsa}",
  "^/account/comments/delete/?(?:[?].*)?$" => "/member.php?action=deletecomment${qsa}",
  "^/contact/?(?:[?].*)?$" => "/member.php?action=mailform${qsa}",
  "^/account/?(?:[?].*)?$" => "/member.php?action=editprofile${qsa}",
  "^/categories/?(?:[?].*)?$" => "/index.php${qsa}",
  "^/search/?(?:[?].*)?$" => "/search.php${qsa}",
  "^/top/(hits|rating|votes|downloads)/?(?:[?].*)?$" => "/top.php?rank=$1${qsa}",
  "^/top/?(?:[?].*)?$" => "/top.php${qsa}",
  "^/lightbox/?(?:[?].*)?$" => "/lightbox.php${qsa}",
  "^/login/?(?:[?].*)?$" => "/login.php${qsa}",
  "^/register/?(?:[?].*)?$" => "/register.php${qsa}",
  "^/logout/?(?:[?].*)?$" => "/logout.php${qsa}",
  "^/language/?(?:[?].*)?$" => "/language.php${qsa}",
  "^/rss/?(?:[?].*)?$" => "/rss.php${qsa}",
  "^/captcha/?(?:[?].*)?$" => "/captcha.php${qsa}",
  "^/([a-z0-9][a-z0-9-]*)/?(?:[?].*)?$" => "/pages.php?slug=$1${qsa}"
)
```

## IIS URL Rewrite · nicht validiert

Es gibt keine autorisierte Windows-/IIS-Testumgebung. Das Projekt behauptet keine IIS-Unterstützung. Ein Kandidat für `web.config` ist im Quellpaket vorbereitet, aber bis zu echten Requests auf IIS samt URL-Rewrite-Modul nicht als Beleg zu verwenden.

## Prüfmatrix

Direkte `.php`-Kompatibilität und jeden sauberen Pfad testen: unbekannte/inaktive Pages-Slugs, reservierte Slugs, eingeschränkte Medien, Query-Parameter, POST-Aktionen, Rückwege, Sprachwahl, Paginierung, RSS und technische Endpunkte. Apache/LiteSpeed, Nginx und lighttpd brauchen getrennte Laufzeittests. IIS bleibt offen, bis dieselbe Matrix auf Windows/IIS besteht.

**Stand 8. Dezember 2026.** `dev/tests/rewrite-servers.py` führte die dokumentierten Regeln in flüchtigen Containern aus: Apache 2.4 mit `.htaccess`, Nginx 1.30 und lighttpd 1.4 bestanden je 15 Fälle für feste Ansichten, typisierte Datensätze, Root-Page-Slugs, Konto-/Download-/Thumbnail-Pfade, Query-Erhalt, Fragmente und eine POST-Sprachaktion. Das Pages-Fixture prüfte zusätzlich den optionalen ACP-Schalter und einen echten sauberen Root-Page-Slug. Für IIS fehlt eine autorisierte Testumgebung; ungeprüft.

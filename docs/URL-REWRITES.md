# Public URL rewrites · I-87

[Deutsch](URL-REWRITES.de.md) · [Surface register](SURFACES.md#sitewide-seo-routes-and-languages--i-87i-88)

The owner selected the WoltLab-inspired route model on 8 December 2026:

- Fixed views use named paths: `/`, `/categories/`, `/search/`, `/top/`, `/lightbox/`, `/login/`, `/register/`, `/logout/`, `/language/`, `/rss/`, `/captcha/`.
- Records use a typed route, stable numeric ID and optional readable slug: `/album/12-river-trails/`, `/media/45-sunrise/`, `/user/8-alex/`, `/postcards/45-sunrise/`.
- Editorial Pages use their unique root-level slug: `/privacy/`.
- Account actions use named paths under `/account/`, including upload, profile, password, media and comment actions; contact forms use `/contact/`.
- Download and thumbnail endpoints use `/download/{image-id}/` and `/thumbnail/{image-id}/`. These are functional endpoints, not indexable content pages.

Existing `.php` paths remain valid. Query parameters and fragments are retained where they carry filters, pagination, return context, session state or RSS scope. Numeric IDs are authoritative; a stale slug must not expose another record. Page slugs must be lowercase ASCII, unique, and must not collide with fixed routes or installed root files/directories.

The ACP setting **Enable SEO URLs** is opt-in. First install the server rules for the actual document root, verify a clean URL, then enable clean links. A failed/missing rewrite configuration must not break legacy `.php` links. IIS rules below are a draft only and are not validated; do not claim IIS support until a Windows/IIS environment is available.

## Apache / LiteSpeed

The integration installs the following root `.htaccess` rules. Apache `mod_rewrite` and equivalent LiteSpeed support must be enabled. Existing files and directories pass through before the rules.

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

For an installation in a subdirectory, keep `.htaccess` in that installation directory. The rules are relative to that directory. The `/categories/` alias continues the existing category entry behavior, which returns visitors to the gallery home; album records use `/album/{id}-{slug}/`.

## Nginx

Add these locations to the gallery's server block. Replace the example location prefix if the gallery is installed below `/gallery/`. Existing PHP locations and security restrictions must remain in place.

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

Nginx appends the original query string to rewrites that introduce new arguments unless the replacement ends in `?`. Test that filters, pagination, POST actions and RSS scope survive on the configured version.

## lighttpd

Add the following to the gallery's `$HTTP["url"]` block. The root path needs its own `url.rewrite-once` rule because `/` is an existing directory. lighttpd matches rewrites against the full URI, including its query string, so the patterns allow that suffix and `${qsa}` preserves it. `${qsa}` requires lighttpd 1.4.50 or later. `url.rewrite-if-not-file` preserves existing files, including `.php` routes.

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

## IIS URL Rewrite · unvalidated

No authorized Windows/IIS test environment is available. The project does not claim IIS support. A candidate `web.config` mapping is kept in the source package for owner review, but it must not be used as evidence until requests are exercised on the target IIS and URL Rewrite module.

## Verification matrix

Test direct `.php` compatibility and every clean route, including unknown/inactive Page slugs, reserved slugs, access-restricted media, query parameters, POST form actions, redirect returns, language selection, pagination, RSS and machine endpoints. Apache/LiteSpeed, Nginx and lighttpd require separate runtime tests. IIS remains open until the same matrix passes on Windows/IIS.

**Status 8 December 2026.** `dev/tests/rewrite-servers.py` ran the documented rules in disposable containers: Apache 2.4 with `.htaccess`, Nginx 1.30 and lighttpd 1.4 each passed 15 cases covering fixed views, typed records, root Page slugs, account/download/thumbnail paths, query retention, fragments and a POST language action. The Pages fixture additionally exercised the opt-in ACP setting and a real clean root Page slug. IIS has no authorized test environment and remains unvalidated.

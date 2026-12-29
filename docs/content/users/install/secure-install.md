---
tags:
- Install
---

# Secure installation

## Document root

The web server must not serve `vendor/`, the directory Composer installs dependencies into. It contains PHP files
that are not meant to be requested over the web.

Prefer a document root that does not contain `vendor/`, such as `pub/` in a Composer project, where
`magento-root-dir` is a folder inside the project. If the document root is the OpenMage root directory (a Git
checkout, or a release archive followed by `composer install`), the web server has to deny `vendor/`:

=== "Apache"

    The shipped `.htaccess` already contains this rule. It needs `mod_rewrite` and `AllowOverride All`; keep it if
    you maintain your own `.htaccess`.

    ```
    RewriteCond %{REQUEST_FILENAME} -f [OR]
    RewriteCond %{REQUEST_FILENAME} -d [OR]
    RewriteCond %{REQUEST_FILENAME} -l
    RewriteRule ^(vendor|vendor-bin)(/|$) - [R=404,L,NC]
    ```

    The conditions limit the rule to files and directories that exist, so store URLs starting with `vendor/` still
    work.

=== "Nginx"

    Nginx doesn't read `.htaccess` files. Add this to the `server` block (`^~` makes it take precedence over
    `location ~ \.php$`):

    ```
    location ^~ /vendor/ { return 404; }
    location ^~ /vendor-bin/ { return 404; }
    ```

## Back-end URL

Don't use common paths like `admin` for OpenMage back-end URL. Don't use the path in `robots.txt` and keep it secret.

You can change it from back-end (1) or by editing `app/etc/local.xml`:
{ .annotate }

1.  Admin / System / Configuration / Admin / Admin Base URL

```xml
<config>
    <admin>
        <routers>
            <adminhtml>
                <args>
                    <frontName><![CDATA[admin]]></frontName>
                </args>
            </adminhtml>
        </routers>
    </admin>
</config>
```

## URL rewrites

Don't use common file names like `api.php` for OpenMage API URLs to prevent attacks. Don't use the new file name in `robots.txt` and keep it secret with your partners. After renaming the file you must update the web-server configuration as follows:

=== "Apache"

    Apache .htaccess

    ```
    RewriteRule ^api/rest api.php?type=rest [QSA,L]
    ```

=== "Nginx"

    Nginx configuration

    ```
    rewrite ^/api/(\w+).*$ /api.php?type=$1 last;`
    ```

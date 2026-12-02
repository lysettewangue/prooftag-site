# LWS Starter hosting notes

## Document root

Point domain to Laravel **`public/`** directory only.

## PHP

- Select **PHP 8.4** in panel  
- Enable required Laravel extensions  

## Deploy flow (summary)

1. Upload or Git pull release to server  
2. `composer install --no-dev --optimize-autoloader`  
3. `php artisan migrate --force`  
4. Upload or build frontend → `public/build`  
5. `php artisan config:cache route:cache view:cache`  
6. Verify `storage/` and `bootstrap/cache/` writable  

## Cron

Use **PHP** cron entry (not HTTP) when Cloudflare may block HTTP cron:

```text
php8.4 /home/.../artisan schedule:run >> /dev/null 2>&1
```

Keep scheduled jobs lightweight (< 4 minutes).

## Mail

The local environment must remain connected to Mailpit. Configure the real
SMTP credentials only in the production `.env` file stored on LWS. Start from
[`production-mail.env.example`](production-mail.env.example) and replace the
two values marked `REPLACE_WITH_LWS_VALUE` with the values displayed for the
mailbox in the LWS panel.

After updating the production `.env`:

```text
php artisan config:clear
php artisan config:cache
```

Then submit the public contact form once and verify that:

1. the request appears in the admin contact inbox;
2. `info@prooftagcatis.com` receives the notification;
3. replying to that notification addresses the visitor who submitted the form.

If SMTP is temporarily unavailable, the contact request is still stored in the
admin inbox and the transport error is written to `storage/logs/laravel.log`.
The mail connection timeout is limited to 10 seconds so a mail outage does not
block the public form indefinitely.

In the LWS panel, also verify the SPF, DKIM and DMARC indicators for
`prooftagcatis.com`. Use the values shown by LWS; never copy a DKIM key or SPF
record from another domain.

## Staging

- `staging.prooftagcatis.com`  
- Basic authentication + `X-Robots-Tag: noindex` or middleware  

## Quotas to monitor

- Bandwidth ~45 GB/month optimal  
- 60 concurrent connections  
- Storage 200 GB  

## References

- [LWS Laravel hosting](https://www.lws.fr/hebergement-laravel.php)  
- [Cron on LWS](https://aide.lws.fr/base/Hebergement-web-mutualise/Outils-web/Comment-creer-une-tache-cron-LWS-Panel)  
- [Quotas](https://aide.lws.fr/base/Hebergement-web-mutualise/formules-hebergement-web/Quotas-formules-dhebergement-web)

# PROOFTAG-CATIS — Corporate Digital Platform

Greenfield bilingual site (French default) on Laravel 13 and Filament 5, hosted on LWS Starter.

**Work order:** [docs/STEP-BY-STEP.md](docs/STEP-BY-STEP.md) — steps 001–035 complete; step 036 is unlocked.  
**Start:** [docs/00-START-HERE.md](docs/00-START-HERE.md)  
**Rules:** [docs/engineering-roadmap.md](docs/engineering-roadmap.md)

Local app sous Windows : `.\start-site.bat` → http://127.0.0.1:8000

Cette commande active OPcache et le cache des chemins PHP pour garder le site public et l'administration rapides. Si Composer est installé, `composer serve` lance le même serveur. Après une modification importante des routes, de la configuration ou des composants Filament, exécuter `php artisan optimize` puis `php artisan filament:cache-components` avant de relancer le serveur.

Canonical URL: https://www.prooftagcatis.com

Contact: [docs/charter/contact-master-record.md](docs/charter/contact-master-record.md)

Proprietary — PROOFTAG-CATIS S.A.

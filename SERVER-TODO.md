# Production server TODO

Disk usage on 2026-12-28, after `docker image prune -f` freed 11.9 GB: 14 GB of 39 GB used (36%).

## To do

- [ ] **Shrink the systemd journal** (2.4 GB in `/var/log/journal`). Needs sudo: `sudo journalctl --vacuum-size=200M`, then set `SystemMaxUse=200M` in `/etc/systemd/journald.conf` and run `sudo systemctl restart systemd-journald`.
- [ ] **Empty `laravel.log`** (1.7 GB in the `storage` volume, `storage/logs/laravel.log`). Save a compressed copy first, then truncate the file instead of deleting it, because the running processes may keep it open.
- [ ] **Rotate the Laravel log**, so that it does not grow back. `config/logging.php` already supports it: set `LOG_STACK=daily` and `LOG_DAILY_DAYS=14` in `.env.prod` on the server, and add them to `.env.prod.dist`. Check first that `.env.prod` does not set `LOG_CHANNEL` to something else. The `app` and `horizon` containers have to be recreated to pick it up.
- [ ] **Delete the expired verse cards** (146 MB in `storage/app/ephemeral/verse-cards`). They are rendered by `RenderVerseCardJob` for sessions that expire after 24 hours, but nothing deletes the files. A scheduled command could remove the folders of the expired sessions.
- **Keep `storage/app/ephemeral/pixabay-images`** (249 MB). Pixabay does not allow permanent hotlinking, so `PixabayImageStorage` downloads the images and every verse card session reuses them. If it grows too large, delete only the images not used for a long time, and never those of a live session. The 24-hour cache Pixabay requires for the search results is separate, in the `pixabay_search_cache` table.
- [ ] **Prune the old images after each deploy.** Every deploy leaves the previous image (about 0.4 GB) on the server. `deploy-prod.sh` only suggests `docker image prune -f` at the end. Keep the previous version for a rollback.

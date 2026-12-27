# MC7-R1 — Installed candidate and local environment

The Local domain tgb-compatibility.local maps to tgb-compatibility-test. The archive the-gathering-bell-1.1.0-uat-001-002-unpublished.zip matched SHA-256 40c9e47dd38b93a6b00546338c6873ed0b83d2a0a59e808ccab87eff0869c286. All 66 installed plugin files matched the archive byte for byte with no missing or extra files. The [build record](mc7-uat-administration.md) links the archive to tree f7827f80f9bc5e8d75380589d48a8369a394edc6. This establishes current installation identity. Earlier operator results remain an inference without contemporaneous build evidence.

## Live checks

On 2026-12-26 local server time, read-only MySQL queries confirmed MySQL 8.4.0, global and client session max_allowed_packet of 1073741824 bytes, active plugin 1.1.0, Twenty Twenty-Four, on-demand refresh enabled and one gathering_bell_poc_sync occurrence with a 300-second interval. The WordPress version file reports 6.4. No cron disabling flag was found in wp-config.php. No object-cache.php drop-in or WP_CACHE definition was found. Actual cron execution and external caching remain unverified.

Static HTTP requests returned nginx 1.26.1 on the Local domain and Apache 2.4.43 with mod_fcgid 2.3.9a on port 10005. The Local router forwards the domain to that backend. The existing PHP diagnostic endpoint returned PHP 8.2.29 in the response header. The site php.ini sets memory_limit to 256M and max_execution_time to 1200 seconds. CLI with that file reported 256M and zero seconds, with an Imagick startup warning. Effective HTTP limits remain pending direct observation. No WordPress request or calendar synchronization was initiated.

## Follow-up

MC7-R1 is complete for candidate identification. The HTTP runtime limits remain unconfirmed. The [MC7-R2 operator record](mc7-r2.md) closes UAT-001 and UAT-002 by retest. UAT-003 remains open for the loss of administrative indicators in the catalog view. UAT-004 remains open for the experimental limits wording below the aggregate cache summary in class-catalog-admin.php and its pt_PT translation.

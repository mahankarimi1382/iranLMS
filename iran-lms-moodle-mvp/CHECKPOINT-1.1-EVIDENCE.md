## Versions
OS:
Debian GNU/Linux 13 (trixie)
PHP:
PHP 8.3.33 (cli) (built: Jul 30 2026 15:42:10) (NTS)
MariaDB:
mysql from 11.8.6-MariaDB, client 15.2 for debian-linux-gnu (x86_64) using  EditLine wrapper
Redis:
Redis server v=8.0.2 sha=00000000:0 malloc=jemalloc-5.3.0 bits=64 build=b52b02bf0759f5b4
Web server:
PHP 8.3 built-in development server on 0.0.0.0:8080

## Services / ports
● mariadb.service - MariaDB 11.8.6 database server
     Loaded: loaded (/usr/lib/systemd/system/mariadb.service; enabled; preset: enabled)
     Active: active (running) since Sun 2026-08-23 20:56:49 UTC; 4min 9s ago
 Invocation: c5f9b10c78b34ca5b9cd2b09b144445a
       Docs: man:mariadbd(8)
             https://mariadb.com/kb/en/library/systemd/
   Main PID: 14015 (mariadbd)
     Status: "Taking your SQL requests now..."
      Tasks: 13 (limit: 15676)
     Memory: 196.8M (peak: 197.1M)
        CPU: 10.736s
     CGroup: /system.slice/mariadb.service
● redis-server.service - Advanced key-value store
     Loaded: loaded (/usr/lib/systemd/system/redis-server.service; enabled; preset: enabled)
     Active: active (running) since Sun 2026-08-23 20:56:50 UTC; 4min 9s ago
 Invocation: 8447d5f95faf442299bf46746dd4e3cd
       Docs: http://redis.io/documentation,
             man:redis-server(1)
   Main PID: 14063 (redis-server)
     Status: "Ready to accept connections"
      Tasks: 6 (limit: 2375)
     Memory: 5.2M (peak: 6.4M)
        CPU: 1.023s
     CGroup: /system.slice/redis-server.service
LISTEN 0      80         127.0.0.1:3306       0.0.0.0:*                                     
LISTEN 0      511        127.0.0.1:6379       0.0.0.0:*                                     
LISTEN 0      4096         0.0.0.0:8080       0.0.0.0:*    users:(("php8.3",pid=31372,fd=5))
LISTEN 0      5       169.254.0.21:6379       0.0.0.0:*                                     
LISTEN 0      5       169.254.0.21:3306       0.0.0.0:*                                     
LISTEN 0      511            [::1]:6379          [::]:*                                     

## Moodle CLI verification
Moodle release: 4.5.13+ (Build: 20260818)
Moodle version: 2024100713.01
PHP version: 8.3.33
DB server: 11.8.6-MariaDB-0+deb13u1 from Debian
DB tables: 494
Site default language: fa
Timezone: Asia/Tehran
Calendar type: gregorian
User admin: id=2, confirmed=1, suspended=0
User teacher1: id=3, confirmed=1, suspended=0
User learner1: id=4, confirmed=1, suspended=0
Redis MUC store: configured (plugin=redis)
Moodle cache write/read via core/string: ok
Redis direct ping: ok
Redis direct read/write: ok

## HTTP check
HTTP/1.1 303 See Other
Host: localhost:8080
Date: Sun, 23 Aug 2026 21:00:59 GMT
Connection: close
X-Powered-By: PHP/8.3.33
Set-Cookie: MoodleSession=fmua1rj2pfiuv534340m46d554; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-type: text/html; charset=utf-8
X-Redirect-By: Moodle
Location: http://localhost:8080/login/index.php
Content-Language: fa


## Login smoke test
OK: login smoke test passed for admin
OK: login smoke test passed for teacher1
OK: login smoke test passed for learner1

## Redis keys proof
22
mvp_6962e25b7883aa8af0008da2082a3935
mvp_5924e41929987a52d335b6d11191f849
mvp_7c480f7a77f4ddab97dc34862bd5b524
mvp_65dc467549d596fbe86760de39e32d26
mvp_b5d07a007fad4fe35f784d9797cf300f
mvp_e76d7d94612882280115adcdc37b14c2
mvp_333b05a93763134d16ff7006d711b5aa
mvp_ed7fa70b0d7a330a6aadaebe7bba1cf1
mvp_cf78f24bf654e62d1ceadf410c6ffec8
mvp_d7dbf14ad7624c3afae5ebefa15246d8

## Git status
 M .env.example
 M scripts/postinstall.php
 M scripts/smoke-test-logins.sh
?? CHECKPOINT-1.1-EVIDENCE.md
?? scripts/verify-checkpoint.php

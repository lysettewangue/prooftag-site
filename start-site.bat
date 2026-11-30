@echo off
setlocal
cd /d "%~dp0"

php scripts\ensure-local-port-available.php
if errorlevel 1 exit /b 1

echo Site PROOFTAG-CATIS disponible sur http://127.0.0.1:8000
echo Appuyez sur Ctrl+C pour arreter le serveur.

php -d zend_extension=opcache ^
    -d opcache.enable=1 ^
    -d opcache.enable_cli=1 ^
    -d opcache.memory_consumption=192 ^
    -d opcache.interned_strings_buffer=16 ^
    -d opcache.max_accelerated_files=20000 ^
    -d opcache.validate_timestamps=1 ^
    -d opcache.revalidate_freq=1 ^
    -d realpath_cache_size=16M ^
    -d realpath_cache_ttl=600 ^
    -d max_execution_time=120 ^
    -S 127.0.0.1:8000 ^
    -t public ^
    scripts/local-server.php

endlocal

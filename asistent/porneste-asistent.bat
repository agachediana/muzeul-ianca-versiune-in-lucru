@echo off
rem Porneste modelul asistentului (Gemma 4 E4B) pe acest calculator, la http://127.0.0.1:8080,
rem si traducatorul automat al site-ului (in alta fereastra).
rem Ferestrele trebuie lasate deschise cat timp asistentul raspunde si site-ul se traduce.
rem Programul imparte singur modelul intre placa video si procesor, dupa cata memorie are placa.
rem Daca totusi se inchide cu o eroare de memorie, adaugati la sfarsitul randului llama-server: -ngl 0
rem (lucreaza doar cu procesorul, raspunde mai incet).
rem -np 3: trei locuri de lucru: doua pentru traduceri (en+fr si de+es, in paralel) si unul pentru asistent.

set LLAMA=C:\muzeu-ai\llama
set MODEL=C:\muzeu-ai\model\gemma-4-E4B_q4_0-it.gguf
set PHP=C:\xampp\php\php.exe
set SITE=C:\xampp\htdocs\joomla

start "Traduceri en fr" cmd /k ""%PHP%" "%~dp0traduceri.php" "%SITE%" --mereu --limbi=en,fr"
start "Traduceri de es" cmd /k ""%PHP%" "%~dp0traduceri.php" "%SITE%" --mereu --limbi=de,es"
"%LLAMA%\llama-server.exe" -m "%MODEL%" --host 127.0.0.1 --port 8080 -c 12288 -np 3 --jinja --no-webui
pause

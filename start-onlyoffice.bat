@echo off
echo ===================================
echo Starting OnlyOffice Document Server
echo ===================================

REM Check if Docker is running
docker info >nul 2>&1
if errorlevel 1 (
    echo ERROR: Docker is not running. Please start Docker Desktop first.
    pause
    exit /b 1
)

REM Check if container exists
docker ps -a --format "{{.Names}}" | findstr /i "onlyoffice-document-server" >nul
if errorlevel 1 (
    echo Creating and starting OnlyOffice Document Server...
    docker-compose -f docker-compose.onlyoffice.yml up -d
) else (
    echo Container exists. Starting it...
    docker start onlyoffice-document-server
)

echo.
echo Waiting for Document Server to start...
timeout /t 10 /nobreak >nul

echo.
echo Testing Document Server...
curl -s http://172.22.21.172:9091/healthcheck >nul
if errorlevel 1 (
    echo WARNING: Document Server may not be ready yet. Wait a few more seconds.
) else (
    echo SUCCESS: Document Server is running at http://172.22.21.172:9091
)

echo.
echo ===================================
echo OnlyOffice Document Server URLs:
echo   API: http://172.22.21.172:9091
echo   Editor: http://172.22.21.172:9091/web-apps
echo ===================================
pause

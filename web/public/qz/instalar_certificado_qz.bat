@echo off
set API_BASE=http://192.168.18.33:8000/api/v1
if not "%~1"=="" set API_BASE=%~1
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0instalar_certificado_qz.ps1" -ApiBase "%API_BASE%"

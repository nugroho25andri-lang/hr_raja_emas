@echo off
set TANGGAL=%date:~-4%%date:~3,2%%date:~0,2%
"C:\Program Files\MySQL\MySQL Server 8.0\bin\mysqldump.exe" -u root -pPASSWORD nama_database > D:\backup\backup_%TANGGAL%.sql
copy D:\backup\backup_%TANGGAL%.sql E:\backup_%TANGGAL%.sql
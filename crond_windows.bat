@echo off 
rem 定义需监控程序的进程名和程序路径，可根据需要进行修改
set QueueVideoName=EdulineQueueVideo.exe
set QueueUploadName=EdulineQueueUpload.exe
set AppPath=%~p0core\Command\Windows\
%~d0
cd %~dp0
cls
rem 定义循环体
:startcheck
	php eduline crond
	echo "^>%date:~0,10% %time:~0,8%"
	rem 从进程列表中查找视频转码队列进程
	tasklist|findstr /i %QueueVideoName% >nul
	rem 变量errorlevel的值等于0表示查找到进程，否则没有查找到进程
	if %errorlevel% NEQ 0 (
		start %AppPath%%QueueVideoName% 2>nul && echo "^>%date:~0,10% %time:~0,8% 启动视频转码任务监听成功"
	)
	rem 从进程列表中查找上传进程
	tasklist|findstr /i %QueueUploadName% >nul
	rem 变量errorlevel的值等于0表示查找到进程，否则没有查找到进程
	if %errorlevel% NEQ 0 (
		start %AppPath%%QueueUploadName% 2>nul && echo "^>%date:~0,10% %time:~0,8% 启动上传队列任务监听成功"
	)
   rem 用ping命令来实现延时运行
   ping /n 60 127.0.0.1>nul
   goto startcheck
echo on
pause
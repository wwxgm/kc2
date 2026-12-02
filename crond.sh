#!/bin/sh
. /etc/profile
. /root/.bash_profile
# cd path 
cd `dirname $0`
# 执行计划任务
php eduline crond
# 监听处理视频队列进程是否存活
ps -fe|grep 'php eduline queue:listen --name v4 --queue video' |grep -v grep
if [ $? -ne 0 ]
then
php eduline queue:listen --name v4 --queue 'video' --sleep 5 --memory 128 --timeout null
fi
# 监听处理上传队列进程是否存活
ps -fe|grep 'php eduline queue:listen --name v4 --queue upload' |grep -v grep
if [ $? -ne 0 ]
then
php eduline queue:listen --name v4 --queue 'upload' --sleep 10 --memory 128 --timeout null
fi
chown -R www:www ./_runtime

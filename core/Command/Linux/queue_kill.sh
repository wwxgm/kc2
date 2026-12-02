#!/bin/sh
. /etc/profile
. /root/.bash_profile
NAME='php eduline'
echo $NAME
ID=`ps -ef | grep "$NAME" | grep -v "$0" | grep -v "grep" | awk '{print $2}'`
for id in $ID
do
kill -9 $id
echo "killed $id"
done
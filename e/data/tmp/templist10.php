<?php
if(!defined('InEmpireCMS'))
{
	exit();
}
?><!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>首页资讯 - 课海洋机构</title>
    <meta name="viewport" charset="UTF-8" content="user-scalable=no"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta http-equiv="Access-Control-Allow-Origin" content="*">
</head>
<body>
<!--资讯动态-->
    <div class="ind_part7">
        <div class="pub_tit">
            <h3 class="title">安全管理动态<p class="desc">企业安全管理生产
                    <strong>安全行业动态</strong>，只选管理行业经典新闻资讯</p>
            </h3>
        </div>

        <div class="tab_box clearfix">
            <div class="more_box fr">
                <a href="https://www.kehaiyang.com/anquanxinwen/" class="a_more">更多安全管理新闻>></a>
            </div>
        </div>
        <div class="news_box">
            <div class="news_list clearfix topic_1" style="display:block">
               <? @sys_GetEcmsInfo('1,2',3,34,0,0,16,1);?>
<? @sys_GetEcmsInfo('1,2','4,6',34,0,3,15,0);?></div> </div>
    </div>
<!--end-->
</body>
</html>
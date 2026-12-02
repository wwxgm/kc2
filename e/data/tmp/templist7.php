<?php
if(!defined('InEmpireCMS'))
{
	exit();
}
?><!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>[!--pagetitle--] - Powered by EmpireCMS</title>
<meta name="keywords" content="[!--pagekey--]" />
<meta name="description" content="[!--pagedes--]" />
<link href="[!--news.url--]skin/default/css/style.css" rel="stylesheet" type="text/css" />
<script type="text/javascript" src="[!--news.url--]skin/default/js/tabs.js"></script>
</head>
<body class="listpage">
<link rel="stylesheet" type="text/css" href="https://www.kehaiyang.com/addons/theme/stv1/_static/css/reg_login.css?v=20180814">

<div id="transparent" style="display: none;">

    <div id="loging-worap-regsiter">
        <a class="loging-Cancel" href="javascript:;" onclick="removeReg()">×</a>
        <!--登录-->
        <div id="loging-worap">
            <div class="title">登录</div>
            <div class="loging" style="padding:0 20px;margin:0;width:auto;border:0">
                <ul>
                    <li class="her-login">
                        <div class="input-box">
                            <i class="icon-zhanghao"></i>
                            <input name="log_username" id="log_username" class="regsiter-width" maxlength="30" type="text" placeholder="请输入用户名/手机号/邮箱">
                            <em>×</em>
                        </div>
                    </li>
                    <li class="her-login">
                        <div class="input-box">
                            <i class="icon-mima"></i>
                            <input name="log_pwd" id="log_pwd" class="regsiter-width" maxlength="30" type="password" placeholder="请输入登录密码">
                            <em>×</em>
                        </div>
                    </li>
                    <li class="her-login">
                        <input name="" id="logSub" onclick="logSub()" class="loging-xy-submit" type="submit" value="登录"/>
                    </li>
                </ul>
                <div class="loging-xy">
                    <div class="loging-bottom">
                                                <div class="third-party"><dl><dd><a href="https://www.kehaiyang.com/login_callback/qzone/Login/login_sync_other.html" class="icon-qzone"></a></dd><dd><a href="https://www.kehaiyang.com/login_callback/weixin/Login/login_sync_other.html" class="icon-weixin"></a></dd></dl></div>                        <div class="loging-xy-bottom">
                                                            <a class="goto_res" href="https://www.kehaiyang.com/register.html">注册账号</a>                            <a href="https://www.kehaiyang.com/repwd.html" sty>忘记密码？</a></div>
                        <style>
                            #transparent a{color: #00BED4;}
                            .icon-qzone {
                                background-position: -461px -661px;
                                background-image:url(https://www.kehaiyang.com/addons/theme/stv1/_static/icon/icon.png);
                            }
                            .icon-weixin {
                                background-position: -511px -661px;
                                background-image:url(https://www.kehaiyang.com/addons/theme/stv1/_static/icon/icon.png);
                            }
                            .icon-sina {
                                background-position: -561px -661px;
                                background-image:url(https://www.kehaiyang.com/addons/theme/stv1/_static/icon/icon.png);
                            }
                        </style>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div id="loging-back"></div>
</div>

<script>
    $(document).keydown(function (event) {
        if ($("#transparent").css("display") == "block") {
            if (event.keyCode == 13) {
                logSub();
            }
        }
    });
    /**
     * 取消注册
     */
    function removeReg() {
        $("#transparent").css("display", "none");
    }

    $('.loging li .input-box em').on("click",function(){
        $(this).siblings(".regsiter-width").val("").focus();
    });

    $(".loging li .input-box .regsiter-width").blur(function(){
        $(this).parent(".loging li .input-box").css({"box-shadow":"0px 0px 0 0 rgba(255,255,255,1)","border": "1px solid #eeeeee"})
    });

    $(".loging li .input-box .regsiter-width").focus(function(){
        $(this).parent(".loging li .input-box").css({"box-shadow":"0px 0px 1px 1px rgba(0,190,212,1)","border": "1px solid transparent"})
    });
</script>
<div class="win hide"></div>

<div class="top">
    <div class="header_new2">
        <div class="top1">
            <div class="top1img">
                <a href="/" title="课海洋"><img src="https://www.kehaiyang.com/addons/theme/stv1/_static/images/logo.png" width="150"/></a>
            </div>

            <div class="nav">
                <ul>
                                            <li >
                                                <a href="https://www.kehaiyang.com" target="_self">首页</a>
                                                </li>                        <li >
                                                <a href="https://www.kehaiyang.com/course.html" target="_self">培训课程</a>
                        <span class="course-class">
                            <a href="https://www.kehaiyang.com/course.html?vtype=1" target="_self">点播课程</a><a href="https://www.kehaiyang.com/course.html?vtype=2" target="_self">直播课程</a><a href="https://www.kehaiyang.com/course.html?vtype=6" target="_self">班级课程</a><a href="https://www.kehaiyang.com/lineclass.html" target="_self">线下培训</a>                            </span>                        </li>                        <li >
                                                <a href="javascript:;" target="_self">更多</a>
                        <span class="course-class">
                            <a href="https://www.kehaiyang.com/card_receipt/coupon.html" target="_self">卡券</a>                            </span>                        </li>                </ul>
            </div>
        </div>

        <div class="top3">
            <!--消息提示-->
                        <ul class="news-msg" style="display:none;">
                <a class="shanchu-ico" href="javascript:;" onClick="closeMsg(this)">×</a>

                
                
                            </ul>
                                    <div class="search_index">
                <div class="search_index_val">
                    <div>
                        <p>
                            课程                        </p><i></i>
                    </div>
                    <span>
                                                    <a href="javascript:void(0)" attr="course">课程</a>
                        
                        
                                                    <a href="javascript:void(0)" attr="teacher">讲师</a>
                        
                                                    <a href="javascript:void(0)" attr="exams">考试</a>
                        
                        
                                                    <a href="javascript:void(0)" attr="wenda">问答</a>
                        
                                                    <a href="javascript:void(0)" attr="news">资讯</a>
                                            </span>
                    <input value="course" id="search_cate" type="hidden" disabled />
                </div>
                <p class="bd_right"></p>
                <input type="text" id="search_combo_input" placeholder="搜索课程">
                <i class="search_start icon icon-sousuo" id="btn_search_site"></i>
            </div>
                        <script>
            $(function(){
                $('#btn_search_site').click(function(){
                    ''
                    var course_url  = "https://www.kehaiyang.com/course.html";
                    var teacher_url = "https://www.kehaiyang.com/teacher.html";
                    var link        = "?";
                    ''
                    var search_cate         = $('#search_cate').val();
                    var search_combo_input  = $('#search_combo_input').val();
                    if(search_combo_input  != ''){
                        if(search_cate == 'course'){
                            window.open(course_url+link+"search="+search_combo_input);
                        }else if(search_cate == 'school'){
                            window.open("https://www.kehaiyang.com/school.html"+"?search="+search_combo_input);
                        }else if(search_cate == 'teacher'){
                            window.open(teacher_url+link+"search="+search_combo_input);
                        }else if(search_cate == 'exams'){
                            window.open("https://www.kehaiyang.com/index.php?app=exams&mod=Index&act=paper"+"&search="+search_combo_input);
                        }else if(search_cate == 'goods'){
                            window.open("https://www.kehaiyang.com/mall.html"+"?search="+search_combo_input);
                        }else if(search_cate == 'wenda'){
                            window.open("https://www.kehaiyang.com/question.html"+"?search="+search_combo_input);
                        }else if(search_cate == 'news'){
                            window.open("https://www.kehaiyang.com/news.html"+"?search="+search_combo_input);
                        }
                    }
                });

                $(".search_index_val").hover(function(){
                  $(".search_index").css("border-radius","4px 4px 4px 0px")
                },function(){
                  $(".search_index").css("border-radius","4px 4px 4px 4px")
                })
            })
            function closeMsg(){
                $(".news-msg").remove();
            }
        </script>
            <div class="nav1">
                <div class="look_scanning">
                    <i></i>
                    <div class="ewm">
                        <div class="h5">
                            <div id="nav_h5_qrcode"><img style="display: block;" width="86" height="86" src="https://www.kehaiyang.com/index.php?app=basic&mod=Qrcode&act=index&config[content]=https%3A%2F%2Fwww.kehaiyang.com&config[print]=1" data-bd-imgshare-binded="1"></div>
                            <p>手机网页端</p>
                        </div>
                                            </div>
                </div>
                <ul class="page_header_adiv">
                                            <li><a href="javascript:;" onclick="reg_login();">登录</a></li>
                        <li style="line-height: 80px;">丨</li>
                        <li>
                                                            <a href="https://www.kehaiyang.com/register.html">注册</a>                        </li>                </ul>
            </div>

                    </div>
    </div>
</div>
<script>
    if($(".ewm").children().length>1){
        $(".ewm").width(203)
    }else{
        $(".ewm").width(93)
    }
</script>
<table width="100%" border="0" cellspacing="10" cellpadding="0">
<tr valign="top">
<td class="news_list"><table width="100%" border="0" cellspacing="0" cellpadding="0" class="position">
<tr>
<td>您当前的位置：[!--newsnav--]</td>
</tr>
</table>
<table width="100%" border="0" cellspacing="0" cellpadding="0" class="box">
<tr>
<td>[!--empirenews.listtemp--]<ul>
<!--list.var1-->
<!--list.var2-->
<!--list.var3-->
<!--list.var4-->
<!--list.var5--></ul>
[!--empirenews.listtemp--]
<table width="100%" border="0" cellspacing="0" cellpadding="0" class="list_page">
<tr>
<td>[!--show.page--]</td>
</tr>
</table>
</td>
</tr>
</table></td>
<td class="sider"><table width="100%" border="0" cellspacing="0" cellpadding="0" class="title">
<tr>
<td><strong>推荐资讯</strong></td>
</tr>
</table>
<table width="100%" border="0" cellspacing="8" cellpadding="0" class="box">
<tr>
<td><? @sys_GetClassNewsPic('selfinfo',2,4,128,90,1,20,2);?>
</td>
</tr>
</table>
<table width="100%" border="0" cellspacing="0" cellpadding="0" class="title margin_top">
<tr>
<td><strong>最后更新</strong></td>
</tr>
</table>
<table width="100%" border="0" cellspacing="0" cellpadding="0" class="box">
<tr>
<td><ul>
<? @sys_GetEcmsInfo('selfinfo',10,44,0,0,2,0);?> 
</ul></td>
</tr>
</table>
<table width="100%" border="0" cellspacing="0" cellpadding="0" class="title margin_top">
<tr>
<td><strong>热门点击</strong></td>
</tr>
</table>
<table width="100%" border="0" cellspacing="0" cellpadding="0" class="box">
<tr>
<td><ol class="rank">
<? @sys_GetEcmsInfo('selfinfo',10,40,0,1,10,0);?> 
</ol></td>
</tr>
</table></td>
</tr>
</table>
<!--footer start-->
<div class="post-service yensen">
        <div class="other-service">
        <div class="service-class" style='width:160px; '>
                <a target="_blank"  href="https://www.kehaiyang.com/my/index.html"
                         ><span>用户中心</span></a>
                <a target="_blank"  href="https://www.kehaiyang.com/register.html"
                         >注册用户</a><a target="_blank"  href="https://www.kehaiyang.com/card_receipt/coupon.html"
                         >领券中心</a>            </div><div class="service-class" style='width:160px; '>
                <a target="_blank"  href="https://www.kehaiyang.com/course.html"
                         ><span>培训课程</span></a>
                <a target="_blank"  href="https://www.kehaiyang.com/course.html"
                         >录播课程</a><a target="_blank"  href="https://www.kehaiyang.com/course.html?vtype=6"
                         >班级课程</a><a target="_blank"  href="https://www.kehaiyang.com/lineclass.html"
                         >线下课程</a>            </div><div class="service-class" style='width:160px; '>
                <a target="_blank"  href="javascript:;"
                         ><span>关于我们</span></a>
                <a target="_blank"  href="https://www.kehaiyang.com/teacher.html"
                         >讲师库</a>            </div>        <div class="tel-box">
            <div class="week">关注官方微信</div>
            <div class="tel-icon">
                <img src="https://www.kehaiyang.com/data/upload/2019/1219/19/5dfb6316f3887_120_120_120_120.jpg">
            </div>
        </div>
    </div>
        <div class="copyright-box">
        Copyright © 2009-2019 贵州中智管理咨询有限公司 All Rights Reserved | 黔ICP备17004416号-4<img src="https://www.kehaiyang.com/beian.png">贵公网安备 52011502001016号
    </div>
</div>
<!--footer end-->

<div class="sidernav">
    <ul>
                <!--<li>-->
        <!--<a href="javascript:;">-->
        <!--<i class="icon-02"></i>-->
        <!--</a>-->
        <!--<div class="xiala">-->
        <!--<img src="https://www.kehaiyang.com/addons/theme/stv1/_static/images/loading_image.png" alt="">-->
        <!--<p>扫描下载APP</p>-->
        <!--</div>-->
        <!--</li>-->

        <li>
            <a target="_blank" href="http://wpa.qq.com/msgrd?v=3&uin=56107523&site=https://www.kehaiyang.com&menu=yes"> <i class="icon-03"></i>
            </a>
            <div class="qq_and_phone_info_div">
                <div class="siderbox">
                    <dl>
                        <dt class="qq_info_dt">
                            <a target="_blank" href="http://wpa.qq.com/msgrd?v=3&uin=56107523&site=https://www.kehaiyang.com&menu=yes">
                                <span class="icon-qq"></span>QQ在线咨询</a>
                        </dt>
                    </dl>
                    <dl>
                        <dt><span class="icon-ph"></span>咨询热线：</dt>
                        <dd style="color:#188eee;">4001-606-707</dd>
                        <dd style="color:#25c151;">18096066173</dd>
                    </dl>
                </div>
            </div>
        </li>

        <li>
            <a href="javascript:;">
                <i class="icon-05"></i>
            </a>
            <div class="xiala">
                <img src="https://www.kehaiyang.com/data/upload/2019/1220/13/5dfc615465f23_120_120_120_120.gif" alt="">
                <p>扫一扫关注官方<span style="color: #FB7D30">微博</span></p>
            </div>
        </li>

        <li>
            <a href="javascript:;">
                <i class="icon-06"></i>
            </a>
            <div class="xiala">
                <img src="https://www.kehaiyang.com/data/upload/2019/1219/19/5dfb6316f3887_120_120_120_120.jpg" alt="">
                <p>扫一扫关注官方<span style="color: #8BDA64">微信</span></p>
            </div>
        </li>
            
        <li class="backtop"><a href="javascript:;"><i class="icon-07"></i></a></li>
    </ul>
</div>
<script src="https://www.kehaiyang.com/online_check.php?uid=0&uname=&mod=Video&app=course&act=view&action=trace"></script><script type="text/javascript">var cnzz_protocol = (("https:" == document.location.protocol) ? "https://" : "http://");document.write(unescape("%3Cspan id='cnzz_stat_icon_70600'%3E%3C/span%3E%3Cscript src='" + cnzz_protocol + "s95.cnzz.com/stat.php%3Fid%3D70600%26show%3Dpic' type='text/javascript'%3E%3C/script%3E"));</script>
<script type="text/javascript" src="https://www.kehaiyang.com/addons/theme/stv1/_static/js/lazyload/jquery.lazyload.min.js"></script>
<script type="text/javascript">
    $(function () {
        // 初始化
        var default_video_cover = "https://www.kehaiyang.com/addons/theme/stv1/_static/images/loading_image.png";
        $("img.lazyload").lazyload({
            effect: "fadeIn",
            placeholder: default_video_cover
        });
    });
</script>

    <!-- <button onclick="qimoChatClick();">在线咨询</button> -->
    <script>
var _hmt = _hmt || [];
(function() {
  var hm = document.createElement("script");
  hm.src = "https://hm.baidu.com/hm.js?2134fc04f2a59dac43114eec97e3a6cc";
  var s = document.getElementsByTagName("script")[0]; 
  s.parentNode.insertBefore(hm, s);
})();
</script>
</body>
</html>
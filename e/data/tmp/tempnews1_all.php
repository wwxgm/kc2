<?php
if(!defined('InEmpireCMS'))
{
	exit();
}
?><!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?=$grpagetitle?> - 课海洋机构</title>
    <meta content="<?=$ecms_gr[keyboard]?>" name="keywords">
    <meta content="<?=$grpagetitle?>" name="description">
    <meta name="viewport" charset="UTF-8" content="user-scalable=no"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta http-equiv="Access-Control-Allow-Origin" content="*">

    <link rel="shortcut icon" href="https://www.kehaiyang.com/data/upload/2019/1220/13/5dfc5c85d4f1d.ico" type="image/x-icon">

    <!-- 站点css -->
    <!--<link href="https://www.kehaiyang.com/addons/theme/stv1/_static/css/css.php?t=css&f=common_new.css,basic_new.css,common.css,index.css,logincss.css,media.css,style.css,style_add.css,style_new.css,wenda.css,_header_footer.css&v=20180814.css" rel="stylesheet" type="text/css" />-->
    <link rel="stylesheet" type="text/css" href="https://www.kehaiyang.com/addons/theme/stv1/_static/css/rest.css?v=20180814">
    <link rel="stylesheet" type="text/css" href="https://www.kehaiyang.com/addons/theme/stv1/_static/icon/iconfont.css?v=20180814">
    <link rel="stylesheet" type="text/css" href="https://www.kehaiyang.com/addons/theme/stv1/_static/css/common.css?v=20180814">
    <link rel="stylesheet" type="text/css" href="https://www.kehaiyang.com/addons/theme/stv1/_static/css/index.css?v=20180814">
    <link rel="stylesheet" type="text/css" href="https://www.kehaiyang.com/addons/theme/stv1/_static/css/style.css?v=20180814">
    <link rel="stylesheet" type="text/css" href="https://www.kehaiyang.com/addons/theme/stv1/_static/js/tbox/box.css?v=20180814">
    <link rel="stylesheet" type="text/css" href="https://www.kehaiyang.com/addons/theme/stv1/_static/icon/iconfont-v4.css">
    <link rel="stylesheet" type="text/css" href="https://www.kehaiyang.com/addons/theme/stv1/_static/icon/eduline-icon.css">
    <style>
        @font-face {font-family: 'iconfontNEW';src: url('https://www.kehaiyang.com/addons/theme/stv1/_static/icon/iconfontNEW.woff?v={$site.sys_version}');}
        .iconfontNEW{font-family: iconfontNEW;}
        /*@font-face {font-family: 'iconfont-key';src: url('https://www.kehaiyang.com/addons/theme/stv1/_static/icon/iconfont-key.woff?v={$site.sys_version}');}*/
        /*.iconfont-key{font-family: iconfont-key;}*/
    </style>
    <!--<script src="https://www.kehaiyang.com/addons/theme/stv1/_static/js/js.php?t=js&f=jquery.form.js,common.js,core.js,module.js,module.common.js,jwidget_1.0.0.js,jquery.atwho.js,jquery.caret.js,ui.core.js,ui.draggable.js,plugins/core.comment.js,plugins/core.digg.js&v=20180814.js"></script>-->
    <script type="text/javascript" src="https://www.kehaiyang.com/addons/theme/stv1/_static/js/jquery-1.8.3.min.js"></script>
    <script type="text/javascript" src="https://www.kehaiyang.com/addons/theme/stv1/_static/js/jquery.atwho.js"></script>
    <script type="text/javascript" src="https://www.kehaiyang.com/addons/theme/stv1/_static/js/jquery.caret.js"></script>
    <script type="text/javascript" src="https://www.kehaiyang.com/addons/theme/stv1/_static/js/core.js?v=20180814"></script>
    <script type="text/javascript" src="https://www.kehaiyang.com/addons/theme/stv1/_static/js/module.js?v=20180814"></script>
    <script type="text/javascript" src="https://www.kehaiyang.com/addons/theme/stv1/_static/js/module.common.js?v=20180814"></script>
    <script type="text/javascript" src="https://www.kehaiyang.com/addons/theme/stv1/_static/js/common.js?v=20180814"></script>
    <script type="text/javascript" src="https://www.kehaiyang.com/addons/theme/stv1/_static/js/script.js?v=20180814"></script>
    <script type="text/javascript" src="https://www.kehaiyang.com/addons/theme/stv1/_static/js/user.js?v=20180814"></script>
    <script type="text/javascript" src="https://www.kehaiyang.com/addons/theme/stv1/_static/js/plugins/core.comment.js?v=20180814"></script>

    <script>
        //全局变量
        var SITE_URL  = 'https://www.kehaiyang.com';
        var UPLOAD_URL= 'https://www.kehaiyang.com/data/upload';
        var THEME_URL = 'https://www.kehaiyang.com/addons/theme/stv1/_static';
        var APPNAME   = 'news';
        var MID       = '0';
        var UID       = '0';
        var initNums  =  '140';
        var SYS_VERSION = '20180814';
        var _ROOT_    = 'https://www.kehaiyang.com';

        //注册登录模板
        var REG_LOGIN="https://www.kehaiyang.com/index.php?app=basic&mod=Passport&act=regLogin";
        //邮箱验证地址
        var CLICK_EMIL="https://www.kehaiyang.com/index.php?app=basic&mod=Passport&act=clickEmail";
        //异步注册地址
        var REG_ADDRESS="https://www.kehaiyang.com/index.php?app=basic&mod=Passport&act=ajaxReg";
        //异步登录
        var LOGIN_ADDRESS="https://www.kehaiyang.com/index.php?app=basic&mod=Passport&act=ajaxLogin";
        //退出登录
        var LOGINOUT_ADDRESS="https://www.kehaiyang.com/index.php?app=basic&mod=Passport&act=logout";
        //手机号正则
        var PHONE_MATCH = /^1[3|4|5|6|7|8|9][0-9]d{8}$/;
        //邮箱正则
        var EMAIL_MATCH = /([w-.]+@[w-.]+.[w-.]+)/;

        $(function(){
            $('.backtop').click(function(){
                $('body,html').animate({scrollTop:0},300);
                return false;
            });
            $('.full-course').hover(function(){
                $(this).addClass('hover');
            },function(){
                $(this).removeClass('hover');
            });

            $(".search_index_val span a").click(function(){
                var span_Val = $(this).text();
                var a_Attr = $(this).attr("attr");
                $(".search_index_val p").html(span_Val);
                $("#search_cate").val(a_Attr);
                $(".search_index #search_combo_input").attr("placeholder","搜索"+span_Val);
                $(this).hide().siblings().show();
            })

            $(".search_index input").focus(function(){
                $(".search_index").css("width","250px");
                $(".search_index input").css("width","140px");
            })

        });

        $(window).scroll(function(){
            if($(window).scrollTop()>300){
                $('.backtop').fadeIn(300);
            }else{
                $('.backtop').fadeOut(200);
            }
        });

        if(navigator.userAgent.match(/(iPhone|Android|ios)/i)) {
            $(window).load(function () {
                $('.modular,.logos,.window-box').show();
                $('.users').attr('style','display:block');
            });
        }

        function closeMsg(obj){
            $(".news-msg").remove();
        }
    </script>
    <script type="text/javascript" src="https://www.kehaiyang.com/addons/theme/stv1/_static/js/layer/layer.js"></script>
    <script type="text/javascript" src="https://www.kehaiyang.com/addons/theme/stv1/_static/js/ui.layer.js"></script>
    
    <!-- 站点js -->
    <!--[if lt IE 9]>
    <script src="https://www.kehaiyang.com/addons/theme/stv1/_static/js/lazyload/html5shiv.js"></script>
    <![endif]-->
    <!--[if lt IE 9]><script src="js/html5.js" type="text/javascript"></script><![endif]-->

</head>
<body>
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
                                            <li class='active'>
                                                <a href="https://www.kehaiyang.com" target="_self">首页</a>
                                                </li>                        <li >
                                                <a href="https://www.kehaiyang.com/course.html" target="_self">培训课程</a>
                        <span class="course-class">
                            <a href="https://www.kehaiyang.com/course.html?vtype=1" target="_self">点播课程</a><a href="https://www.kehaiyang.com/course.html?vtype=2" target="_self">直播课程</a><a href="https://www.kehaiyang.com/course.html?vtype=6" target="_self">班级课程</a><a href="https://www.kehaiyang.com/lineclass.html" target="_self">线下培训</a>                            </span>                        </li>                        <li >
                                                <a href="https://www.kehaiyang.com/anquanxinwen/" target="_blank">安全管理新闻</a><li ><a href="https://www.kehaiyang.com/peixunjiqiao/" target="_blank">培训技巧</a></li>
                                                </li>                        <li >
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
<link  href="https://www.kehaiyang.com/apps/news/_static/css/new_view.css" rel="stylesheet" type="text/css"/>

<div class="wrap">
您当前的位置：<?=$grurl?>
</div>

<div class="content">
    <div class="wrap">
        <div class="class_left">

            <div class="question-box"   style="overflow:visible;">
                    <h2><?=$ecms_gr[title]?></h2>
                    <dl>
                        <dd>
                            <div class="fx fr zhuang-left" style="position: relative;" ><a  href="javascript:;"> <i class="icon-02"></i></a>分享
                                <div class="_share_my_firends" >
                                    <div class="_share_all_channel">
                                        <i class="side-ills-fell"></i>
                                        <p  style="padding-top: 4px; text-indent: 10px;">分享到：</p>
                                        <div class="bdsharebuttonbox"  data-tag="share_1">
                                            <!-- <a data-cmd="more" class="bds_more " href="#"></a> -->
                                            <a href="#" class="bds_tsina" data-cmd="tsina" title="分享到新浪微博" style="margin: 6px 6px 6px 7px;"></a>
                                            <a href="#" class="bds_weixin" data-cmd="weixin" title="分享到微信"  style="margin: 6px 6px 6px 7px;"></a>
                                            <a href="#" class="bds_qzone" data-cmd="qzone" title="分享到QQ空间"  style="margin: 6px 6px 6px 7px;"></a>
                                            <a href="#" class="bds_sqq" data-cmd="sqq" title="分享到QQ好友"  style="margin: 6px 6px 6px 7px;"></a>
                                        </div>
                                        <script>
                                            var share_url = "";
                                            window._bd_share_config={"common":{
                                                bdUrl:share_url,
                                                bdText:"",
                                                bdMini:"2",
                                                bdMiniList:["tsina","weixin","qzone","sqq","renren","copy"],
                                                bdPic:"",
                                                bdSize:"24"},
                                                share:{},
                                                image:{"viewList":["tsina","weixin","qzone","sqq"],
                                                    viewText:"分享到：","viewSize":"0"}};
                                            with(document)0[(getElementsByTagName('head')[0]||body).appendChild(createElement('script')).src='https://www.kehaiyang.com/addons/theme/stv1/_static/js/bds/api/js/share.js?cdnversion='+~(-new Date()/36e5)];

                                        </script>
                                    </div>
                                </div>
                            </div>

                            <script type="text/javascript" src="http://v3.jiathis.com/code_mini/jia.js" charset="utf-8"></script>
                            <a  href="http://www.jiathis.com/share" class="jiathis jiathis_txt" target="_blank">
                                                    </dd>
                        <dt>&nbsp;&nbsp;&nbsp;&nbsp;时间：<?=date('Y-m-d H:i:s',$ecms_gr[newstime])?>&nbsp;&nbsp;来源：<?=$docheckrep[1]?ReplaceBefrom($ecms_gr[befrom]):$ecms_gr[befrom]?>&nbsp;&nbsp;作者：<?=$docheckrep[2]?ReplaceWriter($ecms_gr[writer]):$ecms_gr[writer]?></dt>
                    </dl>
                     <!--<div class="question-page">
                       <span class="color99">摘要：</span>                 </div>-->
                    <div class="question-page">
                    <?=strstr($ecms_gr[newstext],'[!--empirenews.page--]')?'[!--newstext--]':$ecms_gr[newstext]?>
                    </div>

                    <div class="page-question">
                    [!--page.url--]
                    </div>
            </div>

        </div>
        <div class="jg_right">
            <div class="gr_rightitem">
                <h3 class="gr_rightitem_tit">推荐安全管理资讯</h3>
                <ul class="dotlist">
                <? @sys_GetEcmsInfo(1,5,28,0,2,13,0);?>
                </ul>
            </div>
            <div class="gr_rightitem">
                <h3 class="gr_rightitem_tit">推荐安全管理培训技巧</h3>
                <ul class="dotlist">
                <? @sys_GetEcmsInfo(2,5,28,0,2,13,0);?>
                </ul>
            </div>
            <div class="gr_rightitem">
                <h3 class="gr_rightitem_tit">大家关注</h3>
                <ul class="focuslist">
                <? @sys_GetEcmsInfo('selfinfo',5,28,0,1,14,1);?>
                </ul>
            </div>
        </div>
    </div>

</div>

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
            <a target="_blank" href="https://wpa.qq.com/msgrd?v=3&uin=56107523&site=https://www.kehaiyang.com&menu=yes"> <i class="icon-03"></i>
            </a>
            <div class="qq_and_phone_info_div">
                <div class="siderbox">
                    <dl>
                        <dt class="qq_info_dt">
                            <a target="_blank" href="https://wpa.qq.com/msgrd?v=3&uin=56107523&site=https://www.kehaiyang.com&menu=yes">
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
<?='<script src="'.$public_r[newsurl].'e/public/onclick/?enews=donews&classid='.$ecms_gr[classid].'&id='.$ecms_gr[id].'"></script>'?>
</body>
</html>
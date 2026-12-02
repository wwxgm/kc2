<?php
if(!defined('InEmpireCMS'))
{
	exit();
}
?><!DOCTYPE HTML><head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="format-detection" content="telephone=no" />
    <title>[!--pagetitle--] - 课海洋机构</title>
    <meta content="[!--pagekey--]" name="keywords">
    <meta content="[!--pagedes--]" name="description">
    <meta name="viewport" content="user-scalable=no, initial-scale=1.0, maximum-scale=1.0 minimal-ui"/>
    <meta name="apple-mobile-web-app-capable" content="yes"/>
    <meta name="apple-mobile-web-app-status-bar-style" content="black">
    
    <link href="https://www.kehaiyang.com/addons/theme/stv1/_static_w3g/css/reset.css" rel="stylesheet">
    <link href="https://www.kehaiyang.com/addons/theme/stv1/_static_w3g/css/public.css" rel="stylesheet">
    <link href="https://www.kehaiyang.com/addons/theme/stv1/_static_w3g/css/style.css" rel="stylesheet">
    <link href="https://www.kehaiyang.com/addons/theme/stv1/_static_w3g/icon/iconfont.css" rel="stylesheet">
    <link rel="stylesheet" href="https://www.kehaiyang.com/addons/theme/stv1/_static_w3g/js/layer/need/layer.css">
    <link rel="stylesheet" type="text/css" href="https://www.kehaiyang.com/addons/theme/stv1/_static_w3g/icon/iconfont-v4.css">
    <link rel="stylesheet" type="text/css" href="https://www.kehaiyang.com/addons/theme/stv1/_static_w3g/icon/eduline-icon.css">
            <style>
            @font-face {font-family: 'iconfontNEW';src: url('https://www.kehaiyang.com/addons/theme/stv1/_static/icon/iconfontNEW.woff?v={$site.sys_version}');}
            .iconfontNEW{font-family: iconfontNEW;}
        </style>
        <link rel="shortcut icon" href="https://www.kehaiyang.com/data/upload/2019/1220/13/5dfc5c85d4f1d.ico" type="image/x-icon">
    
    <script>
        //全局变量
        var SITE_URL  = 'https://www.kehaiyang.com';
        var UPLOAD_URL= 'https://www.kehaiyang.com/data/upload';
        var THEME_URL = 'https://www.kehaiyang.com/addons/theme/stv1/_static';
        var APPNAME   = 'news';
        var MID       = parseInt('0');
        var UID       = '0';
        var initNums  =  '140';
        var SYS_VERSION = '20180814';
        var _ROOT_    = 'https://www.kehaiyang.com';
        // Js语言变量
        var LANG = new Array();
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
    </script>
    <script src="https://www.kehaiyang.com/addons/theme/stv1/_static_w3g/js/jquery-1.8.3.min.js" charset="utf-8"></script>
    <script src="https://www.kehaiyang.com/addons/theme/stv1/_static/js/core.js?v=20180814" charset="utf-8" ></script>
    <script src="https://www.kehaiyang.com/addons/theme/stv1/_static_w3g/js/header_footer.js" charset="utf-8"></script>
    <script src="https://www.kehaiyang.com/addons/theme/stv1/_static_w3g/js/index.js" charset="utf-8"></script>
    <script src="https://www.kehaiyang.com/addons/theme/stv1/_static_w3g/js/layer/layer.js" charset="utf-8"></script>
    <script src="https://www.kehaiyang.com/addons/theme/stv1/_static_w3g/js/ui.layer_w3g.js" charset="utf-8"></script>

</head>
<body>

    <!--preloader-->
    <div id="preloader">
        <div id="status">
            <p class="center-text">
                数据加载中...
                <em>加载速度取决于你的网络情况</em>
            </p>
        </div>
    </div>
    <!--header-->

<!--<iframe src="https://www.kehaiyang.com/addons/theme/stv1/_static/_header_w3g.html" style="width:100%;z-index:1000000"></iframe>-->
<script>
    if(navigator.userAgent.match(/(iPhone|Android|ios)/i)) {
        $(window).load(function () {
            $('.modular,.logos,.window-box').show();
            $('.users').attr('style','display:block');
        });
    }
    $(window).ready(function(){
        $(".dic-box:last").css("border-bottom","none");
    });
    /**
     * 退出成功
     */
    function logout(){
        var app = "";
        $.ajax({
            type: "POST",
            async:false,
            url:LOGINOUT_ADDRESS,
            dataType:"json",
            success:function(data){
                ui.success("退出成功！");
                if(app == '1'){
                    location.href = "https://www.kehaiyang.com/";
                }else{
                    location.reload();
                }

            }
        });
    }
</script>

<div class="win hide"></div>
<header>
 <a href="/" class="a_box">
    <img src="https://www.kehaiyang.com/data/upload/2019/1213/10/5df2f94819775.png" alt="logo"></a>
 <!-- <i class="icon icon-search"></i> -->
 <div class="users">
              <img src="https://www.kehaiyang.com/addons/theme/stv1/_static/images/noavatar/big.jpg">
         <!--登录后影藏-->
         <span>
             <i class="icon icon-shang1"></i>
             <a href="https://www.kehaiyang.com/login.html">登录</a>
                              <a href="https://www.kehaiyang.com/register.html">注册</a>         </span> </div>
 <a href="https://www.kehaiyang.com/index.php?app=classroom&mod=Index&act=search" class="fill-in"><i class="icon icon-search"></i></a>
</header>
<div class="clear"></div>


<style>
    .wxnotebox{
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.8);
        z-index: 999999;
    }
    .wxnotebox .box_content{
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%,-50%);
        background-color: white;
        width: 80%;
        border-radius: 10px;
        text-align: center;
        padding-bottom: 10px;
    }
    .wxnotebox .box_content>div{
        left: 0;
        width: 100%;
        padding-bottom: 5px;
    }
    .wxnotebox .box_content .box_top img{
        display: inline-block;
        background-color: #fe8206;
        margin-top: 10%;
        border-radius: 5px;
        width: 50px;
        height: 50px;
    }
    .wxnotebox .box_content .box_top p{
        width: 80%;
        margin: 0 auto;
        text-align: left;
        padding-top: 20px;
        font-size: 16px;
    }
    .box_bottom{
        top: 50%;
        border-top: 1px dashed #fe8206
    }
    .wxnotebox .box_content div .twoma{
        width: 140px;
        height: 140px;
        position: relative;
        left: 0;
        top: 0;
        margin: 0 auto;
        padding: 10px;
        margin-top: 10%;
    }
    .box_bottom p{
        width: 150px;
        height: 40px;
        line-height: 40px;
        text-align: center;
        border-radius: 20px;
        margin: 0 auto;
        color: white;
        background-color: #fe8206;
        font-size: 14px;
        margin-top:5%;
    }
    .horn{
    position: absolute;
    width: 87.8%;
    height: 87.8%;
    border:1px dashed #fe8206;
  }
  .horn>div{
    width: 10px;
    height: 10px;
    position:absolute;
  }
  .horn .lt{
    border-top: 3px solid #fe8206;
    border-left: 3px solid #fe8206;
    left: -2px;
    top: -2px;
  }
  .horn .rt{
    border-top: 3px solid #fe8206;
    border-right: 3px solid #fe8206;
    right: -2px;
    top: -2px;
  }
  .horn .rb{
    border-bottom:3px solid #fe8206;
    border-right: 3px solid #fe8206;
    right: -2px;
    bottom: -2px;
  }
  .horn .lb{
    border-bottom:3px solid #fe8206;
    border-left: 3px solid #fe8206;
    left: -2px;
    bottom: -2px;
  }
  #qrcode{
      padding: 10px;
  }
  .box_top a.btn{
        color: #fff;
        font-size: 16px;
        width: 30%;
        margin: 0 auto;
        background-color: #00bed4;
        border-radius: 4px;
        line-height: 35px;
    }
</style>
<!-- <div class="maskbox" style="display: none;">
    <div class="box_content">
        <div class="box_top">
            <img src="" width="50" height="50" alt="">
            <p>扫描二维码，关注“资讯”，即可看到网站所有课程。。。</p>
        </div>
        <div class="box_bottom">
            <div class="twoma">
                <div class="horn">
                    <div class="lt"></div>
                    <div class="rt"></div>
                    <div class="rb"></div>
                    <div class="lb"></div>
                </div>
                <div id="qrcode"></div>
            </div>
            <p>长按识别图中二维码</p>
        </div>
    </div>
</div> -->
<div class="wxnotebox" style="display: none;">
    <div class="box_content">
        <div class="box_top">
            <p>您的默认密码为：123456。请尽快修改新密码</p>
            <a href="javascript:;" class="btn" id="wx_changepsw">确定</a>
        </div>
    </div>
</div>

<script src="//static.runoob.com/assets/qrcode/qrcode.min.js"></script>
<script type="text/javascript">
    $(function () {
        //定时显示关注公众号
        /*var wx_follow = '';
        if(wx_follow == 1){
            setTimeout(function(){
                var qrcode = new QRCode(document.getElementById("qrcode"),"http://weixin.qq.com/r/8jsAGIrEcNcPrc57927g");
                $(".maskbox").css('display','block');
            },5000);
        }*/
        var wx_note = '';
        if(wx_note == 1){
            $(".wxnotebox").css('display','block');
        };

        $("#wx_changepsw").click(function(){
            $.post(U("home/User/clearwx"),{},function(data){
                window.location.href = U('home/User/changepsw');},'json');
        });
    })

    if(navigator.userAgent.match(/(iPhone|Android|ios)/i)) {
        $(window).load(function () {
            $('.modular,.logos,.window-box').show();
        });
    }

    $(".modular").on("click",function(){
        $(".win").show();
        $(".window-box").animate({marginLeft:"0"});
        var dis = $(".win").css('display');
        if(dis == 'block'){
            $("body").css("overflow-y","hidden");
        }
    });

    $(".win").on("click",function(){
        $(".window-box").animate({marginLeft:'-70%'});
        $(".win").hide();
        var dis = $(".win").css('display');
        if(dis == 'none'){
            $("body").css("overflow-y","visible");
        }
    });
      function show_list(obj){
        if ($(obj).siblings('.course-class').css("display")=="none") {
              $(obj).siblings('.course-class').show();
        }
        else {
            $(obj).siblings('.course-class').hide();
        }

      };
</script>
<script type="text/javascript" src="https://www.kehaiyang.com/addons/theme/stv1/_static/js/lazyload/jquery.lazyload.min.js"></script>
<script type="text/javascript">
    $(function () {
        // 初始化
        $("img.lazyload").lazyload({
            effect: "fadeIn",
            placeholder: "https://www.kehaiyang.com/addons/theme/stv1/_static/images/loading_image.png",
            threshold: 100,
        });
    });
</script>
<style>
    .info{line-height: 20px;}
    .info i{transform: translateY(2px);font-size:18px;padding-right:5px;}
    .newslist h3{min-height: 40px;}
</style>
<div class="min-height-wrap">
    <!--content start-->
    <div class="body">
        <div id="slideBox" class="slideBox">
            <div class="bd">
                <ul>
                                    </ul>
            </div>
            <div class="hd">
                <ul></ul>
            </div>
        </div>
        <script type="text/javascript">
            // TouchSlide({
            //     slideCell:"#slideBox",
            //     titCell:".hd ul", //开启自动分页 autoPage:true ，此时设置 titCell 为导航元素包裹层
            //     mainCell:".bd ul",
            //     effect:"leftLoop",
            //     autoPage:true,//自动分页
            //     autoPlay:true //自动播放
            // });
        </script>
         [!--empirenews.listtemp--]<ul class="newslist more_newslist">
         <!--list.var1-->
<!--list.var2-->
<!--list.var3-->
<!--list.var4-->
<!--list.var5-->
        </ul>[!--empirenews.listtemp--]
    </div>
    <div class="loadding">
                <div>再拉也没有了。。</div></div>
            </div>
    <a class="backtop"></a>
</div>
<script>
    var p = 1;
    $(window).scroll(function () {
        
        //已经滚动到上面的页面高度
        var scrollTop = $(this).scrollTop();
        //页面高度
        var scrollHeight = $(document).height();
        //浏览器窗口高度
        var windowHeight = $(this).height();
        //此处是滚动条到底部时候触发的事件，在这里写要加载的数据，或者是拉动滚动条的操作
        if (scrollHeight-(scrollTop + windowHeight)<60) {
            if(!p || p >= "1"){
                return false;
                
            }else{
                p = p + 1;
                ajaxBang();
            }
        }
    });

    //请求事件
    function ajaxBang(){
        $.ajax({
            type: "GET",
            url:"https://www.kehaiyang.com/index.php?app=news&mod=Topic&act=getTopicList",
            data:"p="+p+"&cate=0",
            dataType:"json",
            success:function(data){
                appendHtml(data);
            }
        });
    }
    //追加html
    function appendHtml(data){
        $(".more_newslist").append(data.data);
        if(!p || p >= data.totalPages){
            $('.loadding').html('<div>再拉也没有了。。</div>')
            return false;
        }else{
            p = data.nowPage;//下一页
        }
    }

</script>
<!--footer-->

    <!--footer start-->
    <!-- <div class="footer">
        <b>Copyright © 2009-2019 贵州中智管理咨询有限公司&汇智昊通 All Rights Reserved | 黔ICP备17004416号-4</b>
    </div> -->
    <nav class="nav_list">
        <ul>
            <li>
                <a href="/">
                <i class="icon icon-shouye"></i>
                <p>首页</p>
                </a>
            </li>
            <li>
                <a href="https://www.kehaiyang.com/course.html">                <i class="icon icon-shu"></i>
                <p>课程</p>
                </a>
            </li>
            <li>
                <a href="https://www.kehaiyang.com/find.html">
                <i class="icon icon-faxian"></i>
                <p>发现</p>
                </a>
            </li>
            <li>
                                    <a href="https://www.kehaiyang.com/login.html">                <i class="icon icon-wode"></i>
                <p>我的</p>
                </a>
            </li>
        </ul>
    </nav>
    <!--footer end-->
    <script src="https://www.kehaiyang.com/online_check.php?uid=0&uname=&mod=Topic&app=news&act=index&action=trace"></script>        <script src="https://www.kehaiyang.com/addons/theme/stv1/_static_w3g/js/script.js"></script>
    <script type="text/javascript">var cnzz_protocol = (("https:" == document.location.protocol) ? "https://" : "http://");document.write(unescape("%3Cspan id='cnzz_stat_icon_70600'%3E%3C/span%3E%3Cscript src='" + cnzz_protocol + "s95.cnzz.com/stat.php%3Fid%3D70600%26show%3Dpic' type='text/javascript'%3E%3C/script%3E"));</script></body>
</html>
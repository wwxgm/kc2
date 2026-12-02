/* Tab切换 */
$(".rankinglist").slide({ titCell:".ranking_hd li", mainCell:".ranking_bd",autoPlay:false,effect:"left",delayTime:300 });
$(".picScroll-top").slide({mainCell:".bd ul",autoPage:true,effect:"topLoop",autoPlay:true,vis:2});
$(".institutionsbox").slide({ mainCell:".bd ul", autoPage:true,effect:"leftLoop",autoPlay:true,vis:6 });
$(".fullSlide").slide({ titCell:".hd ul", mainCell:".bd ul", effect:"fold",  autoPlay:true, autoPage:true, trigger:"click",interTime:3500 });
$(".TB-focus").slide({ mainCell:".bd ul",effect:"fold",autoPlay:true,delayTime:200 });
/* 调用SuperSlide，每次滚动一个ul，相当于每次滚动6个li */
$(".multipleColumn").slide({titCell:".hd ul",mainCell:".bd .picList",autoPage:true,effect:"leftLoop",autoPlay:true,interTime:4500});
$(".wrapper-video").slide({ titCell:".smallImg li", mainCell:".bigImg", effect:"fold", autoPlay:false,delayTime:0,});
$(".wrapper-video .smallScroll").slide({ mainCell:"ul",delayTime:0,vis:5,scroll:1,effect:"left",autoPage:false,prevCell:".sPrev",nextCell:".sNext",pnLoop:false });
$(".left_banner").slide({ mainCell:".bd ul",effect:"fold",autoPlay:true,trigger:"click",delayTime:200 ,interTime:3500});
$(".raise-hot").slide({ mainCell:".bd ul", effect:"leftLoop", delayTime:800,vis:5,scroll:5,trigger:"click",easing:"easeOutCubic" });
$(".focusBox3").slide({ mainCell:".pic",effect:"fold", autoPlay:true, delayTime:600, trigger:"click"});

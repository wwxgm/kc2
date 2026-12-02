// 倒计时
var leftTime = parseInt($("#mytimer").data("timespan")) * 1000; //计算剩余的毫秒数
function leftTimer(){
    var days = parseInt(leftTime / 1000 / 60 / 60 / 24 , 10); //计算剩余的天数
    var hours = parseInt(leftTime / 1000 / 60 / 60 % 24 , 10); //计算剩余的小时
    var minutes = parseInt(leftTime / 1000 / 60 % 60, 10);//计算剩余的分钟
    var seconds = parseInt(leftTime / 1000 % 60, 10);//计算剩余的秒数
    days = checkTime(days);
    hours = checkTime(hours);
    minutes = checkTime(minutes);
    seconds = checkTime(seconds);
    // $("#timer").html("<span>" + days+"</span><P>天 </p> <span>" + hours+"</span><P>时 </p> <span>" + minutes+"</span><P>分 </p> <span>"+seconds+"</span><P>秒</p>");
    // console.log(days);
    if(days === "00"){
        $("#mytimer").html(hours+"时"+minutes+"分"+seconds+"秒");                                
    }else{
        $("#mytimer").html(days+"天"+hours+"时"+minutes+"分"+seconds+"秒");
    }
    leftTime-=1000;
    if(leftTime<=0){
        clearInterval(l);
        window.location.reload();
    }
}
var l = setInterval("leftTimer()",1000);
function checkTime(i) { //将0-9的数字前面加上0，例1变为01
    if (i < 10) {
        i = "0" + i;
    }
    return i;
}
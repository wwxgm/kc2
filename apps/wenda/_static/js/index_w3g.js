$("#fenleibox").height($(window).height()-50);
/*滚动条禁止函数 1 为停止 其他为滚动*/
function gundontssotp(a) {

    if(a==1){
        $(document).scroll(function () {
            $(document).scrollTop(0)
        });
    }else{
        $(document).unbind('scroll')
    }

}
function fenleishow(a,b) {
    $(".classxuanze").not(a).attr("type","1");
    gundontssotp(1);
    if(b==1){   //为筛选条件
        $("#fenleibox").show();
        $(".shaixuantj").show();
        $(".zhpaixu").hide()
    }else{ //为综合排序
        $("#fenleibox").show();
        $(".zhpaixu").show();
        $(".shaixuantj").hide()

    }
    if ($(a).attr("type")==1){
        $("#fenleibox").show();
        $(a).attr("type","2");

    }else{
        gundontssotp(2);
        $("#fenleibox").hide();
        $(a).attr("type","1");

    }
}

$(function(){
    /*header选择要搜索的类型*/
    $(".direction a").on("click",function(){
        var inputKey = $(this).index();
        if(inputKey==0){
            $(".lookup input").attr('placeholder','请输入您要搜索的课程');
            $(".direction a").css({"background-color":"transparent","color":"#555"});
            $(this).css({"background-color":"#00bed4","color":"#fff"});
        }else if(inputKey==1){
            $(".lookup input").attr('placeholder','请输入您要搜索的机构');
            $(".direction a").css({"background-color":"transparent","color":"#555"});
            $(this).css({"background-color":"#00bed4","color":"#fff"});
        }else if(inputKey==2){
            $(".lookup input").attr('placeholder','请输入您要搜索的老师');
            $(".direction a").css({"background-color":"transparent","color":"#555"});
            $(this).css({"background-color":"#00bed4","color":"#fff"});
        }
    });
   
    /*分享*/
    var options = {
        useEasing : true,
        useGrouping : false,
        separator : ',',
        decimal : '.',
        prefix : '',
        suffix : ''
    };
})

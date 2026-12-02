//处理资讯f
admin.setZixun = function(_id, action, title, type) {
    var id = ("undefined" == typeof(_id) || _id == '') ? admin.getChecked() : _id;
    $.post(U('news/AdminTopic/' + action), {
        id: id
    }, function(msg) {
        admin.ajaxReload(msg);
    }, 'json');
};
/**
 * 删除资讯
 * @Author   Martinsun<syh@sunyonghong.com>
 * @DateTime 2018-05-25
 * @param    {[type]}                       id [description]
 * @return   {[type]}                          [description]
 */
admin.delZixun = function(id) {
    var id = id ? id : admin.getChecked();
    id = ("undefined" == typeof(id) || id == '') ? admin.getChecked() : id;
    if (id == '') {
        ui.error("请选择要删除的资讯");
        return false;
    }
    ui.confirm("确定要进行此操作吗？", {
        yes: function() {
            $.post(U('news/AdminTopic/delTopics'), {
                id: id
            }, function(msg) {
                admin.ajaxReload(msg);
            }, 'json');
        }
    });
};

admin.SubmitCheck = function(){
    var title = $("input[name='title']").val();
    var text  = $("input[name='text']").val();
    if ( '' == title || '' == text ){
       ui.error('请输入标题和内容');
       return false;
    }
}
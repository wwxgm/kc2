
//检查讲师表单提交
admin.checkTeacher=function(form) {
    if(form.name.value.replace(/^ +| +$/g,'')==''){
        ui.error('讲师姓名不能为空!');
        return false;
    }
    if(form.info.value.replace(/^ +| +$/g,'')==''){
        ui.error('讲师简介不能为空!');
        return false;
    }
    if(form.title.value.replace(/^ +| +$/g,'')==''){
        ui.error('讲师职称不能为空!');
        return false;
    }
    if(form.head_id.value.replace(/^ +| +$/g,'')==''){
        ui.error('讲师照片!');
        return false;
    }
    return true;
};

//处理讲师
admin.mzTeacherEdit = function(_id,action,title,type,category){
    var id = ("undefined"== typeof(_id)|| _id=='') ? admin.getChecked() : _id;
    if(id==''){
        ui.error('请选择要'+title+'的'+type);
        return false;
    }
    if(confirm('确定要'+title+'选中的'+type+'？')){
        $.post(U('classroom/AdminTeacher/'+action),{id:id,category:category},function(msg){
            admin.ajaxReload(msg);
        },'json');
    }
};

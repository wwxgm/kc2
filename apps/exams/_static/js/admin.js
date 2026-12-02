/**
 * 定义考试系统的后台js
 * @Author MartinSun<syh@sunyonghong.com>
 * @Date   2017-10-17
 * @return {[type]} [description]
 */
function exams() {
    return this;
}
exams.prototype = {
    /**
     * post请求方法
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-17
     * @param  {[type]} url [description]
     * @param  {[type]} args [description]
     * @param  {Function} callback [description]
     * @return {[type]} [description]
     */
    post: function(url, args, callback) {
        $.post(url, args, function(res) {
            if (typeof(res) != "object") {
                try {
                    var res = JSON.parse(res);
                } catch (e) {
                    ui.error("请求出错,请稍后再试");
                    return false;
                }
            }
            if ($.isFunction(callback)) {
                return callback(res);
            }
            return res;
        });
    },
    /**
     * 窗口重载
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-17
     * @return {[type]} [description]
     */
    windowReload: function() {
        setTimeout(function() {
            window.location.reload();
        }, 1500);
    },
    /**
     * 删除版块
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-17
     * @param  {[type]} module_id [description]
     * @return {[type]} [description]
     */
    deleteMoudle: function(module_id) {
        if (!module_id) {
            ui.error('请选择需要删除的版块');
            return false;
        }
        ui.confirm("确定要进行此操作吗？?", {
            yes: function() {
                exams.post(U("exams/AdminCategory/deleteModule"), {
                    module_id: module_id
                }, function(res) {
                    if (res.status == 1) {
                        ui.success(res.data.info);
                        exams.windowReload();
                    } else {
                        ui.error(res.message);
                        return false;
                    }
                });
            }
        });
    },
    /**
     * 删除考点
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-17
     * @param  {[type]} point_id [description]
     * @return {[type]} [description]
     */
    deletePoint: function(point_id) {
        if (!point_id) {
            ui.error('请选择需要删除的考点');
            return false;
        }
        ui.confirm("确定要进行此操作吗？", {
            yes: function() {
                exams.post(U("exams/AdminPoint/deletePoint"), {
                    point_id: point_id
                }, function(res) {
                    if (res.status == 1) {
                        ui.success(res.data.info);
                        exams.windowReload();
                    } else {
                        ui.error(res.message);
                        return false;
                    }
                });
            }
        });
    },
    /**
     * 删除试题
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-17
     * @param  {[type]} question_id [description]
     * @return {[type]} [description]
     */
    deleteQuestion: function(question_id,type) {
        if (!question_id) {
            ui.error('请选择需要删除的试题');
            return false;
        }
        var text = '确定要进行此操作吗？';
        if(type == 1){
            text = '确定要进行此操作吗？删除后试题库所有试题将全部删除且数据不可恢复！';
        }
        ui.confirm(text, {
            yes: function() {
                exams.post(U("exams/AdminQuestion/deleteQuestion"), {
                    question_id: question_id,type: type
                }, function(res) {
                    if (res.status == 1) {
                        ui.success(res.data.info);
                        exams.windowReload();
                    } else {
                        ui.error(res.message);
                        return false;
                    }
                });
            }
        });
    },
    /**
     * 删除试题类型
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-17
     * @param  {[type]} question_type_id [description]
     * @return {[type]} [description]
     */
    deleteQuestionType: function(question_type_id) {
        if (!question_type_id) {
            ui.error('请选择需要删除的试题类型');
            return false;
        }
        ui.confirm("确定要进行此操作吗？", {
            yes: function() {
                exams.post(U("exams/AdminCategory/deleteQuestionType"), {
                    question_type_id: question_type_id
                }, function(res) {
                    if (res.status == 1) {
                        ui.success(res.data.info);
                        exams.windowReload();
                    } else {
                        ui.error(res.message);
                        return false;
                    }
                });
            }
        });
    },
    /**
     * 删除试卷
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-17
     * @param  {[type]} paper_id [description]
     * @return {[type]} [description]
     */
    deletePaper: function(paper_id) {
        if (!paper_id) {
            ui.error('请选择需要删除的试卷');
            return false;
        }
        ui.confirm("确定要进行此操作吗？", {
            yes: function() {
                exams.post(U("exams/AdminPaper/deletePaper"), {
                    paper_id: paper_id
                }, function(res) {
                    if (res.status == 1) {
                        ui.success(res.data.info);
                        exams.windowReload();
                    } else {
                        ui.error(res.message);
                        return false;
                    }
                });
            }
        });
    },
    /**
     * 删除试卷
     */
    deleteDifficult: function(paper_id) {
        if (!paper_id) {
            ui.error('请选择需要删除的难度');
            return false;
        }
        ui.confirm("确定要进行此操作吗？", {
            yes: function() {
                exams.post(U("exams/AdminCategory/deleteDifficult"), {
                    paper_id: paper_id
                }, function(res) {
                    if (res.status == 1) {
                        ui.success(res.info);
                        setTimeout(function() {
                            window.location.reload();
                        }, 1500);
                    } else {
                        ui.error(res.info);
                        return false;
                    }
                });
            }
        });
    },
    /**
     * 导出试卷
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-25
     * @param  {[type]} explod [description]
     * @return {[type]} [description]
     */
    exportExams: function(explod) {
        if (explod == '') {
            ui.error("暂无试卷可以导出");
            return false;
        }
        location.href = U('exams/AdminExamsUser/export') + "&explod=" + explod;
    },
    /**
     * 批量删除
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-25
     * @return {[type]} [description]
     */
    batchDelete: function(callback,type) {
        var checkboxObj = $("#list input[name='checkbox']:checked");
        var ids = [];
        checkboxObj.each(function(i, v) {
            ids.push($(this).val());
        });
        switch (callback) {
            case 'deleteQuestion':
                return exams.deleteQuestion(ids,type);
            case 'deletePaper':
                return exams.deletePaper(ids);
            default:
                break;
        }
        if ($.isFunction(callback)) {
            return callback(ids);
        }
        return ids;
    },
    /**
     * 考试证书删除
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-12-05
     * @param    {[type]}                       cert_id [description]
     * @return   {[type]}                               [description]
     */
    rmExamCert: function(cert_id) {
        ui.confirm('确定要删除该证书吗', {
            yes: function() {
                $.post(U('exams/AdminExamsCert/rmCert'), {
                    cert_id: cert_id
                }, function(res) {
                    if (res.status == 0) {
                        ui.error(res.info);
                    } else {
                        ui.success(res.data.info);
                        exams.windowReload();
                    }
                }, 'json');
            }
        });
    }
}
var exams = new exams();

var MY_JS_PATH = SITE_URL + '/apps/' + APPNAME + '/_static/';

admin.SubmitCheck = function(){
    var exams_paper_id = $("input[name='exams_paper_id']").val();
    if ( '' == exams_paper_id ){
        ui.error('请填写有效的试卷');
        return false;
    } else {
        $.ajaxSettings.async = false;
        $.post(U('exams/AdminExamsCert/checkExams'), { exams_paper_id: exams_paper_id }, function(res) {
            if (res.status == 0) {
                ui.error('请填写有效的试卷');
                return false;
            } else if(res.status == 4) {
                ui.error('该试卷下已经添加过证书,无法再添加');
                return false;
            }
        }, 'json');
        $.ajaxSettings.async = true;
    }
}

//试卷类型选择操作
admin.hideGroup = function(obj) {
    var type = obj.value;
    if (type == -1) {
        $('#dl_show_user_group').hide();
        $('#dl_price').hide();
    } else {
        $('#dl_show_user_group').show();
        $('#dl_price').show();
    }
}

//试卷类型默认操作
admin.addPaper = function() {
    var type = $("#form_exams_module_id").val();
    if (type == -1) {
        $('#dl_show_user_group').hide();
        $('#dl_price').hide();
    } else {
        $('#dl_show_user_group').show();
        $('#dl_price').show();
    }
}
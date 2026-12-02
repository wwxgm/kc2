<?php
namespace App\exams\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;
/**
 * 考试证书管理
 * @author martinsun
 * @version CY1.0
 */
class AdminExamsCertAction extends AdministratorAction
{
    protected $mod = ''; //当前操作模型
    protected $mhmId;    // 当前机构ID
    protected $exams_config;
    protected $isPush;
    /**
     * 初始化，配置内容标题
     * @return void
     */
    public function _initialize()
    {
        parent::_initialize();
        $this->allSelected  = false;
        $this->mod          = D('ExamsCert', 'exams');
        $this->mhmId        = is_school($this->mid)?:0;
        //机构后台试卷显示配置--isPush为1不显示
        $this->exams_config = model('Xdata')->get('exams_AdminPaper:config')['push_school'];
        if($this->exams_config == 1 && OPEN_SCHOOL && $this->school_id){
            $this->isPush = 1;
            $this->mhmId  = 0;
        }
    }

    //证书列表
    public function index()
    {
        $this->_initExamListAdminMenu();
        $this->_initExamListAdminTitle();
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        if($this->isPush != 1){
            $this->pageButton[] = array('title' => '添加', 'onclick' => "javascript:window.location.href='" . U('exams/AdminExamsCert/addCert', array('tabHash' => 'addCert')) . "'");
        }

        $this->pageKeyList   = array('cert_id', 'cert_name', 'exams_paper_title', 'cert_unit', 'cert_validity_time', 'create_time', 'update_time', 'DOACTION');
        if($this->isPush == 1){
            array_pop($this->pageKeyList);
        }
        $this->searchKey     = array('cert_id', 'cert_name');
        $this->searchPostUrl = U('exams/AdminExamsCert/index');
        $listData            = $this->_getData(20, 0);
        $this->displayList($listData);
    }
    /**
     * 证书列表后台管理菜单
     * @return void
     */
    private function _initExamListAdminMenu()
    {
        $this->pageTab[] = array('title' => '列表', 'tabHash' => 'index', 'url' => U('exams/AdminExamsCert/index'));
        $this->pageTab[] = array('title' => '用户证书列表', 'tabHash' => 'user', 'url' => U('exams/AdminExamsCert/user'));
    }
    /**
     * 考试后台的标题
     */
    private function _initExamListAdminTitle()
    {
        $this->pageTitle['index']   = '列表';
        $this->pageTitle['addCert'] = '添加';
    }
    /**
     * 添加证书
     * @return void
     */
    public function addCert()
    {
        $this->_initExamListAdminMenu();
        $this->pageTab[] = ['title' => '添加', 'tabHash' => 'addCert', 'url' => U('exams/AdminExamsCert/addCert', ['tabHash' => 'addCert'])];
        $this->_initExamListAdminTitle();
        $this->pageKeyList = array(
            'exams_paper_id', //试卷ID
            'cert_name', //证书名称
            'cert_unit', //证书颁发单位名称
            'cert_content', //证书内容
            'cert_validity_time', //证书有效期，单位：天
            'grade_list', //证书等级列表
        );
        $this->savePostUrl = U('exams/AdminExamsCert/doaddCert');
        $this->onsubmit    = "admin.SubmitCheck()";
        $this->displayConfig();
    }
    /**
     * 编辑证书
     * @return void
     */
    public function editCert()
    {
        $this->_initExamListAdminMenu();
        $this->_initExamListAdminTitle();
        $this->pageTab[]             = array('title' => '编辑', 'tabHash' => 'editCert', 'url' => U('exams/AdminExamsCert/editCert', ['cert_id' => $_GET['cert_id']]));
        $this->pageTitle['editCert'] = '编辑';
        $this->pageKeyList           = array(
            'cert_id', //证书ID
            'exams_paper_id', //试卷ID
            'cert_name', //证书名称
            'cert_unit', //证书颁发单位名称
            'cert_content', //证书内容
            'cert_validity_time', //证书有效期，单位：天,
            'grade_list', //证书等级列表
        );
        $this->savePostUrl = U('exams/AdminExamsCert/doeditCert');
        $data              = $this->mod->getCertById($_GET['cert_id']);
        $this->displayConfig($data);
    }

    /**
     * 处理添加证书
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-12-05
     * @return
     */
    public function doaddCert()
    {
        if (!empty($_POST)) {
            $exams_paper_id = intval($_POST['exams_paper_id']);
            if (!$exams_paper_id || M('exams_paper')->where(['exams_paper_id' => $exams_paper_id, 'is_del' => 0, 'mhm_id'=>$this->mhmId])->count() < 1) {
                $this->error('请填写有效的试卷');
            } elseif ($this->mod->where(['exams_paper_id' => $exams_paper_id])->count() > 0) {
                $this->error('该试卷下已经添加过证书,无法再添加');
            }

            $data = [
                'exams_paper_id'     => $exams_paper_id,
                'cert_unit'          => t($_POST['cert_unit']),
                'cert_validity_time' => intval($_POST['cert_validity_time']),
                'cert_name'          => t($_POST['cert_name']),
                'cert_content'       => t($_POST['cert_content']),
                'grade_list'         => t($_POST['grade_list']),
            ];
            if ($this->mod->addCert($data)) {
                $this->success('添加成功');
            } else {
                $this->error('添加失败,请重试');
            }
        }
    }
    /**
     * 检查证书试卷是否有效
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2018-10-08
     * @return
     */
    public function checkExams()
    {
        $exams_paper_id = intval($_POST['exams_paper_id']);
        $exams_positive = M('exams_paper')->where(['exams_paper_id' => $exams_paper_id, 'is_del' => 0])->count();
        $HaveBeenAdded  = $this->mod->where(['exams_paper_id' => $exams_paper_id])->count();
        if ( $exams_positive < 1 ) {
            echo json_encode(['status'=>0]);
        } elseif ( $HaveBeenAdded > 0) {
            echo json_encode(['status'=>4]);
        } else {
            echo json_encode(['status'=>1]);
        }
    }
    /**
     * 处理编辑证书
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-12-05
     * @return
     */
    public function doeditCert()
    {
        if (!isset($_POST['cert_id'])) {
            $this->error('未查询到证书');
        }
        $data = [
            'cert_id'            => intval($_POST['cert_id']),
            'cert_unit'          => t($_POST['cert_unit']),
            'cert_validity_time' => intval($_POST['cert_validity_time']),
            'cert_name'          => t($_POST['cert_name']),
            'cert_content'       => $_POST['cert_content'],
            'grade_list'         => t($_POST['grade_list']),
            'update_time'        => time(),
        ];
        if ($this->mod->save($data)) {
            $this->success('编辑证书成功');
        } else {
            $this->error('编辑证书失败,请稍后重试');
        }
    }
    /**
     * 获取证书相关数据
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-12-05
     * @param    integer                        $limit  [description]
     * @param    [type]                         $is_del [description]
     * @return   [type]                                 [description]
     */
    private function _getData($limit = 20, $is_del)
    {
        $tp = C('DB_PREFIX');
        if (isset($_POST)) {
            if ($_POST['cert_id']) {
                $_POST['cert_id'] && $map['c.cert_id'] = intval($_POST['cert_id']);
            }
            if ($_POST['cert_name']) {
                $_POST['cert_name'] && $map['c.cert_name'] = array('like', '%' . t($_POST['cert_name']) . '%');
            }
        }
        $map['c.is_del'] = $is_del;
        $map['e.mhm_id'] = (int) $this->mhmId;
        $list            = M("exams_cert")->join("as c RIGHT JOIN `{$tp}exams_paper` e ON e.exams_paper_id = c.exams_paper_id")->where($map)->field(['c.*', 'e.exams_paper_title'])->order('c.update_time desc')->findPage($limit);

        foreach ($list['data'] as &$v) {
            $v['create_time'] = $v['create_time'] ? date("Y-m-d H:i:s", $v['create_time']) : '';
            $v['update_time'] = $v['update_time'] ? date("Y-m-d H:i:s", $v['update_time']) : '';
            $v['DOACTION']   .= '<a href="' . U('exams/AdminExamsCert/editCert', array('cert_id' => $v['cert_id'], 'tabHash' => 'editCert')) . '">编辑</a> | <a href="javascript:exams.rmExamCert(' . $v['cert_id'] . ');">删除</a>';
        }
        unset($v);
        return $list;
    }

    /**
     * 删除证书
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-12-05
     * @return
     */
    public function rmCert()
    {
        if (isset($_POST['cert_id'])) {
            $res = $this->mod->rmCert($_POST['cert_id']);
            if ($res) {
                //记录日志
                $name = getUsername($this->mid);
                $title = '证书';
                LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $_POST['cert_id']), true);
            
                echo json_encode(['status' => 1, 'data' => ['info' => '删除成功']]);exit;
            } else {
                echo json_encode(['status' => 0, 'info' => '删除失败,请稍后重试']);exit;
            }
        }
    }

    /**
     * 用户所获证书列表
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-12-05
     * @return   [type]                         [description]
     */
    public function user()
    {
        $tp = C('DB_PREFIX');
        $this->_initExamListAdminMenu();
        $this->_initExamListAdminTitle();
        $this->pageButton[]  = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageKeyList   = array('uname','cert_name', 'cert_code', 'grade', 'exams_paper_title', 'cert_validity_time', 'cert_start_time', 'cert_end_time', 'create_time' ,'DOACTION');
        $this->searchKey     = array('uid', 'cert_code');
        $this->searchPostUrl = U('exams/AdminExamsCert/user');
        $map = ['p.mhm_id'=>$this->mhmId];
        if($_POST){
            $_POST['uid']       && $map['u.uid']       = intval($_POST['uid']);
            $_POST['cert_code'] && $map['u.cert_code'] = t($_POST['cert_code']);
        }
        if($this->isPush != 1){
            $listData = M('exams_user_cert u')->join("{$tp}exams_paper p ON p.exams_paper_id=u.exams_paper_id")->where($map)->findPage();
        }else{
            unset($map);
            $pushMhmId = is_school($this->mid)?:0;
            $map = ['us.mhm_id'=>$pushMhmId];
            $listData = M('exams_user_cert u')->join("{$tp}user us ON us.uid=u.uid")->where($map)->findPage();
        }

        if($listData['data']){
            foreach ($listData['data'] as &$v) {
                $v['uname']             = getUsername($v['uid']);
                $v['exams_paper_title'] = D('ExamsPaper','exams')->where('exams_paper_id='.$v['exams_paper_id'])->getField('exams_paper_title');
                $v['cert_start_time'] = date('Y-m-d',$v['cert_start_time']);
                $v['cert_end_time']   = date('Y-m-d',$v['cert_end_time']);
                $v['create_time']     = date('Y-m-d H:i:s',$v['create_time']);
                //新增字段
                $certData = $this->mod->where(['exams_paper_id' => $v['exams_paper_id']])->field('cert_name,cert_validity_time')->find();
                $v['cert_name']          = $certData['cert_name'];
                $v['cert_validity_time'] = $certData['cert_validity_time'];
                $v['DOACTION']        = '<a target="_blank" href="' . U('home/Home/querycert', array('uid'=>$v['uid'],'cert_code' => $v['cert_code'], 'tabHash' => 'user')) . '">查看</a>';
            }
            unset($v);
        }
        $this->displayList($listData);
    }
}

<?php
namespace App\news\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;

/**
 * 后台，系统配置控制器
 * @author jason <yangjs17@yeah.net>
 * @version TS3.0
 */
class AdminTopicAction extends AdministratorAction
{

    //资讯分类
    public function cate()
    {
        $this->_top();
        $treeData = model('CategoryTree')->setTable('zy_topic_category')->getNetworkList(0,0,1);
        $this->displayTree($treeData, 'zy_topic_category', 1);
    }

    //资讯列表
    public function index()
    {
        $this->_top();
        $this->pageTitle['index'] = '列表';
        $this->pageKeyList        = array('id', 'title', 'cate', 'desc', 'dateline', 'from', 're', 'action');
        $this->searchKey          = array('id', 'title', 'cate', 're', 'from', array('ctime', 'ctime1'));
        $this->pageButton[]       = array('title' => "搜索", 'onclick' => "admin.fold('search_form')");

        if (isset($_POST)) {
            if (!empty($_POST['id'])) {
                $map['id'] = intval($_POST['id']);
            }
            if (!empty($_POST['title'])) {
                $map['title'] = array('like', '%' . t($_POST['title']) . '%');
            }
            if (!empty($_POST['from'])) {
                $map['from'] = array('like', '%' . t($_POST['from']) . '%');
            }
            if (!empty($_POST['cate'])) {
                $map['cate'] = intval($_POST['cate']);
            }
            if ($_POST['re'][0] === '1') {
                $map['re'] = array('eq', 1);
            } elseif ($_POST['re'][0] === '0') {
                $map['re'] = array('eq', 0);
            }
            if (!empty($_POST['ctime'])) {
                if (!empty($_POST['ctime'][0]) && !empty($_POST['ctime'][1])) {
                    // 时间区间条件
                    $map['dateline'] = array(
                        'BETWEEN', array(
                            strtotime($_POST['ctime'][0]),
                            strtotime($_POST['ctime'][1]),
                        ),
                    );
                } else if (!empty($_POST['ctime'][0])) {
                // 时间大于条件
                    $map['dateline'] = array('GT', strtotime($_POST['ctime'][0]));
                } elseif (!empty($_POST['ctime'][1])) {
                // 时间小于条件
                    $map['dateline'] = array('LT', strtotime($_POST['ctime'][1]));
                }
            }
        }
        $map['mhm_id']      = $this->school_id;
        $list               = D('Topics', 'news')->getTopic(3, 0, $map);
        $this->pageButton[] = array('title' => "添加", 'onclick' => "window.location.href='" . U('news/AdminTopic/newZixun') . "'");
        $this->pageButton[] = array('title' => '删除', 'onclick' => "admin.delZixun()");
        $cates              = D('Topics')->getAdmincate(0,$this->school_id);
        $this->opt['cate']  = $cates;
        $this->opt['re']    = array(1 => '是', 0 => '否', 2 => '不选');
        foreach ($list['data'] as &$v) {
            $v['title']    = '<a href="' . U('news/Topic/view', array('id' => $v['id'])) . '" target="_blank">' . mStr($v['title'], 20) . '</a>';
            $v['cate']     = $cates[$v['cate']];
            $v['desc']     = mStr($v['desc'], 40);
            $v['dateline'] = date('Y-m-d H:i', $v['dateline']);
            $v['action']   = '<a href="' . U('news/AdminTopic/editor', ['id' => $v['id']]) . '">编辑</a>';
            if ($v['re'] == 1) {
                $v['re'] = '<a href="javascript:admin.setZixun(' . $v['id'] . ',\'recommend\',\'取消\',\'推荐\');">取消推荐</a>';
            } else {
                $v['re'] = '<a href="javascript:admin.setZixun(' . $v['id'] . ',\'recommend\',\'设为\',\'推荐\');">设为推荐</a>';
            }
        }
        unset($v);
        $this->displayList($list);
    }

    //设置推荐
    public function recommend()
    {
        $msg = array();
        $id  = implode(",", $_POST['id']);
        $id  = trim(t($id), ",");
        if ($id == "") {
            $id = intval($_POST['id']);
        }
        $msg   = array();
        $where = array(
            'id' => array('in', $id),
        );
        if (is_school($this->mid)) {
            $where['mhm_id'] = $this->school_id;
        }
        $is_re = M('zy_topic')->where($where)->getField('re');
        if ($is_re == 1) {
            $data['re'] = 0;
        } else {
            $data['re'] = 1;
        }
        $res = M('zy_topic')->where($where)->save($data);

        if ($res !== false) {
            $msg['data']   = '操作成功';
            $msg['status'] = 1;
            echo json_encode($msg);
        } else {
            $msg['data']   = "操作失败!";
            $msg['status'] = 0;
            echo json_encode($msg);
        }
    }

    public function editor()
    {
        $this->pageTitle['editor'] = '编辑';
        $id                        = $_GET['id'];
        if (!$id) {
            $this->assign('jumpUrl', U('news/AdminTopic/index'));
            $this->error('参数错误');
        } else {
            if (OPEN_SCHOOL && !is_admin($this->mid)) {
                // 检测资讯是否属于机构
                if (D('Topics', 'news')->where(['id' => $id, 'mhm_id' => $this->school_id])->count() < 1) {
                    $this->error('无权编辑');exit;
                }
            }
            $_REQUEST['tabHash'] = 'editor';
            $this->_top();
            $this->pageTitle['newZixun'] = '编辑';
            $this->pageTab[]             = array(
                'title'   => '编辑',
                'tabHash' => 'editor',
                'url'     => U('news/AdminTopic/editor'),
            );

            $this->pageKeyList  = array('title', 'cate', 'desc', 'text', 'image', 're', 're_sort', 'from', 'readcount');
            $this->opt['cate']  = D('Topics')->getAdmincate(0, $this->school_id);
            $data               = D('Topics')->getOnedata($id);
            $this->opt['re']    = [1=>'是', 0=>'否'];
            $this->savePostUrl  = U('news/AdminTopic/doeditor', array('id' => $id));
            $this->onsubmit     = "admin.SubmitCheck()";
            $this->displayConfig($data);
        }
    }

    public function doeditor()
    {
        $id = $_GET['id'];
        if (!$id) {
            $this->assign('jumpUrl', U('news/AdminTopic/index'));
            $this->error('参数错误');
        } else {
            $id = intval($_GET['id']);
            if (!$_POST['title']) {
                $this->error('请输入标题');
            } elseif (!$_POST['text']) {
                $this->error('请输入内容');
            } elseif (!$_POST['cate']) {
                $this->error('请选择分类');
            } else {
                if (OPEN_SCHOOL && !is_admin($this->mid)) {
                    // 检测资讯是否属于机构
                    if (D('Topics', 'news')->where(['id' => $id, 'mhm_id' => $this->school_id])->count() < 1) {
                        $this->error('无权编辑');exit;
                    }
                }
                $ary['title']     = h($_POST['title']);
                $ary['desc']      = h($_POST['desc']);
                $ary['text']      = $_POST['text'];
                $ary['image']     = intval($_POST['image']);
                $ary['cate']      = intval($_POST['cate']);
                $ary['re']        = intval($_POST['re']);
                $ary['re_sort']   = intval($_POST['re_sort'])?:0;
                $ary['from']      = t($_POST['from']);
                $ary['dateline']  = time();
                $ary['readcount'] = intval($_POST['readcount']);
                if (D('Topics')->savedata($ary, $id)) {
                    $this->assign('jumpUrl', U('news/AdminTopic/index'));
                    $this->success('编辑成功');
                } else {
                    $this->error('未知错误');
                }
            }
        }
    }

    public function newZixun()
    {
        $_REQUEST['tabHash'] = 'newZixun';
        $this->_top();
        $this->pageTitle['newZixun'] = '添加资讯';
        $this->pageTab[]             = array('title' => '添加资讯', 'tabHash' => 'newZixun', 'url' => U('news/AdminTopic/newZixun'));

        $this->pageKeyList  = array('title', 'cate', 'desc', 'text', 'image', 're', 're_sort', 'from', 'recount');
        $this->opt['cate']  = D('Topics', 'news')->getAdmincate(0, $this->school_id);
        $this->opt['re']    = [1=>'是', 0=>'否'];
        $this->savePostUrl  = U('news/AdminTopic/donewZixun');
        $this->onsubmit     = "admin.SubmitCheck()";
        $this->displayConfig();
    }

    public function donewZixun()
    {
        if (!$_POST['title']) {
            $this->error('请输入标题');
        } elseif (!$_POST['text']) {
            $this->error('请输入内容');
        } elseif (!$_POST['cate']) {
            $this->error('请选择分类');
        } else {
            $ary['title']     = h($_POST['title']);
            $ary['desc']      = h($_POST['desc']);
            $ary['text']      = $_POST['text'];
            $ary['image']     = intval($_POST['image']);
            $ary['cate']      = intval($_POST['cate']);
            $ary['re']        = intval($_POST['re']);
            $ary['re_sort']   = intval($_POST['re_sort'])?:0;
            $ary['from']      = t($_POST['from']);
            $ary['dateline']  = time();
            $ary['readcount'] = intval($_POST['readcount']);
            $ary['mhm_id']    = intval($this->school_id);
            $res              = M('zy_topic')->add($ary);
            if ($res) {
                $this->assign('jumpUrl', U('news/AdminTopic/index'));
                $this->success('添加成功');
            } else {
                $this->error('未知错误');
            }
        }
    }

    private function _top()
    {
        $this->pageTab[] = array(
            'title'   => '列表',
            'tabHash' => 'index',
            'url'     => U('news/AdminTopic/index'),
        );
        // is_admin($this->mid) && 
        $this->pageTab[] = array(
            'title'   => '分类',
            'tabHash' => 'cate',
            'url'     => U('news/AdminTopic/cate'),
        );
    }

    // 删除资讯
    public function delTopics()
    {
        $data['is_del'] = 1;
        $where          = array( 'id' => ['in', $_POST['id'] ] );
        $res = M('ZyTopic')->where($where)->save($data);

        if ($res !== false) {
            //记录日志
            $name  = getUsername($this->mid);
            $title = '资讯';
            $ids   = implode(',', $_POST['id']);
            LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $ids), true);

            $msg['data']   = "删除成功";
            $msg['status'] = 1;
            echo json_encode($msg);
        } else {
            $msg['data'] = "删除失败!";
            echo json_encode($msg);
        }
    }
}

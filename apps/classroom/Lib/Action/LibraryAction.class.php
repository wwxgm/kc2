<?php
namespace App\classroom\Lib\Action;

use App\classroom\Lib\Action\CommonAction;

/**
 * Created by Ashang.
 * 文库控制器
 * @author ashangmanage <ashangmanage@phpzsm.com>
 * @version CY1.0
 */
class LibraryAction extends CommonAction
{
    /**
     * 文库首页显示方法
     */
    public function index()
    {
        $mhm_id = $this->mhm_id?:0;
        $map    = "status=1 AND is_reviewed=1 AND is_del=0 AND mhm_id=".$mhm_id;
        $order  = "ctime DESC";
        $limit  = 10;

        //获取分类列表
        $cate_id = t($_GET['cateId']);
        if ($cate_id > 0) {
            $cateId = explode(",", $cate_id);
        }

        if ($this->is_pc) {
            $category = D('DocCategory')->getDocList($mhm_id);
            $this->assign('category', $category);
        } else {
            $cateData = model('CategoryTree')->setTable('doc_category')->getNetworkList(0,0,1,$mhm_id);
            $this->assign('cateData', $cateData);
        }
        if ($cateId) {
            $cate_attd_gory = D('DocCategory')->where('doc_category_id=' . $cateId[0])->field("doc_category_id,title")->find();

            $title = D('DocCategory')->where('doc_category_id=' . end($cateId))->getField("title");
            $this->assign('title', $title);
            $selCate = D('DocCategory')->where(array('pid' => $cateId[0]))->field("doc_category_id,title")->findALL();
            $this->assign('cate_attd_gory', $cate_attd_gory);
            $this->assign('category_two', $selCate);
        }
        if ($cateId[1]) {
            $selChildCate = D('DocCategory')->where(array('pid' => $cateId[1]))->field("doc_category_id,title")->findALL();
            $this->assign('category_three', $selChildCate);
        }
        $this->assign('cateId', $cateId[0]);
        $this->assign('cate_id', $cateId[1]);
        $this->assign('cate_ids', $cateId[2]);

        if ($cateId > 0) {
            $doc_category = implode(',', $cateId);
            $map .= " AND fullcategorypath like '%,$doc_category,%'";
        }
        //条件筛选
        $sort_type = t($_GET['sort_type']);
        if ($sort_type) {
            switch ($sort_type) {
                case 1:
                    $map .= " AND is_re = $sort_type";
                    $order = "re_sort DESC";
                    break;
                case 'hot':
                    $order = "down_nums DESC";
                    break;
                default;
            }
        }
        $data = D('Doc')->getList($map, $order, $limit);
        foreach ($data['data'] as $key => &$value) {
            $isExist = D('ZyCollection', 'classroom')->where(array('source_id' => $value['doc_id'], 'uid' => $this->mid, 'source_table_name' => 'doc'))->count();
            if ($isExist) {
                $value['collection'] = 1;
            } else {
                $value['collection'] = 0;
            }
            if ($this->open_school) {
                $mhm_id                = model('User')->where('uid=' . $value['uid'])->getField('mhm_id');
                $value['school_title'] = D('School', 'school')->where('id=' . $mhm_id)->getField('title') ?: "";
            }
            //判读用户是否已下载
            $credit_id = M('credit_user_flow')->where(array('uid' => $this->mid, 'rel_id' => $value['doc_id'], 'rel_type' => 'doc'))->getField('id');
            if ($credit_id) {
                $data['data'][$key]['price'] = 0;
            }
        }
        unset($value);
        //热门文档
        $hotDoc = M('Doc')->where($map)->order('down_nums desc')->findPage(5);

        $this->assign("hotDoc", $hotDoc['data']);
        $this->assign("data", $data);
        $this->assign("listData", $data['data']);
        $this->assign("sort_type", $sort_type);
        $this->display();
    }

    //获取文档列表
    public function getLibraryList()
    {
        $map    = "status=1 AND is_reviewed=1 AND is_del=0";
        $orders = array(
            'default' => 'id DESC',
            'hot'     => 'down_nums DESC',
        );
        $limit = 10;
        $order = $orders['default'];

        //获取分类列表
        $cate_id = t($_GET['cateId']);
        if ($cate_id > 0) {
            $cateId = explode(",", $cate_id);
        }
        $category = D('DocCategory')->getDocList();
        $this->assign('category', $category);

        if ($cateId) {
            $cate_attd_gory = D('DocCategory')->where('doc_category_id=' . $cateId[0])->field("doc_category_id,title")->find();

            $title = D('DocCategory')->where('doc_category_id=' . end($cateId))->getField("title");
            $this->assign('title', $title);
            $selCate = D('DocCategory')->where(array('pid' => $cateId[0]))->field("doc_category_id,title")->findALL();
            $this->assign('cate_attd_gory', $cate_attd_gory);
            $this->assign('category_two', $selCate);
        }
        if ($cateId[1]) {
            $selChildCate = D('DocCategory')->where(array('pid' => $cateId[1]))->field("doc_category_id,title")->findALL();
            $this->assign('category_three', $selChildCate);
        }
        $this->assign('cateId', $cateId[0]);
        $this->assign('cate_id', $cateId[1]);
        $this->assign('cate_ids', $cateId[2]);

        if ($cateId > 0) {
            $doc_category = implode(',', $cateId);
            $map .= " AND fullcategorypath like '%,$doc_category,%'";
        }
        //条件筛选
        $sort_type = t($_GET['sort_type']);
        if ($sort_type) {
            switch ($sort_type) {
                case 1:
                    $map .= " AND is_re = $sort_type";
                    break;
                case 'hot':
                    $order = $orders['hot'];
                    break;
                default;
            }
        }
        $data = D('Doc')->getList($map, $order, $limit);
        foreach ($data['data'] as $key => &$value) {
            $isExist = D('ZyCollection', 'classroom')->where(array('source_id' => $value['doc_id'], 'uid' => $this->mid, 'source_table_name' => 'doc'))->count();
            if ($isExist) {
                $value['collection'] = 1;
            } else {
                $value['collection'] = 0;
            }
            if ($this->open_school) {
                $mhm_id                = model('User')->where('uid=' . $value['uid'])->getField('mhm_id');
                $value['school_title'] = D('School', 'school')->where('id=' . $mhm_id)->getField('title') ?: "";
            }
            //判读用户是否已下载
            $credit_id = M('credit_user_flow')->where(array('uid' => $this->mid, 'rel_id' => $value['doc_id'], 'rel_type' => 'doc'))->getField('id');
            if ($credit_id) {
                $value['price'] = 0;
            }
        }
        unset($value);
        $this->assign('data', $data);

        $html         = $this->fetch('ajax_library');
        $data['data'] = $html;
        exit(json_encode($data));
    }

    //收藏文库
    public function collect()
    {
        $zyCollectionMod = D('ZyCollection', 'classroom');
        $type            = intval($_POST['type']); //0:取消收藏;1:收藏;
        $source_id       = intval($_POST['source_id']); //文库ID

        $data['uid']               = intval($this->mid);
        $data['source_id']         = intval($source_id);
        $data['source_table_name'] = 'doc';
        $data['ctime']             = time();
        if (!$type) {
            $i = $zyCollectionMod->delcollection($data['source_id'], $data['source_table_name'], $data['uid']);
            if ($i === false) {
                $this->mzError($zyCollectionMod->getError());
            } else {
                M('doc')->where(array('id' => $source_id))->setDec('collect_num');
                $credit = M('credit_setting')->where(array('id' => 53, 'is_open' => 1))->field('id,name,score,count')->find();
                if ($credit['score'] < 0) {
                    $ctype = 7;
                    $note  = '取消收藏文库扣除的积分';
                }
                model('Credit')->addUserCreditRule($this->mid, $ctype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);

                $this->mzSuccess('取消收藏成功!');
            }
        } else {
            $i = $zyCollectionMod->addcollection($data);
            if ($i === false) {
                $this->mzError($zyCollectionMod->getError());
            } else {
                M('doc')->where(array('id' => $source_id))->setInc('collect_num');
                $credit = M('credit_setting')->where(array('id' => 37, 'is_open' => 1))->field('id,name,score,count')->find();
                if ($credit['score'] > 0) {
                    $ctype = 6;
                    $note  = '收藏文库获得的积分';
                }
                model('Credit')->addUserCreditRule($this->mid, $ctype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);

                $this->mzSuccess('收藏成功!');
            }
        }
    }

    //获取文档信息
    public function getLibraryInfo()
    {
        $id   = intval($_GET['source_id']);
        $data = D('Doc')->getDocById($id);
        //判读用户是否已下载
        $credit_id = M('credit_user_flow')->where(array('uid' => $this->mid, 'rel_id' => $id, 'rel_type' => 'doc'))->getField('id');
        if ($data['price'] == '0' || $credit_id) {
            $data['price'] = '免费';
        }
        exit(json_encode($data));
    }

    //文库下载方法
    public function down()
    {
        if (!$this->mid) {
            $this->assign('jumpUrl', U('basic/Passport/login'));
            $this->error('请先登录');
        }
        $uid       = intval($this->mid);
        $source_id = intval($_GET['source_id']); //文库ID
        $doc       = D('Doc')->getDocById($source_id);

        //判读用户是否已下载
        $credit_id = M('credit_user_flow')->where(array('uid' => $uid, 'rel_id' => $source_id, 'rel_type' => 'doc'))->getField('id');
        if ($credit_id) {
            $doc['price'] = 0;
        }

        $userCredit = model('Credit')->getUserCredit($uid);
        foreach ($userCredit['credit'] as $key => $val) {
            $credit = $val['value'];
        }

        if (($credit >= $doc['price'] && $doc['price'] > 0) || is_admin($uid) || ($uid == $doc['uid']) || ($doc['price'] == 0)) {
            $file_url = getAttachPathByAttachId($doc['attach_info']['attach_id']);
            if ($file_url) {
                $file_url = '/data/upload/' . $file_url;
                if (file_exists(SITE_PATH . $file_url)) {
                    if ($doc['price'] > 0) {
                        $re = model('Credit')->rmfreeze($uid, $doc['price']);
                        if ($re) {
                            model('Credit')->addCreditFlow($uid, 0, $doc['price'], $source_id, 'doc', '下载文库消费的积分');
                        }
                    }
                    M('doc')->where(array('id' => $source_id))->setInc('down_nums');
                    $data = array(
                        'uid'   => $this->mid,
                        'cid'   => $source_id,
                        'price' => $doc['price'],
                        'ctime' => time(),
                    );
                    $res = M('doc_user')->add($data);
                    if ($res) {
                        downloadFile(SITE_URL . $file_url, SITE_PATH . $file_url);
                        exit;
                    }
                }
            }
            $this->error('下载的资源不存在');
        }
        $this->error('您的积分不足');
    }

    //下载链接
    public function downLink()
    {
        if (!$this->mid) {
            $this->assign('jumpUrl', U('basic/Passport/login'));
            $this->error('请先登录');
        }
        $uid       = intval($this->mid);
        $source_id = intval($_GET['source_id']);
        $doc       = D('Doc')->getDocById($source_id);

        //判读用户是否已下载
        $credit_id = M('credit_user_flow')->where(array('uid' => $uid, 'rel_id' => $source_id, 'rel_type' => 'doc'))->getField('id');
        if ($credit_id) {
            $doc['price'] = 0;
        }
        
        if ($doc['price'] > 0) {
            $re = model('Credit')->rmfreeze($uid, $doc['price']);
            if ($re) {
                model('Credit')->addCreditFlow($uid, 0, $doc['price'], $source_id, 'doc', '下载文库消费的积分');
            }
        }

        M('doc')->where(array('id' => $source_id))->setInc('down_nums');
        $data = array(
            'uid'   => $uid,
            'cid'   => $source_id,
            'price' => $doc['price'],
            'ctime' => time(),
        );
        $res = M('doc_user')->add($data);
        if ($res) {
            $file_url = getAttachPathByAttachId($doc['attach_info']['attach_id']);
            $file_url = '/data/upload/' . $file_url;
            $attachName = model('Attach')->where(['attach_id'=>$doc['attach_info']['attach_id']])->getField('name');
            downloadFile(SITE_URL . $file_url, SITE_PATH . $file_url, $attachName);
        }
    }

    //文库下载方法
    public function downW3g()
    {
        if (!$this->mid) {
            $this->assign('jumpUrl', U('basic/Passport/login'));
            $this->error('请先登录');
        }
        $uid       = intval($this->mid);
        $source_id = intval($_POST['source_id']); //文库ID
        $doc       = D('Doc')->getDocById($source_id);

        //判读用户是否已下载
        $credit_id = M('credit_user_flow')->where(array('uid' => $uid, 'rel_id' => $source_id, 'rel_type' => 'doc'))->getField('id');
        if ($credit_id) {
            $doc['price'] = 0;
        }

        $userCredit = model('Credit')->getUserCredit($uid);
        foreach ($userCredit['credit'] as $key => $val) {
            $credit = $val['value'];
        }
        if (($credit >= $doc['price'] && $doc['price'] > 0) || is_admin($uid) || ($uid == $doc['uid']) || ($doc['price'] == 0)) {
            $file_url = getAttachPathByAttachId($doc['attach_info']['attach_id']);
            if ($file_url) {
                $this->mzSuccess('成功');
                exit;
            }
            $this->mzError('下载的资源不存在');
        }
        $this->mzError('您的积分不足');
    }

    //直播数据处理
    protected function live_data($live_type, $id)
    {
        $count = 0;
        //第三方直播类型
        if ($live_type == 1) {
            $live_data = M('zy_live_zshd')->where(array('live_id' => $id, 'is_del' => 0))->order('invalidDate asc')->select();
            if ($live_data) {
                foreach ($live_data as $item => $value) {
                    if ($value['invalidDate'] < time()) {
                        $count = $count + 1;
                    }
                }
            } else {
                $live_data = array(1);
                $count     = 1;
            }
        } elseif ($live_type == 3) {
            $live_data = M('zy_live_gh')->where(array('live_id' => $id, 'is_del' => 0))->order('endTime asc')->select();
            if ($live_data) {
                foreach ($live_data as $item => $value) {
                    if ($value['endTime'] < time()) {
                        $count = $count + 1;
                    }
                }
            } else {
                $live_data = array(1);
                $count     = 1;
            }
        }
        $live_data['count'] = count($live_data);
        $live_data['now']   = $count;

        return $live_data;
    }

    /**
     * @name 获取子分类
     */
    public function getSubCategory()
    {
        $pid  = $_POST['pid'];
        $list = D('DocCategory')->getChildCategory($pid);
        if ($list) {
            $res = [
                'status' => 1,
                'data'   => $list,
            ];
        } else {
            $res = [
                'status'  => 0,
                'message' => '暂无子分类',
            ];
        }
        echo json_encode($res);
        exit;
    }

    /**
     * 获取文库列表
     */
    public function getList()
    {
        $map['status']      = 1;
        $map['is_reviewed'] = 1;
        $category           = intval($_GET['category']);
        $sort_type          = intval($_GET['sort_type']);
        if ($sort_type > 0) {
            switch ($sort_type) {
                case 1:
                    $map['is_re'] = "1";
                    break;
                case 2:
                    $order = "down_nums desc";
                    break;
                default;
            }
        }
        if ($category > 0) {
            $map['category'] = array('like', '%' . $category . '%');
        }
        $data = D('Doc')->getList($map, $order);

        if ($data['data']) {
            $this->assign('listData', $data['data']);
            $this->assign('category', $category);
            $this->assign('sort_type', $sort_type);
            $html = $this->fetch('index_list');
        } else {
            $html = "<div style=\"margin-top:20px;\">没有找到符合条件的文档T_T</div>";
        }
        $data['data'] = $html;
        echo json_encode($data);
        exit;
    }

}

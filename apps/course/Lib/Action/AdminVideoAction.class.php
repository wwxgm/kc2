<?php
namespace App\course\Lib\Action;

use App\admin\Lib\Action\AdministratorAction;
use GuzzleHttp\Client;
use Library\BaiduDoc\services\DocService;
use Obs\Common\ObsException;
use Obs\ObsClient;
use OSS\Core\OssException;
use OSS\OssClient;
use Qiniu\Auth as QiniuAuth;

/**
 * 云课堂后台配置
 * 1.课程管理 - 目前支持1级分类
 * @author   Martinsun<syh@sunyonghong.com>
 * @version Eduline4.0
 */

class AdminVideoAction extends AdministratorAction
{
    protected $cc_video_config = array();
    protected $default_mhmId   = 0;
    protected $is_agent        = 0;

    /**
     * 初始化，配置内容标题
     * @return void
     */
    public function _initialize()
    {
        $this->cc_video_config = model('Xdata')->get('classroom_AdminConfig:ccyun');
        parent::_initialize();

        if (OPEN_SCHOOL) {
            $this->default_mhmId = D('School', 'school')->getDefaultSchol('id');
            $this->is_agent      = D('School', 'school')->isAgent($this->school_id);
        }

    }

    //通过审核课程列表
    public function index()
    {
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        if (OPEN_SCHOOL && !$this->school_id) {
            $this->pageButton[] = array('title' => '允许分销', 'onclick' => "admin.enableMount(0,'Video')");
            $this->pageButton[] = array('title' => '禁止分销', 'onclick' => "admin.disableMount(0,'Video')");
        }

        $this->searchKey = array('id', 'video_title', 'uid', 'teacher_id', 'is_charge', 'is_best', 'is_best_like', array('listingtime', 'listingtime2'), array('uctime', 'uctime2'), 'quanzhong');

        if (OPEN_SCHOOL && $this->is_agent) {
            $this->pageKeyList = array('id', 'video_title', 'cover', 't_price', 'teacher_name', 'video_score',
                'video_order_count', 'video_order_count_mark', 'is_charge', 'activity', 'best', 'ctime', 'listingtime', 'uctime', 'DOACTION');
            $this->pageButton[] = array('title' => '取消代理', 'onclick' => "admin.cancelAgent('', {$this->is_agent}, 1)");
            $this->searchKey    = delValInArray($this->searchKey, 'uid');
        } else {
            $this->_initCourseListAdminMenu();
            $this->_initCourseListAdminTitle();

            $this->pageKeyList = array('id', 'video_title', 'cover', 'v_price', 't_price', 'user_title', 'teacher_name',
                'video_collect_count', 'video_comment_count', 'video_question_count', 'video_note_count', 'video_score',
                'video_order_count', 'video_order_count_mark', 'is_charge', 'activity', 'best', 'ctime', 'listingtime', 'uctime', 'DOACTION');
            if ($this->open_school && !$this->school_id) {
                array_splice($this->pageKeyList, 5, 0, ['mhm_title']);
                array_splice($this->searchKey, 5, 0, ['mhm_id']);
                $school              = D('School', 'school')->getAllSchol(['is_agent' => 0], 'id,title');
                $this->opt['mhm_id'] = $school ? [0 => '请选择'] + $school : [0 => '请选择'];
            }
            $this->pageButton[] = array('title' => '禁用', 'onclick' => "admin.delVideoAll('delVideoAll')");
        }

        $url = U('course/AdminVideo/index', array('tabHash' => 'index'));
        if (!$this->is_agent) {
            $this->pageButton[] = array('title' => '销量排行', 'onclick' => "admin.courseSaleSort(1, '$url')");
            $this->pageButton[] = array('title' => '业绩排行', 'onclick' => "admin.courseSaleSort(2, '$url')");
        }
        $this->searchPostUrl = $url;

        $this->opt['is_best']      = array('0' => '不限', '1' => '否', '2' => '是');
        $this->opt['is_charge']    = array('0' => '不限', '1' => '否', '2' => '是');
        $this->opt['is_best_like'] = array('0' => '不限', '1' => '否', '2' => '是');

        $this->opt['quanzhong'] = array('best_sort asc' => '精选推荐', 'best_like_sort asc' => '喜欢推荐', 'cete_floor_sort asc' => '分类楼层推荐', 're_free_sort asc' => '天天特价推荐');

        if (OPEN_SCHOOL && $this->is_agent) {
            $listData = $this->_getAgentData($this->is_agent);
        } else {
            $listData = $this->_getData(20, 0, 1, 1);
        }
        $this->displayList($listData);
    }

    //未通过审核课程列表
    public function unauditList()
    {
        $this->_initCourseListAdminMenu();
        $this->_initCourseListAdminTitle();

        $this->pageKeyList = array('id', 'video_title', 'cover', 'user_title', 'teacher_name', 'ctime', 'DOACTION');

        $is_action = OPEN_SCHOOL && !$this->school_id ? ['in', '3,6'] : ($this->school_id ? ['in', '2,3,5,6'] : ['in', '2,5']);

        $listData = $this->_getData(20, 0, $is_action);
        $this->displayList($listData);
    }

    //待审核课程列表
    public function forwordUnauditList()
    {
        $this->_initCourseListAdminMenu();
        $this->_initCourseListAdminTitle();

        $this->pageButton[] = array("title" => "批量删除", "onclick" => "admin.crossVideos('','crossVideos','批量删除','课程')");
        $this->pageKeyList  = array('id', 'video_title', 'user_title', 'activity', 'ctime', 'DOACTION');

        $listData = $this->_getData(20, 0, 0, 2);

        $this->displayList($listData);
    }

    //课程回收站(被隐藏的课程)
    public function recycle()
    {
        $this->_initCourseListAdminMenu();
        $this->_initCourseListAdminTitle();

        $this->pageButton[] = array("title" => "彻底删除", "onclick" => "admin.crossVideos('delVideos')");
        $this->pageKeyList  = array('id', 'video_title', 'user_title', 'activity', 'ctime', 'DOACTION');

        $listData = $this->_getData(20, 1, 1, 2);

        $this->displayList($listData);
    }

    //视频库
    public function videoLib()
    {
        $this->pageTab[]    = array('title' => '课件库', 'tabHash' => 'videoLib', 'url' => U('course/AdminVideo/videoLib'));
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array("title" => "添加", "onclick" => "admin.addVideoLib()");
        $this->pageButton[] = array("title" => "禁用", "onclick" => "admin.delVideoLib('status')");
        $this->pageButton[] = array("title" => "下载", "onclick" => "admin.doVideoDown()");
        $this->pageButton[] = array("title" => "删除", "onclick" => "admin.delVideoLib('is_del')");
        $this->pageKeyList  = array('id', 'uid', 'title', 'video_type', 'type', 'sort', 'ctime', 'status_txt', 'DOACTION');

        if ($this->open_school) {
            $this->searchKey = array('id', 'title', 'uid', 'type', 'status', array('ctime', 'ctime1'));
        } else {
            $this->searchKey = array('id', 'title', 'type', 'status', array('ctime', 'ctime1'));
        }
        $this->searchPostUrl = U('course/AdminVideo/videoLib', array('tabHash' => 'videoLib'));

        $this->opt['type']   = array('0' => '不限', '1' => '视频', '2' => '音频', '3' => '文本', '4' => '文档', 5 => '视频链接');
        $this->opt['status'] = array('0' => '不限', '1' => '禁用', '2' => '正常');

        if ($_POST['status']) {
            if ($_POST['status'] == 0) {
                unset($_POST['status']);
            }
            if ($_POST['status'] == 1) {
                $_POST['status'] && $map['status'] = 0;
            }
            if ($_POST['status'] == 2) {
                $_POST['status'] && $map['status'] = 1;
            }
        }

        $this->pageTitle['videoLib'] = '课件库';

        !empty($_POST['id']) && $map['id']   = intval($_POST['id']);
        !empty($_POST['uid']) && $map['uid'] = intval($_POST['uid']);
        $_POST['title'] && $map['title']     = array('like', '%' . t($_POST['title']) . '%');
        if (!empty($_POST['ctime'][0]) && !empty($_POST['ctime'][1])) {
            // 时间区间条件
            $map['ctime'] = array('BETWEEN', array(strtotime($_POST['ctime'][0]),
                strtotime($_POST['ctime'][1])));
        } else if (!empty($_POST['ctime'][0])) {
            // 时间大于条件
            $map['ctime'] = array('GT', strtotime($_POST['ctime'][0]));
        } elseif (!empty($_POST['ctime'][1])) {
            // 时间小于条件
            $map['ctime'] = array('LT', strtotime($_POST['ctime'][1]));
        }
        $map['is_del'] = 0;
        if ($_POST['type']) {
            if ($_POST['type'] == 0) {
                unset($_POST['type']);
            } else {
                !empty($_POST['type']) && $map['type'] = intval($_POST['type']);
            }
        }
        $this->school_id && $map['mhm_id'] = $this->school_id;
        $listData                          = M('zy_video_data')->where($map)->order('ctime desc')->findPage(20);

        $video_type_arr = [0 => '本地', 1 => '七牛', 2 => '阿里云OSS', 4 => 'Eduline存储', 5 => '百度DOC服务', 6 => '华为云OBS', 7 => '保利威VDO'];

        foreach ($listData['data'] as &$value) {
            $value['video_type'] = $video_type_arr[$value['video_type']];
            $type                = $value['type'];
            switch ($type) {
                case 1:
                    $value['type'] = '视频';
                    break;
                case 2:
                    $value['type'] = '音频';
                    break;
                case 3:
                    $value['type'] = '文本';
                    break;
                case 4:
                    $value['type'] = '文档';
                    break;
                case 5:
                    $value['type'] = '视频链接';
                    break;
                default;
            }
            $value['uid'] = getUserSpace($value['uid'], null, '_blank');
            if ($value['status'] == 1) {
                $waitTxt = $type == 1 ? '正在转码/切片/上传...' : '正在处理中...';
                if ($value['is_transcoding'] == 0) {
                    $waitTxt = '正在上传中...';
                }
                $status_txt          = ['<font color="red">' . ($value['is_transcoding'] ? '转码失败' : '上传失败') . '</font>', '<font color="green">正常</font>', $waitTxt];
                $value['status_txt'] = $status_txt[$value['transcoding_status']];
            } else {
                $value['status_txt'] = '禁用';
            }

            $value['ctime']    = date('Y-m-d H:i', $value['ctime']);
            $value['DOACTION'] = '<a href="javascript:void(0);" onclick="admin.resourcesPreview(' . $value['id'] . ');">预览</a> | ';
            $value['DOACTION'] .= '<a href="' . U('course/AdminVideo/addVideoLib', array('id' => $value['id'], 'tabHash' => 'addVideoLib')) . '">编辑</a> | ';
            $value['DOACTION'] .= $value['status'] ? '<a onclick="admin.opervideo(' . $value['id'] . ' , \'status\', 0);" href="javascript:void(0)">禁用</a>  | ' : '<a onclick="admin.opervideo(' . $value['id'] . ',\'status\', 1);" href="javascript:void(0)">恢复</a>  | ';
            $value['DOACTION'] .= '<a onclick="admin.opervideo(' . $value['id'] . ', \'is_del\', 1);" href="javascript:void(0)">删除</a> ';
        }
        unset($value);
        $this->displayList($listData);
    }

    //资源预览
    public function resourcesPreview()
    {
        $video_data    = M('zy_video_data')->where('id=' . intval($_GET['id']))->field('video_address,videokey,video_type,type,is_transcoding,transcoding_status')->find();
        $video_address = $video_data['video_address'];
        // 转码状态
        if ($video_data['transcoding_status'] == 2) {
            $msg = $video_data['type'] == 1 ? '正在转码/切片中,请稍后...' : '正在处理中,请稍后...';
            echo '<div style="padding: 30px;">' . $msg . '</div>';exit;
        }

        $this->assign($video_data);

        if ($video_data['video_type'] == 1) {
            // 七牛
            $qiniuauth = new QiniuAuth(getAppConfig('qiniu_AccessKey', 'qiniuyun'), getAppConfig('qiniu_SecretKey', 'qiniuyun'));
            // 自动检测是否为HTTPS访问
            $host = IS_HTTPS ? 'https://' : "http://";
            // 获取配置的访问域名
            $domain = getAppConfig('qiniu_Domain', 'qiniuyun');
            if ($video_data['type'] == 1) {
                // 视频
                if ($video_data['is_transcoding']) {
                    // 转码
                    $t   = 86400 * 3;
                    $url = $host . $domain . '/' . $video_data['videokey'] . '?pm3u8/0/expires/' . $t;
                } else {
                    // 未转码
                    $url = $host . $domain . '/' . $video_data['videokey'];
                }
            } elseif (in_array($video_data['type'], [2, 4])) {
                // 音频 文档
                $url = $host . $domain . '/' . $video_data['videokey'];
            }
            $video_address = $qiniuauth->privateDownloadUrl($url, 3600);

        } elseif ($video_data['video_type'] == 2) {
            // 上传至阿里云 OSS
            $aliyunoss = model('Xdata')->get('classroom_AdminConfig:aliyunoss');
            // 授权信息
            $accessKeyId     = $aliyunoss['accessKey_id'];
            $accessKeySecret = $aliyunoss['accessKey_secret'];
            // 访问节点
            $endpoint = $aliyunoss['endpoint'];
            // 存储空间名称
            $bucket = $aliyunoss['bucket'];
            // 文件名称
            $object  = $video_data['videokey'];
            $options = [];
            if ($video_data['type'] == 1 && $video_data['is_transcoding']) {
                $options = ['x-oss-process' => 'hls/sign'];
            }
            try {
                $ossClient     = new OssClient($accessKeyId, $accessKeySecret, $endpoint);
                $video_address = $ossClient->signUrl($bucket, $object, 3600 * 10, 'GET', $options);
            } catch (OssException $e) {
                $video_address = '';
            }

        } elseif ($video_data['video_type'] == 4) {
            //如果上传到CC服务器
            $cc_video_config = model('Xdata')->get('classroom_AdminConfig:ccyun');
            $this->assign("ccvideo_config", $cc_video_config);
            $this->assign('videokey', $video_data['videokey']);
            $video_address = $video_data['videokey'];
        } elseif ($video_data['video_type'] == 5) {
            // 是否为文档
            if ($video_data['type'] == 4) {
                // 获取阅读口令
                $doc   = new DocService();
                $token = $doc->read($video_data['videokey']);
                $this->assign('doc_token', $token);
                $this->assign('baidudoc', 1);
                $video_address = $video_data['videokey'];
            }
        } elseif ($video_data['video_type'] == 6) {
            // 华为云储存
            $huaweiobs_config = model('Xdata')->get('classroom_AdminConfig:huaweiobs');
            try {
                $client = new ObsClient([
                    'key'      => $huaweiobs_config['access_key'],
                    'secret'   => $huaweiobs_config['secret_key'],
                    'endpoint' => $huaweiobs_config['endpoint'],
                ]);
                $resp = $client->createSignedUrl([
                    'Method'  => 'GET', // 请求方式
                    'Bucket'  => $huaweiobs_config['bucket'], // 桶名称
                    'Key'     => $video_data['videokey'], // key
                    'Expires' => 3600 * 10,
                ]);
                $video_address = $resp['SignedUrl'];
            } catch (ObsException $obsException) {
                $video_address = '';
            }
        } elseif ($video_data['video_type'] == 7) {
            // 保利威储存
            $baoliwei_config = model('Xdata')->get('classroom_AdminConfig:baoliweivdo');
            $video_id        = $_GET['id'];
            $map             = ["status" => 1, "id" => $video_id, "is_del" => 0];
            $video           = M('zy_video_data')->field('videokey,video_address')->where($map)->find();
            //保利威平台视频id
            $vid = $video['videokey'];
            //视频加密token
            $token = $this->setToken($baoliwei_config['userid'], $baoliwei_config['secretkey'], $vid);

            $this->assign("vid", $vid);
            $this->assign("token", $token);
        } else {
            // 本地
            if ($video_data['type'] == 5) {
                //视频链接
                $video_address = $video_data['video_address'];
            } else {
                $secret   = $_SERVER['HTTP_HOST']; // 密钥
                $url_info = parse_url($video_data['video_address']);
                $path     = $url_info['path']; // 下载文件
                if ($path) {
                    if ($video_data['type'] != 3) {
                        // 下载到期时间,time是当前时间,300表示300秒,也就是说从现在到300秒之内文件不过期
                        $expire = time() + 3600;
                        // 用文件路径、密钥、过期时间生成加密串
                        $md5 = base64_encode(md5($secret . $path . $expire, true));
                        $md5 = strtr($md5, '+/', '-_');
                        $md5 = str_replace('=', '', $md5);

                        $video_address = $video_data['video_address'] . '?m=' . $md5 . '&e=' . $expire;
                    }
                }

                // 替换访问域名
                $video_address = preg_replace('/\w+:\/\/[^\/:]+(:\d+)?/', SITE_URL, $video_address);
                if (!\Model\ValidateModel::is('url', $video_address)) {
                    $video_address = SITE_URL . $video_address;
                }
            }
        }
        if (!trim($video_address)) {
            //地址为空，video_type为保利威存储
            if ($video_data['video_type'] != 7) {
                echo '<div style="padding: 30px;">没有找到该资源</div>';
                exit;
            }
        }

        if (substr(strrchr($video_data['videokey'], '.'), 1) == 'm3u8') {
            $this->assign('is_hls', 1);
        } elseif (substr(strrchr($video_data['videokey'], '.'), 1) == 'pdf') {
            $video_address = urlencode($video_address);
        }
        //处理视频链接是切片视频
        if ($video_data['type'] == 5) {
            if (substr(strrchr($video_data['video_address'], '.'), 1) == 'm3u8') {
                $this->assign('is_hls', 1);
            }
        };
        $this->assign('video_address', $video_address);
        $this->display();
    }

    /*保利威 --生成视频加密token
     * $userId   polyv 提供的服务器间的通讯验证
     * $secretkey  polyv 提供的接口调用签名访问的key
     * $videoId    视频对应vid
     */
    public function setToken($userId, $secretkey, $videoId)
    {
        $ts          = time() * 1000; // 时间戳
        $viewerIp    = get_client_ip(); // 用户 ip
        $viewerId    = 'eduline'; // 自定义用户 id
        $viewerName  = 'eduline'; // 用户昵称, 若值为中文需要urlencode('张三')
        $extraParams = 'eduline'; // 自定义参数
        /* 将参数 $userId、$secretkey、$videoId、$ts、$viewerIp、$viewerIp、$viewerId、$viewerName、$extraParams
        按照ASCKII升序 key + value + key + value ... +value 拼接
         */
        $concated = 'extraParams' . $extraParams . 'ts' . $ts . 'userId' . $userId . 'videoId' . $videoId . 'viewerId' . $viewerId . 'viewerIp' . $viewerIp . 'viewerName' . $viewerName;
        // 再首尾加上 secretkey
        $plain = $secretkey . $concated . $secretkey;
        // 取大写MD5
        $sign = strtoupper(md5($plain));
        // 然后将下列参数用post请求  https://hls.videocc.net/service/v1/token 获取 token
        $url  = 'https://hls.videocc.net/service/v1/token';
        $data = array('userId' => $userId, 'videoId' => $videoId, 'ts' => $ts, 'viewerIp' => $viewerIp, 'viewerName' => $viewerName, 'extraParams' => $extraParams, 'viewerId' => $viewerId, 'sign' => $sign);

        $options = array(
            'http' => array(
                'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
                'method'  => 'POST',
                'content' => http_build_query($data),
            ),
        );
        $context = stream_context_create($options);
        $result  = file_get_contents($url, false, $context);
        // 获取返回结果的 token, 再传入 playsafe 中播放加密视频
        return $token = json_decode($result)->data->token;
    }

    //获取ip
    public function get_client_ip()
    {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ipaddress = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ipaddress = $_SERVER['REMOTE_ADDR'];
        }
        return $ipaddress;
    }

    //下载cc视频到本地
    public function doVideoDown()
    {
        if (isset($_POST)) {
            if ($_POST['down_opt'] == 1) {
                //批量下载
                if ($_POST['num_per_page'] && intval($_POST['num_per_page']) > 100) {
                    $this->error("每页数据最多为100条");
                }
                $num_per_page       = intval(t($_POST['num_per_page'])) ?: 20;
                $page               = intval(t($_POST['page'])) ?: 1;
                $insert_video_value = "";
                if ($_POST['type'] == 'cc') {
                    $url = $this->cc_video_config['cc_apiurl'] . 'videos/v3?';

                    // t($_POST['videoid_from']) ? $query['videoid_from'] = urlencode(t($_POST['videoid_from'])) : '';
                    // t($_POST['videoid_to']) ? $query['videoid_to']     = urlencode(t($_POST['videoid_to'])) : '';
                    $query['num_per_page'] = urlencode($num_per_page);
                    $query['page']         = urlencode($page);
                    $query['userid']       = urlencode($this->cc_video_config['cc_userid']);
                    $query['format']       = urlencode('json');

                    $time = time();

                    $video_hash_str = createVideoHashedQueryString($query, $time);
                    $url            = $url . $video_hash_str['str'] . '&time=' . $time . '&hash=' . $video_hash_str['hash'];

                    $res = getDataByUrl($url);

                    if ($res['error'] == 'INVALID_REQUEST') {
                        $this->error("下载失败");
                        exit;
                    }
                    if ($res['error'] == 'PROCESS_FAIL') {
                        $this->error("服务器处理失败");
                        exit;
                    }

                    $video_list = $res['videos']['video'];
                    foreach ($video_list as $ino) {
                        $is_down = M('zy_video_data')->where(['videokey' => $ino['id']])->getField('videokey');
                        if (!$is_down) {
                            $insert_video_value .= "(" . $this->mid . ",'{$ino['title']}','1','{$ino['id']}'," . time() . ",1,0,'" . secondsToHour($ino['duration']) . "','{$ino['totalsize']}',1,4,0),";
                        }
                    }
                } else if ($_POST['type'] == 'baoliwei') {
                    $baoliwei_config = model('Xdata')->get('classroom_AdminConfig:baoliweivdo');
                    if (!$baoliwei_config) {
                        $this->error("下载失败,请检查配置");
                    }
                    $url    = 'http://api.polyv.net/v2/video/' . $baoliwei_config['userid'] . '/';
                    $client = new Client(['base_uri' => $url]);
                    $query  = [
                        'userid'     => $baoliwei_config['userid'],
                        'format'     => 'json',
                        'numPerPage' => $num_per_page,
                        'pageNum'    => $page,
                        'ptime'      => time() * 1000,
                    ];
                    ksort($query);
                    $str = "";
                    foreach ($query as $key => $value) {
                        if (empty($value)) {
                            unset($query[$key]);
                        } else {
                            $str .= $key . "=" . $value . "&";
                        }

                    }
                    $str = substr($str, 0, (strlen($str) - 1));
                    $str .= $baoliwei_config['secretkey'];
                    $hash          = strtoupper(sha1($str));
                    $query['sign'] = $hash;
                    $result        = $client->request('GET', 'get-new-list', [
                        'query' => $query,
                    ]);

                    $res = $result->getBody()->getContents();
                    $res = json_decode($res, true);
                    if ($res['code'] != 200) {
                        $this->error("下载失败");
                        exit;
                    }

                    $video_list = $res['data'];
                    foreach ($video_list as $ino) {
                        $is_down = M('zy_video_data')->where(['videokey' => $ino['vid']])->getField('videokey');
                        if (!$is_down) {
                            $insert_video_value .= "(" . $this->mid . ",'{$ino['title']}','1','{$ino['vid']}'," . time() . ",1,0,'" . $ino['duration'] . "','{$ino['source_filesize']}',1,7,0),";
                        }
                    }
                }

                if ($insert_video_value) {
                    $live_order_sql = "INSERT INTO " . C("DB_PREFIX") . "zy_video_data (`uid`,`title`,`type`,`videokey`,`ctime`,`status`,`is_del`,`duration`,`filesize`,`transcoding_status`,`video_type`,`mhm_id`) VALUE " . trim($insert_video_value, ',');
                    $res            = M('zy_video_data')->execute($live_order_sql) ? true : false;
                }
                $this->assign('jumpUrl', U('course/AdminVideo/doVideoDown', array('data' => json_encode($query))));
            } else {
                if ($_POST['type'] == 'cc') {
                    $url = $this->cc_video_config['cc_apiurl'] . 'video/v3?';

                    $query['videoid'] = urlencode(t(trim($_POST['videoid'])));
                    $query['userid']  = urlencode($this->cc_video_config['cc_userid']);
                    $query['format']  = urlencode('json');

                    $time = time();

                    $video_hash_str = createVideoHashedQueryString($query, $time);
                    $url            = $url . $video_hash_str['str'] . '&time=' . $time . '&hash=' . $video_hash_str['hash'];

                    $res = getDataByUrl($url);

                    if ($res['error'] == 'INVALID_REQUEST') {
                        $this->error("下载失败");
                        exit;
                    }
                    if ($res['error'] == 'PROCESS_FAIL') {
                        $this->error("服务器处理失败");
                        exit;
                    }
                    $is_down = M('zy_video_data')->where(['videokey' => $res['video']['id']])->getField('videokey');

                    $this->assign('jumpUrl', U('course/AdminVideo/doVideoDown'));

                    if (!$is_down) {
                        $insert_video_value = "(" . $this->mid . ",'{$res['video']['title']}','1','{$res['video']['id']}'," . time() . ",1,0,'" . secondsToHour($res['video']['duration']) . "','{$res['video']['totalsize']}',1,4,0),";
                        $live_order_sql     = "INSERT INTO " . C("DB_PREFIX") . "zy_video_data (`uid`,`title`,`type`,`videokey`,`ctime`,`status`,`is_del`,`duration`,`filesize`,`transcoding_status`,`video_type`,`mhm_id`) VALUE " . trim($insert_video_value, ',');
                        $res                = M('zy_video_data')->execute($live_order_sql) ? true : false;
                    } else {
                        $this->error("该视频已下载");
                    }
                } else if ($_POST['type'] == 'baoliwei') {
                    $baoliwei_config = model('Xdata')->get('classroom_AdminConfig:baoliweivdo');
                    if (!$baoliwei_config) {
                        $this->error("下载失败,请检查配置");
                    }
                    $url    = 'http://api.polyv.net/v2/video/' . $baoliwei_config['userid'] . '/';
                    $client = new Client(['base_uri' => $url]);
                    $query  = [
                        'userid' => $baoliwei_config['userid'],
                        'format' => 'json',
                        'vid'    => t(trim($_POST['videoid'])),
                        'ptime'  => time() * 1000,
                    ];
                    ksort($query);
                    $str = "";
                    foreach ($query as $key => $value) {
                        if (empty($value)) {
                            unset($query[$key]);
                        } else {
                            $str .= $key . "=" . $value . "&";
                        }

                    }
                    $str = substr($str, 0, (strlen($str) - 1));
                    $str .= $baoliwei_config['secretkey'];
                    $hash          = strtoupper(sha1($str));
                    $query['sign'] = $hash;
                    $result        = $client->request('GET', 'get-video-msg', [
                        'query' => $query,
                    ]);

                    $result = $result->getBody()->getContents();
                    $result = json_decode($result, true);
                    if ($result['code'] != 200) {
                        $this->error("下载失败");
                        exit;
                    }

                    $video   = $result['data'][0];
                    $is_down = M('zy_video_data')->where(['videokey' => $video['vid']])->getField('videokey');

                    $this->assign('jumpUrl', U('course/AdminVideo/doVideoDown'));

                    if (!$is_down) {
                        $insert_video_value = "(" . $this->mid . ",'{$video['title']}','1','{$video['vid']}'," . time() . ",1,0,'" . $video['duration'] . "','{$video['source_filesize']}',1,7,0)";
                        $sql                = "INSERT INTO " . C("DB_PREFIX") . "zy_video_data (`uid`,`title`,`type`,`videokey`,`ctime`,`status`,`is_del`,`duration`,`filesize`,`transcoding_status`,`video_type`,`mhm_id`) VALUE " . trim($insert_video_value, ',');
                        $res                = M('zy_video_data')->execute($sql) ? true : false;
                    } else {
                        $this->error("该视频已下载");
                    }
                }

            }

            if ($res) {
                $this->success("下载成功");
            } else {
                $this->error("下载失败");
            }
        } else {
            $this->pageTab[] = array('title' => '课件库', 'tabHash' => 'videoLib', 'url' => U('course/AdminVideo/videoLib'));
            $this->pageTab[] = array('title' => '下载视频', 'tabHash' => 'doVideoDown', 'url' => U('course/AdminVideo/doVideoDown'));
            $this->onload[]  = 'admin.doVideoDownFun()';

            $this->pageKeyList = array('down_opt', 'type', 'videoid', 'num_per_page', 'page'); //, 'videoid_from', 'videoid_to'
            $this->notEmpty    = array('videoid', 'num_per_page', 'page');

            $this->opt['down_opt'] = [0 => '单个', 1 => '批量'];
            $this->opt['type']     = ['cc' => 'CC', 'baoliwei' => '保利威视'];
            $this->savePostUrl     = U('course/AdminVideo/doVideoDown');
            $data                  = $_GET['data'] ? json_decode($_GET['data'], true) : [];
            // ['videoid_from' => $data->videoid_from, 'videoid_to' => $data->videoid_to, 'num_per_page' => $data->num_per_page, 'page' => $data->page]
            $this->displayConfig(['type' => 'cc', 'num_per_page' => $data['num_per_page'], 'page' => $data['page']]);
        }
    }

    //添加视频
    public function addVideoLib()
    {
        if ($_POST) {
            if (empty($_POST['video_levelhidden'])) {
                exit(json_encode(array('status' => '0', 'info' => "请选择课程分类")));
            }

            //处理分类全路径
            $myAdminLevelhidden = getCsvInt(t($_POST['video_levelhidden']), 0, true, true, ',');
            $fullcategorypath   = explode(',', $_POST['video_levelhidden']);
            $category           = array_pop($fullcategorypath);
            $category           = $category == '0' ? array_pop($fullcategorypath) : $category;
            //过滤路径最后为0的情况
            $data['fullcategorypath'] = $myAdminLevelhidden; //分类全路径
            $data['video_category']   = $category == '0' ? array_pop($fullcategorypath) : $category;

            // 储存空间
            $upload_room            = getAppConfig('upload_room', 'basic');
            $duration               = $_POST['duration'] ?: '00:00:00';
            $data['video_type']     = $upload_room;
            $data['is_transcoding'] = getAppConfig('segment_open', 'basic');
            $update_type = false;
            // 文本
            if ($_POST['type'] == 3) {
                $video_address              = $_POST['content'];
                $data['video_type']         = 0;
                $data['transcoding_status'] = 1; // 文本无需转码
            } else if ($_POST['type'] == 5) {
                //视频链接
                $video_address      = $_POST['video_url'];
                $data['video_type'] = 0;
                $duration           = $_POST['duration'];
                //视频时长
                $data['transcoding_status'] = 1;
                if ($_POST['video_url_type'] == 2) {
                    // 匹配出阿里云文件,并更改类型为阿里云类型
                    $data['video_type'] = 2;
                    $update_type      = 1;
                    preg_match('/^http(s)?:\/\/[^\/]+\/([^\?]+)/', $video_address, $match);
                    $data['videokey'] = $match[2];
                    // 链接地址是否为m3u8地址
                    if(strtolower(substr(strrchr($match[2], '.'), 1)) == 'm3u8'){
                        $data['is_transcoding'] = 1;
                    }else{
                        $data['is_transcoding'] = 0;
                    }
                }
            } else {
                //获取上传附件key
                $videokey = t($_POST['videokey']);
                //获取上传空间 0本地 1七牛 3阿里云 4cc 6华为云
                if (in_array($upload_room, [1, 2, 6])) {
                    // 上传到七牛,转码
                    $file_size                  = 0;
                    $data['transcoding_status'] = in_array($_POST['type'], [1, 2, 4]) ? 2 : 1;
                    $video_address              = '';

                } else if ($upload_room == 4) {
                    $data['video_type']         = $_POST['type'] == 4 ? 0 : 4;
                    $data['transcoding_status'] = 2;
                } else {
                    // 本地
                    $attach_id = intval($_POST['attach_ids']);
                    if ($attach_id) {
                        $video_address = getAttachUrlByAttachId($attach_id);
                    } else {
                        $video_address = $_POST['video_address'];
                    }
                    $file_size = filesize(model('Attach')->getFilePath($attach_id));
                    // 本地视频和文档
                    $data['transcoding_status'] = in_array($_POST['type'], [1, 2, 4]) ? 2 : 1;
                }
            }

            $data['mhm_id'] = OPEN_SCHOOL ? ($this->school_id ? $this->school_id : 0) : 0;

            if ($_POST['id']) {
                //修改
                $datas['title']          = t($_POST['title']);
                $datas['type']           = $update_type ? $update_type : t($_POST['type']);
                $datas['sort']           = intval($_POST['sort']) ?: 1;
                $datas['is_transcoding'] = $data['is_transcoding'];
                if ($videokey && $videokey != M('zy_video_data')->where('id=' . intval($_POST['id']))->getField('videokey')) {
                    $datas['videokey']           = $videokey;
                    $datas['duration']           = $duration;
                    $datas['video_address']      = $video_address;
                    $datas['filesize']           = $file_size;
                    $datas['transcoding_status'] = in_array($_POST['type'], [1, 2, 4]) ? 2 : 1;
                }
                if ($_POST['type'] == 5) {
                    $datas['video_address'] = $video_address;
                    $datas['duration']      = $duration;
                    $datas['transcoding_status'] = 1;
                    if(isset($data['videokey'])){
                        $datas['videokey'] = $data['videokey'];
                    }
                } else if ($_POST['type'] == 3) {
                    $datas['video_address'] = $video_address;
                }

                //分类全路径
                $datas['fullcategorypath'] = $data['fullcategorypath'];
                $datas['video_category']   = $data['video_category'];

                $res = M('zy_video_data')->where('id=' . intval($_POST['id']))->save($datas);
            } else {
                //添加
                $data['uid']           = $this->mid;
                $data['title']         = t($_POST['title']);
                $data['sort']          = intval($_POST['sort']) ?: 1;
                $data['duration']      = $duration;
                $data['type']          = $update_type ? $update_type :(t($_POST['type']) ?: 1);
                $data['video_address'] = $video_address;
                //当选择保利威存储
                /*if ($upload_room == 7) {
                $data['videokey']           = t($_POST['videokey']);
                $data['filesize']           = t($_POST['file_size']);
                $data['transcoding_status'] = 1;
                } else {*/
                if (!isset($data['videokey'])) {
                    $data['videokey'] = $videokey;
                }
                $data['filesize'] = $file_size;
                /*}*/

                $data['ctime'] = time();

                $res = M('zy_video_data')->add($data);
            }

            if ($res !== false) {
                if ($_POST['id']) {
                    exit(json_encode(array('status' => '1', 'info' => '编辑成功')));
                } else {
                    exit(json_encode(array('status' => '1', 'info' => '添加成功')));
                }
            } else {
                exit(json_encode(array('status' => '0', 'info' => '操作失败')));
            }
        } else {
            $this->pageTab[] = array('title' => '课件库', 'tabHash' => 'videoLib', 'url' => U('course/AdminVideo/videoLib'));
            $this->pageTab[] = array('title' => '添加课件', 'tabHash' => 'addVideoLib', 'url' => U('course/AdminVideo/addVideoLib'));
            $upload_room     = getAppConfig('upload_room', 'basic');

            //如果上传到CC服务器
            if ($upload_room == 4) {
                $filename = rand(5, 8) . time();
                $this->assign("ccvideo_config", $this->cc_video_config);
                $this->assign("filename", $filename);
            }
            $this->assign('upload_room', $upload_room);
            $this->assign('segment_open', getAppConfig('segment_open', 'basic'));
            // 编辑操作
            if ($_GET['id']) {
                $data = M('zy_video_data')->where('id=' . intval($_GET['id']))->find();
                $this->assign($data);
            }
            $this->display();
        }
    }

    //保利威存储-获取参数值
    public function getPolyvAuthorization()
    {
        header('Access-Control-Allow-Origin: *');
        $baoliwei_config = model('Xdata')->get('classroom_AdminConfig:baoliweivdo');
        if (!$baoliwei_config) {
            return false;
        }
        // 授权信息
        $userid     = $baoliwei_config['userid']; //保利威用户id
        $readToken  = $baoliwei_config['readtoken']; //readtoken
        $writeToken = $baoliwei_config['writetoken']; //writetoken
        $secretkey  = $baoliwei_config['secretkey']; //secretkey
        $ts         = time() * 1000;
        $hash       = md5($ts . $writeToken);
        $sign       = md5($secretkey . $ts); //签名

        $response              = array();
        $response['ts']        = $ts;
        $response['hash']      = $hash;
        $response['sign']      = $sign;
        $response['userid']    = $userid;
        $response['readToken'] = $readToken;
        echo json_encode($response);exit;
    }

    //批量删除视频操作
    public function delVideoLib()
    {
        $ids = implode(",", $_POST['ids']);
        $ids = trim(t($ids), ",");
        if ($ids == "") {
            $ids = intval($_POST['ids']);
        }
        $msg   = array();
        $where = array(
            'id' => array('in', $ids),
        );
        if ($_POST['type'] == 'status') {
            $data['status'] = 0;
        } else {
            $data['is_del'] = 1;
        }
        $res = M('zy_video_data')->where($where)->save($data);
        if ($res !== false) {
            //记录日志
            if ($data['is_del'] == 1) {
                $name  = getUsername($this->mid);
                $title = '课件库';
                LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $ids), true);
            }
            $msg['data']   = '操作成功';
            $msg['status'] = 1;
            echo json_encode($msg);
        } else {
            $msg['data']   = "操作失败!";
            $msg['status'] = 0;
            echo json_encode($msg);
        }
    }

    //视频同步删除操作
    public function opervideo()
    {
        $map['id']             = intval($_POST['id']);
        $data[$_POST['field']] = $_POST['val'];
        // 删除操作时,检测是否真删除
        if ($_POST['field'] == 'is_del' && $_POST['val'] == '1') {
            $config = model('Xdata')->get('admin_Config:attach');
            if ($config['real_delete'] == 1) {
                // 获取数据信息
                $info = M('zy_video_data')->where($map)->find();

                // 针对不同储存空间进行删除
                switch ($info['video_type']) {
                    case '0':
                        // 本地
                        $video_address = preg_replace('/\w+:\/\/[^\/:]+(:\d+)?/', SITE_PATH, $info['video_address']);
                        @unlink($video_address);
                        $extension = substr(strrchr($video_address, '.'), 1);
                        // 同步删除转码文档
                        if ($info['type'] == '4' && $extension != 'pdf') {
                            $video_address = str_replace('.' . $extension, '.pdf', $video_data['video_address']);
                            @unlink($video_address);
                        }
                        break;

                    case '1':
                        // 七牛,待处理
                        // exit(json_encode(array('status' => 0, 'data' => '操作失败')));
                        break;
                    case '4':
                        // cc
                        $url              = $this->cc_video_config['cc_apiurl'] . 'video/delete?';
                        $query['videoid'] = urlencode($info['videokey']);
                        $query['userid']  = urlencode($this->cc_video_config['cc_userid']);
                        $query['format']  = urlencode('json');

                        $time = time();

                        $video_hash_str = createVideoHashedQueryString($query, $time);
                        $url            = $url . $video_hash_str['str'] . '&time=' . $time . '&hash=' . strtoupper($video_hash_str['hash']);
                        $client         = new Client();
                        $result         = $client->get($url);
                        $result         = $result->getBody()->getContents();
                        $result         = @json_decode($result, true);
                        if (!$result || !isset($result['result']) || $result['result'] != 'OK') {
                            exit(json_encode(array('status' => 0, 'data' => '操作失败')));
                        }

                        break;
                }
                if (M('zy_video_data')->where($map)->delete()) {
                    //记录日志
                    $name  = getUsername($this->mid);
                    $title = '课件库';
                    LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $map['id']), true);

                    exit(json_encode(array('status' => 1, 'data' => '操作成功')));
                } else {
                    exit(json_encode(array('status' => 0, 'data' => '操作失败')));
                }
            } else {
                if (M('zy_video_data')->where($map)->save($data)) {
                    exit(json_encode(array('status' => 1, 'data' => '操作成功')));
                } else {
                    exit(json_encode(array('status' => 0, 'data' => '操作失败')));
                }
            }
        } else {
            if (M('zy_video_data')->where($map)->save($data)) {
                exit(json_encode(array('status' => 1, 'data' => '操作成功')));
            } else {
                exit(json_encode(array('status' => 0, 'data' => '操作失败')));
            }
        }
    }

    //课程课时管理
    public function lesson()
    {
        $_REQUEST['tabHash']       = 'lesson';
        $vid                       = intval($_GET['vid']);
        $v_title                   = M('zy_video')->where('id=' . $vid)->getField('video_title');
        $this->pageTitle['lesson'] = $v_title . '-课时管理';
        $this->_initCourseListAdminMenu();
        $this->_initCourseListAdminTitle();

        $vid      = intval($_GET['vid']);
        $treeData = D('VideoSection', 'course')->setTable('zy_video_section')->getNetworkList(0, $vid);

        $this->assign('tree', $treeData);
        $this->assign('stable', 'zy_video_section');
        $this->assign('level', 2);
        $this->assign('vid', $vid);
        $this->display();
    }

    //视频弹题弹窗
    public function setPopupProblem()
    {
        $course_hour_id = t($_GET['id']);

        //课时信息
        $course_hour_info             = D('VideoSection', 'course')->findVideoSectionInfo($course_hour_id, 'cid,zy_video_section_id,title,qid,popup_problem_time,course_hour_price');
        $course_hour_video_info       = M('zy_video_data')->where(['id' => $course_hour_info['cid']])->field('duration')->find();
        $course_hour_info['duration'] = $course_hour_video_info['duration'];

        //取出已选择的试题
        $course_hour_info['qid'] = json_encode(array_unique(array_filter(explode(',', $course_hour_info['qid']))));
        //试题类型 去除填空题和主观题
        $question_type = M('exams_question_type')->where(['mhm_id' => $this->school_id])->select();
        unset($question_type[3]);
        unset($question_type[4]);
        $course_hour_info['question_type'] = $question_type;

        $this->assign($course_hour_info);
        $this->display();
    }

    /**
     * 试题列表
     * @Author MartinSun<syh@sunyonghong.com>
     * @Date   2017-10-09
     * @return [type] [description]
     */
    public function problemQuestionBank()
    {
        $this->pageTab[]                        = array('title' => '视频弹题题库', 'tabHash' => 'problemQuestionBank', 'url' => U('course/AdminVideo/problemQuestionBank'));
        $this->pageTitle['problemQuestionBank'] = '视频弹题题库';
        // 列表批量操作按钮
        $this->pageButton[] = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->pageButton[] = array('title' => '添加', 'onclick' => "javascript:window.location.href='" . U('exams/AdminQuestion/add', array('tabHash' => 'add', 'exams_module_type' => 'problemQuestionBank')) . "'");
        $this->pageButton[] = array('title' => 'Excel导入', 'onclick' => "javascript:window.location.href='" . U('exams/AdminQuestion/import', array('tabHash' => 'import', 'exams_module_type' => 'problemQuestionBank')) . "'");
        $this->pageButton[] = array('title' => 'Word导入', 'onclick' => "javascript:window.location.href='" . U('exams/AdminQuestion/importWord', array('tabHash' => 'importWord', 'exams_module_type' => 'problemQuestionBank')) . "'");

        // 列表批量操作按钮
        $this->pageButton[] = array('title' => '删除', 'onclick' => "admin.deleteQuestion(0)");
        // 搜索选项的key值
        $this->searchKey        = array('id', 'content', 'exams_question_type_id');
        $map['exams_module_id'] = 'problemQuestionBank' == 'courseExamination' ? -1 : 0;

        //点播课时无填空题&论述题
        /*if($_GET['tabHash'] == 'problemQuestionBank' || !$_GET['tabHash']) {
        $map['exams_question_type_id'] = ['in', '1,2,3'];
        }*/
        $eqt                           = 'exams_question_type_id';
        $eqt_ids                       = M('exams_question_type')->where(['question_type_key' => ['in', '"radio","multiselect","judge"'], 'mhm_id' => $this->school_id])->getField($eqt . ',' . $eqt);
        $eqt_ids                       = implode(',', $eqt_ids);
        $map['exams_question_type_id'] = ['in', $eqt_ids];

        if (t($_POST['exams_subject_id'])) {
            // 解析分类
            $subjectArr = explode(',', $_POST['exams_subject_id']);
            // 过滤为0的无效分类
            if (end($subjectArr) == 0) {
                array_pop($subjectArr);
            }
            $map['exams_subject_id'] = end($subjectArr);
        }

        $eqd                                 = 'exams_question_id';
        $emt                                 = 'exams_module_title';
        $emd                                 = 'exams_module_id';
        $_POST['id'] && $map[$eqd]           = intval($_POST['id']);
        $_POST['content'] && $map['content'] = ['like', '%' . t($_POST['content']) . '%'];
        $_POST[$eqt] && $map[$eqt]           = intval($_POST[$eqt]);
        $_POST[$emt] && $map[$emd]           = intval($_POST[$emt]);
        $this->school_id && $map['mhm_id']   = $this->school_id;
        $limie                               = $this->isAjax() ? 15 : 20;
        $list                                = D('ExamsQuestion', 'exams')->getQuestionPageList($map, $limie);
        $this->pageKeyList                   = ['id', 'content', 'question_subject', 'exams_point_title', 'exams_question_type_title', 'level_title', 'exams_module_title', 'DOACTION'];
        if ($list['data']) {
            foreach ($list['data'] as &$v) {
                $v['id']       = $v['exams_question_id'];
                $v['DOACTION'] = '<a href="' . U('exams/AdminQuestion/edit', ['tabHash' => 'edit', 'exams_module_type' => 'problemQuestionBank', 'question_id' => $v['exams_question_id']]) . '">编辑</a>';
                $v['DOACTION'] .= ' - <a href="javascript:admin.deleteQuestion(' . $v['exams_question_id'] . ')">删除</a>';
                // 检测是否有图片
                if (preg_match('/<img.*/', $v['content'])) {
                    $v['content'] = '试题中包含图片,请点击' . '<a href="' . U('exams/AdminQuestion/edit', ['tabHash' => 'edit', 'question_id' => $v['exams_question_id']]) . '">编辑</a>' . '查看';
                } else {
                    $v['content'] = mStr(t($v['content']), 50);
                }
            }
            unset($v);
        }

        if ($this->isAjax() && $_SERVER['REQUEST_METHOD'] == 'POST') {
            exit(json_encode($list));
        }

        $question_type = M('exams_question_type')->where(['mhm_id' => $this->school_id])->select();
        /*if($_GET['tabHash'] == 'problemQuestionBank'){
        unset($question_type[3]);
        unset($question_type[4]);
        }*/
        unset($question_type[3]);
        unset($question_type[4]);

        $question_type = array_column($question_type, 'question_type_title', 'exams_question_type_id');

        $this->opt['exams_question_type_id'] = array_merge([0 => '不限'], $question_type);
        $this->displayList($list);
    }

    /**
     * 设置视频弹题
     */
    public function setQuestionLesson()
    {
        $id                 = t($_POST['id']);
        $qid                = trim(t($_POST['qid']), ',') ?: 0;
        $popup_problem_time = t($_POST['popup_problem_time']);

        if (!$id) {
            $this->mzError("请选择课时");
        }
        // if (!$qid) {
        //     $this->mzError("请选择试题");
        // }
        //if(!$popup_problem_time){
        //    $this->mzError("请输入弹题时间");
        //}

        $data = ['qid' => $qid, 'popup_problem_time' => $popup_problem_time];

        $res = M('zy_video_section')->where(['zy_video_section_id' => $id])->save($data);

        if ($res !== false) {
            $this->mzSuccess("操作成功");
        } else {
            $this->mzError("操作失败");
        }
    }

    //学习记录
    public function learn($limit = 20)
    {
        $this->_initCourseListAdminMenu();
        $_REQUEST['tabHash'] = 'learn';
        $id                  = intval($_GET['id']);
        $this->pageButton[]  = array('title' => '删除', 'onclick' => "admin.delLearnAll('delArticle')");
        // $this->pageButton[]  = array('title'=>'搜索','onclick'=>"admin.fold('search_form')");
        $this->pageKeyList = array('id', 'user_title', 'video_title', 'section_title', 'time', 'ctime', 'DOACTION');
        $this->searchKey   = array('id', 'uid', 'video_title', 'sid');
        $map['is_del']     = ['neq', 2];
        $map['vid']        = $id;

        $video_title = M('zy_video')->where('id=' . $id)->getField("video_title");
        $learn       = M('learn_record')->where($map)->order("ctime DESC")->findPage($limit);
        foreach ($learn['data'] as &$val) {
            $val['ctime'] = date('Y-m-d H:i:s', $val['ctime']);
            if ($val['time'] == 0) {
                $val['time'] = '<span style="color: green;">已完成</span>';
            } else {
                $val['time'] = secondsToHour($val['time'], 1);
            }
            $val['user_title']    = getUserSpace($val['uid'], null, '_blank');
            $url                  = U('course/Video/view', array('id' => $val['vid']));
            $val['video_title']   = getQuickLink($url, $video_title, "未知课程");
            $val['section_title'] = M('zy_video_section')->where(array('zy_video_section_id' => $val['sid']))->getField('title');
            if ($val['is_del'] == 1) {
                $val['DOACTION'] = '<a href="javascript:admin.mzLearnEdit(' . $val['id'] . ',\'closelearn\',\'显示\',\'学习记录\');">显示</a>';
            } else {
                $val['DOACTION'] = '<a href="javascript:admin.mzLearnEdit(' . $val['id'] . ',\'closelearn\',\'隐藏\',\'学习记录\');">隐藏</a>';
            }
        }
        unset($val);
        $this->_listpk = 'id';
        $this->assign('pageTitle', '学习记录--' . $video_title);
        $this->displayList($learn);
    }

    /**
     * 添加章节页面
     * @return void
     */
    public function addLesson()
    {
        $id     = intval($_GET['id']);
        $stable = t($_GET['stable']);
        $vid    = intval($_GET['vid']);

        //考试搜索条件-板块
        $exams_module = model('CategoryTree')->setTable('exams_module')->getCategoryList(0);
        $course_hour  = [['exams_module_id' => -1, 'title' => '课时考试', 'pid' => 0]]; //,['exams_module_id'=>0,'title'=>'点播课时弹题','pid'=>0]
        $exams_module = array_merge($course_hour, $exams_module);

        //判断课程播放类型
        $is_order = D('ZyVideo')->where('id=' . $vid)->getField('is_order');
        $this->assign('is_order', $is_order);

        $this->assign('stable', $stable);
        $this->assign('id', $id);
        $this->assign('vid', $vid);

        $this->assign('oper', 'add');
        $this->assign('lev', intval($_GET['lev']));
        //$this->assign('list' , $this->getVideoList());
        $this->assign('exams_module', $exams_module);

        $this->display();
    }

    /**
     * 编辑章节页面
     * @return void
     */
    public function upLesson()
    {
        $id     = intval($_GET['id']);
        $stable = t($_GET['stable']);

        // 获取该课时信息
        $video_section_field = 'zy_video_section_id,title,pid,vid,cid,eid,course_hour_price,is_free,content_type,percentum,pass_line,file_ids';
        $video_section_info  = M('zy_video_section')->where(['zy_video_section_id' => $id])->field($video_section_field)->find();

        //考试搜索条件-板块
        $exams_module = model('CategoryTree')->setTable('exams_module')->getCategoryList(0);
        $course_hour  = [['exams_module_id' => -1, 'title' => '课时考试', 'pid' => 0]]; //,['exams_module_id'=>0,'title'=>'点播课时弹题','pid'=>0]
        $exams_module = array_merge($course_hour, $exams_module);

        //判断课程播放类型
        $is_order = D('ZyVideo')->where('id=' . $video_section_info['vid'])->getField('is_order');
        $this->assign('is_order', $is_order);

        $this->assign('id', $id);
        $this->assign('stable', $stable);
        $this->assign('oper', 'up');
        $this->assign('exams_module', $exams_module);
        $this->assign($video_section_info);
        //$this->assign('list' , $this->getVideoList());

        $this->display('addLesson');
    }

    //视频库
    public function getVideoList()
    {
        //课程id
        //$s_vid = intval($_POST['s_vid']);
        //显示文件类型
        $s_vtype       = intval($_POST['s_vtype']);
        $map['status'] = 1;
        $map['is_del'] = 0;
        if ($_POST['s_title']) {
            $map['title'] = array('like', '%' . t($_POST['s_title']) . '%');
        }
        if ($_POST['s_type']) {
            $map['type'] = intval($_POST['s_type']);
        } else if ($s_vtype == 1) {
            $map['type'] = ['in', '1,5'];
        }

        if (OPEN_SCHOOL && $this->school_id) {
            //$map['_string'] = ' mhm_id = ' . $this->school_id . ' or mhm_id = 0';
            $map['mhm_id'] = $this->school_id;
        }
        //分类筛选
        //$fullcategorypath = D('ZyVideo', 'course')->where(['id'=>$s_vid])->getField('fullcategorypath');
        //$map['_string']   = 'fullcategorypath = '."'$fullcategorypath'".' or fullcategorypath = "0"';
        if ($_POST['s_cate'] > 0) {
            $s_cate = explode(',', t($_POST['s_cate']));
            $s_cate = implode(',', array_filter($s_cate));
            if ($s_cate) {
                $map['_string'] = " fullcategorypath like '%,$s_cate,%'";
            }
        }

        $total     = M('zy_video_data')->where($map)->count(); //总记录数
        $page      = intval($_POST['pageNum']); //当前页
        $pageSize  = 10; //每页显示数
        $totalPage = ceil($total / $pageSize); //总页数

        $startPage = $page * $pageSize; //开始记录
        //构造数组
        $list['total']     = $total;
        $list['pageSize']  = $pageSize;
        $list['totalPage'] = $totalPage;

        $list['data'] = M('zy_video_data')->where($map)->order('ctime desc , sort desc')->limit("{$startPage} , {$pageSize}")->findAll();

        $type_text = [0 => '未知', 1 => '视频', 2 => '音频', 3 => '文本', 4 => '文档', 5 => '视频链接'];
        foreach ($list['data'] as &$val) {
            $val['type']  = $type_text[$val['type']];
            $val['uid']   = getUserName($val['uid']);
            $val['ctime'] = date('Y-m-d', $val['ctime']);
        }
        unset($val);
        exit(json_encode($list));
    }

    /**
     * 添加章节操作
     * @return json 返回相关的JSON信息
     */
    public function doAddLesson()
    {
        $pid                 = intval($_POST['pid']);
        $title               = t($_POST['title']);
        $stable              = t($_POST['stable']);
        $free                = t($_POST['free']);
        $course_hour_price   = t($_POST['course_hour_price']);
        $course_content_type = intval($_POST['course_content_type']);
        $percentum           = intval($_POST['percentum']);
        $pass_line           = intval($_POST['pass_line']);
        //附件
        $file_ids = intval($_POST['attach']) ?: 0;

        if (intval($_POST['vid'])) {
            $data['vid'] = $_POST['vid'];
        }

        if ($course_content_type == 1) {
            $data['cid'] = $_POST['cid'];
            $data['eid'] = 0;
        } else {
            $data['eid'] = $_POST['eid'];
            $data['cid'] = 0;
        }

        $data['is_free']           = $free;
        $data['content_type']      = $course_content_type;
        $data['course_hour_price'] = $course_hour_price;
        $data['percentum']         = $percentum;
        $data['pass_line']         = $pass_line;
        $data['file_ids']          = $file_ids;
        if (OPEN_SCHOOL && !$this->school_id) {
            //管理员&运营人员
            $data['is_activity'] = 1;
        } else if ($this->school_id) {
            //机构管理员
            if ($course_content_type == 1) {
                //获取审核配置
                $verify_config = model('Xdata')->get('admin_Config:videoVerifySwitch')['school_platform_switch'];
                if ($verify_config != 1) {
                    $data['is_activity'] = 3;
                } else {
                    $data['is_activity'] = 1;
                }
            }
        } else {
            //单机构
            $data['is_activity'] = 1;
        }

        if (t($_POST['oper']) == 'add') {
            $result = D('VideoSection', 'course')->setTable($stable)->addTreeCategory($pid, $title, $data);
        } else {
            $result = D('VideoSection', 'course')->setTable($stable)->upTreeCategory($pid, $title, $data);
        }
        $res = array();

        if ($result !== false) {
            $res['status'] = 1;
            if ($this->school_id && $course_content_type == 1) {
                if ($pid > 0 && $verify_config != 1) {
                    $activity = D('ZyVideo')->where('id=' . $_POST['vid'])->getField('is_activity');
                    if ($activity == 1) {
                        $video_data['is_activity'] = 5;
                    } else {
                        $video_data['is_activity'] = 2;
                    }
                    $video_data['uid'] = $this->mid;
                    D('ZyVideo')->where('id=' . $_POST['vid'])->data($video_data)->save();
                }
            }
            if (t($_POST['oper']) == 'add') {
                $res['data'] = '添加章节成功';
            } else {
                $res['data'] = '修改章节成功';
            }
        } else {
            $res['status'] = 0;
            if (t($_POST['oper']) == 'add') {
                $res['data'] = '添加章节失败';
            } else {
                $res['data'] = '修改章节失败';
            }
        }
        exit(json_encode($res));
    }

    //编辑、添加课程
    public function addVideo()
    {
        $this->_initCourseListAdminMenu();
        $this->_initCourseListAdminTitle();
        $mhm_id = $this->school_id ?: (int) D('School', 'school')->where(array('status' => 1, 'is_del' => 0))->getField('id');
        if (t($_GET['id'])) {
            $data                 = D('ZyVideo', 'course')->getVideoById(intval($_GET['id']));
            $data['give_mhm_ids'] = explode(',', trim($data['give_mhm_ids'], ',')); //添加机构数据处理
            $this->assign($data);
            $this->assign('data', $data);
            //查询讲师列表
            if (OPEN_SCHOOL && !$this->school_id) {
                //管理员&运营人员
                $mhm_id = $data['mhm_id'];
            }
        } else {
            $this->assign("listingtime", time());
            $this->assign("uctime", time() + 604800);
            $this->assign("video_intro", "");
            $this->assign("is_mount", 1);
        }

        //获取会员等级
        $vip_levels = M('user_vip')->where('is_del=0')->order('sort desc')->getField('id,title');
        $this->assign('vip_levels', $vip_levels);

        if ($this->open_school) {
            $school = D('School', 'school')->where(array('status' => 1, 'is_del' => 0, 'is_agent' => 0))->field('id,title')->findALL();
            $this->assign('school', $school);
        }
        !OPEN_SCHOOL && $mhm_id = null;
        //查询讲师列表
        $trlist = $this->teacherList($mhm_id);
        $this->assign('trlist', $trlist);
        $this->assign('mhm_id', $mhm_id);
        $this->display();
    }

    public function findSchoolTeacher()
    {
        $mhm_id = OPEN_SCHOOL ? ($this->school_id ? $this->school_id : intval($_POST['mhm_id'])) : 0;

        $map = array(
            'is_del'          => 0,
            'mhm_id'          => $mhm_id,
            'verified_status' => 1,
        );
        $teacherlist = D('ZyTeacher', 'classroom')->where($map)->select();

        $this->assign('trlist', $teacherlist);
        $this->assign('teacher_id', $_POST['teacher_id']);
        $this->assign('mhm_id', $mhm_id);
        $trlist_data = $this->fetch('school_teacher');
        $this->mzSuccess($trlist_data);
    }

    public function searchTeacher()
    {
        $mhm_id = intval($_POST['mhm_id']);
        $this->assign('mhm_id', $mhm_id);
        $this->assign('teacher_id', '');
        $trlist_data = $this->fetch('search_teacher');
        $this->mzSuccess($trlist_data);
    }

    //添加课程操作
    public function doAddVideo()
    {
        $post = $_POST;
        if (empty($post['video_title'])) {
            exit(json_encode(array('status' => '0', 'info' => "请输入课程标题")));
        }

        if (empty($post['video_levelhidden'])) {
            exit(json_encode(array('status' => '0', 'info' => "请选择课程分类")));
        }

        if (empty($post['cover_ids'])) {
            exit(json_encode(array('status' => '0', 'info' => "请上传课程封面")));
        }

        if (empty($post['video_intro'])) {
            exit(json_encode(array('status' => '0', 'info' => "请输入课程简介")));
        }

        if (empty($post['teacher_id'])) {
            exit(json_encode(array('status' => '0', 'info' => "请选择讲师")));
        }

        if (empty($post['listingtime'])) {
            exit(json_encode(array('status' => '0', 'info' => "请选择上架时间")));
        }

        if (empty($post['uctime'])) {
            exit(json_encode(array('status' => '0', 'info' => "请选择下架时间")));
        }

        $data['listingtime'] = $post['listingtime'] ? strtotime($post['listingtime']) : 0; //上架时间
        $data['uctime']      = $post['uctime'] ? strtotime($post['uctime']) : 0; //下架时间
        if ($data['uctime'] < $data['listingtime']) {
            exit(json_encode(array('status' => '0', 'info' => '下架时间不能小于上架时间')));
        }

        if (intval($post['video_order_count_mark']) > intval($post['view_nums_mark']) && !$this->school_id) {
            exit(json_encode(array('status' => '0', 'info' => '学习人数不能大于浏览人数')));
        }

        if (isset($post['is_tlimit'])) {
            if ($post['limit_discount'] > 1 || $post['limit_discount'] < 0) {
                exit(json_encode(array('status' => '0', 'info' => '请输入0-1的数字')));
            }
            if (empty($post['starttime'])) {
                exit(json_encode(array('status' => '0', 'info' => "请选择打折开始时间")));
            }

            if (empty($post['endtime'])) {
                exit(json_encode(array('status' => '0', 'info' => "请选择打折结束时间")));
            }

            $data['starttime'] = $post['starttime'] ? strtotime($post['starttime']) : 0; //上架时间
            $data['endtime']   = $post['endtime'] ? strtotime($post['endtime']) : 0; //下架时间
            if ($data['endtime'] < $data['starttime']) {
                exit(json_encode(array('status' => '0', 'info' => '打折结束时间不能小于打折开始时间')));
            }
        }
        $myAdminLevelhidden       = getCsvInt(t($post['video_levelhidden']), 0, true, true, ','); //处理分类全路径
        $fullcategorypath         = explode(',', $post['video_levelhidden']);
        $category                 = array_pop($fullcategorypath);
        $category                 = $category == '0' ? array_pop($fullcategorypath) : $category; //过滤路径最后为0的情况
        $data['fullcategorypath'] = $myAdminLevelhidden; //分类全路径
        $data['video_category']   = $category == '0' ? array_pop($fullcategorypath) : $category;
        if (OPEN_SCHOOL && !$this->school_id) {
            //管理员&运营人员
            $data['is_activity'] = 1;
        } else if ($this->school_id) {
            //机构管理员
            if ($post['id']) {
                $data['is_activity'] = 1;
            } else {
                //获取审核配置
                $verify_config = model('Xdata')->get('admin_Config:videoVerifySwitch')['school_platform_switch'];
                if ($verify_config != 1) {
                    $data['is_activity'] = 2;
                } else {
                    $data['is_activity'] = 1;
                }
            }
        } else {
            //单机构
            $data['is_activity'] = 1;
        }
        $data['video_title']    = h($post['video_title']); //课程名称
        $data['video_binfo']    = t($post['video_binfo']); //课程介绍
        $data['video_intro']    = $post['video_intro']; //课程介绍
        $data['exam_id']        = h($post['exam_id']); //相关考试id
        $data['v_price']        = $post['v_price'] ?: 0; //市场价格
        $data['t_price']        = $post['t_price'] ?: 0; //销售价格
        $data['vip_level']      = $post['vip_levels'] ?: 0; //vip等级
        $data['is_tlimit']      = isset($post['is_tlimit']) ? intval($post['is_tlimit']) : 0; //限时打折
        $data['starttime']      = $post['starttime'] ? strtotime($post['starttime']) : 0; //限时开始时间
        $data['endtime']        = $post['endtime'] ? strtotime($post['endtime']) : 0; //限时结束时间
        $data['limit_discount'] = isset($post['is_tlimit']) && ($post['limit_discount'] <= 1 && $post['limit_discount'] >= 0) ? $post['limit_discount'] : 1; //限时折扣

        $data['mhm_id'] = OPEN_SCHOOL ? ($this->school_id ? $this->school_id : intval($_POST['mhm_id'])) : 0;

        $data['teacher_id'] = intval($_POST['teacher_id']); //获取讲师
        $data['cover']      = intval($post['cover_ids']); //封面
        $data['term']       = intval($post['term']); //有效期
        // $data['videofile_ids'] = trim($post['attach_ids'], '|'); //课件id
        //$data['videofile_ids']          = isset($post['attach'][0]) ? intval($post['attach'][0]) : 0; //课件id
        $data['videofile_ids']          = isset($post['attach']) ? implode(',', $post['attach']) : 0; //课件id
        $data['is_best']                = isset($post['is_best']) ? intval($post['best_recommend']) : 0; //编辑精选
        $data['best_sort']              = intval($post['best_sort']);
        $data['is_best_like']           = intval($post['is_best_like']);
        $data['best_like_sort']         = intval($post['best_like_sort']);
        $data['video_order_count_mark'] = intval($post['video_order_count_mark']);
        $data['view_nums_mark']         = intval($post['view_nums_mark']);
        $data['is_mount']               = intval($post['is_mount']);
        // $data['t_price']                = $data['v_price'] * $data['limit_discount'];
        $data['type'] = 1; //类型为点播
        $video_tag    = t($post['video_tag']); //课程标签
        if ($data['vip_level']) {
            $data['vip_pattern'] = $post['vip_pattern']; //vip使用模式
        }
        $data['is_best']      = intval($post['is_best']); //精选
        $data['is_charge']    = intval($post['is_charge']); //免费
        $data['is_order']     = intval($post['is_order']); //顺序学习
        $data['show_place']   = OPEN_SCHOOL ? intval($_POST['show_place']) : 0; //显示位置
        $give_mhm_ids         = OPEN_SCHOOL ? $post['give_mhm_ids'] : 0; //添加机构
        $data['give_mhm_ids'] = $give_mhm_ids != 0 ? ',' . implode(',', $give_mhm_ids) . ',' : 0;
        
        $data['keyws']=t($_POST['keys']);
		$data['description']=t($_POST['description']);
       // var_dump($data);exit;
        if ($post['id']) {
            $data['utime'] = time();
            $result        = M('zy_video')->where('id = ' . $post['id'])->data($data)->save(); 
        } else {
            $data['ctime'] = time();
            $data['utime'] = time();
            $data['uid']   = $this->mid;
            $result        = M('zy_video')->data($data)->add();
        }

        if ($result) {
            unset($data);
            if ($post['id']) {
                exit(json_encode(array('status' => '1', 'info' => '编辑成功')));
            } else {
                exit(json_encode(array('status' => '1', 'info' => '添加成功')));
            }
        } else {
            exit(json_encode(array('status' => '0', 'info' => '操作失败，请检查数据是否完整')));
        }
    }

    //批量审核课程
    public function crossVideos()
    {
        $map['id']           = is_array($_POST['ids']) ? array('IN', $_POST['ids']) : intval($_POST['ids']);
        $table               = M('zy_video');
        $data['is_activity'] = 1;
        $result              = $table->where($map)->data($data)->save();
        if ($result) {
            $credit = M('credit_setting')->where(array('id' => 38, 'is_open' => 1))->field('id,name,score,count')->find();
            if ($credit['score'] > 0) {
                $ctype = 6;
                $note  = '上传课程获得的积分';
            }
            $uids = $table->where($map)->field('uid')->findAll();
            foreach ($uids as &$val) {
                model('Credit')->addUserCreditRule($val['uid'], $ctype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);
            }
            unset($val);
            $this->ajaxReturn('审核成功');
        } else {
            $this->ajaxReturn('系统繁忙，稍后再试');
        }
    }
    //批量禁用课程
    public function delVideoAll()
    {
        $ids = implode(",", $_POST['ids']);
        $ids = trim(t($ids), ",");
        if ($ids == "") {
            $ids = intval($_POST['ids']);
        }
        $msg   = array();
        $where = array(
            'id' => array('in', $ids),
        );

        $data['is_del'] = 1;
        $res            = M('zy_video')->where($where)->save($data);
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

    //批量删除课程
    public function delVideos()
    {
        $map['id'] = is_array($_POST['ids']) ? array('IN', $_POST['ids']) : intval($_POST['ids']);
        $table     = M('zy_video');
        // $result = $table->where($map)->delete();
        $data['is_del'] = 2;
        $result         = $table->where($map)->save($data);
        if ($result) {
            //记录日志
            $name  = getUsername($this->mid);
            $title = '课程';
            $ids   = implode(',', $_POST['ids']);
            LogRecord('admin_delete', 'deleteData', array('uname' => $name, 'title' => $title, 'id' => $ids), true);

            $this->ajaxReturn('删除成功');
        } else {
            $this->ajaxReturn('系统繁忙，稍后再试');
        }
    }

    //删除(隐藏)课程
    public function delVideo()
    {
        if (!$_POST['id']) {
            exit(json_encode(array('status' => 0, 'info' => '请选择要删除的对象!')));
        }
        $map['id']      = intval($_POST['id']);
        $data['is_del'] = $_POST['is_del'] ? 0 : 1; //传入参数并设置相反的状态
        if (M('zy_video')->where($map)->data($data)->save()) {
            exit(json_encode(array('status' => 1, 'info' => '操作成功')));
        } else {
            exit(json_encode(array('status' => 1, 'info' => '操作失败')));
        }
    }

    //显示/隐藏 学习记录
    public function closelearn()
    {
        $id = implode(",", $_POST['id']);
        $id = trim(t($id), ",");
        if ($id == "") {
            $id = intval($_POST['id']);
        }
        $msg   = array();
        $where = array(
            'id' => array('in', $id),
        );
        $is_del = M('learn_record')->where($where)->getField('is_del');
        if ($is_del == 1) {
            $data['is_del'] = 0;
        } else {
            $data['is_del'] = 1;
        }
        $res = M('learn_record')->where($where)->save($data);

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

    // 删除学习记录
    public function delLearnRecord()
    {
        $id = implode(",", $_POST['id']);
        $id = trim(t($id), ",");
        if ($id == "") {
            $id = intval($_POST['id']);
        }
        $msg   = array();
        $where = array(
            'id' => array('in', $id),
        );
        $res = M('learn_record')->where($where)->delete();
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
    /**
     * 删除视频(删除存储空间的视频)
     */
    public function deletevideo()
    {
        $videokey = t($_POST['videokey']); //获取视频key

        $bucket = getAppConfig('qiniu_Bucket', 'qiniuyun');
        Qiniu_SetKeys(getAppConfig('qiniu_AccessKey', 'qiniuyun'), getAppConfig('qiniu_SecretKey', 'qiniuyun'));
        $client = new Qiniu_MacHttpClient(null);
        $err    = Qiniu_RS_Delete($client, $bucket, $videokey);

        if ($err !== null) {
            exit(json_encode(array('status' => '0', 'info' => "删除失败或视频已不存在！")));
        } else {
            $data['qiniu_key'] = "";
            D('ZyVideo', 'course')->where(array("qiniu_key" => $videokey))->save($data);
            exit(json_encode(array('status' => '1', 'info' => '删除成功，请添加新视频！')));
        }
    }

    //讲师列表
    private function teacherList($mhm_id)
    {
        $map = array(
            'is_del'          => 0,
            'verified_status' => 1,
        );
        if ($mhm_id) {
            $map['mhm_id'] = $mhm_id;
        }
        $teacherlist = D('ZyTeacher', 'classroom')->where($map)->order('name')->select();
        return $teacherlist;
    }

    //待审核课时列表
    public function unauditLesson()
    {
        $vid = intval($_GET['vid']);
        $this->_initCourseListAdminMenu();
        $_REQUEST['tabHash']              = 'unauditLesson';
        $v_title                          = D('ZyVideo', 'course')->getVideoTitleById($vid);
        $this->pageTitle['unauditLesson'] = $v_title . '-课时审核';

        $id                  = intval($_POST['zy_video_section_id']);
        $title               = t($_POST['title']);
        $pid                 = intval($_POST['pid']);
        $this->pageKeyList   = array('id', 'title', 'ptitle', 'video_title', 'DOACTION');
        $this->pageButton[]  = array('title' => '搜索', 'onclick' => "admin.fold('search_form')");
        $this->searchKey     = array('zy_video_section_id', 'title');
        $this->pageButton[]  = array("title" => "通过", "onclick" => "admin.crossVideoSection('','$vid',1)");
        $this->pageButton[]  = array("title" => "驳回", "onclick" => "admin.crossVideoSection('','$vid',1,1)");
        $this->searchPostUrl = U('course/AdminVideo/unauditLesson', array('vid' => $vid, 'tabHash' => 'unauditLesson'));
        //$this->pageButton[]  = array('title' => '查看课程', 'onclick' => "window.open('" . U('course/Video/view', array('id' => $vid, 'is_look' => 1)) . "')");

        $map['vid'] = $vid;
        $map['pid'] = ['gt', 0];

        $map['is_activity'] = OPEN_SCHOOL ? ($this->school_id ? ['in', '2,5'] : 3) : 2;

        if (!empty($id)) {
            $map['zy_video_section_id'] = $id;
        }

        if (!empty($title)) {
            $map['title'] = array("like", "%$title%");
        }

        if (!empty($pid)) {
            $map['pid'] = $pid;
        }

        $listData = M('zy_video_section')->where($map)->order('sort asc,zy_video_section_id desc')->findPage(20);
        foreach ($listData['data'] as $key => $val) {
            $val['id']          = $val['zy_video_section_id'];
            $val['ptitle']      = M('zy_video_section')->where(array('zy_video_section_id' => $val['pid']))->getField('title');
            $val['video_title'] = D('ZyVideo', 'course')->getVideoTitleById($val['vid']);
            //$val['DOACTION']    = '<a href="' . U('course/Video/view', array('id' => $vid, 'is_look' => 1)) . '" target="_blank">预览</a>  | ';
            $val['DOACTION'] = '<a href="javascript:void(0);" onclick="admin.resourcesPreview(' . $val['cid'] . ');">预览</a> | ';
            if (OPEN_SCHOOL && !$this->school_id) {
                //管理员&运营人员
                $val['DOACTION'] .= '<a href="javascript:void();" onclick="admin.crossVideoSection(' . $val['id'] . ',' . $val['vid'] . ',2)">通过</a> | ';
            } else if ($this->school_id) {
                //机构管理员
                //获取审核配置
                $verify_config = model('Xdata')->get('admin_Config:videoVerifySwitch');
                if ($verify_config['teacher_school_switch'] != 1 && $verify_config['teacher_platform_switch'] == 1) {
                    $verify_config_note = '通过';
                } else {
                    $verify_config_note = '提交平台审核';
                }
                $val['DOACTION'] .= '<a href="javascript:void();" onclick="admin.crossVideoSection(' . $val['id'] . ',' . $val['vid'] . ',2)">' . $verify_config_note . '</a> | ';
            } else {
                //单机构
                $val['DOACTION'] .= '<a href="javascript:void();" onclick="admin.crossVideoSection(' . $val['id'] . ',' . $val['vid'] . ',2)">通过</a> | ';
            }
            $val['DOACTION'] .= '<a href="javascript:void();" onclick="admin.crossVideoSection(' . $val['id'] . ',' . $val['vid'] . ',2,1)">驳回</a>';
            $listData['data'][$key] = $val;
        }
        $this->_listpk = 'id';
        $this->displayList($listData);
    }

    //获取课程数据
    private function _getData($limit = 20, $is_del = 0, $is_activity = 1, $page = 1, $map)
    {
        $order     = 'id desc';
        $sale_sort = false;
        if (isset($_POST)) {
            $_POST['id'] && $map['id']                   = intval($_POST['id']);
            $_POST['teacher_id'] && $map['teacher_id']   = intval($_POST['teacher_id']);
            $_POST['mhm_id'] && $map['mhm_id']           = intval($_POST['mhm_id']);
            $_POST['video_title'] && $map['video_title'] = array('like', '%' . t($_POST['video_title']) . '%');
            $_POST['uid'] && $map['uid']                 = intval($_POST['uid']);

            $arr                                           = [1 => 0, 2 => 1];
            $_POST['is_best'] && $map['is_best']           = $arr[$_POST['is_best']];
            $_POST['is_charge'] && $map['is_charge']       = $arr[$_POST['is_charge']];
            $_POST['is_best_like'] && $map['is_best_like'] = $arr[$_POST['is_best_like']];

            if ($sort = $_POST['sale_sort']) {
                if ($sort == 1) {
                    $order = 'video_order_count DESC';
                } elseif ($sort == 2) {
                    $sale_sort = true;
                }
            }
            // if ($_POST['quanzhong']) {
            //     $order = '';
            //     foreach ($_POST['quanzhong'] as $val) {
            //         $order .= $val . ",";
            //     }
            //     $order = substr($order, 0, strlen($order) - 1);
            // }
            if (!empty($_POST['endTime'][0]) && !empty($_POST['endTime'][1])) {
                // 时间区间条件
                $map['endTime'] = array('BETWEEN', array(strtotime($_POST['endTime'][0]),
                    strtotime($_POST['endTime'][1])));
            } else if (!empty($_POST['uctime'][0])) {
                // 时间大于条件
                $map['uctime'] = array('GT', strtotime($_POST['uctime'][0]));
            } elseif (!empty($_POST['uctime'][1])) {
                // 时间小于条件
                $map['uctime'] = array('LT', strtotime($_POST['uctime'][1]));
            }

        }

        if ($is_del == 1) {
            $map['is_del'] = $is_del; //搜索非隐藏内容
        } else {
            $map['is_del'] = 0;
        }
        $map['type']                       = 1;
        $this->school_id && $map['mhm_id'] = $this->school_id;

        if (OPEN_SCHOOL && !$this->school_id) {
            //管理员&运营人员
            if (isset($is_activity)) {
                $map['is_activity'] = $is_activity;
            }
        } else if ($this->school_id) {
            //机构管理员
            if (isset($is_activity) && $is_activity != 3) {
                if (is_array($is_activity)) {
                    $is_activity    = implode(',', explode(',', $is_activity[1]));
                    $map['_string'] = $sale_sort ? " v.is_activity IN ($is_activity) OR (v.uid=$this->mid and v.is_activity=0) " : " is_activity IN ($is_activity) OR (uid=$this->mid and is_activity=0) ";
                } else {
                    $map['is_activity'] = $is_activity;
                }
            }
            if (!$map['_string'] && $map['is_del'] == 0) {
                unset($map['mhm_id']);
                $map['_string'] = $sale_sort ? " v.mhm_id = $this->school_id OR (v.give_mhm_ids like '%,$this->school_id,%')" : " mhm_id = $this->school_id OR (give_mhm_ids like '%,$this->school_id,%')";
            }
        } else {
            //单机构
            if (isset($is_activity)) {
                $map['is_activity'] = $is_activity;
            }
        }

        if ($page != 0) {
            $list = $this->_getDataPage($map, $order, $limit, $sale_sort);
        } else {
            $list = $this->_getDataExport($map, $order);
        }

        return $list;
    }

    // 获取代理机构课程数据
    private function _getAgentData($sid, $limit = 20)
    {
        $order = 'id desc';

        $map['id']          = ["IN", "SELECT vid FROM " . C('DB_PREFIX') . "zy_video_mount WHERE mhm_id={$sid} AND is_del=0"];
        $map['is_del']      = 0;
        $map['type']        = 1;
        $map['mhm_id']      = ['IN', '0,' . intval($this->default_mhmId)];
        $map['is_activity'] = 1;
        $map['listingtime'] = ['LT', time()];
        $map['uctime']      = ['GT', time()];

        if (isset($_POST)) {
            $_POST['id'] && $map['id']                   = intval($_POST['id']);
            $_POST['teacher_id'] && $map['teacher_id']   = intval($_POST['teacher_id']);
            $_POST['video_title'] && $map['video_title'] = array('like', '%' . t($_POST['video_title']) . '%');
            $_POST['uid'] && $map['uid']                 = intval($_POST['uid']);

            $arr                                     = [1 => 0, 2 => 1];
            $_POST['is_best'] && $map['is_best']     = $arr[$_POST['is_best']];
            $_POST['is_charge'] && $map['is_charge'] = $arr[$_POST['is_charge']];

            if (!empty($_POST['uctime'][0]) && !empty($_POST['uctime'][1])) {
                $map['uctime'] = array('BETWEEN', [strtotime($_POST['uctime'][0]), strtotime($_POST['uctime'][1])]);
            } elseif (!empty($_POST['uctime'][0])) {
                // 时间大于条件
                $map['uctime'] = array('GT', strtotime($_POST['uctime'][0]));
            } elseif (!empty($_POST['uctime'][1])) {
                // 时间小于条件
                $map['uctime'] = array('LT', strtotime($_POST['uctime'][1]));
            }

            if (!empty($_POST['listingtime'][0]) && !empty($_POST['listingtime'][1])) {
                $map['listingtime'] = array('BETWEEN', [strtotime($_POST['listingtime'][0]), strtotime($_POST['listingtime'][1])]);
            } elseif (!empty($_POST['listingtime'][0])) {
                // 时间大于条件
                $map['listingtime'] = array('GT', strtotime($_POST['listingtime'][0]));
            } elseif (!empty($_POST['listingtime'][1])) {
                // 时间小于条件
                $map['listingtime'] = array('LT', strtotime($_POST['listingtime'][1]));
            }
        }

        $list = D('ZyVideo', 'course')->where($map)->order($order)->findPage($limit);

        foreach ($list['data'] as &$v) {
            $v['video_title'] = getQuickLink(U('course/Video/view', ['id' => $v['id'], 'is_look' => 1]), mStr($v['video_title'], 20), '未知课程');
            $v['user_title']  = getUserSpace($v['uid'], null, '_blank');
            $v['best']        = $v['is_best'] == '1' ? '<span style="color:green">是</span>' : '<span style="color:red">否</span>';
            //处理讲师信息
            $teacher_name      = M('zy_teacher')->where(array('id' => $v['teacher_id']))->getField('name');
            $v['teacher_name'] = getQuickLink(U('classroom/Teacher/view', ['id' => $v['teacher_id']]), $teacher_name, '未知讲师');

            $v['ctime']     = date("Y-m-d H:i:s", $v['ctime']);
            $v['cover']     = "<img src=" . getCover($v['cover']) . " width='60px' height='60px'>";
            $v['is_charge'] = ($v['is_charge'] == 1) ? "<p style='color: green;'>是</p>" : "<p style='color: red;'>否</p>";
            $v['DOACTION']  = '<a href="' . U('course/AdminCourseOrder/courseUser', array('id' => $v['id'], 'tabHash' => 'courseUser')) . '">学员 | </a> ';
            $v['DOACTION'] .= '<a href="javascript:;" onclick="admin.cancelAgent(' . $v['id'] . ', ' . $sid . ', 1)" >取消代理</a>';
            $v['listingtime'] = date("Y-m-d H:i:s", $v['listingtime']);
            $v['uctime']      = date("Y-m-d H:i:s", $v['uctime']);
        }
        unset($v);
        return $list;
    }

    private function _getDataPage($map, $order, $limit, $sale_sort = false)
    {
        if ($sale_sort) {
            $join = 'v LEFT JOIN ' . C('DB_PREFIX') . 'zy_order_course o ON o.video_id=v.id';
            $map  = addMapPrefix($map, 'v');
            $list = D('ZyVideo', 'course')->join($join)->field('v.*,sum(o.price) as sum')->where($map)->group('v.id')->order('sum DESC')->findPage($limit);
        } else {
            $list = D('ZyVideo', 'course')->where($map)->order($order)->findPage($limit);
        }

        foreach ($list['data'] as &$value) {
            $value['video_title'] = mStr($value['video_title'], 20);
            $value['video_title'] = getQuickLink(U('course/Video/view', ['id' => $value['id'], 'is_look' => 1]), $value['video_title'], '未知课程');
            $value['user_title']  = getUserSpace($value['uid'], null, '_blank');
            $value['activity']    = $value['is_activity'] == '1' ? '<span style="color:green">已审核</span>' : '<span style="color:red">未审核</span>';
            $value['best']        = $value['is_best'] == '1' ? '<span style="color:green">是</span>' : '<span style="color:red">否</span>';
            //处理讲师信息
            $teacher_name          = M('zy_teacher')->where(array('id' => $value['teacher_id']))->getField('name');
            $tuid                  = M('zy_teacher')->where(array('id' => $value['teacher_id']))->getField('uid');
            $value['teacher_name'] = getQuickLink(U('classroom/Teacher/view', ['id' => $value['teacher_id']]), $teacher_name, '未知讲师');

            $value['ctime'] = date("Y-m-d H:i:s", $value['ctime']);
            $value['cover'] = "<img src=" . getCover($value['cover']) . " width='60px' height='60px'>";
            if ($value['is_charge'] == 0) {
                $value['is_charge'] = "<p style='color: red;'>否</p>";
            } else if ($value['is_charge'] == 1) {
                $value['is_charge'] = "<p style='color: green;'>是</p>";
            }

            if ($value['is_activity'] == 1 && $this->school_id && $this->school_id != $value['mhm_id'] && in_array($this->school_id, explode(',', trim($value['give_mhm_ids'], ',')))) {
                $value['uctime'] = date("Y-m-d H:i:s", $value['uctime']);
                $value['DOACTION'] .= '<a href="' . U('course/AdminCourseOrder/courseUser', array('id' => $value['id'], 'tabHash' => 'courseUser')) . '">学员</a> ';
                // $value['DOACTION'] .= '<a href="' . U('course/AdminCourseOrder/addCourseOrder', array('id' => $value['id'], 'tabHash' => 'editVideo')) . '">添加</a>';
            } else if ($value['is_activity'] == 1) {
                $value['DOACTION'] = '<a href=" ' . U('course/AdminVideo/lesson', array('vid' => $value['id'])) . ' ">课时管理</a> | ';
                $value['DOACTION'] .= '<a href=" ' . U('course/AdminVideo/learn', array('uid' => $value['uid'], 'id' => $value['id'])) . ' ">学习记录</a> | ';
                //获取章节
                //$video_section_data = D('VideoSection', 'course')->setTable('zy_video_section')->getNetworkList(0, $value['id']);
                //$s_id               = reset(reset($video_section_data)['child'])['id'] ?: 0;
                // $s_id = D('zy_video_section')->where(['vid' => $value['id'], 'pid' => ['gt', 0]])->order('sort asc')->getField('zy_video_section_id');
                // $value['DOACTION'] .= '<a target="_blank" href=" ' . U('course/Video/watch', array('id' => $value['id'], 's_id' => $s_id)) . ' ">查看</a> | ';
                $value['DOACTION'] .= '<a href="' . U('course/AdminVideo/askVideo', array('tabHash' => 'askVideo', 'id' => $value['id'])) . '">提问</a> | ';
                $value['DOACTION'] .= '<a href="' . U('course/AdminVideo/noteVideo', array('tabHash' => 'noteVideo', 'id' => $value['id'])) . '">笔记</a> | ';
                $value['DOACTION'] .= '<a href="' . U('course/AdminVideo/reviewVideo', array('tabHash' => 'reviewVideo', 'id' => $value['id'])) . '">评价</a> | ';
                $value['DOACTION'] .= '<a href="' . U('course/AdminVideo/addVideo', array('id' => $value['id'], 'tabHash' => 'editVideo')) . '">编辑</a> | ';
                $value['DOACTION'] .= '<a href="' . U('course/AdminCourseOrder/courseUser', array('id' => $value['id'], 'tabHash' => 'courseUser')) . '">学员</a> | ';
                // $value['DOACTION'] .= '<a href="' . U('course/AdminCourseOrder/addCourseOrder', array('id' => $value['id'], 'tabHash' => 'editVideo')) . '">添加</a> | ';

                if (OPEN_SCHOOL && !$this->school_id) {
                    // 启动关闭分销
                    if ($value['is_mount']) {
                        $value['DOACTION'] .= '<a href="javascript:admin.disableMount(' . $value['id'] . ',\'Video\')">禁止分销</a> | ';
                    } else {
                        $value['DOACTION'] .= '<a href="javascript:admin.enableMount(' . $value['id'] . ',\'Video\')">允许分销</a> | ';
                    }
                    //机构信息
                    $s_map['id']        = $value['mhm_id'];
                    $school_info        = D('School', 'school')->where($s_map)->field('title,doadmin')->find();
                    $value['mhm_title'] = getQuickLink(getDomain($school_info['doadmin']), $school_info['title'], '未知机构');
                }

                $videotitle = t($value['video_title']);
                if ($value['is_del'] == 1) {
                    $value['DOACTION'] .= '<a onclick="admin.openObject(' . $value['id'] . ',\'Video\',' . $value['is_del'] . ',' . "'{$videotitle}'" . ',' . "'{$tuid}'" . ');" href="javascript:void(0)">启用</a> | ';
                } else if ($value['is_del'] == 0) {
                    $value['DOACTION'] .= '<a onclick="admin.closeObject(' . $value['id'] . ',\'Video\',' . $value['is_del'] . ',' . "'{$videotitle}'" . ',' . "'{$tuid}'" . ');" href="javascript:void(0)">禁用</a> |';
                }

                if ($value['listingtime'] > time() || $value['uctime'] < time()) {
                    $value['DOACTION'] .= '<a onclick="admin.putawayObject(' . $value['id'] . ',\'up\',' . "'{$videotitle}'" . ',' . "'{$tuid}'" . ',1);" href="javascript:void(0)">立即上架</a>';
                } else {
                    $value['DOACTION'] .= '<a onclick="admin.putawayObject(' . $value['id'] . ',\'down\',' . "'{$videotitle}'" . ',' . "'{$tuid}'" . ',2);" href="javascript:void(0)">立即下架</a>';
                }

                $value['listingtime'] = date("Y-m-d H:i:s", $value['listingtime']);
                $value['uctime']      = date("Y-m-d H:i:s", $value['uctime']);
            } else {
                if (OPEN_SCHOOL && !$this->school_id) {
                    //管理员&运营人员
                    $videotitle        = t($value['video_title']);
                    $value['DOACTION'] = '<a href=" ' . U('course/AdminVideo/unauditLesson', array('vid' => $value['id'], 'tabHash' => 'unauditLesson')) . ' ">课时审核</a> ';
                } else if ($this->school_id) {
                    //机构管理员
                    if ($value['is_activity'] == 2 || $value['is_activity'] == 5) {
                        //获取章节
                        $secmap['vid']         = $value['id'];
                        $secmap['pid']         = array('neq', 0);
                        $secmap['is_activity'] = array('neq', 0);
                        $video_section         = M('zy_video_section')->where($secmap)->count();
                        if ($value['is_school'] == 0) {
                            $value['activity'] = '<span style="color:blue">机构审核中</span>';
                        }
                        if ($video_section > 0 && $value['uid'] != $this->mid) {
                            $value['DOACTION'] = '<a href=" ' . U('course/AdminVideo/unauditLesson', array('vid' => $value['id'], 'tabHash' => 'unauditLesson')) . ' ">课时审核</a> ';
                        } else {
                            $value['DOACTION'] .= '<a href="' . U('course/AdminVideo/addVideo', array('id' => $value['id'], 'tabHash' => 'editVideo')) . '">编辑</a> |';
                            $value['DOACTION'] .= '<a href=" ' . U('course/AdminVideo/lesson', array('vid' => $value['id'])) . ' ">课时管理</a> ';
                            if ($video_section > 0 && $value['uid'] == $this->mid) {
                                $active_activity = $value['is_activity'] == 5 ? 1 : 0;
                                $value['DOACTION'] .= ' | <a href="javascript:void();" onclick="admin.activeVideo(' . $value['id'] . ',\'AdminVideo\',true,' . $active_activity . ')">提交平台审核</a> ';
                            }
                        }
                    } else if ($value['is_activity'] == 3 || $value['is_activity'] == 6) {
                        $value['activity'] = '<span style="color:green">平台审核中</span>';
                        $value['DOACTION'] .= '<span style="color:grey">等待平台审核</span>';
                    } else if ($value['is_activity'] == 0) {
                        $value['activity'] = '<span style="color:red">未通过审核</span>';
                        $value['DOACTION'] .= '<a href="' . U('course/AdminVideo/addVideo', array('id' => $value['id'], 'tabHash' => 'editVideo')) . '">编辑</a> |';
                        $value['DOACTION'] .= '<a href=" ' . U('course/AdminVideo/lesson', array('vid' => $value['id'])) . ' ">课时管理</a>';
                        //判断是否有课时待审核
                        $secmap['vid']         = $value['id'];
                        $secmap['pid']         = array('neq', 0);
                        $secmap['is_activity'] = array('gt', 1);
                        $video_section         = M('zy_video_section')->where($secmap)->count();
                        if ($video_section > 0) {
                            $value['DOACTION'] .= ' | <a href="javascript:void();" onclick="admin.activeVideo(' . $value['id'] . ',\'AdminVideo\',true,0)">提交平台审核</a>';
                        }
                    }
                } else {
                    //单机构
                    $value['DOACTION'] = '<a href=" ' . U('course/AdminVideo/unauditLesson', array('vid' => $value['id'], 'tabHash' => 'unauditLesson')) . ' ">课时审核</a> ';
                }

            }

            // $value['DOACTION'] .=    '<a onclick="admin.closeObject('.$value['id'].',\'Video\','.$value['is_del'].');" href="javascript:void(0)"> 删除</a> ';
            //$value['DOACTION'] .=  ' | <a href="'.U('course/Video/view',array('id'=>$value['id'],'is_look'=>1)).'" target="_blank">查看课程</a> ';

        }
        unset($value);
        return $list;
    }

    private function _getDataExport($map, $order)
    {
        $field = 'id,video_title,uid,is_best,teacher_id,ctime,is_charge,v_price,t_price,video_score,video_order_count,video_order_count_mark,listingtime,uctime';
        $list  = D('ZyVideo', 'course')->where($map)->order($order)->field($field)->findAll();
        foreach ($list as &$v) {
            $v['video_title'] = mStr($v['video_title'], 20);

            $v['uname']     = getUserName($v['uid']);
            $v['is_best']   = $v['is_best'] == '1' ? '是' : '否';
            $v['tname']     = M('zy_teacher')->where(array('id' => $v['teacher_id']))->getField('name');
            $v['score']     = $v['video_score'];
            $v['ltime']     = date("Y-m-d H:i:s", $v['listingtime']);
            $v['utime']     = date("Y-m-d H:i:s", $v['uctime']);
            $v['is_charge'] = $v['is_charge'] == 0 ? "否" : "是";
            $v['ocount']    = $v['video_order_count'];
            $v['mcount']    = $v['video_order_count_mark'];
            unset($v['uid'], $v['teacher_id'], $v['video_order_count'], $v['video_order_count_mark'], $v['video_score'], $v['listingtime'], $v['uctime']);
        }
        unset($v);
        return $list;
    }
    /**
     * 启用课程
     */
    public function openVideo()
    {
        $id = intval($_POST['id']);
        if (!$id) {
            $this->ajaxReturn(null, '参数错误', 0);
        }

        $map['id']      = $id;
        $data['is_del'] = 0;
        $video          = M('zy_video');
        $result         = $video->where($map)->save($data);
        if (!$result) {
            $this->ajaxReturn(null, '启用失败', 0);
            return;
        }

        $this->ajaxReturn(null, '启用成功', 1);
    }

    /**
     * 禁用课程
     */
    public function closeVideo()
    {
        $id = intval($_POST['id']);
        if (!$id) {
            $this->ajaxReturn(null, '参数错误', 0);
        }

        $map['id']      = $id;
        $data['is_del'] = 1;
        $video          = M('zy_video');
        $result         = $video->where($map)->save($data);
        if (!$result) {
            $this->ajaxReturn(null, '禁用失败', 0);
            return;
        }

        $this->ajaxReturn(null, '禁用成功', 1);
    }

    /**
     * 取消课程代理
     * @Author   亓官雨树<lucky.max@foxmail.com>
     * @DateTime 2019-08-14
     * @return   [type]                         [description]
     */
    public function cancelAgent()
    {
        if (!$this->mid) {
            $this->mzError("需要登录才可以进行操作");
        }
        $ids = $_POST['ids'];
        if (is_array($ids)) {
            $ids = implode(',', $ids);
        }
        if ($_POST['type'] == 3) {
            $map['aid'] = ['IN', $ids];
        } else {
            $map['vid'] = ['IN', $ids];
        }
        $map['mhm_id'] = intval($_POST['sid']);

        // $res = M('zy_video_mount')->where($map)->save(['is_del' => 1]);
        $res = M('zy_video_mount')->where($map)->delete();
        if ($res) {
            $this->mzSuccess('分销课程取消成功');
        } else {
            $this->mzError("分销课程取消失败");
        }
    }

    /**
     * 启用课程
     */
    public function putaway()
    {
        $id = intval($_POST['id']);
        if (!$id) {
            $this->ajaxReturn(null, '参数错误', 0);
        }

        $type      = t($_POST['type']);
        $map['id'] = $id;
        if ($type == 'up') {
            $info                = '上架';
            $data['listingtime'] = time() - 1;
            $data['uctime']      = time() + 86400 * 7;
        } else {
            $info           = '下架';
            $data['uctime'] = time() - 1;
        }
        $video  = M('zy_video');
        $result = $video->where($map)->save($data);
        if (!$result) {
            $this->ajaxReturn(null, $info . '失败', 0);
            return;
        }

        $this->ajaxReturn(null, $info . '成功', 1);
    }

    /**
     * 课程对应的提问
     */
    public function askVideo()
    {
        $this->_initCourseListAdminTitle();
        $this->_initCourseListAdminMenu();
        $this->pageTab[]             = array('title' => '课程提问列表', 'tabHash' => 'askVideo', 'url' => U('course/AdminVideo/askVideo', array('id' => $_GET['id'])));
        $this->pageTitle['askVideo'] = '课程问题列表';
        if (!$_GET['id']) {
            $this->error('请选择要查看的课程');
        }

        $field             = 'id,uid,oid,qst_description,qst_comment_count';
        $this->pageKeyList = array('id', 'qst_description', 'uid', 'oid', 'qst_comment_count', 'DOACTION');
        $map['oid']        = intval($_GET['id']);
        $map['parent_id']  = 0; //父类id为0
        $map['type']       = 1;
        $data              = D('ZyQuestion', 'course')->getListForId($map, 20, $field);
        foreach ($data['data'] as $key => $vo) {
            $video_title                    = D('ZyVideo', 'course')->getVideoTitleById($vo['oid']);
            $url                            = U('course/Video/view', array('id' => $vo['oid']));
            $data['data'][$key]['oid']      = getQuickLink($url, $video_title, "未知课程");
            $data['data'][$key]['uid']      = getUserSpace($vo['uid'], null, '_blank');
            $data['data'][$key]['DOACTION'] = '<a href="' . U('course/AdminVideo/answerVideo', array('oid' => $vo['oid'], 'id' => $vo['id'], 'tabHash' => 'answerVideo')) . '">查看回答</a> | <a href="javascript:void();" onclick="admin.delContent(' . $vo['id'] . ',\'Video\',\'ask\')">删除(连带删除回答及回答的评论)</a>';
        }
        $this->displayList($data);
    }

    /**
     * 提问对应的回答
     */
    public function answerVideo()
    {
        if (!$_GET['id']) {
            $this->error('请选择要查看的问题');
        }

        $this->_initCourseListAdminTitle();
        $this->_initCourseListAdminMenu();
        $this->pageTab[]                = array('title' => '回答列表', 'tabHash' => 'answerVideo', 'url' => U('course/AdminVideo/answerVideo', array('oid' => $_GET['oid'], 'id' => $_GET['id'])));
        $this->pageTitle['answerVideo'] = '回答列表';
        $field                          = 'id,uid,oid,qst_description';
        $this->pageButton[]             = array('title' => '删除', 'onclick' => "admin.mzQuestionEdit('delquestion')");
        $this->pageKeyList              = array('id', 'uid', 'qst_description', 'oid', 'DOACTION');
        $map['parent_id']               = intval($_GET['id']); //父类id为问题id
        $map['oid']                     = intval($_GET['oid']);
        $map['type']                    = intval($_GET['type']) ?: 1;
        $data                           = D('ZyQuestion', 'course')->getListForId($map, 20, $field);
        foreach ($data['data'] as $key => $vo) {
            $video_title                    = D('ZyVideo', 'course')->getVideoTitleById($vo['oid']);
            $url                            = U('course/' . ($map['type'] == 6 ? "Classes" : "Video") . '/view', array('id' => $vo['oid']));
            $data['data'][$key]['oid']      = getQuickLink($url, $video_title, "未知课程");
            $data['data'][$key]['uid']      = getUserSpace($vo['uid'], null, '_blank');
            $data['data'][$key]['DOACTION'] = ' <a href="javascript:void();" onclick="admin.delContent(' . $vo['id'] . ',\'Video\',\'ask\')">删除</a>';
        }
        $this->displayList($data);
    }

    /**
     * 对回答的评论
     */
    public function commentVideo()
    {
        if (!$_GET['id']) {
            $this->error('请选择要查看的回答');
        }

        $this->_initCourseListAdminTitle();
        $this->_initCourseListAdminMenu();
        $field                           = 'id,uid,oid,qst_title';
        $this->pageTab[]                 = array('title' => '评论列表', 'tabHash' => 'commentVideo', 'url' => U('course/AdminVideo/commentVideo'));
        $this->pageTitle['commentVideo'] = '评论列表';
        $this->pageKeyList               = array('id', 'qst_title', 'uid', 'oid', 'DOACTION');
        $map['parent_id']                = intval($_GET['id']); //父类id为问题id
        $map['oid']                      = intval($_GET['oid']);
        $map['type']                     = 1;
        $data                            = D('ZyQuestion', 'course')->getListForId($map, 20, $field);
        foreach ($data['data'] as $key => $vo) {
            $data['data'][$key]['oid']      = D('ZyVideo', 'course')->getVideoTitleById($vo['oid']);
            $data['data'][$key]['uid']      = getUserName($vo['uid']);
            $data['data'][$key]['DOACTION'] = '<a href="javascript:void();" onclick="admin.delContent(' . $vo['id'] . ',\'Video\',\'ask\')">删除</a>';
        }
        $this->displayList($data);
    }

    /******************************************提问结束，笔记开始 ************/

    /**
     * 课程对应的笔记
     */
    public function noteVideo()
    {
        $this->_initCourseListAdminTitle();
        $this->_initCourseListAdminMenu();
        $this->pageTab[]              = array('title' => '课程笔记列表', 'tabHash' => 'noteVideo', 'url' => U('course/AdminVideo/noteVideo', array('id' => $_GET['id'])));
        $this->pageTitle['noteVideo'] = '课程笔记列表';
        if (!$_GET['id']) {
            $this->error('请选择要查看的课程');
        }

        $field             = 'id,uid,oid,note_title,note_comment_count';
        $this->pageKeyList = array('id', 'note_title', 'uid', 'oid', 'note_comment_count', 'DOACTION');
        $map['oid']        = intval($_GET['id']);
        $map['parent_id']  = 0; //父类id为0
        $map['type']       = 1;
        $data              = D('ZyNote', 'course')->getListForId($map, 20, $field);
        foreach ($data['data'] as $key => $vo) {
            $video_title                    = D('ZyVideo', 'course')->getVideoTitleById($vo['oid']);
            $url                            = U('course/Video/view', array('id' => $vo['oid']));
            $data['data'][$key]['oid']      = getQuickLink($url, $video_title, "未知课程");
            $data['data'][$key]['uid']      = getUserSpace($vo['uid'], null, '_blank');
            $data['data'][$key]['DOACTION'] = '<a href="' . U('course/AdminVideo/noteCommentVideo', array('oid' => $vo['oid'], 'id' => $vo['id'], 'tabHash' => 'noteCommentVideo')) . '">查看评论</a> | <a href="javascript:void();" onclick="admin.delContent(' . $vo['id'] . ',\'Video\',\'note\')">删除(连带删除回答及回答的评论)</a>';
        }
        $this->displayList($data);
    }

    /**
     * 笔记对应的评论
     */
    public function noteCommentVideo()
    {
        if (!$_GET['id']) {
            $this->error('请选择要查看的评论');
        }

        $this->_initCourseListAdminTitle();
        $this->_initCourseListAdminMenu();
        $this->pageTab[]                     = array('title' => '评论列表', 'tabHash' => 'noteCommentVideo', 'url' => U('course/AdminVideo/noteCommentVideo', array('oid' => $_GET['oid'], 'type' => $_GET['type'], 'id' => $_GET['id'])));
        $this->pageTitle['noteCommentVideo'] = '评论列表';
        $this->pageButton[]                  = array('title' => '删除', 'onclick' => "admin.delNoteAllEdit('delnote')");
        $field                               = 'id,uid,oid,note_title,note_comment_count';
        $this->pageKeyList                   = array('id', 'uid', 'note_description', 'type', 'oid', 'DOACTION');
        $map['parent_id']                    = intval($_GET['id']); //父类id为问题id
        $map['oid']                          = intval($_GET['oid']);

        $data = M('zy_note')->where($map)->findpage(20);
        foreach ($data['data'] as $key => $vo) {
            // if ($vo['type'] == 1) {
            //     $vo['type'] = "课程";
            // }
            $video_title                    = D('ZyVideo', 'course')->getVideoTitleById($vo['oid']);
            $url                            = U('course/' . ($vo['type'] == 6 ? 'Classes' : 'Video') . '/view', array('id' => $vo['oid']));
            $data['data'][$key]['oid']      = getQuickLink($url, $video_title, "未知课程");
            $data['data'][$key]['uid']      = getUserSpace($vo['uid'], null, '_blank');
            $data['data'][$key]['DOACTION'] = ' <a href="javascript:void();" onclick="admin.delContent(' . $vo['id'] . ',\'Video\',\'note\')">删除</a>';
        }
        $this->displayList($data);
    }

    /**
     * 对笔记评论的回复
     */
    public function noteReplayVideo()
    {
        if (!$_GET['id']) {
            $this->error('请选择要查看的评论');
        }

        $this->_initCourseListAdminTitle();
        $this->_initCourseListAdminMenu();
        $field                           = 'id,uid,oid,note_title';
        $this->pageTab[]                 = array('title' => '回复列表', 'tabHash' => 'noteReplayVideo', 'url' => U('course/AdminVideo/commentVideo'));
        $this->pageTitle['commentVideo'] = '回复列表';
        $this->pageKeyList               = array('id', 'note_title', 'uid', 'oid', 'DOACTION');
        $map['parent_id']                = intval($_GET['id']); //父类id为问题id
        $map['oid']                      = intval($_GET['oid']);
        $map['type']                     = 1;
        $data                            = D('ZyNote', 'course')->getListForId($map, 20, $field);
        foreach ($data['data'] as $key => $vo) {
            $data['data'][$key]['oid']      = D('ZyVideo', 'course')->getVideoTitleById($vo['oid']);
            $data['data'][$key]['uid']      = getUserName($vo['uid']);
            $data['data'][$key]['DOACTION'] = '<a href="javascript:void();" onclick="admin.delContent(' . $vo['id'] . ',\'Video\',\'note\')">删除</a>';
        }
        $this->displayList($data);
    }

    /*******************************************笔记操作结束,评论开始******************/
    /**
     * 课程对应的评价
     */
    public function reviewVideo()
    {
        $this->_initCourseListAdminTitle();
        $this->_initCourseListAdminMenu();
        $this->pageTab[]                = array('title' => '课程评价列表', 'tabHash' => 'reviewVideo', 'url' => U('course/AdminVideo/reviewVideo', array('id' => $_GET['id'])));
        $this->pageTitle['reviewVideo'] = '课程评价列表';
        if (!$_GET['id']) {
            $this->error('请选择要查看的评价');
        }

        $field             = 'id,uid,oid,review_description,star,review_comment_count';
        $this->pageKeyList = array('id', 'review_description', 'uid', 'oid', 'star', 'review_comment_count', 'DOACTION');
        $map['oid']        = intval($_GET['id']);
        $map['parent_id']  = 0; //父类id为0
        $map['type']       = 1;
        $data              = D('ZyReview', 'classroom')->getListForId($map, 20, $field);
        foreach ($data['data'] as $key => $vo) {
            $video_title                    = D('ZyVideo', 'course')->getVideoTitleById($vo['oid']);
            $url                            = U('course/Video/view', array('id' => $vo['oid']));
            $data['data'][$key]['oid']      = getQuickLink($url, $video_title, "未知课程");
            $data['data'][$key]['uid']      = getUserSpace($vo['uid'], null, '_blank');
            $data['data'][$key]['DOACTION'] = '<a href="' . U('course/AdminVideo/reviewCommentVideo', array('oid' => $vo['oid'], 'id' => $vo['id'], 'tabHash' => 'reviewCommentVideo')) . '">查看评论</a> | <a href="javascript:void();" onclick="admin.delContent(' . $vo['id'] . ',\'Video\',\'review\')">删除(连带删除回复)</a>';
            $data['data'][$key]['star']     = $vo['star'] / 20;
        }
        $this->displayList($data);
    }

    /**
     * 评价对应的回复
     */
    public function reviewCommentVideo()
    {
        if (!$_GET['id']) {
            $this->error('请选择要查看的评论');
        }

        $this->_initCourseListAdminTitle();
        $this->_initCourseListAdminMenu();
        $this->pageTab[]                       = array('title' => '评论列表', 'tabHash' => 'reviewCommentVideo', 'url' => U('course/AdminVideo/reviewCommentVideo', array('oid' => $_GET['oid'], 'id' => $_GET['id'])));
        $this->pageButton[]                    = array('title' => '删除', 'onclick' => "admin.delReviewAll('delReview')");
        $this->pageTitle['reviewCommentVideo'] = '评论列表';
        $field                                 = 'id,uid,oid,review_description';
        $this->pageKeyList                     = array('id', 'uid', 'review_description', 'oid', 'DOACTION');
        $map['parent_id']                      = intval($_GET['id']); //父类id为问题id
        $map['oid']                            = intval($_GET['oid']);
        $map['type']                           = intval($_GET['type']) ?: 1;
        $data                                  = D('ZyReview', 'classroom')->getListForId($map, 20, $field);
        foreach ($data['data'] as $key => $vo) {
            $video_title                    = D('ZyVideo', 'course')->getVideoTitleById($vo['oid']);
            $url                            = U('course/' . ($map['type'] == 6 ? 'Classes' : 'Video') . '/view', array('id' => $vo['oid']));
            $data['data'][$key]['oid']      = getQuickLink($url, $video_title, "未知课程");
            $data['data'][$key]['uid']      = getUserSpace($vo['uid'], null, '_blank');
            $data['data'][$key]['DOACTION'] = "<a href=javascript:admin.reviewhuifu(" . $vo['id'] . ",'delreviewhuifu');>删除回复</a>";
        }
        $this->displayList($data);
    }

    //删除问答回复
    public function delreviewhuifu()
    {
        $ids = implode(",", $_POST['ids']);
        $ids = trim(t($ids), ",");
        if ($ids == "") {
            $ids = intval($_POST['ids']);
        }
        $msg   = array();
        $where = array(
            'id' => array('in', $ids),
        );
        $res = M('zy_review')->where($where)->delete();
        if ($res !== false) {
            $msg['data']   = "刪除成功！";
            $msg['status'] = 1;
            echo json_encode($msg);
        } else {
            $msg['data'] = "删除失败!";
            echo json_encode($msg);
        }
    }
    //****************************评论结束***********************//
    /**
     * 删除提问、回答、评论
     *
     */
    public function delProperty()
    {
        if (!$_POST['id']) {
            exit(json_encode(array('status' => 0, 'info' => '错误的参数')));
        }

        if (!$_POST['property'] || !in_array($_POST['property'], array('ask', 'note', 'review'))) {
            exit(json_encode(array('status' => 0, 'info' => '参数错误')));
        }

        if ($_POST['property'] == 'ask') {
            $result = D('ZyQuestion', 'course')->doDeleteQuestion(intval($_POST['id']));
        } else if ($_POST['property'] == 'note') {
            $result = D('ZyNote', 'course')->doDeleteNote(intval($_POST['id']));
        } else if ($_POST['property']) {
            $result = D('ZyReview', 'classroom')->doDeleteReview(intval($_POST['id']));
        }
        if ($result['status'] == 1) {
            exit(json_encode(array('status' => 1, 'info' => '删除成功')));
        } else {
            exit(json_encode(array('status' => 0, 'info' => '删除失败，请稍后再试')));
        }
    }

    /**
     * 审核课程
     */
    public function crossVideo()
    {

        if (!$_POST['id']) {
            exit(json_encode(array('status' => 0, 'info' => '错误的参数')));
        }

        $map['id'] = intval($_POST['id']);

        //获取审核配置
        $verify_config = model('Xdata')->get('admin_Config:videoVerifySwitch');
        if ($verify_config['teacher_school_switch'] != 1 && $verify_config['teacher_platform_switch'] == 1) {
            $no_verify = 1;
        }
        if (OPEN_SCHOOL && !$this->school_id) {
            //管理员&运营人员
            $data['is_activity'] = $_POST['cross'] == 'true' ? 1 : 0; //0为未通过状态
            $video               = M('zy_video')->where($map)->getField('is_school');
            if ($data['is_activity'] == 0 && $video == 1) {
                $data['is_activity'] = 4;
            }
            $video = M('zy_video')->where($map)->getField('is_activity');
            if ($video == 7) {
                $data['is_activity'] = 1;
            }
        } else if ($this->school_id) {
            //机构管理员
            if ($_POST['activity'] == 0) {
                $data['is_activity'] = $_POST['cross'] == 'true' ? ($no_verify == 1 ? 1 : 3) : 0; //0为未通过状态
            } else {
                $data['is_activity'] = $_POST['cross'] == 'true' ? ($no_verify == 1 ? 1 : 3) : 1; //6为平台审核状态
            }
        } else {
            //单机构
            $data['is_activity'] = $_POST['cross'] == 'true' ? 1 : 0; //0为未通过状态
        }

        $data['utime'] = time();
        $res           = M('zy_video')->where($map)->data($data)->save();

        if ($res) {
            if (OPEN_SCHOOL && !$this->school_id) {
                //管理员&运营人员
                if ($data['is_activity'] == 0) {
                    $message['title'] = "课程审核被驳回";
                    $message['body']  = "您好，您上传的课程 {$video_info['video_title']} 已被平台驳回，请修改信息后重新提交审核。";
                } else if ($data['is_activity'] == 1) {
                    $message['title'] = "课程审核通过";
                    $message['body']  = "您好，您上传的课程 {$video_info['video_title']} 已审核通过。";
                }
                if ($_POST['cross'] == 'true') {
                    $sec_data['is_activity'] = 1;
                } else {
                    $sec_data['is_activity'] = 2;
                }
                M('zy_video_section')->where(array('vid' => $map['id'], 'pid' => ['neq', 0], 'is_activity' => 0))->data($sec_data)->save();
                $message['uid']   = $video_info['uid'];
                $message['ctime'] = time();
                model('Notify')->sendMessage($message);

                $credit = M('credit_setting')->where(array('id' => 38, 'is_open' => 1))->field('id,name,score,count')->find();
                if ($credit['score'] > 0) {
                    $ctype = 6;
                    $note  = '上传课程获得的积分';
                }
                model('Credit')->addUserCreditRule($video_info['uid'], $ctype, $credit['id'], $credit['name'], $credit['score'], $credit['count'], $note);
            } else if ($this->school_id) {
                //机构管理员
                if ($data['is_activity'] == 0) {
                    $uid                = M('zy_video')->where($map)->getField('uid');
                    $message['title']   = "课程审核被驳回";
                    $message['content'] = "你好，你上传的课程已被机构驳回，请修改信息后重新提交审核。";
                    $message['to']      = $uid;
                    model('Message')->postMessage($message, $this->mid);
                }
                if ($data['is_activity'] == 1) {
                    M('zy_video_section')->where(array('vid' => $map['id'], 'pid' => ['neq', 0], 'is_activity' => 0))->data(array('is_activity' => 2))->save();
                } elseif ($data['is_activity'] == 3 || $data['is_activity'] == 6) {
                    M('zy_video_section')->where(array('vid' => $map['id'], 'pid' => ['neq', 0], 'is_activity' => 2))->data(array('is_activity' => 3))->save();
                }
            } else {
                //单机构
            }

            exit(json_encode(array('status' => 1, 'info' => '操作成功')));
        } else {
            exit(json_encode(array('status' => 0, 'info' => '操作失败')));
        }

    }

    /**
     * 课程后台管理菜单
     * @return void
     */
    private function _initCourseListAdminMenu()
    {
        $this->pageTab[] = array('title' => '已审', 'tabHash' => 'index', 'url' => U('course/AdminVideo/index'));
        $this->pageTab[] = array('title' => '待审', 'tabHash' => 'unauditList', 'url' => U('course/AdminVideo/unauditList'));
        $this->pageTab[] = array('title' => '回收站', 'tabHash' => 'recycle', 'url' => U('course/AdminVideo/recycle'));
        $this->pageTab[] = array('title' => '添加', 'tabHash' => 'addVideo', 'url' => U('course/AdminVideo/addVideo'));
        $this->pageTab[] = array('title' => '导出', 'tabHash' => 'export', 'url' => U('course/AdminVideo/export'));
    }

    /**
     * 课程后台的标题
     */
    private function _initCourseListAdminTitle()
    {
        $this->pageTitle['index'] = '已审';
        // $this->pageTitle['forwordUnauditList'] = '前台投稿待审课程列表';
        // $this->pageTitle['mount'] = '机构挂载课程';
        $this->pageTitle['unauditList'] = '待审';
        $this->pageTitle['recycle']     = '回收站';
        $this->pageTitle['addVideo']    = '添加';
        $this->pageTitle['export']      = '导出';
    }

    /**
     * 删除笔记
     * @return void
     */
    public function delcourse()
    {
        $ids = $_POST['ids'];
        $res = M('zy_video')->where('id =' . $ids)->delete();
        if ($res !== false) {
            $msg['data']   = "操作成功";
            $msg['status'] = 1;

        } else {
            $msg['data']   = '操作错误';
            $msg['status'] = 0;
        }
        echo json_encode($msg);
        exit();

    }

    public function video_examine()
    {
        $msg = array();
        $id  = implode(",", $_POST['ids']);
        $id  = trim(t($id), ",");
        if ($id == "") {
            $id = intval($_POST['ids']);
        }
        $msg   = array();
        $where = array(
            'id' => array('in', $id),
        );
        $is_del = M('zy_video')->where($where)->getField('is_del');
        if ($is_del == 1) {
            $data['is_del'] = 0;
        } else {
            $data['is_del'] = 1;
        }
        $res = M('zy_video')->where($where)->save($data);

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

    /**
     * cc删除上传到第三方的视频
     */
    public function delCCVideo()
    {
        if (!$_POST['cc_videoid']) {
            $this->mzError("请选择取消上传的文件");
        }
        $data['uid']             = $this->mid;
        $data['video_file_name'] = $vmap['video_file_name'] = t($_POST['videofilename']);
        $data['out_title']       = t($_POST['out_title']);
        $data['out_id']          = $vmap['out_id']          = t($_POST['cc_videoid']);
        $data['ctime']           = time();

        $oid = M('zy_video_data_out')->where($vmap)->getField('id');
        if ($oid) {
            $id = M('zy_video_data_out')->where('id=' . $oid)->save($data);
        } else {
            $id = M('zy_video_data_out')->add($data);
        }

        if ($id) {
            $url                  = $this->cc_video_config['cc_apiurl'] . 'video/delete?';
            $query_map['videoid'] = urlencode(t($_POST['cc_videoid']));
            $query_map['userid']  = urlencode($this->cc_video_config['cc_userid']);
            $query_map['format']  = urlencode('json');

            $time = time();

            $video_hash_str = createVideoHashedQueryString($query_map, $time);
            $url            = $url . $video_hash_str['str'] . '&time=' . $time . '&hash=' . $video_hash_str['hash'];

            $res = getDataByUrl($url);
            if ($res["result"] == 'OK') {
                M('zy_video_data_out')->where('id=' . $id)->delete();
                $this->mzSuccess("操作成功");
            } else {
                $this->mzError("操作失败，或许服务器有延迟!");
            }
        } else {
            $this->mzError("操作失败，或许服务器有延迟");
        }

    }

    /**
     * 挂载课程
     */
    public function openMount()
    {
        $id = intval($_POST['id']);
        if (!$id) {
            $this->ajaxReturn(null, '参数错误', 0);
        }

        $map['id']     = $id;
        $data['atime'] = time();
        $video         = M('zy_video');
        $result        = $video->where($map)->save($data);
        if (!$result) {
            $this->ajaxReturn(null, '挂载失败', 0);
            return;
        }

        $this->ajaxReturn(null, '挂载成功', 1);
    }

    /**
     * 取消挂载课程
     */
    public function closeMount()
    {
        $id = intval($_POST['id']);
        if (!$id) {
            $this->ajaxReturn(null, '参数错误', 0);
        }

        $map['id'] = $id;
        $video     = M('zy_video');
        $result    = $video->where($map)->save($data);
        if (!$result) {
            $this->ajaxReturn(null, '取消挂载失败', 0);
            return;
        }

        $this->ajaxReturn(null, '取消挂载成功', 1);
    }
    /**
     * 审核课时
     */
    public function crossVideoSection()
    {
        if (!$_POST['ids']) {
            exit(json_encode(array('status' => 0, 'info' => '错误的参数')));
        }
        $videomap['zy_video_section_id'] = ['in', $_POST['ids']];
        //获取审核配置
        $verify_config = model('Xdata')->get('admin_Config:videoVerifySwitch');
        if ($verify_config['teacher_school_switch'] != 1 && $verify_config['teacher_platform_switch'] == 1) {
            $no_verify = 1;
        }
        if (OPEN_SCHOOL && !$this->school_id) {
            //管理员&运营人员
            if ($_POST['ctype'] == 1) {
                $data['is_activity'] = 0;
            } else {
                $data['is_activity'] = 1;
            }
        } else if ($this->school_id) {
            //机构管理员
            if ($_POST['ctype'] == 1) {
                $data['is_activity'] = 0;
            } else {
                if ($no_verify) {
                    $data['is_activity'] = 1;
                } else {
                    $data['is_activity'] = 3;
                }
            }
        } else {
            //单机构
            if ($_POST['ctype'] == 1) {
                $data['is_activity'] = 0;
            } else {
                $data['is_activity'] = 1;
            }
        }

        $res = M('zy_video_section')->where($videomap)->data($data)->save();
        if ($res) {
            $map['vid'] = $_POST['vid'];
            $map['pid'] = ['gt', 0];
            if (OPEN_SCHOOL && !$this->school_id) {
                //管理员&运营人员
                $map['is_activity'] = 3;
            } else if ($this->school_id) {
                //机构管理员
                $map['is_activity'] = 2;
            } else {
                //单机构
                $map['is_activity'] = 2;
            }
            $count = M('zy_video_section')->where($map)->count();
        } else {
            $this->ajaxReturn('系统繁忙，稍后再试');
        }
        // 不存在未审核课时
        if ($count == 0) {
            $sectionmap['vid'] = $_POST['vid'];
            $sectionmap['pid'] = ['gt', 0];
            if (OPEN_SCHOOL && !$this->school_id) {
                //管理员&运营人员
                $sectionmap['is_activity'] = 1;
            } else if ($this->school_id) {
                //机构管理员
                if ($no_verify) {
                    $sectionmap['is_activity'] = 1;
                } else {
                    $sectionmap['is_activity'] = 3;
                }
            } else {
                //单机构
                $sectionmap['is_activity'] = 1;
            }
            $section_count = M('zy_video_section')->where($sectionmap)->count();
            $activity      = M('zy_video')->where(array('id' => $_POST['vid']))->getField('is_activity');
            if (OPEN_SCHOOL && !$this->school_id) {
                //管理员&运营人员
                if ($activity != 1) {
                    if ($section_count > 0) {
                        $videoData['is_activity'] = 1;
                    } else {
                        $videoData['is_activity'] = 0;
                    }
                }
            } else if ($this->school_id) {
                //机构管理员
                if ($section_count > 0) {
                    if ($no_verify) {
                        $videoData['is_activity'] = 1;
                    } else {
                        if ($activity == 5) {
                            $videoData['is_activity'] = 6;
                        } else {
                            $videoData['is_activity'] = 3;
                        }
                    }
                } else {
                    if ($activity == 5) {
                        $videoData['is_activity'] = 1;
                    } else {
                        $videoData['is_activity'] = 0;
                    }
                }
            } else {
                //单机构
                if ($activity != 1) {
                    if ($section_count > 0) {
                        $videoData['is_activity'] = 1;
                    } else {
                        $videoData['is_activity'] = 0;
                    }
                }
            }

            $videoData['utime'] = time();
            //$videoData['atime'] = time();
            M('zy_video')->where(array('id' => $_POST['vid']))->data($videoData)->save();
            if ($videoData['is_activity'] == 0) {
                $uid                = M('zy_video')->where(array('id' => $_POST['vid']))->getField('uid');
                $message['title']   = "课程审核被驳回";
                $message['content'] = "你好，你上传的课程已被驳回，请修改信息后重新提交审核。";
                $message['to']      = $uid;
                model('Message')->postMessage($message, $this->mid);
            }
        }

        /**
        if($count > 0){
        $videoData['is_activity'] = 1;
        }else{
        $videoData['is_activity'] = 0;
        }
        $videoData['utime'] = time();
        M('zy_video')->where(array('id'=>$_POST['vid']))->data($videoData)->save();
        if ($videoData['is_activity'] == 0) {
        $uid                = M('zy_video')->where(array('id'=>$_POST['vid']))->getField('uid');
        $message['title']   = "课程审核被驳回";
        $message['content'] = "你好，你上传的课程已被机构驳回，请修改信息后重新提交审核。";
        $message['to']      = $uid;
        model('Message')->postMessage($message, $this->mid);
        }
         **/
        if ($_POST['ctype'] == 1) {
            $this->ajaxReturn('驳回成功');
        } else {
            $this->ajaxReturn('审核成功');
        }
    }

    /**
     * 导出
     */
    public function export()
    {
        $this->_initCourseListAdminTitle();
        $this->_initCourseListAdminMenu();
        $this->pageKeyList = ['type', 'id_section'];
        $this->opt['type'] = [1 => '已审', 2 => '待审', 3 => '回收站', 4 => '课件库']; //, 5 => '视频弹题题库'
        $this->savePostUrl = U('course/AdminVideo/doExport');
        $this->submitAlias = '导出';
        $this->displayConfig(['type' => 1]);

    }

    /**
     * 处理导出
     */
    public function doExport()
    {

        if (!$_POST) {
            header('HTTP/1.1 401 Unauthorized');
            header('status: 401 Unauthorized');
        }
        //id区间
        (isset($_POST['id_section']) && $_POST['id_section'] != 0) && $id = t($_POST['id_section']);
        $ids                                                              = explode(',', $id);
        if (count($ids) == 2 && $ids[1] - $ids[0] <= 5000) {
            $map['id'] = ['between', [$ids[0], $ids[1]]];
        } else if (count($ids) == 1 || $ids[1] - $ids[0] > 5000) {
            $map['id'] = ['between', [$ids[0], $ids[0] + 5000]];
        }
        //导出类型
        $type = intval($_POST['type']);
        switch ($type) {
            case 1:
                $xlsCell = [
                    ['id', '编号'],
                    ['video_title', '课程名称'],
                    ['v_price', '市场价格'],
                    ['t_price', '销售价格'],
                    ['uname', '上传用户'],
                    ['tname', '讲师名称'],
                    ['score', '课程评分'],
                    ['ocount', '学习人数'],
                    ['mcount', '学习人数(营销)'],
                    ['is_charge', '是否免费'],
                    ['is_best', '是否精选'],
                    ['ltime', '创建时间'],
                    ['utime', '下架时间'],
                ];
                $eTitle  = '点播课(已审)';
                $xlsData = $this->_getData('', 0, 1, 0, $map);
                break;
            case 2:
                $xlsCell = [
                    ['id', '编号'],
                    ['video_title', '课程名称'],
                    ['uname', '创建者'],
                    ['tname', '讲师名称'],
                    ['ltime', '创建时间'],
                ];
                $eTitle    = '点播课(待审)';
                $is_action = OPEN_SCHOOL && !$this->school_id ? ['in', '3,6'] : ($this->school_id ? ['in', '2,3,5,6'] : ['in', '2,5']);
                $xlsData   = $this->_getData('', 0, $is_action, 0, $map);
                break;
            case 3:
                $xlsCell = [
                    ['id', '编号'],
                    ['video_title', '课程名称'],
                    ['uname', '创建者'],
                    ['ltime', '创建时间'],
                ];
                $eTitle  = '点播课(回收站)';
                $xlsData = $this->_getData('', 1, 1, 0, $map);
                break;
            case 4:
                $xlsCell = [
                    ['id', '编号'],
                    ['uid', '创建人'],
                    ['title', '名称'],
                    ['video_type', '储存'],
                    ['type', '类型'],
                    ['ctime', '创建时间'],
                    ['status', '状态'],
                ];
                $eTitle  = '点播课(课件库)';
                $xlsData = $this->libExportData($map);
                break;
        }
        if (!$xlsData) {
            $this->error('暂无数据可导出');exit;
        }
        model('Excel')->export($eTitle, $xlsCell, $xlsData);
    }

    private function libExportData($map)
    {
        $map['is_del']                     = 0;
        $this->school_id && $map['mhm_id'] = $this->school_id;
        $field                             = 'id,uid,title,type,ctime,video_type,status,transcoding_status,is_transcoding';
        $listData                          = M('zy_video_data')->where($map)->field($field)->order('ctime desc')->findAll();

        $video_type_arr = [0 => '本地', 1 => '七牛', 2 => '阿里云OSS', 4 => 'CC存储'];

        foreach ($listData as &$value) {
            $value['video_type'] = $video_type_arr[$value['video_type']];
            $type                = $value['type'];
            switch ($type) {
                case 1:
                    $value['type'] = '视频';
                    break;
                case 2:
                    $value['type'] = '音频';
                    break;
                case 3:
                    $value['type'] = '文本';
                    break;
                case 4:
                    $value['type'] = '文档';
                    break;
                default;
            }

            if ($value['status'] == 1) {
                $waitTxt = $type == 1 ? '正在转码/切片/上传' : '正在处理中...';
                if ($value['is_transcoding'] == 0) {
                    $waitTxt = '正在上传中...';
                }
                $status_txt          = ['转码失败', '正常', $waitTxt];
                $value['status_txt'] = $status_txt[$value['transcoding_status']];
            } else {
                $value['status_txt'] = '禁用';
            }

            $value['uid']   = getUserName($value['uid']);
            $value['ctime'] = date('Y-m-d H:i', $value['ctime']);
        }
        unset($value);
        return $listData;
    }
}

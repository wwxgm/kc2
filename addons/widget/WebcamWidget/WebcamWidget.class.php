<?php
namespace Widget\WebcamWidget;

use Eduline\Response;
use Eduline\Widget;
use Library\BaiduAiFace\exception\ResponseException;
use Library\BaiduAiFace\Service as BaiduAiFace;

/**
 * 拍照渲染控制器.
 *
 * @example W('Webcam',array('width'=>'320','height'=>'240','id'=>'webcam','status'=>0))
 *
 * @version 2.0
 */
class WebcamWidget extends Widget
{
    protected $attach_id;
    protected $redirect_url = '';

    /**
     * 渲染器
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-11-22
     * @param    integer  width 渲染的宽度
     * @param    integer  height 渲染的高度
     * @param    integer  status  状态
     * @return
     */
    public function render($data)
    {
        $var                  = array();
        $var['width']         = 320;
        $var['height']        = 240;
        $var['status']        = 0;
        $var['id']            = 'webcam';
        !empty($data) && $var = array_merge($var, $data);
        switch ($var['status']) {
            case 1:
            case 2:
                $tpl = 'verify';
                break;
            case -1:
                $tpl = 'login';
                break;
            case 3:
                $tpl = 'upload_face';
                break;
            default:
                $tpl = 'default';
                break;
        }
        $tpl = isset($data['tpl']) ? $tpl . '_' . $data['tpl'] : $tpl;
        // 删除空值
        $var = array_filter($var);
        if (!isset($var['upload_key'])) {
            $var['upload_key'] = md5('face_' . time());
        }
        $content = $this->renderFile(dirname(__file__) . '/' . $tpl . '.html', $var);
        unset($var, $data);
        // 输出数据
        return $content;
    }

    /**
     * 保存提交的图片
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-11-22
     * @return   [type]                         [description]
     */
    public function saveImage()
    {
        // 检测是否提交的文件上传
        $uploadFile = $_FILES && $_FILES['image'];
        if ($_POST['image'] || ($uploadFile && $_FILES['image']['error'] == 0)) {
            $ymd           = date('Y') . '/' . date('md') . '/' . date('H') . '/';
            $imageFilePath = UPLOAD_PATH . '/' . $ymd;
            // 创建目录
            if (!file_exists($imageFilePath)) {
                mkdir($imageFilePath, 0777, true);
            }
            $filename = 'face_' . date('YmdHis') . time() . '.png';
            $path     = $imageFilePath . $filename;
            if ($_POST['type'] == "pixel") {
                // input is in format 1,2,3...|1,2,3...|...
                $image = imagecreatetruecolor(320, 240);

                foreach (explode("|", $_POST['image']) as $y => $csv) {
                    foreach (explode(";", $csv) as $x => $color) {
                        imagesetpixel($im, $x, $y, $color);
                    }
                }

                imagepng($image, $path);
            } elseif ($uploadFile) {
                // 如果是文件上传,直接移动文件
                move_uploaded_file($_FILES['image']['tmp_name'], $path);
            } else {
                // input is in format: data:image/png;base64,...
                $image = imagecreatefrompng($_POST['image']);
                imagepng($image, $path);

            }
            $arr = getimagesize($path);
            if ($arr[0]) {
                $callback = $_POST['callback'];
                $map      = array(
                    'attach_type' => (isset($_POST['upload_key']) && $_POST['upload_key']) ? $_POST['upload_key'] : 'face',
                    'uid'         => ($callback == 'login') ? 0 : intval($_SESSION['mid']),
                    'type'        => 'image/png',
                    'name'        => $filename,
                    'save_path'   => $ymd,
                    'save_name'   => $filename,
                    'from'        => 0,
                    'width'       => $arr[0],
                    'height'      => $arr[1],
                );
                $map['ctime']    = time();
                $this->attach_id = model('Attach')->add($map);
                if ($this->attach_id) {
                    if ($callback) {
                        return $this->$callback(true);
                    }
                    $this->responseData(['status' => 1, 'data' => ['attach_id' => $attach_id, 'info' => '上传照片成功,请等待处理完成']]);
                }
            }
        }

        $this->responseData(['status' => 0, 'message' => '上传照片失败,请重试']);
    }

    /**
     * 人物注册
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-11-23
     * @return   [type]                         [description]
     */
    public function newperson($callback = false)
    {
        if ($callback === false) {
            $this->attach_id = $_POST['attach_id'];
        }

        $this->redirect_url = $_POST['redirect_url'] ?: '';

        // 检测是否已经绑定
        $uid = BaiduAiFace::getBindUserId($this->attach_id, 'user');
        if ($uid) {
            // 如果成功,直接登录
            $count = M('user')->where(['uid' => $uid])->count() > 0 ? true : false;
            if ($count) {
                model('Attach')->deleteAttach($this->attach_id, true);
                $this->responseData(['status' => 0, 'message' => '你已经与其他账号绑定,无法再次绑定']);
            }
        }

        try {
            $res = BaiduAiFace::addUser($_SESSION['mid'], 'user', $this->attach_id);
            if ($res) {
                // 首次绑定,直接保存验证通过
                session('face_check_face_verify', $res);
                model('Attach')->deleteAttach($this->attach_id, true);
                $this->responseData(['status' => 1, 'data' => ['attach_id' => $this->attach_id, 'info' => '人脸绑定成功', 'jumpurl' => $this->redirect_url]]);
            }
        } catch (ResponseException $e) {}
        model('Attach')->deleteAttach($this->attach_id, true);

        $this->responseData(['status' => 0, 'message' => '处理失败,请重试']);

    }

    /**
     * 验证人脸
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2019-10-29
     * @return   [type]                         [description]
     */
    public function verify($callback = false)
    {
        if ($callback === false) {
            $this->attach_id = $_POST['attach_id'];
        }

        $this->redirect_url = $_POST['redirect_url'] ?: '';
        // 检验状态
        $status = BaiduAiFace::getUserIdFaceStatus($_SESSION['mid'], 'user');
        if ($status === 0) {
            model('Attach')->deleteAttach($this->attach_id, true);
            $this->responseData(['status' => 0, 'message' => '请先绑定你的人脸信息']);
        }
        $res = BaiduAiFace::faceverify($this->attach_id, $_SESSION['mid'], 'user');
        model('Attach')->deleteAttach($this->attach_id, true);
        if ($res != false) {
            session('face_' . $_POST['verified_module'] . '_verify', $res);
            $this->responseData(['status' => 1, 'data' => ['info' => '校验通过', 'jumpurl' => $this->redirect_url]]);
        }

        $this->responseData(['status' => 0, 'message' => '人脸识别失败,请重新拍照']);

    }

    /**
     * 使用人脸登录
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2019-10-29
     * @return   [type]                         [description]
     */
    public function login($callback = false)
    {
        if ($callback === false) {
            $this->attach_id = $_POST['attach_id'];
        }

        $this->redirect_url = $_POST['redirect_url'] ?: '';
        // 匹配人脸
        $uid = BaiduAiFace::getBindUserId($this->attach_id, 'user');
        model('Attach')->deleteAttach($this->attach_id, true);
        if ($uid) {
            // 如果成功,直接登录
            $userInfo = M('user')->where(['uid' => $uid])->find();
            if ($userInfo) {
                // 本地登录
                if (model('Passport')->loginLocal($userInfo['uname'], $userInfo['password'], false, false, true)) {
                    session('face_check_face_verify', $userInfo);
                    M('user')->where(array('uid' => $_SESSION['mid']))->setField('login_num', '1');
                    $this->responseData(['status' => 1, 'data' => ['info' => '登录成功', 'jumpurl' => U('classroom/Index/index')]]);
                }
                $this->responseData(['status' => 0, 'message' => '登录失败,请重试']);
            }
            $this->responseData(['status' => 0, 'message' => '未找到你的账号信息,请检查是否绑定']);
        }

        // $this->responseData(['status' => 0, 'message' => '人脸识别失败,请重新拍照']);
        $this->responseData(['status' => 0, 'message' => '未找到你的账号信息']);

    }

    /**
     * 上传完成回调
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-10-28
     * @return   [type]                         [description]
     */
    private function uploadFace()
    {
        $data = ['status' => 1, 'data' => ['attach_id' => $this->attach_id, 'info' => '上传照片成功,请前往PC端继续查看']];

        $this->responseData($data);
    }

    /**
     * 获取上传状态
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-10-29
     * @return   [type]                         [description]
     */
    public function getUploadFaceStatus()
    {
        $upload_key = $_GET['upload_key'];
        $attach     = model('Attach')->where(['attach_type' => $upload_key])->find();
        if (is_file(implode(DIRECTORY_SEPARATOR, [UPLOAD_PATH, $attach['save_path'], $attach['save_name']]))) {
            $data = ['status' => 1, 'data' => ['attach_id' => $attach['attach_id'], 'info' => '上传成功']];
        } else {
            $data = ['status' => 0, 'message' => '未检测到上传附件'];
        }

        $this->responseData($data);
    }

    /**
     * 响应返回数据
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-10-29
     * @param    [type]                         $data [description]
     * @return   [type]                               [description]
     */
    protected function responseData($data)
    {
        Response::create($data, 'json')->code(200)->send();exit;
    }
}

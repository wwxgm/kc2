<?php
namespace App\home\Lib\Service;

use Eduline\Service;
use Library\BaiduAiFace\exception\FileNotFoundException;
use Library\BaiduAiFace\exception\ResponseException;
use Library\BaiduAiFace\Service as BaiduAiFace;

/**
 * 人脸识别api - 对接百度人脸识别
 */
class FaceService extends Service
{
    /**
     * 人脸与用户绑定
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-10-31
     * @return   [type]                         [description]
     */
    public function bindUser()
    {
        try {
            // 检测是否已经绑定
            $uid = BaiduAiFace::getBindUserId($this->attach_id, 'user');
            if ($uid) {
                // 如果已经绑定
                $count = M('user')->where(['uid' => $uid])->count() > 0 ? true : false;
                if ($count) {
                    model('Attach')->deleteAttach($this->attach_id, true);
                    return $this->parseToData(['error_code' => 409], 0, '你已经与其他账号绑定', 200);
                }
            }

            $res = BaiduAiFace::addUser($this->mid, 'user', $this->attach_id);
            if ($res) {
                model('Attach')->deleteAttach($this->attach_id, true);
                return $this->parseToData([], 1, '绑定成功', 200);
            }
        } catch (FileNotFoundException $e) {
            return $this->parseToData(['error_code' => 409], 0, '请重新上传照片', 200);
        } catch (ResponseException $e) {}
        model('Attach')->deleteAttach($this->attach_id, true);

        return $this->parseToData(['error_code' => 409], 0, '绑定失败', 200);
    }

    /**
     * 检测某个人物是否已经存在
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-10-31
     * @return   [type]                         [description]
     */
    public function checkIsExist()
    {
        $res = BaiduAiFace::isExistUser($this->mid, 'user');
        if ($res) {
            return $this->parseToData(['is_exist' => 1], 1, '存在', 200);
        } else {
            return $this->parseToData(['is_exist' => 0], 1, '不存在', 200);
        }
    }

    /**
     * 获取状态
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-10-31
     * @return   [type]                         [description]
     */
    public function getFaceStatus()
    {
        $status = BaiduAiFace::getUserIdFaceStatus($this->mid, 'user');
        return $this->parseToData(['status' => $status], 1, '获取成功', 200);
    }

    /**
     * 添加人脸(用户成功创建用户,其后在添加更多的人脸)
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-10-31
     */
    public function addFace()
    {
        $face_ids         = is_array($this->attach_ids) ? $this->attach_ids : array_unique(array_filter(explode(',', $this->attach_ids)));
        $res              = [];
        $res['added']     = 0;
        $res['ret_codes'] = [];

        foreach ($face_ids as $attach_id) {
            try {
                // 检测是否本人操作
                $uid = BaiduAiFace::getBindUserId($attach_id, 'user');
                if ($uid == $this->mid) {
                    // 是本人
                    $status = BaiduAiFace::addUser($this->mid, 'user', $attach_id);
                    model('Attach')->deleteAttach($attach_id, true);
                    if ($status) {

                        $res['ret_codes'][] = 1;
                        $res['added']       = $res['added'] + 1;
                        continue;
                    }
                }

                $res['ret_codes'][] = 0;

            } catch (FileNotFoundException $e) {
                model('Attach')->deleteAttach($attach_id, true);
                $res['ret_codes'][] = -1;
            } catch (ResponseException $e) {
                model('Attach')->deleteAttach($attach_id, true);
                $res['ret_codes'][] = 0;
            }
        }

        return $this->parseToData($res, 1, '处理完成', 200);
    }

    /**
     * 人脸匹配--扫脸登录
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-10-31
     * @return   [type]                         [description]
     */
    public function faceLogin()
    {
        try {
            // 检测是否已经绑定
            $uid = BaiduAiFace::getBindUserId($this->attach_id, 'user');
            model('Attach')->deleteAttach($this->attach_id, true);
            if ($uid) {
                // 如果成功,直接登录
                $passport = model('Passport');
                $userInfo = M('user')->where(['uid' => $uid])->find();
                if ($userInfo) {
                    $result = $passport->loginLocal($userInfo['uname'], $userInfo['password'], false, true, true);
                    if ($result) {
                        //查询有无token
                        $token = M('login')->where(array('uid' => $result['uid']))->find();

                        if (!$token) {
                            $data['oauth_token']        = getOAuthToken($result['uid']); //添加app认证
                            $data['oauth_token_secret'] = getOAuthTokenSecret();
                            $data['uid']                = $result['uid'];

                            $result['oauth_token']        = $data['oauth_token'];
                            $result['oauth_token_secret'] = $data['oauth_token_secret'];
                            M('login')->add($data);
                        }
                        //操作积分
                        model('Credit')->getCreditInfo($result['uid'], 1);
                        return $this->parseToData($result, 1, '登陆成功', 200);
                    } else {
                        return $this->parseToData(['error_code' => 409], 0, '登录失败', 200);
                    }
                }

            }

            return $this->parseToData(['error_code' => 404], 0, '未找到你的账号信息，请检查是否绑定', 200);
        } catch (FileNotFoundException $e) {
            model('Attach')->deleteAttach($this->attach_id, true);
            return $this->parseToData(['error_code' => 409], 0, '人脸识别失败，请重新拍照', 200);
        } catch (ResponseException $e) {

        }

        model('Attach')->deleteAttach($this->attach_id, true);

        return $this->parseToData(['error_code' => 409], 0, '系统出错，请稍后重试', 200);
    }

    /**
     * 人脸核验
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-10-31
     * @return   [type]                         [description]
     */
    public function faceverify()
    {
        try {
            $res = BaiduAiFace::faceverify($this->attach_id, $this->mid, 'user');
            model('Attach')->deleteAttach($this->attach_id, true);
            if ($res !== false) {
                return $this->parseToData($res, 1, '校验成功', 200);

            }
        } catch (FileNotFoundException $e) {
            return $this->parseToData(['error_code' => 409], 0, '人脸识别失败，请重新拍照', 200);
        }
        return $this->parseToData(['error_code' => 409], 0, '校验失败，请确认你是本人操作', 200);

    }
}

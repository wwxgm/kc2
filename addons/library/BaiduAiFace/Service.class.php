<?php
namespace Library\BaiduAiFace;

use Eduline\ThirdService;
use Library\BaiduAiFace\exception\ConfigException;
use Library\BaiduAiFace\exception\FileNotFoundException;
use Library\BaiduAiFace\exception\ResponseException;

/**
 * 百度人脸识别服务入口
 */
class Service
{
    /**
     * 读取的base64文件
     * @var array
     */
    protected static $base64file = [];

    /**
     * 当前操作的驱动
     * @var null
     */
    protected static $adapter = null;

    /**
     * 图片类型
     * @var string
     */
    protected static $imageType = 'BASE64';
    /**
     * 可信度最低值 [0-100],推荐80
     * @var integer
     */
    protected static $matchThreshold = 80;
    /**
     * 设置打过去操作的驱动
     * @return $adapter
     */
    final public static function setAdapter()
    {
        if (is_null(static::$adapter)) {
            // 获取配置
            $config = model("Xdata")->get("admin_Config:baiduaiface");
            if (!$config) {
                throw new ConfigException("请检测配置");
            }
            // 导入库
            $third = new ThirdService();
            $third->setPath('BaiduAiFace')->import('AipFace', [], '.php', true);
            static::$adapter = new \AipFace($config['APPID'], $config['API_KEY'], $config['SECRET_KEY']);
        }

        return static::$adapter;
    }

    /**
     * 获取当前操作的驱动
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-10-25
     * @return
     */
    final public static function getAdapter()
    {
        return static::setAdapter();
    }

    /**
     * 读取文件的base64数据
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-10-25
     * @param    string|integer $attach_id 附件ID
     * @return   string
     */
    public static function readFileToBase64($attach_id)
    {
        if (!isset(static::$base64file[$attach_id])) {
            $attach   = model('Attach')->getAttachById($attach_id);
            $filepath = $attach ? UPLOAD_PATH . '/' . $attach['save_path'] . $attach['save_name'] : null;
            if ($filepath && is_file($filepath)) {

                $file_data                      = file_get_contents($filepath);
                static::$base64file[$attach_id] = base64_encode($file_data);
            } else {
                throw new FileNotFoundException($attach_id . ' attach_id not found.');
            }
        }

        return static::$base64file[$attach_id];
    }

    /**
     * 添加人脸
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-10-25
     * @param    [type]                         $userId    [description]
     * @param    [type]                         $groupId   [description]
     * @param    string|integer $attach_id 附件ID
     * @return
     */
    public static function addUser($userId, $groupId = 'user', $attach_id)
    {
        $image    = static::readFileToBase64($attach_id);
        $response = static::getAdapter()->addUser($image, static::$imageType, $groupId, $userId);

        return static::haddleResponse($response);
    }

    /**
     * 获取绑定的用户ID
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-10-25
     * @param    string|integer $attach_id 附件ID
     * @return
     */
    public static function getBindUserId($attach_id, $groupId = 'user')
    {
        $image    = static::readFileToBase64($attach_id);
        $response = static::getAdapter()->search($image, static::$imageType, $groupId, ['match_threshold' => static::$matchThreshold]);

        try {
            $result = static::haddleResponse($response);

            return $result['user_list'][0]['user_id'];
        } catch (ResponseException $e) {
            return 0;
        }

    }

    /**
     * 人脸认证
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-10-25
     * @param    string|integer $attach_id 附件ID
     * @param    string|integer $userId 本系统的用户ID
     * @param    string|integer $groupId 分配的用户组
     * @return
     */
    public static function faceverify($attach_id, $userId, $groupId = 'user')
    {
        $image    = static::readFileToBase64($attach_id);
        $response = static::getAdapter()->search($image, static::$imageType, $groupId, ['match_threshold' => static::$matchThreshold, 'user_id' => $userId]);

        try {
            $result = static::haddleResponse($response);

            return $result['user_list'][0];
        } catch (ResponseException $e) {
            return false;
        }
    }

    /**
     * 获取用户信息
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-10-25
     * @param    string|integer $userId 本系统的用户ID
     * @param    string|integer $groupId 分配的用户组
     * @return
     */
    public static function getUser($userId, $groupId = 'user')
    {
        $result = static::getAdapter()->getUser($userId, $groupId);

        return static::haddleResponse($result);
    }

    /**
     * 检测某个用户是否存在于某个组
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-10-25
     * @param    string|integer $userId 本系统的用户ID
     * @param    string|integer $groupId 分配的用户组
     * @return   boolean
     */
    public static function isExistUser($userId, $groupId = 'user')
    {
        try {
            static::getUser($userId, $groupId);
            return true;
        } catch (ResponseException $e) {
            return false;
        }
    }

    /**
     * 根据用户ID,检测人脸状态
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-10-25
     * @param    string|integer $userId 本系统的用户ID
     * @return   integer 1:已经完成 2:需要上传更多的人脸 0:不存在该人脸信息
     */
    public static function getUserIdFaceStatus($userId, $groupId = 'user')
    {
        $response = static::getAdapter()->faceGetlist($userId, $groupId);
        try {
            $result = static::haddleResponse($response);
            if (count($result['face_list']) < 2) {
                return 2;
            }

            return 1;
        } catch (ResponseException $e) {

            return 0;
        }
    }

    /**
     * 处理返回结果
     * @Author   MartinSun<syh@sunyonghong.com>
     * @DateTime 2017-11-17
     * @param    array $res 接口返回的数据
     * @return   array|\ResponseException
     */
    private static function haddleResponse($res)
    {
        if ($res['error_code'] == 0) {
            return $res['result'];
        }

        throw new ResponseException($res['error_msg'], $res['error_code']);
    }
}

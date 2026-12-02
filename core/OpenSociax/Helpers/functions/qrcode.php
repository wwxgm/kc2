<?php
/**
 * 二维码相关函数
 */
/**
 * 二维码辅助函数
 * @Author   Martinsun<syh@sunyonghong.com>
 * @DateTime 2018-05-26
 * @param    string    $content              二维码内容
 * @param    integer   $config[size]         二维码绘制点大小 建议 1-10之间,默认3
 * @param    boolean   $config[logo]         是否绘制LOGO,默认false
 * @param    boolean   $config[print]        是否显示二维码,默认true
 * @param    boolean   $config[savefile]     是否将绘制的二维码保存,如果不显示,将强制保存图片,默认false
 * @param    string    $config[level]        容错率 可以是 L M Q H,默认L
 * @param    integer   $config[margin]       生成二维码的空白区域大小,默认4
 * @return   filename 如果不显示图片,将返回图片的保存路径
 */
function qrcode($content, $config = [])
{
    $_config = [
        'size'     => 3,
        'print'    => true,
        'logo'     => false,
        'savefile' => false,
        'level'    => 'L',
        'margin'   => 4,
    ];
    $config = array_merge($_config, $config);
    extract($config);
    // 如果需要绘制logo,则不需要输出原图片数据
    if ($logo) {
        $filepath = DATA_PATH . DS . 'qrcode' . DS . date('Y') . DS . date('md') . DS . date('H');
        if (!is_dir($filepath)) {
            @mkdir($filepath, 0777, true);
        }
        $filename = $filepath . DS . uniqid() . '.png';
        // 绘制原图保存但不输出
        \Library\Qrcode\QRcode::png($content, $filename, $level, $size, $margin, false);
        $qrcode         = imagecreatefromstring(file_get_contents($filename));
        $site           = model('Xdata')->get("admin_Config:site");
        $logo           = imagecreatefromstring(file_get_contents(getSiteLogo($site['site_logo_head'])));
        $qrcode_width   = imagesx($qrcode); //二维码图片宽度
        $qrcode_height  = imagesy($qrcode); //二维码图片高度
        $logo_width     = imagesx($logo); //logo图片宽度
        $logo_height    = imagesy($logo); //logo图片高度
        $logo_qr_width  = $qrcode_width / 5;
        $scale          = $logo_width / $logo_qr_width;
        $logo_qr_height = $logo_height / $scale;
        $from_width     = ($qrcode_width - $logo_qr_width) / 2;
        //重新组合图片并调整大小
        imagecopyresampled($qrcode, $logo, $from_width, $from_width, 0, 0, $logo_qr_width, $logo_qr_height, $logo_width, $logo_height);

        // 是否需要保留图片
        if ($savefile || !$print) {
            imagepng($qrcode, $filename);
        } else {
            @unlink($filename);
        }
        // 是否输出
        if ($print) {
            header("Content-type: image/png");
            imagepng($qrcode);
        }
        @imagedestroy($qrcode);
    } else {
        // 不需要绘制LOGO
        $filename = false;
        if ($savefile) {
            $filepath = DATA_PATH . DS . 'qrcode' . DS . date('Y') . DS . date('md') . DS . date('H');
            if (!is_dir($filepath)) {
                @mkdir($filepath, 0777, true);
            }
            $filename = $filepath . DS . uniqid() . '.png';
        }

        // 保存并输出
        $saveandprint = $print ? true : false;

        // 绘制二维码
        \Library\Qrcode\QRcode::png($content, $filename, $level, $size, $margin, $saveandprint);

    }

    $fileurl = str_replace([DATA_PATH, DS], [SITE_URL . '/data', '/'], $filename);

    return $fileurl;

}
/**
 * 生成二维码图片访问链接
 * @Author   Martinsun<syh@sunyonghong.com>
 * @DateTime 2018-05-26
 * @param    string    $content              二维码内容
 * @param    integer   $config[size]         二维码绘制点大小 建议 1-10之间,默认3
 * @param    boolean   $config[logo]         是否绘制LOGO,默认false
 * @param    boolean   $config[print]        是否显示二维码,默认true
 * @param    boolean   $config[savefile]     是否将绘制的二维码保存,如果不显示,将强制保存图片,默认false
 * @param    string    $config[level]        容错率 可以是 L M Q H,默认L
 * @param    integer   $config[margin]       生成二维码的空白区域大小,默认4
 * @return   filename 如果不显示图片,将返回图片的保存路径
 */
function qrcode_src($content, $config = [])
{
    $_config = [
        'content' => filter_var($content, FILTER_VALIDATE_URL) ? urlencode($content) : $content,
        'print'   => true,
    ];
    $config = array_merge($config, $_config);
    return U("basic/Qrcode/index", ['config' => $config]);
}

/**
 * 获取二维码html图片嵌套代码
 * @Author   Martinsun<syh@sunyonghong.com>
 * @DateTime 2018-05-26
 * @param    string    $id     验证码ID标识
 * @param    array     $config 验证码配置
 * @return   string
 */
function qrcode_img($content = "", $config = [])
{
    return '<img src="' . qrcode_src($content, $config) . '" alt="qrcode" />';
}

/**
 * 课时二维码
 * @Author   亓官雨树<lucky.max@foxmail.com>
 * @DateTime 2018-12-19
 * @param    string    $Content     转码内容
 * @param    string    $video_data  唯一标识
 * @return   string
 */
function qrcode_img_new($content = "", $video_data)
{
    is_dir('./data/QRcode') OR mkdir('./data/QRcode');
    \Library\Qrcode\QRcode::png( $content, './data/QRcode/' . $video_data . '.png', 'L', 3, 2);
    return '<img src="/data/QRcode/' . $video_data . '.png">';
}

/**
 * 课时二维码URL
 * @Author   亓官雨树<lucky.max@foxmail.com>
 * @DateTime 2018-12-19
 * @param    string    $Content     转码内容
 * @param    string    $video_data  唯一标识
 * @return   string
 */
function qrcode_src_new($content = "", $video_data)
{
    is_dir('./data/QRcode') OR mkdir('./data/QRcode');
    if(!file_exists('./data/QRcode/' . $video_data . '.png')){
        \Library\Qrcode\QRcode::png( $content, './data/QRcode/' . $video_data . '.png', 'L', 3, 2);
    }
    return '/data/QRcode/' . $video_data . '.png';
}

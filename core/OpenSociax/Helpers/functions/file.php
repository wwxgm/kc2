<?php

//获取附件地址 - 兼容云
function getAttachUrl($filename)
{
    //云端
    // $cloud = model('CloudAttach');

    // if ($cloud->isOpen()) {
    //     return $cloud->getFileUrl($filename);
    // }
    //本地
    if (file_exists(UPLOAD_PATH . '/' . $filename)) {
        return UPLOAD_URL . '/' . $filename;
    } else {
        return '';
    }
}

/**文件类函数*/

function getAttachUrlByAttachId($attachid)
{
    if ($attachInfo = model('Attach')->getAttachById($attachid)) {
        return getAttachUrl($attachInfo['save_path'] . $attachInfo['save_name']);
    } else {
        return false;
    }
}

//获取图片信息 - 兼容云
function getImageInfo($file)
{
    $cloud = model('CloudImage');
    if ($cloud->isOpen()) {
        $imageInfo = getimagesize($cloud->getImageUrl($file));
    } else {
        $imageInfo = getimagesize(UPLOAD_PATH . '/' . $file);
    }
    return $imageInfo;
}

/**
 * 获取图片原件
 * @param $attachid
 * @param $width
 * @param $height
 * @return bool|string
 */
function getImageUrlByAttachId($attachid, $width, $height)
{
    if ($attachInfo = model('Attach')->getAttachById($attachid)) {
        if ($width) {
            return getImageUrl($attachInfo['save_path'] . $attachInfo['save_name'], $width, $height, true);
        } else {
            return getImageUrl($attachInfo['save_path'] . $attachInfo['save_name']);
        }
    } else {
        return false;
    }
}

/**
 * 获取活动封面存储地址
 * @param $file_id
 * @param int $width
 * @param int $height
 * @param bool $cut
 * @param bool $replace
 * @return string
 */
function getCover($file_id, $width = 100, $height = 100, $cut = true, $replace = false)
{
    $file_url = cut_auto($file_id, $width, $height);
    $return = cut_fix($file_url, $width, $height, $type = 1, $pos = 5, $start_x = 0, $start_y = 0);
    //获取后台配置的默认图
    $cover_config = model('Xdata')->get('admin_Config:sysConfig')['default_video_cover'];
    if($cover_config){
        $cover_config = getImageUrlByAttachId($cover_config);
    }
    return file_exists(str_replace(SITE_URL, '.', $return))?$return: ($cover_config ?: THEME_PUBLIC_URL . '/images/loading_image.png');
}

//获取图片地址 - 兼容云
function getImageUrl($file, $width = '0', $height = 'auto', $cut = false, $replace = false)
{
    $cloud = model('CloudImage');
    if ($cloud->isOpen()) {
        $imageUrl = $cloud->getImageUrl($file, $width, $height, $cut);
    } else {
        if ($width > 0) {
            $thumbInfo = getThumbImage($file, $width, $height, $cut, $replace);
            $imageUrl  = UPLOAD_URL . '/' . ltrim($thumbInfo['src'], '/');
        } else {
            $imageUrl = UPLOAD_URL . '/' . ltrim($file, '/');
        }
    }
    return $imageUrl;
}

/**
 * 获取缩略图
 * @param unknown_type $filename 原图路劲、url
 * @param unknown_type $width 宽度
 * @param unknown_type $height 高
 * @param unknown_type $cut 是否切割 默认不切割
 * @return string
 */
function getThumbImage($filename, $width = 100, $height = 'auto', $cut = false, $replace = false)
{
    $filename  = str_ireplace(UPLOAD_URL, '', $filename); //将URL转化为本地地址
    $info      = pathinfo($filename);
    $oldFile   = $info['dirname'] . DIRECTORY_SEPARATOR . $info['filename'] . '.' . $info['extension'];
    $thumbFile = $info['dirname'] . DIRECTORY_SEPARATOR . $info['filename'] . '_' . $width . '_' . $height . '.' . $info['extension'];

    $oldFile   = str_replace('\\', '/', $oldFile);
    $thumbFile = str_replace('\\', '/', $thumbFile);

    $filename  = '/' . ltrim($filename, '/');
    $oldFile   = '/' . ltrim($oldFile, '/');
    $thumbFile = '/' . ltrim($thumbFile, '/');

    //原图不存在直接返回
    if (!file_exists(UPLOAD_PATH . $oldFile)) {
        @unlink(UPLOAD_PATH . $thumbFile);
        $info['src']    = $oldFile;
        $info['width']  = intval($width);
        $info['height'] = intval($height);
        return $info;
        //缩图已存在并且 replace替换为false
    } elseif (file_exists(UPLOAD_PATH . $thumbFile) && !$replace) {
        $imageinfo      = getimagesize(UPLOAD_PATH . $thumbFile);
        $info['src']    = $thumbFile;
        $info['width']  = intval($imageinfo[0]);
        $info['height'] = intval($imageinfo[1]);
        return $info;
        //执行缩图操作
    } else {
        $oldimageinfo     = getimagesize(UPLOAD_PATH . $oldFile);
        $old_image_width  = intval($oldimageinfo[0]);
        $old_image_height = intval($oldimageinfo[1]);
        if ($old_image_width <= $width && $old_image_height <= $height) {
            @unlink(UPLOAD_PATH . $thumbFile);
            @copy(UPLOAD_PATH . $oldFile, UPLOAD_PATH . $thumbFile);
            $info['src']    = $thumbFile;
            $info['width']  = $old_image_width;
            $info['height'] = $old_image_height;
            return $info;
        } else {
            //生成缩略图 - 更好的方法
            if ($height == "auto") {
                $height = 0;
            }

            $thumb = Library\Phpthumb\ThumbLib::create(UPLOAD_PATH . $filename);
            if ($cut) {
                $thumb->adaptiveResize($width, $height);
            } else {
                $thumb->resize($width, $height);
            }
            $res = $thumb->save(UPLOAD_PATH . $thumbFile);
            //缩图失败
            if (!$res) {
                $thumbFile = $oldFile;
            }
            $info['width']  = $width;
            $info['height'] = $height;
            $info['src']    = $thumbFile;
            return $info;
        }
    }
}

//等比例缩放裁剪，由宽高的最小值决定，但不精确
function cut_auto($file_id, $width, $height)
{
    $file_info = model('Attach')->where("attach_id=" . $file_id)->find();
    if ($file_info) {
        $backimg      = UPLOAD_PATH . '/' . $file_info['save_path'] . $file_info['save_name'];
        $src_file_url = $file_info['save_path'] . $file_info['save_name'];
    } else {
        $backimg = SITE_URL . '/apps/event/_static/images/zwfm.png';
    }
    $pathinfo = pathinfo($src_file_url);
    $newsfile = $pathinfo['dirname'] . '/' . $pathinfo['filename'] . '_' . $width . '_' . $height . '.' . $pathinfo['extension'];
    if (!file_exists(UPLOAD_PATH . '/' . $newsfile)) {
        list($s_w, $s_h, $exten) = getimagesize($backimg);
        //等比例固定算法
        if( $width && ($width / $s_w) > ($height / $s_h) ){
            $width = ($height / $s_h) * $s_w;
        } else {
            $height = ($width / $s_w) * $s_h;
        }

        $new = imagecreatetruecolor($width, $height); //创建一个真色彩
        //根据得到的扩展名不同不用的GD库函数处理
        if ($exten == 1) {
            $old = imagecreatefromgif($backimg);
        } elseif ($exten == 2) {
            $old = imagecreatefromjpeg($backimg);
        } elseif ($exten == 3) {
            $old = imagecreatefrompng($backimg);
        }
        if ($exten == 3) {
            // $color = imagecolorallocate($new,255,255,255);
            // // imagecolortransparent($new,$color);
            // imagefill($new,0,0,$color);
            //
            imagesavealpha($old, true); //这里很重要 意思是不要丢了$sourePic图像的透明色;
            imagealphablending($new, false); //这里很重要,意思是不合并颜色,直接用$img图像颜色替换,包括透明色;
            imagesavealpha($new, true); //这里很重要,意思是不要丢了$thumb图像的透明色;
        } else {
            //遇到gif背景透明色的处理
            $otcs = imagecolortransparent($old);
            if ($otcs >= 0 && $otcs < imagecolorstotal($old)) {
                $tran    = imagecolorsforindex($old, $otcs);
                $newtran = imagecolorallocate($new, $tran["red"], $tran["green"], $tran["blue"]);
                imagefill($new, 0, 0, $newtran);
                imagecolortransparent($new, $newtran);
            }
        }
        imagecopyresampled($new, $old, 0, 0, 0, 0, $width, $height, $s_w, $s_h);
        //根据得到的扩展名不同不用的GD库函数处理
        if ($exten == 1) {
            imagegif($new, UPLOAD_PATH . '/' . $newsfile);
        } elseif ($exten == 2) {
            imagejpeg($new, UPLOAD_PATH . '/' . $newsfile);
        } elseif ($exten == 3) {
            imagepng($new, UPLOAD_PATH . '/' . $newsfile);
        }
        imagedestroy($new);
        imagedestroy($old);
    }
    return $newsfile;
}

/**
 * 图片裁剪函数，支持指定定点裁剪和方位裁剪两种裁剪模式
 * @param <string>  $src_file       原图片路径
 * @param <int>     $new_width      裁剪后图片宽度（当宽度超过原图片宽度时，去原图片宽度）
 * @param <int>     $new_height     裁剪后图片高度（当宽度超过原图片宽度时，去原图片高度）
 * @param <int>     $type           裁剪方式，1-方位模式裁剪；0-定点模式裁剪。
 * @param <int>     $pos            方位模式裁剪时的起始方位（当选定点模式裁剪时，此参数不起作用）
 *                                      1为顶端居左，2为顶端居中，3为顶端居右；
 *                                      4为中部居左，5为中部居中，6为中部居右；
 *                                      7为底端居左，8为底端居中，9为底端居右；
 * @param <int>     $start_x        起始位置X （当选定方位模式裁剪时，此参数不起作用）
 * @param <int>     $start_y        起始位置Y（当选定方位模式裁剪时，此参数不起作用）
 * @return <string>                 裁剪图片存储路径
 *
 * 此方法只对原来图片进行裁剪，不会等比例缩放
 */

//图片裁剪
function cut_fix($file_url, $new_width, $new_height, $type = 1, $pos = 5, $start_x = 0, $start_y = 0)
{
    $pathinfo = pathinfo($file_url);
    $src_file = UPLOAD_PATH . '/' . $pathinfo['dirname'] . '/' . $pathinfo['filename'] . '.' . $pathinfo['extension'];
    $dst_file = $pathinfo['dirname'] . '/' . $pathinfo['filename'] . '_' . $new_width . '_' . $new_height . '.' . $pathinfo['extension'];
    if (!file_exists(UPLOAD_PATH . '/' . $dst_file)) {
        if ($new_width < 1 || $new_height < 1) {
            return false;
        }
        if (!file_exists($src_file)) {
            return UPLOAD_URL . '/' . $file_url;
        }
        // 图像类型
        list($old_w, $old_h, $img_type) = getimagesize($src_file);
        $support_type                   = array(1, 2, 3);
        if (!in_array($img_type, $support_type, true)) {
            return false;
        }
        /* 载入图像 */
        switch ($img_type) {
            case 1:
                $src_img = imagecreatefromgif($src_file);
                break;
            case 2:
                $src_img = imagecreatefromjpeg($src_file);
                break;
            case 3:
                $src_img = imagecreatefrompng($src_file);
                break;
            default:
                echo "载入图像错误!";
                exit();
        }
        /* 获取源图片的宽度和高度 */
        $src_width  = imagesx($src_img);
        $src_height = imagesy($src_img);
        /* 计算剪切图片的宽度和高度 */
        $mid_width  = ($src_width < $new_width) ? $src_width : $new_width;
        $mid_height = ($src_height < $new_height) ? $src_height : $new_height;
        /* 初始化源图片剪切裁剪的起始位置坐标 */
        switch ($pos * $type) {
            case 1: //1为顶端居左
                $start_x = 0;
                $start_y = 0;
                break;
            case 2: //2为顶端居中
                $start_x = ($src_width - $mid_width) / 2;
                $start_y = 0;
                break;
            case 3: //3为顶端居右
                $start_x = $src_width - $mid_width;
                $start_y = 0;
                break;
            case 4: //4为中部居左
                $start_x = 0;
                $start_y = ($src_height - $mid_height) / 2;
                break;
            case 5: //5为中部居中
                $start_x = ($src_width - $mid_width) / 2;
                $start_y = ($src_height - $mid_height) / 2;
                break;
            case 6: //6为中部居右
                $start_x = $src_width - $mid_width;
                $start_y = ($src_height - $mid_height) / 2;
                break;
            case 7: //7为底端居左
                $start_x = 0;
                $start_y = $src_height - $mid_height;
                break;
            case 8: //8为底端居中
                $start_x = ($src_width - $mid_width) / 2;
                $start_y = $src_height - $mid_height;
                break;
            case 9: //9为底端居右
                $start_x = $src_width - $mid_width;
                $start_y = $src_height - $mid_height;
                break;
            default: //随机
                break;
        }
        // 为剪切图像创建背景画板
        // $mid_img = imagecreatetruecolor($mid_width, $mid_height);
        //拷贝剪切的图像数据到画板，生成剪切图像
        // imagecopy($mid_img, $src_img, 0, 0, $start_x, $start_y, $mid_width, $mid_height);
        // 为裁剪图像创建背景画板
        $new_img = imagecreatetruecolor($new_width, $new_height);

        imagesavealpha($src_img, true); //这里很重要 意思是不要丢了$sourePic图像的透明色;
        imagealphablending($new_img, false); //这里很重要,意思是不合并颜色,直接用$img图像颜色替换,包括透明色;
        imagesavealpha($new_img, true); //这里很重要,意思是不要丢了$thumb图像的透明色;

        //拷贝剪切图像到背景画板，并按比例裁剪
        imagecopyresampled($new_img, $src_img, 0, 0, $start_x, $start_y, $new_width, $new_height, $mid_width, $mid_height);

        /* 按格式保存为图片 */
        switch ($img_type) {
            case 1:
                imagegif($new_img, UPLOAD_PATH . '/' . $dst_file, 100);
                break;
            case 2:
                imagejpeg($new_img, UPLOAD_PATH . '/' . $dst_file, 100);
                break;
            case 3:
                imagepng($new_img, UPLOAD_PATH . '/' . $dst_file, 9);
                break;
            default:
                break;
        }
    }
    return UPLOAD_URL . '/' . $dst_file;
}

/**
 * 图片缩放补全函数
 * 此方法等比例缩放图片，并将图片置于新尺寸中间
 */
function img_fix($file_id, $new_width, $new_height) {
    $file_url = cut_auto($file_id,$new_width, $new_height);
    $pathinfo = pathinfo($file_url);
    $src_file = UPLOAD_PATH . '/' . $file_url;
    $dst_file = $pathinfo['dirname'] . '/' . $pathinfo['filename'] .'_fix.' . $pathinfo['extension'];
    $fix_one  = $pathinfo['dirname'] . '/' . $pathinfo['filename'] .'_fix_one.' . $pathinfo['extension'];

    if ( !file_exists(UPLOAD_PATH . '/' . $dst_file) ) {
        if ($new_width < 1 || $new_height < 1) {
            return false;
        }
        if (!file_exists($src_file)) {
            return UPLOAD_URL . '/' . $file_url;
        }

        // 图像类型
        list($old_w , $old_h , $img_type) = getimagesize($src_file);
        $support_type = array(1, 2, 3);
        if (!in_array($img_type, $support_type, true)) {
            return false;
        }

        $image = imageCreatetruecolor($new_width, $new_height);
        $color = imagecolorallocate($image, 255, 255, 255);
        imagefill($image, 0, 0, $color);

        /* 载入图像 */
        switch ($img_type) {
            case 1 :
                if(!file_exists($fix_one)){
                    imagegif($image, UPLOAD_PATH . '/' . $fix_one);
                }
                $src_one = UPLOAD_PATH . '/' . $fix_one;
                $image_1 = imagecreatefromgif($src_one);
                $image_2 = imagecreatefromgif($src_file);
            case 2 :
                if(!file_exists($fix_one)){
                    imagejpeg($image, UPLOAD_PATH . '/' . $fix_one);
                }
                $src_one = UPLOAD_PATH . '/' . $fix_one;
                $image_1 = imagecreatefromjpeg($src_one);
                $image_2 = imagecreatefromjpeg($src_file);
                break;
            case 3 :
                if(!file_exists($fix_one)){
                    imagepng($image, UPLOAD_PATH . '/' . $fix_one);
                }
                $src_one = UPLOAD_PATH . '/' . $fix_one;
                $image_1 = imagecreatefrompng($src_one);
                $image_2 = imagecreatefrompng($src_file);
                break;
            default:
                echo "载入图像错误!";
                exit();
        }
        
        $x = ($new_width - imagesx($image_2))/2;
        $y = ($new_height - imagesy($image_2))/2;
        imagecopymerge($image_1,$image_2, $x,$y,0,0,imagesx($image_2),imagesy($image_2), 100);

        /* 按格式保存为图片 */
        switch ($img_type) {
            case 1 :
                imagegif($image_1, UPLOAD_PATH . '/' . $dst_file, 100);
                break;
            case 2 :
                imagejpeg($image_1, UPLOAD_PATH . '/' . $dst_file, 100);
                break;
            case 3 :
                imagepng($image_1, UPLOAD_PATH . '/' . $dst_file, 9);
                break;
            default:
                break;
        }
    }
    return UPLOAD_URL . '/' . $dst_file;
}

/*
 * 下载附件
 * name 附件的文件信息
 */
function downloadFile($fileurl, $filepath, $filename = '')
{
    $_file = pathinfo($filepath);
    if (!file_exists($filepath)) {
        header("Content-type: text/html; charset=utf-8");
        echo "File not found!";
        exit;
    } else {
        set_time_limit(0);
        $handle   = fopen($filepath, "rb");
        $filesize = filesize($filepath);
        $filename = $filename ?: $_file['basename'];
        Header("Content-type: application/octet-stream");
        Header("Accept-Ranges: bytes");
        Header("Accept-Length: " . $filesize);
        Header("Content-Disposition: attachment; filename=" . $filename);
        //针对大文件，规定每次读取文件的字节数为4096字节，直接输出数据
        $read_buffer = 4096;
        //总的缓冲的字节数
        $sum_buffer = 0;
        //只要没到文件尾，就一直读取
        while (!feof($handle) && $sum_buffer < $filesize) {
            echo fread($handle, $read_buffer);
            $sum_buffer += $read_buffer;
        }

        //关闭句柄
        fclose($handle);
    }
}

/**
 * 删除文件夹下$n分钟前创建的文件
 * @Author      亓官雨树<lucky.max@foxmail.com>
 * @DateTime    2018-12-05
 * @param       $dir    要处理的目录，物理路径，结尾不加\
 * @param       $n      过期时间，单位为分钟
 */
function delFileByCtime($dir,$n){
    if( is_dir($dir) ){
        if( $dh = opendir($dir) ){
            while ( false !== ($file = readdir($dh)) ){
                if( $file != "." && $file != ".." ){
                    $fullpath = $dir . "/" . $file;
                    if( !is_dir($fullpath) ){
                        $filedate   =   filectime($fullpath);
                        $minutes    =   round( (time()-$filedate)/60 );
                        if( $minutes >$n )
                            unlink($fullpath); //删除文件
                    }
                }
            }
        }
        closedir($dh);
    }
}

/**
 * 将pdf文件转化为多张png图片
 * @Author      亓官雨树<lucky.max@foxmail.com>
 * @createTime  <2019-01-15>
 * @param string $pdf  pdf所在路径 （/www/pdf/abc.pdf pdf所在的绝对路径）
 * @param string $path 新生成图片所在路径 (/www/pngs/)
 * @param intval $width  分辨率 宽度 值越大分辨率越高
 * @param intval $height 分辨率 高度 值越大分辨率越高
 *
 * @return array|bool
 */
function pdf2png($pdf, $path, $width, $height)
{
    if (!extension_loaded('imagick')) {
        return 'imagick is not loaded';
    }
    if (!file_exists($pdf)) {
        return 'pdf is not exist';
    }
    $im = new Imagick();
    $im->setResolution($width, $height);
    $im->setCompressionQuality(100);
    $im->readImage($pdf);
    foreach ($im as $k => $v) {
        $v->setImageFormat('png');
        $fileName = UPLOAD_PATH . '/' . $path . md5($k . time()) . '.png';
        if ($v->writeImage($fileName) == true) {
            $return[] = $fileName;
        }
    }
    return $return;
}
 
/**
 * 将pdf转化为单一png图片
 * @Author      亓官雨树<lucky.max@foxmail.com>
 * @createTime  <2019-01-15>
 * @param string $pdf       pdf所在路径 （/www/pdf/abc.pdf pdf所在的绝对路径）
 * @param string $path      新生成图片所在路径 (/www/pngs/)
 * @param intval $width     分辨率 宽度 值越大分辨率越高
 * @param intval $height    分辨率 高度 值越大分辨率越高
 *
 * @throws Exception
 */
function pdf2png2($pdf, $path, $width, $height)
{
    try {
        $im = new Imagick();
        $im->setCompressionQuality(100);
        $im->setResolution($width, $height);
        $im->readImage($pdf);
 
        $canvas = new Imagick();
        $imgNum = $im->getNumberImages();
        //$canvas->setResolution(120, 120);
        foreach ($im as $k => $sub) {
            $sub->setImageFormat('png');
            //$sub->setResolution(120, 120);
            $sub->stripImage();
            $sub->trimImage(0);
            $width  = $sub->getImageWidth() + 10;
            $height = $sub->getImageHeight() + 10;
            if ($k + 1 == $imgNum) {
                $height += 10;
            } //最后添加10的height
            $canvas->newImage($width, $height, new ImagickPixel('white'));
            $canvas->compositeImage($sub, Imagick::COMPOSITE_DEFAULT, 5, 5);
        }
 
        $canvas->resetIterator();
        $canvas->appendImages(true)->writeImage(UPLOAD_PATH . '/' . $path . microtime(true) . '.png');
    } catch (Exception $e) {
        throw $e;
    }
}

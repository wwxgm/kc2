<?php
namespace Widget\UploadWidget;

use Eduline\Queue;
use Eduline\Widget;
use Library\Http\Http;

/**
 * 文件上传
 * 主要由core.uploadFile完成前端ajaxpost功能
 * 要自定义回调显示则需要自定义回调函数
 * @example {:W('Upload',array('callback'=>'callback','uploadType'=>'file','inputname'=>'inputname','urlquery'=>'a=aaa&b=bb','attachIds'=>'1,2,3,4'))}
 * @author jason
 * @version TS3.0
 */
class UploadWidget extends Widget
{
    private static $rand = 1;

    /**
     * @param string callback 上传之后的回调函数，不自定义就不要传递此参数
     * @param string uploadType 上传类型，分file和image
     * @param string inputname 上传组件的name
     * @param string urlquery 需要存储在附件表的一些信息，暂时可能用到的不多
     * @param mixed attachIds 已有附件ID，可以为空
     */
    public function render($data)
    {
        $var               = array();
        $var['callback']   = "''";
        $var['uploadType'] = 'file';
        $var['inputname']  = 'attach';
        $var['attachIds']  = '';
        $var['inForm']     = 1;
        $var['limit']      = empty($data['limit']) ? 0 : intval($data['limit']);
        if (isset($data['attach_type'])) {
            $data['uploadType'] = $data['attach_type'];
        }
        is_array($data) && $var = array_merge($var, $data);
        $uploadType             = in_array($var['uploadType'], array('image', 'file', 'cloudimage', 'cloudfile')) ? t($var['uploadType']) : 'file';
        $uploadTemplate         = $uploadType . 'upload.html';

        if (!empty($var['attachIds'])) {
            !is_array($var['attachIds']) && $var['attachIds'] = explode(',', $var['attachIds']);

            $attachInfo = model('Attach')->getAttachByIds($var['attachIds']);
            foreach ($attachInfo as $v) {
                if ($var['uploadType'] == 'image') {
                    $v['src'] = getImageUrl($v['save_path'] . $v['save_name'], 100, 100, true);
                }
                $v['extension']      = strtolower($v['extension']);
                $var['attachInfo'][] = $v;
            }

            $var['attachIds'] = implode('|', $var['attachIds']);

        }

        //渲染模版
        $content = $this->renderFile(dirname(__FILE__) . "/" . $uploadTemplate, $var);

        unset($var, $data);

        //输出数据
        return $content;
    }

    /**
     * 附件上传
     * @return array 上传的附件的信息
     */
    public function save()
    {
        $data['attach_type'] = t($_REQUEST['attach_type']);
        $data['upload_type'] = $_REQUEST['upload_type'] ? t($_REQUEST['upload_type']) : 'file';

        $thumb  = intval($_REQUEST['thumb']);
        $width  = intval($_REQUEST['width']);
        $height = intval($_REQUEST['height']);
        $cut    = intval($_REQUEST['cut']);

        //Addons::hook('widget_upload_before_save', &$data);

        $option['attach_type'] = $data['attach_type'];
        if (isset($_REQUEST["chunk"]) && isset($_REQUEST["chunks"])) {
            $option['chunk']  = intval($_REQUEST["chunk"]);
            $option['chunks'] = intval($_REQUEST["chunks"]);
        }
        $info = model('Attach')->upload($data, $option);
        //Addons::hook('widget_upload_after_save', &$info);

        if ($info['status']) {
            $data = $info['info'][0];
            if ($thumb == 1) {
                $data['src'] = getImageUrl($data['save_path'] . $data['save_name'], $width, $height, $cut);
            } else {
                $data['src'] = $data['save_path'] . $data['save_name'];
            }

            $data['extension'] = strtolower($data['extension']);
            $data['input_id']  = t($_REQUEST['input_id']);
            $return            = array('status' => 1, 'data' => $data);
        } else {
            $return = array('status' => 0, 'data' => $info['info']);
        }
        echo json_encode($return);exit();
    }

    /**
     * 编辑器图片上传
     * @return array 上传图片的路径及错误信息
     */
    public function saveEditorImg()
    {
        $data['attach_type'] = 'editor_img';
        $data['upload_type'] = 'image'; //使用又拍云时，必须指定类型为image
        $info                = model('Attach')->upload($data);
        if ($info['status']) {
            $data        = $info['info'][0];
            $data['src'] = getImageUrl($data['save_path'] . $data['save_name']);
            $return      = array('error' => 0, 'url' => $data['src']);
        } else {
            $return = array('error' => 1, 'message' => $info['info']);
        }
        echo json_encode($return);exit();
    }

    /**
     * 编辑器文件上传
     * @return array 上传文件的信息
     */
    public function saveEditorFile()
    {
        $data['attach_type'] = 'editor_file';
        $data['upload_type'] = 'file'; //使用又拍云时，必须指定类型为file
        $info                = model('Attach')->upload($data);
        if ($info['status']) {
            $data              = $info['info'][0];
            $data['src']       = getImageUrl($data['save_path'] . $data['save_name'], 100, 100, true);
            $data['extension'] = strtolower($data['extension']);
            $return            = array('status' => 1, 'data' => $data);
        } else {
            $return = array('status' => 0, 'data' => $info['info']);
        }
        echo json_encode($return);exit();
    }

    /**
     * 附件下载
     */
    public function down()
    {

        $aid = intval($_GET['attach_id']);

        $attach = model('Attach')->getAttachById($aid);

        if (!$attach) {
            die('附件不存在');
        }

        $filename = $attach['save_path'] . $attach['save_name'];
        $realname = auto_charset($attach['name'], "UTF-8", 'GBK//IGNORE');
        //从云端下载
        $cloud = model('CloudAttach');
        if ($cloud->isOpen()) {
            $url = $cloud->getFileUrl($filename);
            redirect($url);
            //$content = $cloud->getFileContent($filename); //读文件下载
            //Http::download('', $realname, $content);
            //从本地下载
        } else {
            if (file_exists(UPLOAD_PATH . '/' . $filename)) {
                Http::download(UPLOAD_PATH . '/' . $filename, $realname);
            } else {
                echo '附件不存在';
            }
        }
    }

    /**
     * 删除上传的附件
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-06-11
     * @return   [type]                         [description]
     */
    public function remove()
    {
        $count = model('Attach')->deleteAttach($_POST['attach_id'], true);
        if ($count > 0) {
            $this->exitJson(['count' => $count], 1);
        } else {
            $this->exitJson([], 0, '删除失败');
        }
    }

    /**
     * 附件上传
     * @return array 上传的附件的信息
     */
    public function uploadToLocal()
    {
        switch ($_POST['status']) {
            case 'chunkCheck':
                // 检测切片是否已经上传
                $savePath   = UPLOAD_PATH . DS . 'filechunks' . DS;
                $chunk_file = $savePath . $_POST["name"] . '_' . $_POST['chunkIndex'] . '.part';
                if (file_exists($chunk_file) && filesize($chunk_file) == $_POST['size']) {
                    $return = ['status' => 1, 'data' => ['exist' => 1]];
                } else {
                    $return = ['status' => 1, 'data' => ['exist' => 0]];
                }
                break;
            case 'chunksMerge':
                if ($_POST['chunks'] <= 1) {
                    // 获取文件信息
                    $data   = model('Attach')->where(['hash' => $_POST['name']])->order('attach_id DESC')->find();
                    $return = ['status' => 1, 'data' => $data];
                } else {
                    // 切片合并
                    $system_default = model('Xdata')->get('admin_Config:attach');
                    $savename       = uniqid() . '.' . strtolower($_POST['ext']);
                    $save_path      = date($system_default['attach_path_rule']);
                    $savepath       = UPLOAD_PATH . DS . $save_path;
                    $outfile        = $savepath . $savename;
                    if (!is_dir(dirname($outfile))) {
                        @mkdir(dirname($outfile), 0777, true);
                    }
                    // 合并操作
                    if (!$out = @fopen($outfile, "w+")) {
                        return parent::exitJson([], 0, '合并分片文件失败');
                        // return ['status' => 0, 'message' => '合并分片文件失败'];
                    }
                    if (flock($out, LOCK_EX)) {
                        for ($index = 0; $index < $_POST['chunks']; $index++) {
                            $f = iconv('UTF-8', 'GB2312', UPLOAD_PATH . DS . 'filechunks' . DS . "{$_POST['name']}_{$index}.part");
                            if (!$in = @fopen($f, "r+")) {
                                break;
                            }
                            while ($buff = fread($in, 4096)) {
                                fwrite($out, $buff);
                            }
                            @fclose($in);
                            @unlink($f);
                        }
                        flock($out, LOCK_UN);
                    }
                    @fclose($out);
                    // 储存数据库文件
                    $info['name']      = t($_POST['original_name']);
                    $info['savepath']  = $save_path;
                    $info['savename']  = $savename;
                    $info['hash']      = $_POST['name'];
                    $info['type']      = $_POST['type'];
                    $info['size']      = $_POST['size'];
                    $info['extension'] = strtolower($_POST['ext']);
                    $data              = model('Attach')->saveInfo([$info], ['save_to_db' => true, 'custom_path' => $save_path]);
                    $data              = $data[0];
                    // 如果是PDF,并且未启用转码 直接上传
                    $input_file = UPLOAD_PATH . DS . $data['save_path'] . $data['save_name'];
                    // 推送到任务队列
                    $this->pushToJob($_POST['type'],strtolower($_POST['ext']),$input_file,$data);
                    $return = ['status' => 1, 'data' => $data];
                }
                break;
            default:
                $data['upload_type']   = stripos($_POST['type'], 'image') !== false ? 'image' : 'file';
                $option['attach_type'] = null;
                $return                = model('Attach')->upload($data, $_POST);
                if ($_POST['isChunked'] === 'false') {
                    // 文件小于4M,不会切片上传
                    $extension  = strtolower(substr(strrchr($_POST['name'], '.'), 1));
                    $data       = $return['info'][0];
                    $input_file = UPLOAD_PATH . DS . $data['save_path'] . $data['save_name'];

                    // 推送到任务队列
                    $this->pushToJob($_POST['type'],$extension,$input_file,$data);
                }
                $return = ['status' => 1, 'data' => $data];
                break;
        }

        if ($return['status']) {
            parent::exitJson($return['data']);
        } else {
            parent::exitJson([], 0, $return['message']);
        }
    }

    /**
     * 推送到任务队列方法
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-04-25
     * @param    string      $type       文件mime类型
     * @param    string      $extension  文件后缀名
     * @param    string      $input_file 输入文件路径,即当前上传的文件
     * @param    array       $data       上传完成,保存成功后的附件数据
     */
    protected function pushToJob($type,$extension,$input_file,$data){
        // 上传配置
        $uploadConfig = model('Xdata')->get('classroom_AdminConfig:basic');
        // 是否启用了转码
        if ($uploadConfig['segment_open'] == 1){
            if(stripos($type, 'video') !== false || in_array(strtolower($extension),['avi','mp4','wmv','mov','mkv','flv','f4v','m4v','rmvb','3gp','rm','ts','dat','mts','vob','mpeg'])){
                // 启用切片 + 视频,则进行切片处理
                $this->doVideoJob($input_file, $data['attach_id']);
                return true;
            }elseif(stripos($type, 'audio') !== false || in_array(strtolower($extension),['mp3','wav','acc','asf'])){
                // 如果上传的是音频,不做转码处理,直接加入上传队列
                Queue::push('Job\upload\Audio', ['key' => $data['attach_id'],'file' => $input_file,'out_file'=>$input_file,'ext' => $extension], 'upload');
                return true;
            }
        }

        // 百度DOC配置
        $baidudocConfig = model('Xdata')->get('classroom_AdminConfig:baidudoc');
        // 文档处理
        if($baidudocConfig['open'] == 1){
            // 开启了百度转码
            if(in_array($extension, ['doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'vsd', 'pot', 'pps', 'rtf', 'wps', 'et', 'dps', 'pdf', 'txt', 'epub'])){
                // 所有文档文件,调用百度DOC服务
                Queue::push('Job\office\ToBaiduDoc', ['key' => $data['attach_id'],'file' => $input_file,'ext' => $extension], 'video');
                return true;
            }
        }elseif ($extension == 'pdf' && $baidudocConfig['open'] == 0) {
            // 关闭了百度转码,并且类型为pdf,可以直接处理上传
            Queue::push('Job\upload\Office', ['key' => $data['attach_id'],'file' => $input_file,'ext' => $extension], 'upload');
            return true;
            
        }

        // 未启用转码,任何文件都直接上传
        Queue::push('Job\upload\File', ['key' => $data['attach_id'], 'file' => $input_file, 'ext' => $extension], 'upload');
        return true;
    }

    /**
     * 处理视频队列任务
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2018-08-02
     * @param    string                         $input_file [description]
     * @param    string                         $attach_id  [description]
     * @return   [type]                                     [description]
     */
    public function doVideoJob($input_file = '', $attach_id = 0)
    {
        // 检测是否为mp4文件
        $extension = strtolower(substr(strrchr($input_file, '.'), 1));
        if (strtolower($extension) != 'mp4') {
            $new_outfile = str_replace('.' . $extension, '.mp4', $input_file);
            // 首先转成mp4
            $fpos = 'ffmpeg -i ' . $input_file . ' -y -c:v h264 -c:a copy ' . $new_outfile;
            $fpos = str_replace('\\', '/', $fpos);
            // 加入队列任务
            Queue::push('Job\video\ToMp4', ['key' => $attach_id, 'website' => SITE_URL, 'file' => $input_file, 'out_file' => $new_outfile, 'ext' => 'mp4', 'fpos' => $fpos], 'video');
        } else {
            // 转为Ts文件
            $new_outfile = str_replace('.' . $extension, '.ts', $input_file);
            // $fpos        = 'ffmpeg -y -i ' . $input_file . ' -vcodec copy -acodec copy -vbsf h264_mp4toannexb ' . $new_outfile;
            $fpos        = 'ffmpeg -y -i ' . $input_file . ' -c:v h264 -c:a copy ' . $new_outfile;
            $fpos        = str_replace('\\', '/', $fpos);
            // 加入队列任务
            Queue::push('Job\video\ToTs', ['key' => $attach_id, 'website' => SITE_URL, 'file' => $input_file, 'out_file' => $new_outfile, 'ext' => 'ts', 'fpos' => $fpos], 'video', 1);
        }
    }
}

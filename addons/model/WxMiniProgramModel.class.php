<?php
namespace Model;

use Eduline\Model;

/**
 * 小程序模型
 * @author 亓官雨树 <lucky.max@foxmail.com>
 */
class WxMiniProgramModel extends Model
{
	private $mini_program;
	private $IllegalAesKey;		// sessionKey非法
	private $IllegalIv;			// iv非法
	private $DecodeBase64Error;	// base64解密失败

	protected $appid;
	protected $secret;
	protected $key;
	protected $mch_id;

	public function __construct()
	{
		parent::__construct();

		$this->mini_program 		= model('Xdata')->get('admin_Config:miniProgram');
		$this->$IllegalAesKey 		= ['code'=>401, 'msg'=>'sessionKey非法'];
		$this->$IllegalIv 			= ['code'=>402, 'msg'=>'iv非法'];
		$this->$DecodeBase64Error   = ['code'=>403, 'msg'=>'base64解密失败'];

		$this->appid 	= $this->mini_program['app_id'];	//	小程序APPID
		$this->secret 	= $this->mini_program['secret'];	//	密钥k
		$this->mch_id 	= $this->mini_program['mch_id'];	//  商户号
		$this->key 		= $this->mini_program['key'];		//	key为商户平台设置的密钥key

	}

	/**
	 * 检验数据的真实性，并且获取解密后的明文.
	 * @param $encryptedData string 加密的用户数据
	 * @param $iv 			 string 与用户数据一同返回的初始向量
	 * @param $sessionKey 	 string 
	 * @return 成功返回1，使用$data解密数据，失败返回对应的错误码
	 */
	public function decryptData( $encryptedData, $iv, $sessionKey, &$data)
	{
		if (strlen($sessionKey) != 24) {
			return $this->IllegalAesKey;
		}
		if (strlen($iv) != 24) {
			return $this->IllegalIv;
		}

		$aesIV		= base64_decode($iv);
		$aesCipher	= base64_decode($encryptedData);
		$aesKey 	= base64_decode($sessionKey);
		$result		= openssl_decrypt( $aesCipher, "AES-128-CBC", $aesKey, 1, $aesIV);

		$dataObj 	= json_decode( $result );
		if( $dataObj  == NULL || $dataObj->watermark->appid != $this->appid )
		{
			return $this->DecodeBase64Error;
		}
		$data = $result;
		return 1;
	}

	//	统一下单接口
	public function unifiedOrder( $openid, $out_trade_no, $total_fee, $body, $attach)
	{
	    $url = 'https://api.mch.weixin.qq.com/pay/unifiedorder';
        $parameters = array(
            'appid' 		=> $this->appid, 			//	小程序ID
            'mch_id' 		=> $this->mch_id, 			//	商户号
            'nonce_str'     => $this->createNoncestr(), //  随机字符串
            'body' 			=> $body, 					//	商品描述
            'out_trade_no'	=> $out_trade_no,			// 	订单号
            'attach' 		=> $attach,					//	附加参数
            'total_fee' 	=> $total_fee*100, 			//	总金额 单位 分
            'openid' 		=> $openid, 				//	用户openid
            'trade_type' 	=> 'JSAPI',					//	交易类型
            'spbill_create_ip' => getIp(), 				//	终端IP	$_SERVER['REMOTE_ADDR']
            'notify_url' 	=> str_replace('https', 'http', SITE_URL) . '/xcxwxpay_sunu.html', //异步接收微信支付结果通知的回调地址，通知url必须为外网可访问的url，不能携带参数。
        );
        //统一下单签名
        $parameters['sign'] = $this->getSign($parameters);
        $xmlData 			= $this->arrayToXml($parameters);
        $unifiedOrder 		= $this->xmlToArray($this->postXmlCurl($xmlData, $url, 60));
        return $unifiedOrder;
	}

	private static function postXmlCurl($xml, $url, $second = 30) 
    {
        $ch = curl_init();
        //设置超时
        curl_setopt($ch, CURLOPT_TIMEOUT, $second);
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE); //严格校验
        //设置header
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        //要求结果为字符串且输出到屏幕上
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        //post提交方式
        curl_setopt($ch, CURLOPT_POST, TRUE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $xml);
 
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 20);
        curl_setopt($ch, CURLOPT_TIMEOUT, 40);
        set_time_limit(0);
 
        //运行curl
        $data = curl_exec($ch);
        //返回结果
        if ($data) {
            curl_close($ch);
            return $data;
        } else {
            $error = curl_errno($ch);
            curl_close($ch);
            throw new WxPayException("curl出错，错误码:$error");
        }
    }
    //	数组转换成xml
    public function arrayToXml($arr) {
        $xml = "<root>";
        foreach ($arr as $key => $val) {
            if (is_array($val)) {
                $xml .= "<" . $key . ">" . arrayToXml($val) . "</" . $key . ">";
            } else {
                $xml .= "<" . $key . ">" . $val . "</" . $key . ">";
            }
        }
        $xml .= "</root>";
        return $xml;
    }
    //xml转换成数组
    public function xmlToArray($xml) {
        //禁止引用外部xml实体
        libxml_disable_entity_loader(true);
        $xmlstring = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA);
        $val = json_decode(json_encode($xmlstring), true);
        return $val;
    }
    //	产生随机字符串，不长于32位
    public function createNoncestr($length = 32) {
        $chars = "abcdefghijklmnopqrstuvwxyz0123456789";
        $str = "";
        for ($i = 0; $i < $length; $i++) {
            $str .= substr($chars, mt_rand(0, strlen($chars) - 1), 1);
        }
        return $str;
    }
    //	生成签名
    public function getSign($Obj) {
        foreach ($Obj as $k => $v) {
            $v != '' && $Parameters[$k] = $v;
        }
        //签名步骤一：按字典序排序参数
        ksort($Parameters);
        $String = $this->formatBizQueryParaMap($Parameters, false);
        //签名步骤二：在string后加入KEY
        $String = $String . "&key=" . $this->key;
        //签名步骤三：MD5加密
        $String = md5($String);
        //签名步骤四：所有字符转为大写
        $result_ = strtoupper($String);
        return $result_;
    }
    //	格式化参数，签名过程需要使用
    private function formatBizQueryParaMap($paraMap, $urlencode) {
        $buff = "";
        ksort($paraMap);
        foreach ($paraMap as $k => $v) {
            if ($urlencode) {
                $v = urlencode($v);
            }
            $buff .= $k . "=" . $v . "&";
        }
        $reqPar;
        if (strlen($buff) > 0) {
            $reqPar = substr($buff, 0, strlen($buff) - 1);
        }
        return $reqPar;
    }
    
}
<?php
namespace Library\BaiduDoc\services;

use BaiduBce\Services\Bos\BosClient;
use GuzzleHttp\Client;
use Library\BaiduDoc\utils\DateUtil;
use Library\BaiduDoc\utils\HttpUtil;

class DocService
{
    protected $config;
    protected $host = 'doc.bj.baidubce.com';
    protected $timestamp;
    protected $expirationInSeconds = 60;

    public function __construct()
    {
        HttpUtil::__init();
        // date_default_timezone_get('');
        $this->timestamp = new \DateTime();
        // 加载配置
        $this->config = model('Xdata')->get('classroom_AdminConfig:baidudoc');
    }

    /**
     * 注册文档
     * @return array|\Psr\Http\Message\StreamInterface
     */
    public function register()
    {
        // >> first: get authorization
        $method        = 'POST';
        $uri           = '/v2/document';
        $params        = ['register' => ''];
        $now           = $this->timestamp->setTimezone(DateUtil::$UTC_TIMEZONE);
        $date          = DateUtil::formatAlternateIso8601Date($now);
        $authorization = $this->getAuthorization($method, $this->host, $uri, $params, $date, $this->expirationInSeconds);

        // >> second: create header and body information for http request
        $url  = "https://{$this->host}{$uri}?register";
        $head = [
            "Content-Type"  => "application/json",
            "Authorization" => $authorization,
            "x-bce-date"    => $date,
        ];
        $body = [
            'title'  => time(),
            'format' => 'doc',
        ];
        $client   = new Client();
        $response = $client->request($method, $url, [
            'body'    => json_encode($body),
            'headers' => $head,
        ]);
        $body = $response->getBody()->getContents();
        return $body;

    }

    /**
     * 从储存空间里发布
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-04-22
     * @return   [type]                         [description]
     */
    public function registerWithBos($data)
    {
        $method        = 'POST';
        $uri           = '/v2/document';
        $params        = ['source' => 'bos'];
        $now           = $this->timestamp->setTimezone(DateUtil::$UTC_TIMEZONE);
        $date          = DateUtil::formatAlternateIso8601Date($now);
        $authorization = $this->getAuthorization($method, $this->host, $uri, $params, $date, $this->expirationInSeconds);

        // >> second: create header and body information for http request
        $url  = "https://{$this->host}{$uri}?source=bos";
        $head = [
            "Content-Type"  => "application/json",
            "Authorization" => $authorization,
            "x-bce-date"    => $date,
        ];
        $filepath = $data['file'];
        $body     = [
            'bucket'       => $this->config['bucket'],
            'object'       => $data['ext'] . '/' . basename($filepath),
            'title'        => basename($filepath),
            'format'       => $data['ext'],
            'access'       => 'PRIVATE',
        ];
        $client   = new Client();
        $response = $client->request($method, $url, [
            'body'    => json_encode($body),
            'headers' => $head,
        ]);
        $body = $response->getBody()->getContents();
        return json_decode($body,true);
    }

    /**
     * 上传文件到储存空间
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-04-22
     * @return   [type]                         [description]
     */
    public function upload($data)
    {
        $filepath = $data['file'];
        if (!is_file($filepath)) {
            return false;
        }
        $config = [
            'credentials' => [
                'accessKeyId'     => $this->config['ak'],
                'secretAccessKey' => $this->config['sk'],
            ],
            'endpoint'    => 'bj.bcebos.com',
        ];
        $client     = new BosClient($config);
        $uploadpath = $data['ext'] . '/' . basename($filepath);

        return $client->putObjectFromFile($this->config['bucket'], $uploadpath, $filepath);
    }

    /**
     * 获取文档信息
     * @Author   Martinsun<syh@sunyonghong.com>
     * @DateTime 2019-04-23
     * @return   [type]                         [description]
     */
    public function get($documentId)
    {
        $method        = 'GET';
        $uri           = '/v2/document/'.$documentId;
        $params        = ['https' => 'true'];
        $now           = $this->timestamp->setTimezone(DateUtil::$UTC_TIMEZONE);
        $date          = DateUtil::formatAlternateIso8601Date($now);
        $authorization = $this->getAuthorization($method, $this->host, $uri, $params, $date, $this->expirationInSeconds);

        // >> second: create header and body information for http request
        $url  = "https://{$this->host}{$uri}?https=true";
        $head = [
            "Content-Type"  => "application/json",
            "Authorization" => $authorization,
            "x-bce-date"    => $date,
        ];
        $client   = new Client();
        $response = $client->request($method, $url, [
            'headers' => $head,
        ]);
        $body = $response->getBody()->getContents();
        return json_decode($body,true);
    }

    /**
     * 阅读文档
     * @return array|\Psr\Http\Message\StreamInterface
     */
    public function read($documentId)
    {
        // >> first: get authorization
        $method                    = 'GET';
        $uri                       = '/v2/document/' . $documentId;
        $params                    = ['read' => ''];
        $this->expirationInSeconds = 3600;
        $now           = $this->timestamp->setTimezone(DateUtil::$UTC_TIMEZONE);
        $date          = DateUtil::formatAlternateIso8601Date($now);
        $authorization             = $this->getAuthorization($method, $this->host, $uri, $params, $date, $this->expirationInSeconds);

        // >> second: create header and body information for http request

        $url     = "http://{$this->host}{$uri}?read";
        $head    = [
            "Content-Type"  => "application/json",
            "Authorization" => $authorization,
            "x-bce-date"    => $date,
        ];
        $client   = new Client();
        $response = $client->request($method, $url, [
            'headers' => $head,
        ]);
        $body = $response->getBody()->getContents();
        return json_decode($body,true);
    }

        /**
     * 阅读文档
     * @return array|\Psr\Http\Message\StreamInterface
     */
    public function createNotify($documentId)
    {
        // >> first: get authorization
        $method                    = 'GET';
        $uri                       = '/v2/notification';
        $params                    = [];
        $now           = $this->timestamp->setTimezone(DateUtil::$UTC_TIMEZONE);
        $date          = DateUtil::formatAlternateIso8601Date($now);
        $authorization             = $this->getAuthorization($method, $this->host, $uri, $params, $date, $this->expirationInSeconds);

        // >> second: create header and body information for http request

        $url     = "http://{$this->host}{$uri}";
        $head    = [
            "Content-Type"  => "application/json",
            "Authorization" => $authorization,
            "x-bce-date"    => $date,
        ];
        $client   = new Client();
        $response = $client->request($method, $url, [
            'body'=>json_encode([
                'name'=>'eduline_t_doc'
            ]),
            'headers' => $head,
        ]);
        $body = $response->getBody()->getContents();
        return json_decode($body,true);
    }

    // 获取认证字符串
    protected function getAuthorization($method, $host, $uri, $params, $date, $expirationInSeconds)
    {
        $authStringPrefix = "bce-auth-v1/{$this->config['ak']}/{$date}/{$expirationInSeconds}";
        $signingKey       = hash_hmac('SHA256', $authStringPrefix, $this->config['sk']);
        $canonicalHeader1 = "host;x-bce-date";
        $canonicalHeader2 = "host:{$host}\n" . "x-bce-date:" . urlencode($date);
        $httpUtil         = new HttpUtil();
        $canonicalString  = $httpUtil->getCanonicalQueryString($params);
        $canonicalUri     = $httpUtil->getCanonicalURIPath($uri);
        $method           = strtoupper($method);
        $canonicalRequest = "{$method}\n{$canonicalUri}\n{$canonicalString}\n{$canonicalHeader2}";
        $signature        = hash_hmac('SHA256', $canonicalRequest, $signingKey);
        $authorization    = "bce-auth-v1/{$this->config['ak']}/{$date}/{$expirationInSeconds}/{$canonicalHeader1}/{$signature}";
        return $authorization;
    }
}

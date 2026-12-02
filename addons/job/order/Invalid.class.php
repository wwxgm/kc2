<?php
namespace Job\order;

class Invalid
{
    /**]
     *运行服务，系统服务自动运行
     * 订单处理-失效订单
     */
    public function fire()
    {
        $map['term']       = ['neq', '0'];
        $map['pay_status'] = 3;
        $map['time_limit'] = ['elt', time()];

        M('zy_order_course')->where($map)->save(['pay_status' => 7]);
        M('zy_order_live')->where($map)->save(['pay_status' => 7]);
    }
}

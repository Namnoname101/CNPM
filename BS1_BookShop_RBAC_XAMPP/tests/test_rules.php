<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app.php';
$tests=[
 ['Admin chỉ có hai nhóm quyền',role_caps('admin')===['users.manage','roles.manage']],
 ['Admin không có quyền quản lý sách',!in_array('catalog.manage',role_caps('admin'),true)],
 ['Admin không có quyền thống kê',!in_array('reports.view',role_caps('admin'),true)],
 ['Manager được quyền thống kê',in_array('reports.view',role_caps('manager'),true)],
 ['Manager phân công đơn',in_array('orders.assign',role_caps('manager'),true)],
 ['Employee không sửa sách',!in_array('catalog.manage',role_caps('employee'),true)],
 ['Employee không quản lý user',!in_array('users.manage',role_caps('employee'),true)],
 ['Customer không xem tất cả đơn',!in_array('orders.view_all',role_caps('customer'),true)],
 ['Customer đặt hàng',in_array('orders.place',role_caps('customer'),true)],
 ['Đơn chờ -> xác nhận',allowed_transition('placed','confirmed')],
 ['Đơn chờ không thể giao thẳng',!allowed_transition('placed','shipped')],
 ['Đã giao không thể sửa trạng thái',!allowed_transition('delivered','packing')],
 ['Không cho Customer đổi trạng thái',!allowed_transition('placed','confirmed',true)],
 ['SĐT 10 số VN',normalize_phone('0912345678')==='0912345678'],
 ['SĐT +84',normalize_phone('+84912345678')==='0912345678'],
 ['SĐT sai bị từ chối',normalize_phone('123')===null],
];$failed=0;foreach($tests as [$name,$pass]){echo ($pass?'PASS':'FAIL').': '.$name.PHP_EOL;if(!$pass)$failed++;}
echo count($tests)-$failed.'/'.count($tests).' PASS'.PHP_EOL;exit($failed?1:0);

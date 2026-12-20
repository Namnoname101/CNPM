<?php
require_once __DIR__.'/app.php';$u=require_login();only_post();$role=post_string('role',30);
if(!in_array($role,role_memberships((int)$u['id']),true)){http_response_code(403);exit('Bạn không có vai trò yêu cầu.');}
$_SESSION['active_role']=$role;session_regenerate_id(true);flash('success','Đang sử dụng vai trò '.ucfirst($role));redirect('dashboard.php');

<?php
require_once __DIR__.'/app.php';$u=require_permission('catalog.manage');only_post();
$id=value_int($_POST['id']??null);$title=post_string('title',180);$author=post_string('author',150);$publisher=post_string('publisher',160);
$description=post_string('description',1500);$price=amount($_POST['price']??null);$category=value_int($_POST['category_id']??null);$active=isset($_POST['is_active'])?1:0;
if($title===''||$author===''||$price===null){flash('error','Thiếu tên sách, tác giả hoặc giá bán hợp lệ.');redirect('book_form.php'.($id?'?id='.$id:''));}
if($category){$st=db()->prepare('SELECT COUNT(*) FROM categories WHERE id=?');$st->execute([$category]);if(!$st->fetchColumn()){flash('error','Thể loại không tồn tại.');redirect('books.php');}}
$cover=null;$upload=$_FILES['cover']??null;
if(is_array($upload)&&($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
 if(($upload['error']??1)!==UPLOAD_ERR_OK||(int)($upload['size']??0)>2097152||(int)($upload['size']??0)<1){flash('error','Ảnh bìa quá 2 MB hoặc lỗi upload.');redirect('book_form.php'.($id?'?id='.$id:''));}
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);$extension=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
 if(!$extension||!@getimagesize($upload['tmp_name'])){flash('error','Chỉ nhận JPG/PNG/WEBP hợp lệ.');redirect('book_form.php'.($id?'?id='.$id:''));}
 $dir=__DIR__.'/uploads';if(!is_dir($dir))mkdir($dir,0755,true);$cover='uploads/'.bin2hex(random_bytes(16)).'.'.$extension;
 if(!move_uploaded_file($upload['tmp_name'],__DIR__.'/'.$cover)){flash('error','Không lưu được ảnh bìa.');redirect('book_form.php'.($id?'?id='.$id:''));}
}
$previousCover = null;
try{
 db()->beginTransaction();
 if($id){
  $st=db()->prepare('SELECT cover_path FROM books WHERE id=? FOR UPDATE');$st->execute([$id]);$previous=$st->fetch();
  if(!$previous)throw new DomainException('Sách không tồn tại.');
  $previousCover=$previous['cover_path'];
  db()->prepare('UPDATE books SET title=?,author=?,publisher=?,description=?,price=?,category_id=?,is_active=? WHERE id=?')->execute([$title,$author,$publisher,$description,$price,$category,$active,$id]);
 }else{
  $stock=value_int($_POST['stock']??null,0,1000000);if($stock===null)throw new DomainException('Số lượng ban đầu không hợp lệ.');if($stock>0&&!can('inventory.adjust'))throw new DomainException('Vai trò chưa được cấp quyền nhập kho ban đầu.');
  db()->prepare('INSERT INTO books(category_id,title,author,publisher,description,price,stock,is_active) VALUES(?,?,?,?,?,?,?,?)')->execute([$category,$title,$author,$publisher,$description,$price,$stock,$active]);
  $id=(int)db()->lastInsertId();if($stock>0)log_stock($id,$stock,(int)$u['id'],'Nhập kho ban đầu');
 }
 if($cover!==null)db()->prepare('UPDATE books SET cover_path=? WHERE id=?')->execute([$cover,$id]);
 db()->commit();
 if($cover!==null && preg_match('~^uploads/[0-9a-f]{32}[.](jpg|png|webp)$~D',(string)$previousCover)){
  $previousFile=__DIR__.'/'.$previousCover;
  if(is_file($previousFile) && !unlink($previousFile))error_log('Could not remove old cover for book '.$id);
 }
 flash('success','Đã lưu thông tin sách.');redirect('books.php');
}catch(DomainException $e){if(db()->inTransaction())db()->rollBack();if($cover)@unlink(__DIR__.'/'.$cover);flash('error',$e->getMessage());redirect('books.php');}
catch(Throwable $e){if(db()->inTransaction())db()->rollBack();if($cover)@unlink(__DIR__.'/'.$cover);throw $e;}

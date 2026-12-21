<?php $current=basename((string)($_SERVER['SCRIPT_NAME']??''));$isPublic=!current_user()&&in_array($current,['books.php','book_detail.php','cart.php'],true);?>
<?php if(current_user()||$isPublic):?></main></div><?php if(current_user()):?></div><?php endif;?><?php else:?></div></div><?php endif;?>
</body></html>

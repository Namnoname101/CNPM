<?php
require_once __DIR__.'/app.php';

require_permission('catalog.manage');
only_post();

$id = value_int($_POST['id'] ?? null);
if ($id === null || ($_POST['confirm'] ?? null) !== '1') {
    flash('error', 'Chọn đầu sách hợp lệ và xác nhận trước khi xóa.');
    redirect('books.php');
}

$pdo = db();
$pdo->beginTransaction();
try {
    $st = $pdo->prepare('SELECT is_active, stock, cover_path FROM books WHERE id=? FOR UPDATE');
    $st->execute([$id]);
    $book = $st->fetch();
    if (!$book || (int) $book['is_active'] || (int) $book['stock'] !== 0) {
        throw new DomainException('Chỉ xóa đầu sách đang ẩn và hết tồn kho.');
    }

    $history = $pdo->prepare('SELECT EXISTS (SELECT 1 FROM order_items WHERE book_id=?) OR EXISTS (SELECT 1 FROM stock_logs WHERE book_id=?)');
    $history->execute([$id, $id]);
    if ($history->fetchColumn()) {
        throw new DomainException('Đầu sách đã có lịch sử. Hãy giữ sách ở trạng thái ẩn để bảo toàn dữ liệu.');
    }

    $pdo->prepare('DELETE FROM books WHERE id=?')->execute([$id]);
    $pdo->commit();
} catch (DomainException $e) {
    $pdo->rollBack();
    flash('error', $e->getMessage());
    redirect('book_form.php?id='.$id);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $e;
}

if (preg_match('~^uploads/[0-9a-f]{32}[.](jpg|png|webp)$~D', (string) $book['cover_path'])) {
    $cover = __DIR__.'/'.$book['cover_path'];
    if (is_file($cover) && !unlink($cover)) {
        error_log('Could not remove cover for deleted book '.$id);
    }
}
flash('success', 'Đã xóa đầu sách.');
redirect('books.php');

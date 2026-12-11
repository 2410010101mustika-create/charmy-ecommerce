<?php
// API terpadu Admin CHARMY. Semua aksi dilindungi require_admin().
require_once __DIR__ . '/../../config/database.php';
$adminId = require_admin($pdo);
$action = strtolower(trim($_GET['action'] ?? ''));
function admin_out($data, $message='Berhasil') { json_response(['success'=>true,'message'=>$message,'data'=>$data]); }
function admin_slug($s) { $s = strtolower(trim($s)); $s = preg_replace('/[^a-z0-9]+/','-',$s); return trim($s,'-') ?: ('produk-'.time()); }
try {
 switch ($action) {
  case 'dashboard':
   $customers=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
   $products=(int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='aktif'")->fetchColumn();
   $orders=(int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
   $verify=(int)$pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status='menunggu_verifikasi'")->fetchColumn();
   $revenue=(float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE payment_status='lunas'")->fetchColumn();
   $daily=$pdo->query("SELECT DATE(ordered_at) day, SUM(total_amount) revenue FROM orders WHERE payment_status='lunas' AND ordered_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(ordered_at) ORDER BY day")->fetchAll();
   $best=$pdo->query("SELECT oi.product_name name, SUM(oi.quantity) sold, SUM(oi.subtotal) revenue FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.payment_status='lunas' GROUP BY oi.product_id,oi.product_name ORDER BY sold DESC LIMIT 5")->fetchAll();
   $latest=$pdo->query("SELECT o.id,o.order_code,o.ordered_at,o.total_amount,o.order_status,u.name customer FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.ordered_at DESC LIMIT 8")->fetchAll();
   admin_out(compact('customers','products','orders','verify','revenue','daily','best','latest')); break;
  case 'products':
   $rows=$pdo->query("SELECT p.*,c.name category_name FROM products p JOIN categories c ON c.id=p.category_id ORDER BY p.created_at DESC")->fetchAll(); admin_out($rows); break;
  case 'product':
   $id=positive_int($_GET['id']??0); $s=$pdo->prepare("SELECT * FROM products WHERE id=?");$s->execute([$id]);$r=$s->fetch();if(!$r)json_error('Produk tidak ditemukan',404);admin_out($r);break;
  case 'product_save':
   require_method('POST');$d=read_json();$id=positive_int($d['id']??0);$name=clean_str($d['name']??'',120);$cat=positive_int($d['category_id']??0);$price=$d['price']??null;$stock=$d['stock']??0;$threshold=$d['low_stock_threshold']??10;$status=$d['status']??'aktif';$desc=clean_str($d['description']??'',5000);$img=clean_str($d['image']??'',255);
   if($name===''||!$cat||!is_numeric($price)||(float)$price<0||!is_numeric($stock)||(int)$stock<0||!in_array($status,['aktif','nonaktif'],true))json_error('Periksa nama, kategori, harga, stok, dan status produk',422);
   $slug=admin_slug($name);$q=$pdo->prepare("SELECT id FROM products WHERE slug=? AND id<>?");$q->execute([$slug,$id]);if($q->fetch())$slug.='-'.substr((string)time(),-5);
   if($id){$q=$pdo->prepare("UPDATE products SET category_id=?,name=?,slug=?,description=?,price=?,stock=?,low_stock_threshold=?,image=?,status=? WHERE id=?");$q->execute([$cat,$name,$slug,$desc,(float)$price,(int)$stock,max(0,(int)$threshold),$img?:null,$status,$id]);}
   else{$q=$pdo->prepare("INSERT INTO products(category_id,name,slug,description,price,stock,low_stock_threshold,image,status) VALUES(?,?,?,?,?,?,?,?,?)");$q->execute([$cat,$name,$slug,$desc,(float)$price,(int)$stock,max(0,(int)$threshold),$img?:null,$status]);$id=(int)$pdo->lastInsertId();}
   admin_out(['id'=>$id],'Produk berhasil disimpan');break;
  case 'product_delete':
   require_method('POST');$d=read_json();$id=positive_int($d['id']??0);if(!$id)json_error('ID produk tidak valid',422);$q=$pdo->prepare("UPDATE products SET status='nonaktif' WHERE id=?");$q->execute([$id]);if(!$q->rowCount())json_error('Produk tidak ditemukan atau sudah nonaktif',404);admin_out(null,'Produk dinonaktifkan');break;
  case 'stock_update':
   require_method('POST');$d=read_json();$id=positive_int($d['id']??0);$stock=$d['stock']??null;$threshold=$d['low_stock_threshold']??null;if(!$id||!is_numeric($stock)||(int)$stock<0||!is_numeric($threshold)||(int)$threshold<0)json_error('Data stok tidak valid',422);$q=$pdo->prepare("UPDATE products SET stock=?,low_stock_threshold=? WHERE id=?");$q->execute([(int)$stock,(int)$threshold,$id]);admin_out(null,'Stok berhasil diperbarui');break;
  case 'categories': admin_out($pdo->query("SELECT id,name FROM categories ORDER BY name")->fetchAll());break;
  case 'orders':
   $rows=$pdo->query("SELECT o.id,o.order_code,o.ordered_at,o.total_amount,o.payment_method,o.payment_status,o.order_status,u.name customer,u.email,u.phone FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.ordered_at DESC")->fetchAll();admin_out($rows);break;
  case 'order':
   $id=positive_int($_GET['id']??0);$q=$pdo->prepare("SELECT o.*,u.name customer,u.email,u.phone customer_phone,p.status payment_record_status,p.proof_image,p.payer_note,s.courier,s.tracking_number,s.status shipping_status FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN payments p ON p.order_id=o.id LEFT JOIN shipping s ON s.order_id=o.id WHERE o.id=?");$q->execute([$id]);$order=$q->fetch();if(!$order)json_error('Pesanan tidak ditemukan',404);$q=$pdo->prepare("SELECT product_name,unit_price,quantity,subtotal FROM order_items WHERE order_id=?");$q->execute([$id]);$order['items']=$q->fetchAll();admin_out($order);break;
  case 'order_update':
   require_method('POST');$d=read_json();$id=positive_int($d['id']??0);$status=$d['order_status']??'';$pay=$d['payment_status']??null;$courier=clean_str($d['courier']??'',50);$tracking=clean_str($d['tracking_number']??'',50);
   $allowed=['menunggu_pembayaran','menunggu_verifikasi','diproses','dikirim','selesai','dibatalkan'];$pallowed=['menunggu_pembayaran','menunggu_verifikasi','lunas','ditolak','kedaluwarsa'];if(!$id||!in_array($status,$allowed,true)||($pay!==null&&!in_array($pay,$pallowed,true)))json_error('Status pesanan tidak valid',422);
   $pdo->beginTransaction();$q=$pdo->prepare("UPDATE orders SET order_status=?,payment_status=COALESCE(?,payment_status) WHERE id=?");$q->execute([$status,$pay,$id]);if(!$q->rowCount()){$chk=$pdo->prepare("SELECT id FROM orders WHERE id=?");$chk->execute([$id]);if(!$chk->fetch())json_error('Pesanan tidak ditemukan',404);}
   if($pay!==null){$q=$pdo->prepare("UPDATE payments SET status=?,verified_by=?,verified_at=IF(? IN ('lunas','ditolak'),NOW(),verified_at) WHERE order_id=?");$q->execute([$pay,$adminId,$pay,$id]);}
   if($status==='dikirim'||$courier!==''||$tracking!==''){$q=$pdo->prepare("INSERT INTO shipping(order_id,courier,tracking_number,status,shipped_at) VALUES(?,?,?,?,IF(?='dikirim',NOW(),NULL)) ON DUPLICATE KEY UPDATE courier=VALUES(courier),tracking_number=VALUES(tracking_number),status=VALUES(status),shipped_at=IF(VALUES(status)='dikirim',COALESCE(shipped_at,NOW()),shipped_at)");$q->execute([$id,$courier?:null,$tracking?:null,$status==='dikirim'?'dikirim':'dikemas',$status]);}
   $pdo->commit();admin_out(null,'Pesanan berhasil diperbarui');break;
  case 'customers':
   $rows=$pdo->query("SELECT u.id,u.name,u.email,u.phone,u.created_at,COUNT(o.id) orders_count,COALESCE(SUM(CASE WHEN o.payment_status='lunas' THEN o.total_amount ELSE 0 END),0) total_spent FROM users u LEFT JOIN orders o ON o.user_id=u.id WHERE u.role='customer' GROUP BY u.id ORDER BY u.created_at DESC")->fetchAll();admin_out($rows);break;
  case 'report':
   $from=$_GET['from']??date('Y-m-01');$to=$_GET['to']??date('Y-m-d');if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$from)||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$to)||$from>$to)json_error('Rentang tanggal tidak valid',422);
   $q=$pdo->prepare("SELECT COALESCE(SUM(total_amount),0) revenue,COUNT(*) orders_count FROM orders WHERE payment_status='lunas' AND DATE(ordered_at) BETWEEN ? AND ?");$q->execute([$from,$to]);$summary=$q->fetch();$q=$pdo->prepare("SELECT COALESCE(SUM(oi.quantity),0) qty FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.payment_status='lunas' AND DATE(o.ordered_at) BETWEEN ? AND ?");$q->execute([$from,$to]);$summary['products_sold']=(int)$q->fetchColumn();$summary['average_order']=$summary['orders_count']?(float)$summary['revenue']/(int)$summary['orders_count']:0;
   $q=$pdo->prepare("SELECT DATE(o.ordered_at) day,SUM(o.total_amount) revenue FROM orders o WHERE o.payment_status='lunas' AND DATE(o.ordered_at) BETWEEN ? AND ? GROUP BY DATE(o.ordered_at) ORDER BY day");$q->execute([$from,$to]);$daily=$q->fetchAll();$q=$pdo->prepare("SELECT oi.product_name name,SUM(oi.quantity) sold,SUM(oi.subtotal) revenue FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.payment_status='lunas' AND DATE(o.ordered_at) BETWEEN ? AND ? GROUP BY oi.product_id,oi.product_name ORDER BY sold DESC");$q->execute([$from,$to]);admin_out(['from'=>$from,'to'=>$to,'summary'=>$summary,'daily'=>$daily,'best_sellers'=>$q->fetchAll()]);break;
  default: json_error('Aksi admin tidak dikenal',404);
 }
} catch (Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); error_log('[CHARMY ADMIN] '.$e->getMessage()); json_error('Operasi admin gagal. Periksa log server.',500); }

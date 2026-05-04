<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

if (!is_dir('uploads/profiles')) mkdir('uploads/profiles', 0775, true);

if($_SERVER['REQUEST_METHOD']==='POST'){
    require_csrf();
    $name=clean_text($_POST['full_name']??'',150);
    $phone=clean_text($_POST['phone']??'',50);
    $house_no=clean_text($_POST['house_no']??'',20);
    $street_barangay=clean_text($_POST['street_barangay']??'',200);
    $city=clean_text($_POST['city']??'',100);
    $province=clean_text($_POST['province']??'',100);
    $zip_code=clean_text($_POST['zip_code']??'',20);
    $profile_image=null;

    if(!empty($_FILES['profile_image']['name'])){
        $tmp=$_FILES['profile_image']['tmp_name'];
        $size=(int)($_FILES['profile_image']['size']??0);
        $mime=mime_content_type($tmp);
        $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
        if(!isset($allowed[$mime])){ flash('danger','Upload JPG, PNG, WEBP, or GIF only.'); redirect('profile.php'); }
        if($size > 2*1024*1024){ flash('danger','Profile image must not exceed 2MB.'); redirect('profile.php'); }
        $dest='uploads/profiles/profile_'.(int)$_SESSION['user_id'].'_'.time().'.'.$allowed[$mime];
        if(!move_uploaded_file($tmp,$dest)){ flash('danger','Profile image upload failed.'); redirect('profile.php'); }
        $profile_image=$dest;
    }

    if($profile_image){
        $stmt=$conn->prepare("UPDATE users SET full_name=?, phone=?, house_no=?, street_barangay=?, city=?, province=?, zip_code=?, profile_image=? WHERE id=?");
        $stmt->bind_param('ssssssssi',$name,$phone,$house_no,$street_barangay,$city,$province,$zip_code,$profile_image,$_SESSION['user_id']);
        $_SESSION['profile_image']=$profile_image;
    } else {
        $stmt=$conn->prepare("UPDATE users SET full_name=?, phone=?, house_no=?, street_barangay=?, city=?, province=?, zip_code=? WHERE id=?");
        $stmt->bind_param('sssssssi',$name,$phone,$house_no,$street_barangay,$city,$province,$zip_code,$_SESSION['user_id']);
    }
    $stmt->execute(); $stmt->close();
    $_SESSION['full_name']=$name;
    flash('success','Profile updated successfully.');
    redirect('profile.php');
}

$stmt=$conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param('i',$_SESSION['user_id']);
$stmt->execute();
$u=$stmt->get_result()->fetch_assoc();
$stmt->close();
$img=$u['profile_image'] ?: 'uploads/default.png';
ensure_user_wallet($conn, (int)$_SESSION['user_id']);
$wallet_balance = 0.00;
$wallet_tx = [];
$w=$conn->prepare('SELECT balance FROM user_wallets WHERE user_id=? LIMIT 1');
$w->bind_param('i', $_SESSION['user_id']);
$w->execute();
$wr=$w->get_result()->fetch_assoc();
$w->close();
if($wr){ $wallet_balance = (float)$wr['balance']; }
$t=$conn->prepare('SELECT * FROM wallet_transactions WHERE user_id=? ORDER BY created_at DESC LIMIT 10');
$t->bind_param('i', $_SESSION['user_id']);
$t->execute();
$wallet_tx = $t->get_result();
require_once 'includes/header.php';
?>
<style>.no-spinner::-webkit-outer-spin-button,.no-spinner::-webkit-inner-spin-button{-webkit-appearance:none;margin:0}.no-spinner{-moz-appearance:textfield}.avatar-preview{width:120px;height:120px;object-fit:cover;border-radius:50%;border:3px solid #ffc107;background:#fff}</style>
<div class="mb-3"><button class="btn btn-outline-dark btn-sm" onclick="history.back()">← Back</button></div>
<div class="card p-4">
<h2>Profile</h2>
<form method="post" id="profileForm" enctype="multipart/form-data"><?php echo csrf_input(); ?>
<div class="d-flex align-items-center gap-3 mb-4 flex-wrap">
  <img src="<?php echo e($img); ?>" onerror="this.src='uploads/default.png'" class="avatar-preview" alt="Profile Picture">
  <div class="flex-grow-1">
    <label class="form-label fw-semibold">Profile Picture</label>
    <input type="file" name="profile_image" class="form-control" accept="image/png,image/jpeg,image/webp,image/gif" disabled>
    <small class="text-muted">Upload JPG, PNG, WEBP, or GIF. Maximum size: 2MB.</small>
  </div>
</div>
<div class="row"><div class="col-md-6 mb-3"><label>Full Name *</label><input name="full_name" class="form-control" value="<?php echo e($u['full_name']); ?>" readonly required></div>
<div class="col-md-6 mb-3"><label>Phone Number *</label><input name="phone" type="text" inputmode="numeric" class="form-control" value="<?php echo e($u['phone']??''); ?>" readonly required pattern="[0-9]{11}" maxlength="11" placeholder="09XXXXXXXXX"></div></div>
<div class="mb-3"><label>Email</label><input class="form-control" value="<?php echo e($u['email']); ?>" disabled></div>
<fieldset id="addressFields" disabled><legend class="h6">Address *</legend>
<div class="row"><div class="col-md-2 mb-3"><label>House No. *</label><input name="house_no" class="form-control" value="<?php echo e($u['house_no']??''); ?>" readonly required></div>
<div class="col-md-4 mb-3"><label>Street/Barangay *</label><input name="street_barangay" class="form-control" value="<?php echo e($u['street_barangay']??''); ?>" readonly required></div>
<div class="col-md-3 mb-3"><label>City *</label><input name="city" class="form-control" value="<?php echo e($u['city']??''); ?>" readonly required></div>
<div class="col-md-2 mb-3"><label>Province *</label><input name="province" class="form-control" value="<?php echo e($u['province']??''); ?>" readonly required></div>
<div class="col-md-1 mb-3"><label>Zip Code *</label><input name="zip_code" type="number" class="form-control no-spinner" value="<?php echo e($u['zip_code']??''); ?>" readonly required></div></div></fieldset>
<button type="button" class="btn btn-primary" id="editBtn" onclick="toggleEdit()">Edit Profile</button>
<button type="submit" class="btn btn-warning" id="updateBtn" style="display:none;">Update Profile</button>
</form></div>

<div class="card p-4 mt-3" id="wallet">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
      <h3 class="h5 mb-1">My E-Wallet</h3>
      <div class="text-muted small">Approved refunds are returned here automatically when admin marks the request as Refunded.</div>
    </div>
    <div class="fs-4 fw-bold text-success">PHP <?php echo number_format($wallet_balance,2); ?></div>
  </div>
  <hr>
  <h6 class="fw-bold">Recent Wallet Transactions</h6>
  <?php if($wallet_tx && $wallet_tx->num_rows): ?>
    <div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Date</th><th>Type</th><th>Description</th><th class="text-end">Amount</th></tr></thead><tbody>
    <?php while($tx=$wallet_tx->fetch_assoc()): ?><tr><td><?php echo e($tx['created_at']); ?></td><td><span class="badge text-bg-<?php echo $tx['type']==='credit'?'success':'secondary'; ?>"><?php echo e(ucfirst($tx['type'])); ?></span></td><td><?php echo e($tx['description']); ?></td><td class="text-end">PHP <?php echo number_format((float)$tx['amount'],2); ?></td></tr><?php endwhile; ?>
    </tbody></table></div>
  <?php else: ?>
    <div class="text-muted small">No wallet transactions yet.</div>
  <?php endif; ?>
</div>

<script>
function toggleEdit(){
 const editBtn=document.getElementById('editBtn'), updateBtn=document.getElementById('updateBtn'), addressFields=document.getElementById('addressFields');
 const editable=document.querySelectorAll('#profileForm input[name]:not([type=file])');
 const file=document.querySelector('#profileForm input[type=file]');
 if(editBtn.innerText==='Edit Profile'){
   editable.forEach(i=>i.removeAttribute('readonly'));
   addressFields.removeAttribute('disabled');
   file.removeAttribute('disabled');
   editBtn.innerText='Cancel'; updateBtn.style.display='inline-block';
 } else { location.reload(); }
}
</script>
<?php if(isset($t)) $t->close(); require_once 'includes/footer.php'; ?>

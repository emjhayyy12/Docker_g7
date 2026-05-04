<?php
require_once 'config/database.php'; require_once 'includes/functions.php'; require_customer(); ensure_cart();
if(!$_SESSION['cart']){flash('warning','Your cart is empty.');redirect('cart.php');}
$selected_ids = array_values(array_unique(array_map('intval', $_SESSION['checkout_items'] ?? [])));
$selected_ids = array_values(array_filter($selected_ids, fn($id)=>isset($_SESSION['cart'][$id]) && (int)$_SESSION['cart'][$id] > 0));
if(!$selected_ids){flash('warning','Please select the products you want to checkout first.');redirect('cart.php');}
$items=[];$total=0;$ids=$selected_ids;$ph=implode(',',array_fill(0,count($ids),'?'));$types=str_repeat('i',count($ids));$stmt=$conn->prepare("SELECT * FROM products WHERE status='Active' AND id IN ($ph)");$stmt->bind_param($types,...$ids);$stmt->execute();$res=$stmt->get_result();while($row=$res->fetch_assoc()){ $q=(int)($_SESSION['cart'][$row['id']]??0); if($q<=0)continue; $price=(float)($row['discount_price']?:$row['price']); $sub=$q*$price; $items[]=['product'=>$row,'qty'=>$q,'subtotal'=>$sub,'unit_price'=>$price]; $total+=$sub;} $stmt->close();
if(!$items){unset($_SESSION['checkout_items']);flash('warning','Selected products are not available.');redirect('cart.php');}
// Fetch user profile data
$user_stmt=$conn->prepare("SELECT full_name, phone, house_no, street_barangay, city, province, zip_code FROM users WHERE id=?");$user_stmt->bind_param('i',$_SESSION['user_id']);$user_stmt->execute();$user_data=$user_stmt->get_result()->fetch_assoc();$user_stmt->close();

$delivery_fee=49;$protection_fee=29;$online_fee=10; // Bank fee removed

if($_SERVER['REQUEST_METHOD']==='POST'){
    require_csrf();
    $full_name=clean_text($user_data['full_name']??'',150);
    $contact=clean_text($user_data['phone']??'',50);
    $street=clean_text($user_data['street_barangay']??'',255);
    $house_no=clean_text($user_data['house_no']??'',20);
    $city=clean_text($user_data['city']??'',100);
    $province=clean_text($user_data['province']??'',100);
    $zip=clean_text($user_data['zip_code']??'',20);
    $pay=clean_text($_POST['payment_method']??'',30);
    $protect=isset($_POST['protection_fee']);
    $online_option=clean_text($_POST['online_option']??'',50);
    $bank_name=clean_text($_POST['bank_name']??'',100);
    $payment_reference='';

    $gcash_number=preg_replace('/[^0-9]/','',$_POST['gcash_number']??'');
    $maya_number=preg_replace('/[^0-9]/','',$_POST['maya_number']??'');
    $card_number=preg_replace('/[^0-9]/','',$_POST['card_number']??'');
    $gcash_name=clean_text($_POST['gcash_name']??'',100);
    $maya_name=clean_text($_POST['maya_name']??'',100);

    if($full_name===''||$contact===''||$street===''||$city===''||$province===''||$zip===''||!in_array($pay,['COD','Online Payment'],true)){
        flash('danger','Please complete your profile information before checkout.');redirect('profile.php');
    }
    if($pay==='Online Payment'){
        if(!in_array($online_option,['gcash','maya','bank'],true)){flash('danger','Please select an online payment method.');redirect('checkout.php');}
        if($online_option==='gcash'&&($gcash_name===''||strlen($gcash_number)!==11)){flash('danger','Please enter a valid GCash name and 11-digit number.');redirect('checkout.php');}
        if($online_option==='maya'&&($maya_name===''||strlen($maya_number)!==11)){flash('danger','Please enter a valid Maya name and 11-digit number.');redirect('checkout.php');}
        if($online_option==='bank'&&($bank_name===''||strlen($card_number)<8)){flash('danger','Please enter valid bank and card details.');redirect('checkout.php');}
        $payment_reference = $online_option==='gcash' ? $gcash_number : ($online_option==='maya' ? $maya_number : substr($card_number,-4));
    } else {
        $online_option=''; $bank_name='';
    }

    // Re-check stock before saving the order.
    foreach($items as $it){
        if((int)$it['product']['backorder_allowed']===0 && (int)$it['qty'] > (int)$it['product']['stock_qty']){
            flash('danger', e($it['product']['name']).' has insufficient stock.');redirect('cart.php');
        }
    }

    $computed_online_fee = ($pay==='Online Payment' && in_array($online_option,['gcash','maya'],true)) ? $online_fee : 0;
    $computed_protection_fee = $protect ? $protection_fee : 0;
    $grand_total=$total+$delivery_fee+$computed_protection_fee+$computed_online_fee;
    $addr=trim("$house_no $street, $city, $province $zip");
    $status='Order Placed';
    $order_code=generate_order_code($conn);

    $conn->begin_transaction();
    try{
        $s=$conn->prepare("INSERT INTO orders (order_code,user_id,subtotal_amount,total_amount,delivery_fee,protection_fee,online_fee,status,shipping_address,full_name,contact_number,street_address,city,province,zip_code,payment_method,online_option,bank_name,payment_reference) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $s->bind_param('sidddddssssssssssss',$order_code,$_SESSION['user_id'],$total,$grand_total,$delivery_fee,$computed_protection_fee,$computed_online_fee,$status,$addr,$full_name,$contact,$street,$city,$province,$zip,$pay,$online_option,$bank_name,$payment_reference);
        $s->execute();
        $oid=$s->insert_id;
        $s->close();
        $is=$conn->prepare('INSERT INTO order_items (order_id,product_id,product_name_snapshot,product_sku_snapshot,quantity,unit_price,line_total) VALUES (?,?,?,?,?,?,?)');
        $us=$conn->prepare('UPDATE products SET stock_qty=GREATEST(stock_qty-?,0) WHERE id=?');
        foreach($items as $it){
            $pid=(int)$it['product']['id']; $qty=(int)$it['qty']; $up=(float)$it['unit_price']; $line=$qty*$up;
            $pname=$it['product']['name']; $psku=$it['product']['sku'] ?? '';
            $is->bind_param('iissidd',$oid,$pid,$pname,$psku,$qty,$up,$line);$is->execute();
            $us->bind_param('ii',$qty,$pid);$us->execute();
        }
        $is->close();$us->close();
        create_notification($conn, (int)$_SESSION['user_id'], 'Order placed', "Your order $order_code was placed successfully.", 'order', $oid, 'order_details.php?id='.$oid);
        notify_admins($conn, 'New order received', "$full_name placed order $order_code with total PHP ".number_format($grand_total,2), 'order', $oid, 'admin/orders.php?order_id='.$oid);
        $conn->commit(); foreach($selected_ids as $sid){ unset($_SESSION['cart'][$sid]); } unset($_SESSION['checkout_items']);
        flash('success','Order placed successfully. Order Code: '.$order_code);redirect('my_orders.php');
    }catch(Exception $e){$conn->rollback();flash('danger','Failed to place order: '.$e->getMessage());redirect('checkout.php');}
}
require_once 'includes/header.php'; ?>

<div class="mb-4"><button class="btn btn-outline-dark btn-sm" onclick="history.back()">← Back</button></div>
<h2 class="h3 fw-bold mb-3">Checkout</h2>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card p-4 mb-4">
            <h5 class="mb-3">Shipping Information <a href="profile.php" class="btn btn-outline-primary btn-sm float-end">Edit</a></h5>
            <div class="bg-light p-3 rounded">
                <p class="mb-1"><strong>Full Name:</strong> <?php echo e($user_data['full_name']??''); ?></p>
                <p class="mb-1"><strong>Contact:</strong> <?php echo e($user_data['phone']??''); ?></p>
                <p class="mb-0"><strong>Address:</strong> <?php echo e(($user_data['house_no']??'').' '.($user_data['street_barangay']??'').', '.($user_data['city']??'').', '.($user_data['province']??'').' '.($user_data['zip_code']??'')); ?></p>
            </div>
        </div>
        
        <div class="card p-4">
            <h5 class="mb-3">Payment Option</h5>
            <form method="post" class="row g-3" id="checkoutForm">
                <?php echo csrf_input(); ?>
                <div class="col-12">
                    <select name="payment_method" class="form-select" required id="paymentMethod" onchange="togglePaymentOptions()">
                        <option value="">Select</option>
                        <option value="COD">Cash on Delivery (COD)</option>
                        <option value="Online Payment">Online Payment</option>
                    </select>
                </div>
                
                <div id="onlineOptions" style="display:none;">
                    <div class="col-12">
                        <label>Select Payment Method</label>
                        <select name="online_option" class="form-select" onchange="toggleOnlineDetails()">
                            <option value="">Select</option>
                            <option value="gcash">GCash</option>
                            <option value="bank">Bank</option>
                            <option value="maya">Maya</option>
                        </select>
                    </div>
                    
                    <div id="gcashDetails" style="display:none;">
                        <div class="col-12 mt-2"><label>GCash Name</label><input name="gcash_name" class="form-control" placeholder="Enter GCash registered name"></div>
                        <div class="col-12 mt-2"><label>GCash Number</label><input name="gcash_number" type="text" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '')" class="form-control" placeholder="09123456789" pattern="[0-9]{11}" maxlength="11"></div>
                    </div>
                    
                    <div id="bankDetails" style="display:none;">
                        <div class="col-12 mt-2">
                            <label>Bank Name</label>
                            <select name="bank_name" class="form-select">
                                <option value="">Select Bank</option>
                                <option value="PNB">PNB</option><option value="BPI">BPI</option><option value="UnionBank">UnionBank</option><option value="Landbank">Landbank</option><option value="RCBC">RCBC</option><option value="Metrobank">Metrobank</option><option value="BDO">BDO</option>
                            </select>
                        </div>
                        <div class="col-12 mt-2"><label>Card Number</label><input name="card_number" type="text" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '')" class="form-control" placeholder="Enter card number" pattern="[0-9]{1,16}" maxlength="16"></div>
                    </div>
                    
                    <div id="mayaDetails" style="display:none;">
                        <div class="col-12 mt-2"><label>Maya Name</label><input name="maya_name" class="form-control" placeholder="Enter Maya registered name"></div>
                        <div class="col-12 mt-2"><label>Maya Number</label><input name="maya_number" type="text" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '')" class="form-control" placeholder="09123456789" pattern="[0-9]{11}" maxlength="11"></div>
                    </div>
                </div>
                
                <div class="col-12 d-grid mt-4">
                    <button type="submit" class="btn btn-warning btn-lg">Place Order</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card p-4">
            <h5>Order Summary</h5>
            <?php foreach($items as $it): $img=$it['product']['image_url']?:'uploads/default.png'; ?>
            <div class="d-flex justify-content-between align-items-center border-bottom py-2 gap-3">
                <div class="d-flex align-items-center gap-3">
                    <img src="<?php echo e($img); ?>" alt="<?php echo e($it['product']['name']); ?>" onerror="this.src='uploads/default.png';" style="width:58px;height:58px;object-fit:cover;border-radius:10px;border:1px solid #dee2e6;">
                    <div>
                        <strong><?php echo e($it['product']['name']); ?></strong><br>
                        <small class="text-muted">Qty: <?php echo (int)$it['qty']; ?> • PHP <?php echo number_format($it['unit_price'],2); ?></small>
                    </div>
                </div>
                <div class="text-nowrap">PHP <?php echo number_format($it['subtotal'],2); ?></div>
            </div>
            <?php endforeach; ?>
            
            <div class="d-flex justify-content-between border-bottom py-2">
                <div>Delivery Fee</div>
                <div>PHP <?php echo number_format($delivery_fee,2); ?></div>
            </div>
            
            <div class="border-bottom py-2">
                <div class="d-flex justify-content-between">
                    <div><input type="checkbox" name="protection_fee" id="protectionFee" form="checkoutForm" onchange="updateTotal()"> <label for="protectionFee" class="fw-bold">Product Protection</label></div>
                    <div id="protectionDisplay">PHP 0.00</div>
                </div>
                <small class="text-muted d-block ms-4">Covers damage or loss during transit and provides extended return warranty.</small>
            </div>
            
            <div id="onlineFeeDisplay" style="display:none;" class="d-flex justify-content-between border-bottom py-2">
                <div>Online Payment Fee</div>
                <div id="onlineFeeAmount">PHP 0.00</div>
            </div>
            
            <div class="d-flex justify-content-between pt-3 fw-bold">
                <div>Total</div>
                <div id="grandTotal">PHP <?php echo number_format($total+$delivery_fee,2); ?></div>
            </div>
        </div>
    </div>
</div>

<script>
const subtotal = <?php echo $total; ?>;
const delivery = <?php echo $delivery_fee; ?>;
const protection = <?php echo $protection_fee; ?>;
const onlineFee = <?php echo $online_fee; ?>;

function togglePaymentOptions(){
    const pm = document.getElementById('paymentMethod').value;
    document.getElementById('onlineOptions').style.display = pm === 'Online Payment' ? 'block' : 'none';
    updateTotal();
}

function toggleOnlineDetails(){
    const opt = document.querySelector('select[name="online_option"]').value;
    document.getElementById('gcashDetails').style.display = opt === 'gcash' ? 'block' : 'none';
    document.getElementById('bankDetails').style.display = opt === 'bank' ? 'block' : 'none';
    document.getElementById('mayaDetails').style.display = opt === 'maya' ? 'block' : 'none';
    updateTotal();
}

function updateTotal(){
    const pm = document.getElementById('paymentMethod').value;
    const opt = document.querySelector('select[name="online_option"]')?.value || '';
    const prot = document.getElementById('protectionFee').checked;
    const feeDisplay = document.getElementById('onlineFeeDisplay');
    
    let currentOnlineFee = 0;
    
    if(pm === 'Online Payment'){
        // If Bank is selected, fee remains 0. If GCash/Maya, add onlineFee.
        if(opt === 'gcash' || opt === 'maya'){
            currentOnlineFee = onlineFee;
            feeDisplay.style.display = 'flex';
        } else {
            currentOnlineFee = 0;
            feeDisplay.style.display = (opt === 'bank') ? 'none' : 'none';
        }
    } else {
        feeDisplay.style.display = 'none';
    }
    
    let grand = subtotal + delivery + (prot ? protection : 0) + currentOnlineFee;
    
    document.getElementById('protectionDisplay').innerText = 'PHP ' + (prot ? protection : 0).toFixed(2);
    document.getElementById('onlineFeeAmount').innerText = 'PHP ' + currentOnlineFee.toFixed(2);
    document.getElementById('grandTotal').innerText = 'PHP ' + grand.toFixed(2);
}
</script>

<?php require_once 'includes/footer.php'; ?>
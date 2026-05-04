<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();
$services = service_options();
$slots = appointment_time_slots();
$staffs = staff_options();
$rules = service_payment_rules();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? 'book';

    if ($action === 'book') {
        $date = clean_text($_POST['appointment_date'] ?? '', 20);
        $time = clean_text($_POST['appointment_time'] ?? '', 20);
        $service = clean_text($_POST['service_type'] ?? '', 100);
        $phone = clean_text($_POST['phone'] ?? '', 50);
        $notes = clean_text($_POST['notes'] ?? '', 1000);
        $staff = clean_text($_POST['staff_name'] ?? 'Auto Assign', 100);

        $payment_method = clean_text($_POST['payment_method'] ?? '', 80);
        $online_option = clean_text($_POST['online_option'] ?? '', 50);
        $bank_name = clean_text($_POST['bank_name'] ?? '', 100);
        $payment_reference = '';
        $payment_account_name = '';
        $payment_account_number = '';
        $payment_card_last4 = '';
        $gcash_number = preg_replace('/[^0-9]/', '', $_POST['gcash_number'] ?? '');
        $maya_number = preg_replace('/[^0-9]/', '', $_POST['maya_number'] ?? '');
        $card_number = preg_replace('/[^0-9]/', '', $_POST['card_number'] ?? '');
        $gcash_name = clean_text($_POST['gcash_name'] ?? '', 100);
        $maya_name = clean_text($_POST['maya_name'] ?? '', 100);

        if (!$date || !$time || !$service || !in_array($service, $services, true) || !isset($slots[$time])) {
            flash('danger','Please complete the appointment form correctly.'); redirect('appointments.php');
        }
        if (!appointment_slot_is_available($conn, $date, $time)) {
            flash('danger','Selected schedule is unavailable because it was already confirmed by admin for the selected date.'); redirect('appointments.php');
        }

        $rule = service_payment_rule($service);
        $payment_required = (int)$rule['required'];
        $service_fee = (float)$rule['fee'];
        $deposit_amount = (float)$rule['deposit'];

        if ($payment_required) {
            if ($payment_method !== 'Online Payment') { flash('danger','Please select Online Payment for paid appointment services.'); redirect('appointments.php'); }
            if (!in_array($online_option, ['gcash','maya','bank'], true)) { flash('danger','Please select GCash, Bank, or Maya for the appointment payment.'); redirect('appointments.php'); }
            if ($online_option === 'gcash') {
                if ($gcash_name === '' || strlen($gcash_number) !== 11) { flash('danger','Please enter a valid GCash name and 11-digit number.'); redirect('appointments.php'); }
                $payment_method = 'GCash';
                $payment_reference = $gcash_number;
                $payment_account_name = $gcash_name;
                $payment_account_number = $gcash_number;
            } elseif ($online_option === 'maya') {
                if ($maya_name === '' || strlen($maya_number) !== 11) { flash('danger','Please enter a valid Maya name and 11-digit number.'); redirect('appointments.php'); }
                $payment_method = 'Maya';
                $payment_reference = $maya_number;
                $payment_account_name = $maya_name;
                $payment_account_number = $maya_number;
            } else {
                if ($bank_name === '' || strlen($card_number) < 8) { flash('danger','Please enter valid bank and card details.'); redirect('appointments.php'); }
                $payment_method = 'Bank';
                $payment_reference = substr($card_number, -4);
                $payment_card_last4 = substr($card_number, -4);
            }
        } else {
            $payment_method = 'Not Required';
            $online_option = '';
            $bank_name = '';
        }

        $payment_status = $payment_required ? 'Unpaid' : 'Not Required';
        $status = $payment_required ? 'Awaiting Payment' : 'Pending';
        $invoice = $payment_required ? generate_invoice_no($conn) : null;
        $code = generate_appointment_code($conn);
        $name = $_SESSION['full_name'] ?? 'Customer';
        $email = $_SESSION['email'] ?? '';

        $stmt = $conn->prepare("INSERT INTO appointments(appointment_code,user_id,service_type,customer_name,customer_email,customer_phone,appointment_date,appointment_time,staff_name,notes,payment_required,service_fee,deposit_amount,payment_status,payment_method,online_option,bank_name,payment_reference,payment_account_name,payment_account_number,payment_card_last4,invoice_no,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param('sissssssssiddssssssssss', $code, $_SESSION['user_id'], $service, $name, $email, $phone, $date, $time, $staff, $notes, $payment_required, $service_fee, $deposit_amount, $payment_status, $payment_method, $online_option, $bank_name, $payment_reference, $payment_account_name, $payment_account_number, $payment_card_last4, $invoice, $status);
        $stmt->execute();
        $appointment_id = $conn->insert_id;
        $stmt->close();

        if ($payment_required) {
            $pay_type = 'Deposit';
            $pay_status = 'Pending';
            $amount_paid = 0;
            $stmt = $conn->prepare("INSERT INTO appointment_payments(appointment_id,invoice_no,payment_type,payment_method,amount_due,amount_paid,payment_reference,payment_status) VALUES(?,?,?,?,?,?,?,?)");
            $stmt->bind_param('isssddss', $appointment_id, $invoice, $pay_type, $payment_method, $deposit_amount, $amount_paid, $payment_reference, $pay_status);
            $stmt->execute();
            $stmt->close();
        }

        $payment_note = $payment_required ? ' Payment required: PHP '.number_format($deposit_amount,2).' deposit / PHP '.number_format($service_fee,2).' service fee. Invoice: '.$invoice.'.' : ' No payment required.';
        notify_admins($conn, 'New appointment booked', $code.' - '.$name.' requested '.$service.' on '.$date.' at '.$slots[$time].'.'.$payment_note, 'appointment', null);
        create_notification($conn, (int)$_SESSION['user_id'], 'Appointment submitted', 'Your booking '.$code.' was submitted.'.$payment_note, 'appointment', null);
        write_mail_log('Appointment Confirmation '.$code, 'Customer: '.$name.PHP_EOL.'Service: '.$service.PHP_EOL.'Date/Time: '.$date.' '.$slots[$time].PHP_EOL.'Status: '.$status.PHP_EOL.$payment_note);
        flash('success','Appointment submitted successfully. Your booking ID is '.$code.'.'.($payment_required ? ' Please wait for admin payment validation before confirmation.' : ''));
        redirect('appointments.php');
    }

    if ($action === 'pay') {
        $id = (int)($_POST['id'] ?? 0);
        $method = clean_text($_POST['payment_method'] ?? 'GCash', 80);
        $ref = clean_text($_POST['payment_reference'] ?? '', 120);
        $q=$conn->prepare("SELECT id,invoice_no,deposit_amount FROM appointments WHERE id=? AND user_id=? AND payment_required=1 AND payment_status IN ('Unpaid','Partial')");
        $q->bind_param('ii',$id,$_SESSION['user_id']); $q->execute(); $ap=$q->get_result()->fetch_assoc(); $q->close();
        if($ap && $ref){
            $amount=(float)$ap['deposit_amount'];
            $stmt=$conn->prepare("UPDATE appointments SET payment_method=?, payment_reference=?, payment_status='Paid', status='Paid', updated_at=NOW() WHERE id=?");
            $stmt->bind_param('ssi',$method,$ref,$id); $stmt->execute(); $stmt->close();
            $stmt=$conn->prepare("UPDATE appointment_payments SET payment_method=?, payment_reference=?, amount_paid=?, payment_status='Paid', paid_at=NOW() WHERE appointment_id=?");
            $stmt->bind_param('ssdi',$method,$ref,$amount,$id); $stmt->execute(); $stmt->close();
            notify_admins($conn,'Appointment payment submitted','Payment submitted for invoice '.$ap['invoice_no'].' with reference '.$ref.'. Please validate and confirm the booking.','appointment',null);
            flash('success','Payment reference submitted. Admin will validate and confirm your appointment.');
        } else { flash('danger','Payment reference is required or booking is not payable.'); }
        redirect('appointments.php');
    }

    if ($action === 'cancel') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $conn->prepare("UPDATE appointments SET status='Cancelled', updated_at=NOW() WHERE id=? AND user_id=? AND status IN ('Pending','Awaiting Payment','Paid','Confirmed','Approved','Rescheduled')");
        $stmt->bind_param('ii',$id,$_SESSION['user_id']); $stmt->execute(); $stmt->close(); flash('success','Appointment cancelled.'); redirect('appointments.php');
    }

    if ($action === 'feedback') {
        $id=(int)($_POST['id']??0); $rating=max(1,min(5,(int)($_POST['rating']??5))); $feedback=clean_text($_POST['feedback']??'',1000);
        $stmt=$conn->prepare("UPDATE appointments SET rating=?, feedback=?, updated_at=NOW() WHERE id=? AND user_id=? AND status='Completed'");
        $stmt->bind_param('isii',$rating,$feedback,$id,$_SESSION['user_id']); $stmt->execute(); $stmt->close(); flash('success','Thank you for your feedback.'); redirect('appointments.php');
    }
}
$stmt=$conn->prepare("SELECT * FROM appointments WHERE user_id=? ORDER BY appointment_date DESC, appointment_time DESC");
$stmt->bind_param('i',$_SESSION['user_id']); $stmt->execute(); $apps=$stmt->get_result(); require_once 'includes/header.php';
?>
<div class="mb-3"><button class="btn btn-outline-dark btn-sm" onclick="history.back()">← Back</button></div>
<h2 class="mb-3">Book Appointment</h2>
<div class="alert alert-info">Some services are free, while paid services require checkout-style online payment details before admin confirmation.</div>
<div class="row g-4">
<div class="col-lg-5"><div class="card p-4 shadow-sm"><h5>New Booking</h5><p class="small-muted">Choose service, date, and available time. Each booking gets a reference code and invoice if payment is needed.</p><form method="post"><?php echo csrf_input(); ?><input type="hidden" name="action" value="book">
<div class="mb-3"><label class="form-label">Service / Reason *</label><select name="service_type" id="service_type" class="form-select" required><option value="">Select service</option><?php foreach($services as $svc): $r=$rules[$svc]; ?><option value="<?php echo e($svc); ?>" data-required="<?php echo (int)$r['required']; ?>" data-fee="<?php echo e($r['fee']); ?>" data-deposit="<?php echo e($r['deposit']); ?>" data-label="<?php echo e($r['label']); ?>"><?php echo e($svc); ?></option><?php endforeach; ?></select><small id="paymentHint" class="text-muted d-block mt-1">Select a service to see if payment is required.</small></div>
<div class="row g-2"><div class="col-md-6 mb-3"><label class="form-label">Date *</label><input type="date" name="appointment_date" id="appointment_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" required></div><div class="col-md-6 mb-3"><label class="form-label">Time Slot *</label><select name="appointment_time" id="appointment_time" class="form-select" required><option value="">Select date first</option></select><small class="text-muted">Unavailable times are blocked only after admin confirmation.</small></div></div>
<div class="mb-3"><label class="form-label">Preferred Staff</label><select name="staff_name" class="form-select"><?php foreach($staffs as $st): ?><option><?php echo e($st); ?></option><?php endforeach; ?></select></div>
<div class="mb-3"><label class="form-label">Phone Number *</label><input name="phone" class="form-control" required></div>
<div id="paymentFields" class="border rounded p-3 mb-3 bg-light" style="display:none"><strong>Payment Option</strong><p class="small mb-2">Paid appointment services use the same payment method style as checkout orders.</p><select name="payment_method" id="appointmentPaymentMethod" class="form-select mb-2" onchange="toggleAppointmentPaymentOptions()"><option value="">Select</option><option value="Online Payment">Online Payment</option></select><div id="appointmentOnlineOptions" style="display:none"><label class="form-label mt-2">Select Payment Method</label><select name="online_option" class="form-select mb-2" onchange="toggleAppointmentOnlineDetails()"><option value="">Select</option><option value="gcash">GCash</option><option value="bank">Bank</option><option value="maya">Maya</option></select><div id="appointmentGcashDetails" style="display:none"><label class="form-label">GCash Name</label><input name="gcash_name" class="form-control mb-2" placeholder="Enter GCash registered name"><label class="form-label">GCash Number</label><input name="gcash_number" type="text" inputmode="numeric" oninput="this.value=this.value.replace(/[^0-9]/g,'')" class="form-control mb-2" placeholder="09123456789" pattern="[0-9]{11}" maxlength="11"></div><div id="appointmentBankDetails" style="display:none"><label class="form-label">Bank Name</label><select name="bank_name" class="form-select mb-2"><option value="">Select Bank</option><option value="PNB">PNB</option><option value="BPI">BPI</option><option value="UnionBank">UnionBank</option><option value="Landbank">Landbank</option><option value="RCBC">RCBC</option><option value="Metrobank">Metrobank</option><option value="BDO">BDO</option></select><label class="form-label">Card Number</label><input name="card_number" type="text" inputmode="numeric" oninput="this.value=this.value.replace(/[^0-9]/g,'')" class="form-control mb-2" placeholder="Enter card number" pattern="[0-9]{1,16}" maxlength="16"></div><div id="appointmentMayaDetails" style="display:none"><label class="form-label">Maya Name</label><input name="maya_name" class="form-control mb-2" placeholder="Enter Maya registered name"><label class="form-label">Maya Number</label><input name="maya_number" type="text" inputmode="numeric" oninput="this.value=this.value.replace(/[^0-9]/g,'')" class="form-control mb-2" placeholder="09123456789" pattern="[0-9]{11}" maxlength="11"></div></div></div>
<div class="mb-3"><label class="form-label">Optional Notes</label><textarea name="notes" class="form-control" rows="3"></textarea></div><button class="btn btn-warning w-100">Confirm Booking Request</button></form></div></div>
<div class="col-lg-7"><div class="card p-3 shadow-sm appointment-history-card"><div class="d-flex justify-content-between align-items-center mb-3"><h5 class="mb-0">My Appointment History</h5></div>
<?php if($apps->num_rows===0): ?><div class="text-center text-muted py-4">No appointments yet.</div><?php endif; ?>
<div class="appointment-history-list">
<?php while($a=$apps->fetch_assoc()): ?>
  <div class="appointment-item">
    <div class="appointment-main">
      <div class="appointment-code"><strong><?php echo e($a['appointment_code']); ?></strong><small><?php echo e($a['staff_name']); ?></small></div>
      <div class="appointment-service"><strong><?php echo e($a['service_type']); ?></strong><?php if(!empty($a['notes'])): ?><small><?php echo e($a['notes']); ?></small><?php endif; ?></div>
      <div class="appointment-schedule"><span>📅 <?php echo date('M d, Y', strtotime($a['appointment_date'])); ?></span><small>⏰ <?php echo e($slots[$a['appointment_time']] ?? $a['appointment_time']); ?></small></div>
      <div class="appointment-status"><span class="badge <?php echo appointment_status_badge($a['status']); ?>"><?php echo e($a['status']); ?></span></div>
    </div>
    <div class="appointment-sub">
      <div><?php if((int)$a['payment_required']): ?><span class="badge text-bg-warning"><?php echo e($a['payment_status']); ?></span> <small><?php echo e($a['payment_method']); ?><?php echo e($a['online_option'] ? ' ('.$a['online_option'].')' : ''); ?> • Fee ₱<?php echo number_format((float)$a['service_fee'],2); ?> • Deposit ₱<?php echo number_format((float)$a['deposit_amount'],2); ?></small><?php else: ?><span class="badge text-bg-success">Payment Not Required</span><?php endif; ?></div>
      <div class="appointment-actions"><?php if((int)$a['payment_required'] && in_array($a['payment_status'], ['Unpaid','Partial'], true)): ?><form method="post" class="payment-ref-form"><?php echo csrf_input(); ?><input type="hidden" name="action" value="pay"><input type="hidden" name="id" value="<?php echo (int)$a['id']; ?>"><select name="payment_method" class="form-select form-select-sm"><option>GCash</option><option>Bank</option><option>Maya</option></select><input name="payment_reference" class="form-control form-control-sm" placeholder="Payment reference" required><button class="btn btn-sm btn-success">Submit</button></form><?php endif; ?><?php if(in_array($a['status'], ['Pending','Awaiting Payment','Paid','Confirmed','Approved','Rescheduled'], true)): ?><form method="post" onsubmit="return confirm('Cancel this appointment?')"><?php echo csrf_input(); ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?php echo (int)$a['id']; ?>"><button class="btn btn-sm btn-outline-danger">Cancel</button></form><?php elseif($a['status']==='Completed' && empty($a['feedback'])): ?><form method="post" class="feedback-form"><?php echo csrf_input(); ?><input type="hidden" name="action" value="feedback"><input type="hidden" name="id" value="<?php echo (int)$a['id']; ?>"><select name="rating" class="form-select form-select-sm"><option>5</option><option>4</option><option>3</option><option>2</option><option>1</option></select><input name="feedback" class="form-control form-control-sm" placeholder="Feedback"><button class="btn btn-sm btn-warning">Send</button></form><?php endif; ?></div>
    </div>
  </div>
<?php endwhile; ?>
</div></div></div></div>

<style>
/* Official Revision: Cleaner Appointment History Card UI */
.appointment-history-card{
  border:1px solid #d8dee8;
  border-radius:18px;
  background:#ffffff;
  box-shadow:0 8px 24px rgba(15,23,42,.06)!important;
}
.appointment-history-card h5{font-weight:800;color:#111827;letter-spacing:-.2px}
.appointment-history-list{display:flex;flex-direction:column;gap:14px}
.appointment-item{
  position:relative;
  overflow:hidden;
  border:1px solid #e6ebf2;
  border-radius:16px;
  padding:16px;
  background:linear-gradient(180deg,#ffffff 0%,#fbfcff 100%);
  box-shadow:0 3px 12px rgba(15,23,42,.045);
  transition:transform .15s ease, box-shadow .15s ease, border-color .15s ease;
}
.appointment-item:hover{transform:translateY(-1px);border-color:#cbd5e1;box-shadow:0 8px 22px rgba(15,23,42,.08)}
.appointment-item::before{content:"";position:absolute;left:0;top:0;bottom:0;width:5px;background:#0d6efd;opacity:.85}
.appointment-main{
  display:grid;
  grid-template-columns:minmax(135px,1fr) minmax(170px,1.45fr) minmax(130px,1fr) auto;
  gap:16px;
  align-items:start;
}
.appointment-code strong{font-size:.95rem;color:#0f172a;line-height:1.25}
.appointment-code small,.appointment-service small,.appointment-schedule small{display:block;color:#64748b;margin-top:5px;font-size:.82rem;line-height:1.35}
.appointment-service strong{font-size:.95rem;color:#111827;line-height:1.3}
.appointment-schedule{color:#334155;font-size:.9rem;line-height:1.4}
.appointment-status .badge,.appointment-sub .badge{border-radius:999px;padding:.45rem .7rem;font-weight:700;font-size:.72rem;white-space:nowrap}
.appointment-sub{
  display:flex;
  justify-content:space-between;
  gap:14px;
  align-items:center;
  margin-top:14px;
  padding-top:12px;
  border-top:1px solid #edf2f7;
}
.appointment-sub small{color:#334155;font-size:.82rem}
.appointment-actions{display:flex;gap:8px;align-items:center;justify-content:flex-end;flex-wrap:wrap}
.appointment-actions form{display:inline-flex;gap:8px;align-items:center;margin:0}
.appointment-actions .btn{border-radius:9px;font-weight:700;padding:.35rem .7rem}
.payment-ref-form{flex-wrap:wrap;justify-content:flex-end}
.payment-ref-form .form-select{width:92px;border-radius:9px}.payment-ref-form .form-control{width:155px;border-radius:9px}
.feedback-form .form-select{width:72px;border-radius:9px}.feedback-form .form-control{width:180px;border-radius:9px}
@media(max-width:992px){.appointment-main{grid-template-columns:1fr 1fr}.appointment-status{text-align:left}.appointment-sub{align-items:flex-start}}
@media(max-width:768px){.appointment-main{grid-template-columns:1fr}.appointment-sub{flex-direction:column;align-items:stretch}.appointment-actions{justify-content:flex-start}.appointment-actions form{display:flex;flex-wrap:wrap;width:100%}.payment-ref-form .form-select,.payment-ref-form .form-control,.feedback-form .form-control{width:100%}}
</style>
<script>
function toggleAppointmentPaymentOptions(){const pm=document.getElementById('appointmentPaymentMethod')?.value||'';const box=document.getElementById('appointmentOnlineOptions');if(box)box.style.display=pm==='Online Payment'?'block':'none';toggleAppointmentOnlineDetails();}
function toggleAppointmentOnlineDetails(){const opt=document.querySelector('select[name="online_option"]')?.value||'';const gcash=document.getElementById('appointmentGcashDetails');const bank=document.getElementById('appointmentBankDetails');const maya=document.getElementById('appointmentMayaDetails');if(gcash)gcash.style.display=opt==='gcash'?'block':'none';if(bank)bank.style.display=opt==='bank'?'block':'none';if(maya)maya.style.display=opt==='maya'?'block':'none';}

async function loadAppointmentSlots(){
  const date=document.getElementById('appointment_date')?.value||'';
  const time=document.getElementById('appointment_time');
  if(!time)return;
  time.innerHTML='<option value="">Loading...</option>';
  if(!date){time.innerHTML='<option value="">Select date first</option>';return;}
  try{
    const res=await fetch('appointment_slots.php?date='+encodeURIComponent(date));
    const data=await res.json();
    time.innerHTML='<option value="">Select time</option>';
    (data.slots||[]).forEach(slot=>{
      const opt=document.createElement('option');
      opt.value=slot.value;
      opt.textContent=slot.available ? slot.label+' - Available' : slot.label+' - Unavailable';
      opt.disabled=!slot.available;
      time.appendChild(opt);
    });
  }catch(e){
    time.innerHTML='<option value="">Unable to load slots</option>';
  }
}
document.getElementById('appointment_date')?.addEventListener('change',loadAppointmentSlots);
document.getElementById('service_type').addEventListener('change',function(){const o=this.options[this.selectedIndex];const req=o.dataset.required==='1';const fee=parseFloat(o.dataset.fee||0);const dep=parseFloat(o.dataset.deposit||0);const label=o.dataset.label||'Select a service to see if payment is required.';document.getElementById('paymentHint').textContent=req?`${label} | Fee: ₱${fee.toFixed(2)} | Deposit: ₱${dep.toFixed(2)}`:label;document.getElementById('paymentFields').style.display=req?'block':'none';if(!req){const pm=document.getElementById('appointmentPaymentMethod');if(pm)pm.value='';}toggleAppointmentPaymentOptions();});
</script>
<?php $stmt->close(); require_once 'includes/footer.php'; ?>

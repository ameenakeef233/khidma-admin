<div class="admin-summary-grid">
@foreach(['earned'=>'Service earnings','reimbursements'=>'Item reimbursements','online'=>'Verified online credits','cash'=>'Cash held by driver','pending'=>'Pending withdrawals','approved'=>'Approved · reserved','paid'=>'Paid withdrawals','available'=>'Available to withdraw'] as $key=>$label)
<div class="admin-panel compact"><p class="admin-eyebrow">{{ $label }}</p><p class="admin-money text-xl">RM {{ number_format($summary[$key],2) }}</p></div>
@endforeach
</div>

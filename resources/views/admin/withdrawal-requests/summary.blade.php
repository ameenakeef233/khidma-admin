<div class="grid grid-cols-1 md:grid-cols-4 gap-3 my-5">
@foreach(['earned'=>'Total earned','online'=>'Online received','cash'=>'Cash received','reimbursements'=>'Item reimbursements','pending'=>'Pending review','approved'=>'Approved · reserved','paid'=>'Total withdrawn','available'=>'Available to withdraw'] as $key=>$label)
<div class="bg-white p-4 rounded shadow"><p class="text-gray-500 text-sm">{{ $label }}</p><p class="text-lg font-bold">RM {{ number_format($summary[$key],2) }}</p></div>
@endforeach</div>
@if($summary['unreserved_cents']<0)<p role="alert" class="bg-red-100 text-red-800 p-4 rounded">Withdrawals exceed verified online funds. Review historical pending requests before approving further payouts.</p>@endif

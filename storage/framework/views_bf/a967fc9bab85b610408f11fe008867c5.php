<html><head><?php echo $__env->make('pdf._head', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></head><body>
<?php echo $__env->make('pdf._header', ['title' => __('Payment receipt')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<h1 class="center" style="margin:14px 0"><?php echo e(__('RECEIPT')); ?> N° <?php echo e($payment->receipt->number); ?></h1>
<table>
    <tr><th style="width:35%"><?php echo e(__('Student')); ?></th><td><?php echo e($payment->student->full_name); ?> (<?php echo e($payment->student->matricule); ?>)</td></tr>
    <tr><th><?php echo e(__('Class')); ?></th><td><?php echo e($payment->invoice->enrollment?->schoolClass?->name); ?></td></tr>
    <tr><th><?php echo e(__('Invoice')); ?></th><td><?php echo e($payment->invoice->number); ?></td></tr>
    <tr><th><?php echo e(__('Amount')); ?></th><td><strong style="font-size:13px"><?php echo e(money($payment->amount, $school->currency)); ?></strong></td></tr>
    <tr><th><?php echo e(__('Date')); ?></th><td><?php echo e($payment->paid_on->format('d/m/Y')); ?></td></tr>
    <tr><th><?php echo e(__('Payment method')); ?></th><td><?php echo e(__('enums.payment_method.'.$payment->method)); ?> <?php echo e($payment->reference ? '— '.$payment->reference : ''); ?></td></tr>
    <tr><th><?php echo e(__('Reason')); ?></th><td><?php echo e($payment->reason); ?></td></tr>
    <tr><th><?php echo e(__('Balance remaining')); ?></th><td><?php echo e(money($payment->invoice->balance(), $school->currency)); ?></td></tr>
    <tr><th><?php echo e(__('Received by')); ?></th><td><?php echo e($payment->receiver?->name); ?></td></tr>
    <?php if($payment->status === 'cancelled'): ?><tr><th><?php echo e(__('Status')); ?></th><td><strong><?php echo e(__('enums.status.cancelled')); ?></strong> — <?php echo e($payment->cancel_reason); ?></td></tr><?php endif; ?>
</table>
<table class="noborder" style="margin-top:30px"><tr><td></td><td class="center" style="width:40%"><strong><?php echo e(__('Signature & stamp')); ?></strong><br><br><br>________________</td></tr></table>
</body></html>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/pdf/receipt.blade.php ENDPATH**/ ?>
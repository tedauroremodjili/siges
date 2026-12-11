<html><head><?php echo $__env->make('pdf._head', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></head><body>
<?php echo $__env->make('pdf._header', ['title' => __('Supervision report')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php echo $__env->make('pdf._exam_info', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<table>
    <tr><th><?php echo e(__('Room')); ?></th><th><?php echo e(__('Supervisor')); ?></th><th><?php echo e(__('Expected')); ?></th><th><?php echo e(__('Present')); ?></th><th><?php echo e(__('Late')); ?></th><th><?php echo e(__('Absent')); ?></th><th><?php echo e(__('Authorized absence')); ?></th><th><?php echo e(__('Not recorded')); ?></th></tr>
    <?php $__currentLoopData = $exam->rooms; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <tr><td><?php echo e($r->classroom->name); ?></td><td><?php echo e($r->supervisor?->full_name); ?></td><td class="center"><?php echo e($r->allocations->count()); ?></td>
            <?php $__currentLoopData = ['present', 'late', 'absent', 'authorized_absence']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><td class="center"><?php echo e($r->allocations->where('attendance_status', $s)->count()); ?></td><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <td class="center"><?php echo e($r->allocations->whereNull('attendance_status')->count()); ?></td></tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</table>
<?php $__currentLoopData = $exam->rooms; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php if($r->supervision_report): ?><h2><?php echo e($r->classroom->name); ?></h2><div class="box"><?php echo nl2br(e($r->supervision_report)); ?></div><?php endif; ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<table style="margin-top:30px" class="noborder"><tr><td style="width:50%"></td><td class="center"><strong><?php echo e(__('Examination officer')); ?></strong><br><br><br>____________________</td></tr></table>
</body></html>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/pdf/exam-report.blade.php ENDPATH**/ ?>
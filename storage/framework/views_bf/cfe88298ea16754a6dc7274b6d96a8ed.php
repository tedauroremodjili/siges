<html><head><?php echo $__env->make('pdf._head', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></head><body>
<?php echo $__env->make('pdf._header', ['title' => __('Absentees list')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php echo $__env->make('pdf._exam_info', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php ($absents = $exam->rooms->flatMap(fn ($r) => $r->allocations->whereIn('attendance_status', ['absent', 'authorized_absence'])->map(fn ($a) => [$a, $r]))); ?>
<table>
    <tr><th><?php echo e(__('Matricule')); ?></th><th><?php echo e(__('Student')); ?></th><th><?php echo e(__('Class')); ?></th><th><?php echo e(__('Room')); ?></th><th><?php echo e(__('Status')); ?></th></tr>
    <?php $__empty_1 = true; $__currentLoopData = $absents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$a, $r]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <tr><td><?php echo e($a->student->matricule); ?></td><td><?php echo e($a->student->full_name); ?></td><td><?php echo e($a->schoolClass->name); ?></td><td><?php echo e($r->classroom->name); ?></td><td><?php echo e(__('enums.status.'.$a->attendance_status)); ?></td></tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?> <tr><td colspan="5" class="center"><?php echo e(__('No absentee recorded.')); ?></td></tr> <?php endif; ?>
</table>
</body></html>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/pdf/exam-absents.blade.php ENDPATH**/ ?>
<html><head><?php echo $__env->make('pdf._head', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></head><body>
<?php echo $__env->make('pdf._header', ['title' => __('General allocation list')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php echo $__env->make('pdf._exam_info', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<table>
    <tr><th><?php echo e(__('Matricule')); ?></th><th><?php echo e(__('Student')); ?></th><th><?php echo e(__('Class')); ?></th><th><?php echo e(__('Room')); ?></th><th><?php echo e(__('Seat')); ?></th></tr>
    <?php $__currentLoopData = $exam->rooms->flatMap(fn ($r) => $r->allocations->map(fn ($a) => [$a, $r]))->sortBy(fn ($x) => $x[0]->student->last_name.' '.$x[0]->student->first_name); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$a, $r]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <tr><td><?php echo e($a->student->matricule); ?></td><td><?php echo e($a->student->full_name); ?></td><td><?php echo e($a->schoolClass->name); ?></td><td><?php echo e($r->classroom->name); ?></td><td class="center"><?php echo e($a->seat_number); ?></td></tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</table>
</body></html>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/pdf/exam-general.blade.php ENDPATH**/ ?>
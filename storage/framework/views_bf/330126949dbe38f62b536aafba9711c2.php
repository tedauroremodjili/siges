<html><head><?php echo $__env->make('pdf._head', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></head><body>
<?php echo $__env->make('pdf._header', ['title' => __('Room list')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php echo $__env->make('pdf._exam_info', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<table>
    <tr><th style="width:30px"><?php echo e(__('Seat')); ?></th><th><?php echo e(__('Matricule')); ?></th><th><?php echo e(__('Student')); ?></th><th><?php echo e(__('Class of origin')); ?></th></tr>
    <?php $__currentLoopData = $room->allocations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <tr><td class="center"><?php echo e($a->seat_number); ?></td><td><?php echo e($a->student->matricule); ?></td><td><?php echo e($a->student->full_name); ?></td><td><?php echo e($a->schoolClass->name); ?></td></tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</table>
</body></html>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/pdf/exam-room-list.blade.php ENDPATH**/ ?>
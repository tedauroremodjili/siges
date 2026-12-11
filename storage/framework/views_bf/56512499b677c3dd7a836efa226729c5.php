<html><head><?php echo $__env->make('pdf._head', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></head><body>
<?php echo $__env->make('pdf._header', ['title' => __('Attendance & signature sheet')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php echo $__env->make('pdf._exam_info', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<table>
    <tr>
        <th style="width:24px"><?php echo e(__('Seat')); ?></th><th style="width:85px"><?php echo e(__('Matricule')); ?></th><th><?php echo e(__('Full name')); ?></th><th style="width:60px"><?php echo e(__('Class of origin')); ?></th>
        <th style="width:50px"><?php echo e(__('Present')); ?></th><th style="width:95px"><?php echo e(__('Signature (start)')); ?></th><th style="width:95px"><?php echo e(__('Signature (end)')); ?></th>
    </tr>
    <?php $__currentLoopData = $room->allocations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <tr class="sig"><td class="center"><?php echo e($a->seat_number); ?></td><td><?php echo e($a->student->matricule); ?></td><td><?php echo e($a->student->full_name); ?></td><td><?php echo e($a->schoolClass->name); ?></td><td></td><td></td><td></td></tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</table>
<table style="margin-top:14px">
    <tr><td style="width:33%"><strong><?php echo e(__('Present')); ?>:</strong> ______</td><td style="width:33%"><strong><?php echo e(__('Absent')); ?>:</strong> ______</td><td><strong><?php echo e(__('Late')); ?>:</strong> ______</td></tr>
    <tr><td colspan="2" style="height:60px;vertical-align:top"><strong><?php echo e(__('Remarks / incidents')); ?>:</strong></td>
        <td style="vertical-align:top"><strong><?php echo e(__('Supervisor signature')); ?></strong><br><?php echo e($room->supervisor?->full_name); ?></td></tr>
</table>
</body></html>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/pdf/exam-room-attendance.blade.php ENDPATH**/ ?>
<html><head><?php echo $__env->make('pdf._head', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></head><body>
<?php echo $__env->make('pdf._header', ['title' => $evaluation ? __('Exam timetable — :evaluation', ['evaluation' => $evaluation]) : __('Exam timetable')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<table class="noborder" style="margin-bottom:8px">
    <tr><td><strong><?php echo e(__('Student')); ?>:</strong> <?php echo e($student->full_name); ?></td><td><strong><?php echo e(__('Matricule')); ?>:</strong> <?php echo e($student->matricule); ?></td><td><strong><?php echo e(__('Class')); ?>:</strong> <?php echo e($enrollment->schoolClass?->name); ?></td></tr>
</table>
<table>
    <tr><th><?php echo e(__('Date')); ?></th><th><?php echo e(__('Time')); ?></th><th><?php echo e(__('Subject')); ?></th><th><?php echo e(__('Room')); ?></th><th style="width:40px"><?php echo e(__('Seat')); ?></th></tr>
    <?php $__currentLoopData = $exams; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php ($session = $row['session']); ?>
        <tr>
            <td><?php echo e(\Illuminate\Support\Str::ucfirst($session->held_on->translatedFormat('l d/m/Y'))); ?></td>
            <td><?php echo e($session->timeRange()); ?></td>
            <td><strong><?php echo e($session->subjects->pluck('name')->join(', ') ?: $session->name); ?></strong><?php if($session->subjects->isNotEmpty()): ?><br><span class="muted"><?php echo e($session->name); ?></span><?php endif; ?></td>
            <?php if($row['allocation']): ?>
                <td><strong><?php echo e($row['allocation']->room->classroom->name); ?></strong><?php if (! ($row['confirmed'])): ?><br><span class="muted"><?php echo e(__('to be confirmed')); ?></span><?php endif; ?></td>
                <td class="center"><strong><?php echo e($row['allocation']->seat_number); ?></strong></td>
            <?php else: ?>
                <td colspan="2" class="muted"><?php echo e(__('Room not assigned yet')); ?></td>
            <?php endif; ?>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</table>
<p class="muted" style="margin-top:10px"><?php echo e(__('Be in front of your room 15 minutes before the start, with this timetable and your school card. The room can change from one paper to the next.')); ?></p>
<?php if($exams->contains(fn ($row) => $row['allocation'] && ! $row['confirmed'])): ?>
    <p class="muted"><?php echo e(__('A room marked "to be confirmed" can still change: check your space again shortly before the exams.')); ?></p>
<?php endif; ?>
<p class="muted"><?php echo e(__('Printed on :date', ['date' => now()->format('d/m/Y H:i')])); ?></p>
</body></html>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/pdf/exam-convocation.blade.php ENDPATH**/ ?>